<?php

declare(strict_types=1);

namespace Tests\Support;

use Closure;
use PDO;
use RuntimeException;
use Throwable;

require_once __DIR__.'/Stage15ProtectedMigrationGuard.php';
require_once __DIR__.'/Stage15RehearsalCommand.php';

/** Only a supervisor-created anonymous pipe is used natively; no file evidence. */
interface Stage15InspectionTransport
{
    public function exchange(array $request): array;
    public function close(): void;
}

/** Fixed read adapter. Test implementations return synthetic rows, never SQL. */
interface Stage15InspectionReader
{
    public function identity(): array;
    public function grants(): array;
    public function read(string $name, ?string $table = null, ?int $connectionId = null): array;
    public function close(): void;
}

/** Shared deterministic normalization; neither constructors nor imports perform IO. */
final class Stage15InspectionSchema
{
    public static function hashes(?callable $workspaceReader = null): array
    {
        // An explicit historical fixture is only available to immutable pure tests.
        // Native/default callers always inspect the actual workspace on every call.
        if ($workspaceReader !== null && (!defined('STAGE15_SOURCE_ONLY') || STAGE15_SOURCE_ONLY !== true)) { self::deny(); }
        try { $workspace = $workspaceReader === null ? Stage15ProtectedMigrationGuard::currentWorkspace() : $workspaceReader(); }
        catch (Throwable) { self::deny(); }
        if (!is_array($workspace) || ($workspace['root'] ?? null) !== Stage15ProtectedMigrationGuard::ROOT
            || ($workspace['head'] ?? null) !== Stage15ProtectedMigrationGuard::CHECKPOINT || ($workspace['branch'] ?? null) !== 'main'
            || ($workspace['php_version'] ?? null) !== '8.4.27' || ($workspace['laravel_version'] ?? null) !== '13.38.0' || ($workspace['cached_config'] ?? null) !== false) { self::deny(); }
        $result = [];
        $paths = [];
        foreach (Stage15ProtectedMigrationGuard::MIGRATIONS as $name => $definition) {
            $path = Stage15ProtectedMigrationGuard::ROOT.'/database/migrations/'.$name;
            if (is_link($path) || str_replace('\\', '/', (string) realpath($path)) !== $path
                || @hash_file('sha256', $path) !== $definition['sha256']) { self::deny(); }
            $result[$name] = $definition['sha256'];
            $paths[$name] = $path;
        }
        if (($workspace['hashes'] ?? null) !== $result || ($workspace['paths'] ?? null) !== $paths) { self::deny(); }
        return $result;
    }

    public static function createText(string $table, array $rows): string
    {
        if (count($rows) !== 1 || array_keys($rows[0]) !== ['Table', 'Create Table'] || $rows[0]['Table'] !== $table || !is_string($rows[0]['Create Table'])) { self::deny(); }
        return $rows[0]['Create Table'];
    }

    /** Canonical SHOW CREATE comparison uses known schema, never replayed SQL. */
    public static function metadata(string $table, string $ddl, int $ledgerCompleted): array
    {
        $guard = Stage15ProtectedMigrationGuard::class;
        if ($table === 'migrations') {
            $parsed = Stage15RehearsalCommand::canonicalTable($table, $ddl);
            if ($parsed['counter'] !== (string) (7 + $ledgerCompleted)) { self::deny(); }
            return $guard::expectedLedgerMetadata($ledgerCompleted);
        }
        $definition = $guard::definitions()[$table] ?? null;
        if ($definition === null || preg_match('/;|--|\/\*|#|\x00/', $ddl)) { self::deny(); }
        $columns = [];
        foreach ($definition['columns'] as $name => [$method, $arguments, $nullable]) {
            $type = match ($method) {
                'integer' => 'int(11)', 'string' => 'varchar('.$arguments[0].')',
                'decimal' => 'decimal(18,2)', 'dateTime' => 'datetime', 'date', 'time', 'text' => $method,
                default => self::deny(),
            };
            $columns[] = '`'.$name.'` '.$type.($nullable ? ' DEFAULT NULL' : ' NOT NULL AUTO_INCREMENT');
        }
        $columns[] = 'PRIMARY KEY (`id`)';
        foreach ($definition['index_details'] as $name => $index) { $columns[] = 'KEY `'.$name.'` (`'.implode('`,`', $index['columns']).'`)'; }
        $expected = 'CREATE TABLE `'.$table.'` ('.implode(',', $columns).') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        // Normalize whitespace without removing significant spaces between words.
        $normalize = static function (string $sql): string {
            $sql = preg_replace('/ AUTO_INCREMENT=1(?=\s|$)/', '', $sql);
            $sql = preg_replace('/\s+/', ' ', trim($sql));
            return strtolower((string) preg_replace('/\s*([(),])\s*/', '$1', $sql));
        };
        if ($normalize($ddl) !== $normalize($expected)) { self::deny(); }
        return ['engine' => 'InnoDB', 'collation' => 'utf8mb4_unicode_ci', ...$definition];
    }

    /** Corroborate canonical SHOW CREATE with physical I_S types/index details. */
    public static function physical(string $table, array $columns, array $indexes): void
    {
        if ($table === 'migrations') {
            $expected = ['id' => ['int(10) unsigned', 'NO', null, 'auto_increment'], 'migration' => ['varchar(255)', 'NO', null, ''], 'batch' => ['int(11)', 'NO', null, '']];
            $details = [];
        } else {
            $definition = Stage15ProtectedMigrationGuard::definitions()[$table] ?? null;
            if ($definition === null) { self::deny(); }
            $expected = [];
            foreach ($definition['columns'] as $name => [$method, $arguments, $nullable]) {
                $type = match ($method) { 'integer' => 'int(11)', 'string' => 'varchar('.$arguments[0].')', 'decimal' => 'decimal(18,2)', 'dateTime' => 'datetime', default => $method };
                $expected[$name] = [$type, $nullable ? 'YES' : 'NO', $nullable ? 'NULL' : null, $nullable ? '' : 'auto_increment'];
            }
            $details = $definition['index_details'];
        }
        if (!array_is_list($columns) || count($columns) !== count($expected)) { self::deny(); }
        foreach (array_values($columns) as $i => $column) {
            $name = array_keys($expected)[$i]; $text = str_starts_with($expected[$name][0], 'varchar(') || $expected[$name][0] === 'text';
            if (($column['COLUMN_NAME'] ?? null) !== $name || (int) ($column['ORDINAL_POSITION'] ?? 0) !== $i + 1
                || [($column['COLUMN_TYPE'] ?? null), ($column['IS_NULLABLE'] ?? null), (array_key_exists('COLUMN_DEFAULT', $column) ? $column['COLUMN_DEFAULT'] : false), ($column['EXTRA'] ?? null)] !== $expected[$name]
                || !array_key_exists('GENERATION_EXPRESSION', $column) || !in_array($column['GENERATION_EXPRESSION'], [null, ''], true)
                || ($column['CHARACTER_SET_NAME'] ?? null) !== ($text ? 'utf8mb4' : null) || ($column['COLLATION_NAME'] ?? null) !== ($text ? 'utf8mb4_unicode_ci' : null)) { self::deny(); }
        }
        $expectedIndexes = ['PRIMARY' => ['columns' => ['id'], 'non_unique' => 0, 'type' => 'BTREE'], ...$details]; ksort($expectedIndexes);
        $actual = [];
        foreach ($indexes as $index) {
            $name = $index['INDEX_NAME'] ?? null;
            if (!is_string($name) || ($index['SUB_PART'] ?? null) !== null || ($index['COLLATION'] ?? null) !== 'A') { self::deny(); }
            $actual[$name] ??= ['columns' => [], 'non_unique' => (int) ($index['NON_UNIQUE'] ?? -1), 'type' => $index['INDEX_TYPE'] ?? null];
            if ((int) ($index['SEQ_IN_INDEX'] ?? 0) !== count($actual[$name]['columns']) + 1 || (int) ($index['NON_UNIQUE'] ?? -1) !== $actual[$name]['non_unique'] || ($index['INDEX_TYPE'] ?? null) !== $actual[$name]['type']) { self::deny(); }
            $actual[$name]['columns'][] = $index['COLUMN_NAME'] ?? null;
        }
        ksort($actual); if ($actual !== $expectedIndexes) { self::deny(); }
    }

    public static function prefix(string $phase, array $step): array
    {
        if (!is_int($step['index'] ?? null) || $step['index'] < 0 || $step['index'] > 8) { self::deny(); }
        return match ($phase) {
            'preflight', 'ready' => [$step['index'], $step['index']],
            'ddl-complete' => [$step['index'] + 1, $step['index']],
            'complete' => [$step['index'] + 1, $step['index'] + 1],
            default => self::deny(),
        };
    }
    private static function deny(): never { throw new RuntimeException('Stage 15C blocked: independent schema/source mismatch.'); }
}

/** Four live phases, one step, one trusted parent, bounded fresh replies. */
final class Stage15IndependentInspectionChannel
{
    public const PHASES = ['preflight', 'ready', 'ddl-complete', 'complete'];
    public const MAX_SECONDS = 10;
    private int $sequence = 0;
    private ?Closure $execution = null;
    private Closure $clock;
    private Closure $nonce;
    private ?Closure $workspaceReader;
    private ?string $runId = null;
    private ?int $verifiedAt = null;
    public function __construct(private readonly Stage15ProtectedMigrationGuard $guard, private readonly Stage15InspectionTransport $transport, ?callable $clock = null, ?callable $nonce = null, ?callable $workspaceReader = null)
    {
        if ($workspaceReader !== null && (!defined('STAGE15_SOURCE_ONLY') || STAGE15_SOURCE_ONLY !== true)) { self::deny(); }
        $this->workspaceReader = $workspaceReader === null ? null : Closure::fromCallable($workspaceReader);
        $this->clock = Closure::fromCallable($clock ?? time(...)); $this->nonce = Closure::fromCallable($nonce ?? static fn (): string => bin2hex(random_bytes(16)));
    }
    public function bindExecution(callable $observe): void
    { if ($this->sequence !== 1 || $this->execution !== null) { self::deny(); } $this->execution = Closure::fromCallable($observe); }
    public function __invoke(string $phase, array $step): array
    {
        try {
            if ((self::PHASES[$this->sequence] ?? null) !== $phase || $step !== $this->guard->step()) { self::deny(); }
            [$tables, $ledger] = Stage15InspectionSchema::prefix($phase, $step);
            $execution = $phase === 'preflight' ? null : ($this->execution ?? self::deny())($tables, $ledger);
            if ($phase !== 'preflight') { $this->validateExecution($execution); }
            $now = ($this->clock)(); $nonce = ($this->nonce)();
            if (!is_int($now) || !is_string($nonce) || !preg_match('/^[a-f0-9]{32}$/D', $nonce)) { self::deny(); }
            $this->runId ??= $nonce;
            $request = ['protocol' => 'stage15c-live-1', 'run_id' => $this->runId, 'nonce' => $nonce, 'sequence' => $this->sequence, 'phase' => $phase, 'issued_at' => $now,
                'checkpoint' => Stage15ProtectedMigrationGuard::CHECKPOINT, 'hashes' => Stage15InspectionSchema::hashes($this->workspaceReader), 'step' => $step, 'execution' => $execution];
            $reply = $this->transport->exchange($request); $finished = ($this->clock)();
            if (array_keys($reply) !== ['request', 'observed_at', 'inspection'] || $reply['request'] !== $request || !is_int($reply['observed_at'])
                || !is_int($finished) || $finished < $now || $finished - $now > self::MAX_SECONDS || $reply['observed_at'] < $now || $reply['observed_at'] > $finished
                || !is_array($reply['inspection'])) { self::deny(); }
            if (Stage15InspectionSchema::hashes($this->workspaceReader) !== $request['hashes'] || ($execution !== null && ($this->execution)($tables, $ledger) !== $execution)) { self::deny(); }
            $this->guard->assertInspection($reply['inspection'], $tables, $ledger);
            $this->verifiedAt = $now; ++$this->sequence;
            return $reply['inspection'];
        } catch (Throwable) { self::deny(); }
    }
    public function close(): void { $this->transport->close(); }
    public function assertFresh(): void
    { Stage15InspectionSchema::hashes($this->workspaceReader); $now = ($this->clock)(); if (!is_int($now) || $this->verifiedAt === null || $now < $this->verifiedAt || $now - $this->verifiedAt > self::MAX_SECONDS) { self::deny(); } }
    private function validateExecution(mixed $state): void
    {
        if (!is_array($state) || array_keys($state) !== ['connection_id', 'identity', 'ledger', 'ledger_metadata', 'metadata', 'visible_inventory']
            || !is_int($state['connection_id']) || $state['connection_id'] < 1 || !is_array($state['identity'])) { self::deny(); }
        // Actual scoped grants are verified by the adapter before producing this state.
        $this->guard->assertTargetIdentity($state['identity']);
    }
    private static function deny(): never { throw new RuntimeException('Stage 15C blocked: live inspection unavailable, stale or contradictory.'); }
}

/** Parent owns the DBA reader. Its credential/PDO never crosses the child pipes. */
final class Stage15IndependentInspectionSupervisor
{
    private int $sequence = 0;
    private array $nonces = [];
    private Closure $clock;
    private ?string $runId = null;
    private ?int $executionId = null;
    private ?array $ownerIdentity = null;
    private Closure $digest;
    private ?Closure $workspaceReader;
    public function __construct(private readonly Stage15ProtectedMigrationGuard $guard, private readonly Stage15InspectionReader $reader, private readonly string $expectedAccount, ?callable $clock = null, ?callable $digester = null, ?callable $workspaceReader = null)
    {
        if ($digester !== null && (!defined('STAGE15_SOURCE_ONLY') || STAGE15_SOURCE_ONLY !== true)) { self::deny(); }
        if ($workspaceReader !== null && (!defined('STAGE15_SOURCE_ONLY') || STAGE15_SOURCE_ONLY !== true)) { self::deny(); }
        $this->workspaceReader = $workspaceReader === null ? null : Closure::fromCallable($workspaceReader);
        $this->clock = Closure::fromCallable($clock ?? time(...));
        $this->digest = Closure::fromCallable($digester ?? static fn (string $table, string $ddl, array $rows): array => Stage15DatabaseGuard::snapshotDigest($ddl, $rows));
    }
    public function respond(array $request): array
    {
        try {
            if (array_keys($request) !== ['protocol', 'run_id', 'nonce', 'sequence', 'phase', 'issued_at', 'checkpoint', 'hashes', 'step', 'execution']
                || $request['protocol'] !== 'stage15c-live-1' || $request['sequence'] !== $this->sequence
                || $request['phase'] !== (Stage15IndependentInspectionChannel::PHASES[$this->sequence] ?? null)
                || $request['checkpoint'] !== Stage15ProtectedMigrationGuard::CHECKPOINT || $request['hashes'] !== Stage15InspectionSchema::hashes($this->workspaceReader)
                || $request['step'] !== $this->guard->step() || !is_string($request['nonce']) || !preg_match('/^[a-f0-9]{32}$/D', $request['nonce'])
                || isset($this->nonces[$request['nonce']]) || !is_int($request['issued_at'])) { self::deny(); }
            if (!is_string($request['run_id']) || !preg_match('/^[a-f0-9]{32}$/D', $request['run_id']) || ($this->runId !== null && $this->runId !== $request['run_id'])) { self::deny(); }
            $this->runId ??= $request['run_id'];
            $now = ($this->clock)();
            if (!is_int($now) || $now < $request['issued_at'] || $now - $request['issued_at'] > Stage15IndependentInspectionChannel::MAX_SECONDS) { self::deny(); }
            [$tables, $ledger] = Stage15InspectionSchema::prefix($request['phase'], $request['step']);
            $this->assertOwner();
            if (Stage15InspectionSchema::hashes($this->workspaceReader) !== $request['hashes']) { self::deny(); }
            if ($request['phase'] === 'preflight') { if ($request['execution'] !== null) { self::deny(); } }
            else { $this->assertPeer($request['execution'], $tables, $ledger); }
            // No read snapshot/transaction is held across a response (would block child DDL).
            $first = $this->capture($tables, $ledger); $second = $this->capture($tables, $ledger);
            if ($first !== $second) { self::deny(); }
            $this->assertOwner();
            if (Stage15InspectionSchema::hashes($this->workspaceReader) !== $request['hashes']) { self::deny(); }
            $observed = ($this->clock)();
            if (!is_int($observed) || $observed < $now || $observed - $request['issued_at'] > Stage15IndependentInspectionChannel::MAX_SECONDS) { self::deny(); }
            $this->nonces[$request['nonce']] = true; ++$this->sequence;
            return ['request' => $request, 'observed_at' => $observed, 'inspection' => $second];
        } catch (Throwable) { self::deny(); }
    }
    /** Fixed read-only preflight; no child, migrator account, strict SET or DDL. */
    public function inspectOnly(): array
    {
        if ($this->sequence !== 0 || $this->guard->step()['index'] !== 0) { self::deny(); }
        $now = ($this->clock)(); $nonce = bin2hex(random_bytes(16));
        $reply = $this->respond(['protocol' => 'stage15c-live-1', 'run_id' => $nonce, 'nonce' => $nonce, 'sequence' => 0, 'phase' => 'preflight', 'issued_at' => $now,
            'checkpoint' => Stage15ProtectedMigrationGuard::CHECKPOINT, 'hashes' => Stage15InspectionSchema::hashes($this->workspaceReader), 'step' => $this->guard->step(), 'execution' => null]);
        return ['status' => 'INSPECTION_PASS', 'checkpoint' => Stage15ProtectedMigrationGuard::CHECKPOINT, 'observed_at' => $reply['observed_at'],
            'inspection' => $reply['inspection'], 'migration_attempted' => false];
    }
    private function assertOwner(): void
    {
        $identity = $this->reader->identity();
        foreach (['hostname' => 'King', 'port' => '3306', 'version' => '10.4.32-MariaDB', 'db' => 'samassmarketdb', 'account' => $this->expectedAccount, 'active_role' => null,
            'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci', 'server_id' => 1, 'datadir' => 'C:\\xampp\\mysql\\data\\', 'quote_show_create' => 1, 'autocommit' => 1] as $key => $expected) {
            if (!array_key_exists($key, $identity) || ($key === 'port' ? (string) $identity[$key] !== $expected : $identity[$key] !== $expected)) { self::deny(); }
        }
        if (!is_int($identity['connection_id'] ?? null) || $identity['connection_id'] < 1 || !is_string($identity['sql_mode'] ?? null) || !is_string($identity['global_sql_mode'] ?? null)
            || ($this->ownerIdentity !== null && $identity !== $this->ownerIdentity)) { self::deny(); }
        $baselineMode = ['NO_ENGINE_SUBSTITUTION', 'NO_ZERO_DATE', 'NO_ZERO_IN_DATE'];
        foreach (['sql_mode', 'global_sql_mode'] as $key) { $modes = explode(',', $identity[$key]); sort($modes); if ($modes !== $baselineMode) { self::deny(); } }
        $this->ownerIdentity ??= $identity;
        if ($this->expectedAccount === '' || $this->expectedAccount === Stage15ProtectedMigrationGuard::ACCOUNT) { self::deny(); }
        $full = false;
        foreach ($this->reader->grants() as $grant) {
            if (!is_string($grant)) { self::deny(); }
            if (preg_match('/\AGRANT ALL PRIVILEGES ON \*\.\* TO `([^`]+)`@`([^`]+)`(?: IDENTIFIED BY PASSWORD \'[^\'\r\n]*\')?(?: WITH GRANT OPTION)?\z/D', $grant, $match)
                && $match[1].'@'.$match[2] === $this->expectedAccount) { $full = true; }
        }
        if (!$full) { self::deny(); }
    }
    private function assertPeer(mixed $state, int $tables, int $ledger): void
    {
        if (!is_array($state) || !is_int($state['connection_id'] ?? null) || $state['connection_id'] < 1 || !is_array($state['identity'] ?? null)
            ) { self::deny(); }
        $this->guard->assertTargetIdentity($state['identity']);
        $peer = $this->reader->read('peer', null, $state['connection_id']);
        if ($this->executionId !== null && $this->executionId !== $state['connection_id']) { self::deny(); } $this->executionId ??= $state['connection_id'];
        if (count($peer) !== 1 || ($peer[0]['USER'] ?? null) !== 'samass_stage15_migrator' || ($peer[0]['DB'] ?? null) !== 'samassmarketdb'
            || !preg_match('/^127\.0\.0\.1:[0-9]+$/D', (string) ($peer[0]['HOST'] ?? ''))) { self::deny(); }
        $this->guard->assertLedger($state['ledger'] ?? [], $ledger);
        if (($state['ledger_metadata'] ?? null) !== Stage15ProtectedMigrationGuard::expectedLedgerMetadata($ledger)) { self::deny(); }
        $expected = array_slice(array_column(Stage15ProtectedMigrationGuard::MIGRATIONS, 'table'), 0, $tables);
        if (array_keys($state['metadata'] ?? []) !== $expected) { self::deny(); }
        foreach ($expected as $table) { if ($state['metadata'][$table] !== ['engine' => 'InnoDB', 'collation' => 'utf8mb4_unicode_ci', ...Stage15ProtectedMigrationGuard::definitions()[$table]]) { self::deny(); } }
        $visible = [...$expected, 'migrations']; sort($visible);
        if (($state['visible_inventory'] ?? null) !== $visible) { self::deny(); }
    }
    private function capture(int $tables, int $ledger): array
    {
        $inventory = $this->reader->read('inventory');
        $names = array_column($inventory, 'TABLE_NAME');
        if ($names !== Stage15ProtectedMigrationGuard::expectedInventory($tables)) { self::deny(); }
        foreach ($inventory as $row) { if (($row['TABLE_TYPE'] ?? null) !== 'BASE TABLE') { self::deny(); } }
        foreach (['triggers', 'routines', 'events', 'checks', 'foreign_keys'] as $object) { if ($this->reader->read($object) !== []) { self::deny(); } }
        $original = [];
        foreach (Stage15ProtectedMigrationGuard::ORIGINAL_TABLES as $table) {
            $count = $this->reader->read('count', $table);
            if (count($count) !== 1 || (int) ($count[0]['aggregate'] ?? -1) !== Stage15ProtectedMigrationGuard::ORIGINAL_BASELINE[$table]['count']) { self::deny(); }
            $ddl = Stage15InspectionSchema::createText($table, $this->reader->read('create', $table));
            $original[$table] = ($this->digest)($table, $ddl, $this->reader->read('rows', $table));
        }
        $metadata = []; $empty = [];
        foreach (array_slice(array_column(Stage15ProtectedMigrationGuard::MIGRATIONS, 'table'), 0, $tables) as $table) {
            $count = $this->reader->read('count', $table);
            if (count($count) !== 1 || (string) ($count[0]['aggregate'] ?? '') !== '0') { self::deny(); }
            $metadata[$table] = Stage15InspectionSchema::metadata($table, Stage15InspectionSchema::createText($table, $this->reader->read('create', $table)), $ledger); $empty[] = $table;
            Stage15InspectionSchema::physical($table, $this->reader->read('columns', $table), $this->reader->read('indexes', $table));
        }
        Stage15InspectionSchema::physical('migrations', $this->reader->read('columns', 'migrations'), $this->reader->read('indexes', 'migrations'));
        $result = ['reference' => $this->guard->reference(), 'checkpoint' => Stage15ProtectedMigrationGuard::CHECKPOINT, 'database' => 'samassmarketdb',
            'inventory' => $names, 'ledger' => $this->reader->read('ledger'),
            'ledger_metadata' => Stage15InspectionSchema::metadata('migrations', Stage15InspectionSchema::createText('migrations', $this->reader->read('create', 'migrations')), $ledger),
            'original_six' => $original, 'metadata' => $metadata, 'empty_tables' => $empty, 'no_extra_objects' => true];
        $this->guard->assertInspection($result, $tables, $ledger);
        return $result;
    }
    public function close(): void { $this->reader->close(); }
    private static function deny(): never { throw new RuntimeException('Stage 15C blocked: independent full-visibility inspection failed.'); }
}

/** Exact fixed SELECT/SHOW adapter in the trusted parent process only. */
final class Stage15NativeInspectionReader implements Stage15InspectionReader
{
    private ?PDO $pdo = null;
    public function __construct(#[\SensitiveParameter] array $credentials)
    {
        self::inspectionGate();
        if (array_keys($credentials) !== ['username', 'password'] || !is_string($credentials['username']) || $credentials['username'] === ''
            || !is_string($credentials['password']) || $credentials['password'] === '' || $credentials['username'] === 'samass_stage15_migrator') { self::deny(); }
        try { $this->pdo = new PDO('mysql:host=127.0.0.1;port=3306;dbname=samassmarketdb;charset=utf8mb4', $credentials['username'], $credentials['password'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false, PDO::ATTR_STRINGIFY_FETCHES => false, PDO::ATTR_PERSISTENT => false, PDO::MYSQL_ATTR_MULTI_STATEMENTS => false]); }
        catch (Throwable) { self::deny(); }
    }
    private function query(string $sql, array $bindings = []): array
    {
        try {
            self::inspectionGate();
            if (!$this->pdo || $this->pdo->inTransaction() || $this->pdo->getAttribute(PDO::ATTR_AUTOCOMMIT) != 1
                || $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'mysql' || $this->pdo->getAttribute(PDO::ATTR_ERRMODE) !== PDO::ERRMODE_EXCEPTION
                || !in_array($this->pdo->getAttribute(PDO::ATTR_EMULATE_PREPARES), [false, 0], true)
                || !in_array($this->pdo->getAttribute(PDO::ATTR_STRINGIFY_FETCHES), [false, 0], true)
                || !in_array($this->pdo->getAttribute(PDO::ATTR_PERSISTENT), [false, 0], true)
                || !preg_match('/^127\.0\.0\.1 via TCP\/IP$/D', (string) $this->pdo->getAttribute(PDO::ATTR_CONNECTION_STATUS))) { self::deny(); }
            $statement = $this->pdo->prepare($sql); $statement->execute($bindings); return $statement->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable) { self::deny(); }
    }
    public function identity(): array
    {
        $rows = $this->query('SELECT @@hostname AS hostname, @@port AS port, VERSION() AS version, DATABASE() AS db, CURRENT_USER() AS account, CURRENT_ROLE() AS active_role, @@character_set_database AS charset, @@collation_database AS collation, @@server_id AS server_id, @@datadir AS datadir, CONNECTION_ID() AS connection_id, @@SESSION.sql_mode AS sql_mode, @@GLOBAL.sql_mode AS global_sql_mode, @@SESSION.sql_quote_show_create AS quote_show_create, @@SESSION.autocommit AS autocommit');
        if (count($rows) !== 1) { self::deny(); } return $rows[0];
    }
    public function grants(): array { return array_map(static fn (array $row): string => array_values($row)[0], $this->query('SHOW GRANTS')); }
    public function read(string $name, ?string $table = null, ?int $connectionId = null): array
    {
        [$sql, $bindings] = self::queryPlan($name, $table, $connectionId);
        return $this->query($sql, $bindings);
    }
    public static function queryPlan(string $name, ?string $table = null, ?int $connectionId = null): array
    {
        $allowed = [...Stage15ProtectedMigrationGuard::ORIGINAL_TABLES, ...array_column(Stage15ProtectedMigrationGuard::MIGRATIONS, 'table'), 'migrations'];
        $tableRead = in_array($name, ['columns', 'indexes', 'create', 'count', 'rows'], true);
        if (($tableRead && !in_array($table, $allowed, true)) || (!$tableRead && $table !== null) || ($name !== 'peer' && $connectionId !== null)) { self::deny(); }
        $sql = match ($name) {
            'inventory' => "SELECT TABLE_NAME, TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA = 'samassmarketdb' ORDER BY TABLE_NAME",
            'triggers' => "SELECT TRIGGER_NAME FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = 'samassmarketdb' ORDER BY TRIGGER_NAME",
            'routines' => "SELECT ROUTINE_NAME FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA = 'samassmarketdb' ORDER BY ROUTINE_NAME",
            'events' => "SELECT EVENT_NAME FROM information_schema.EVENTS WHERE EVENT_SCHEMA = 'samassmarketdb' ORDER BY EVENT_NAME",
            'checks' => "SELECT TABLE_NAME, CONSTRAINT_NAME FROM information_schema.CHECK_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = 'samassmarketdb' ORDER BY TABLE_NAME, CONSTRAINT_NAME",
            'foreign_keys' => "SELECT TABLE_NAME, CONSTRAINT_NAME FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = 'samassmarketdb' ORDER BY TABLE_NAME, CONSTRAINT_NAME",
            'columns' => "SELECT COLUMN_NAME, ORDINAL_POSITION, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, EXTRA, CHARACTER_SET_NAME, COLLATION_NAME, GENERATION_EXPRESSION FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = 'samassmarketdb' AND TABLE_NAME = ? ORDER BY ORDINAL_POSITION",
            'indexes' => "SELECT INDEX_NAME, NON_UNIQUE, SEQ_IN_INDEX, COLUMN_NAME, SUB_PART, COLLATION, INDEX_TYPE FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = 'samassmarketdb' AND TABLE_NAME = ? ORDER BY INDEX_NAME, SEQ_IN_INDEX",
            'ledger' => 'SELECT `id`, `migration`, `batch` FROM `migrations` ORDER BY `id`',
            'peer' => is_int($connectionId) && $connectionId > 0 ? 'SELECT USER, HOST, DB FROM information_schema.PROCESSLIST WHERE ID = ?' : self::deny(),
            'create' => 'SHOW CREATE TABLE `'.$table.'`',
            'count' => 'SELECT COUNT(*) AS aggregate FROM `'.$table.'`',
            'rows' => in_array($table, Stage15ProtectedMigrationGuard::ORIGINAL_TABLES, true) ? 'SELECT * FROM `'.$table.'` ORDER BY `id`' : self::deny(),
            default => self::deny(),
        };
        return [$sql, match ($name) { 'columns', 'indexes' => [$table], 'peer' => [$connectionId], default => [] }];
    }
    public function close(): void { $this->pdo = null; }
    private static function inspectionGate(): void
    {
        Stage15ProtectedNativeAdapter::nativeGate();
        if (!defined('STAGE15C_INSPECTION_ENABLED') || STAGE15C_INSPECTION_ENABLED !== true) { self::deny(); }
    }
    private static function deny(): never { throw new RuntimeException('Stage 15C blocked: fixed independent read unavailable.'); }
}

/** Standard JSON-line framing over private anonymous process pipes, never sockets. */
final class Stage15InspectionFrames
{
    public const MAX_BYTES = 262144;
    public static function write(mixed $stream, #[\SensitiveParameter] array $frame): void
    {
        try {
        $bytes = json_encode($frame, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES)."\n";
        if (!is_resource($stream) || strlen($bytes) > self::MAX_BYTES) { self::deny(); }
        $offset = 0;
        while ($offset < strlen($bytes)) { $n = @fwrite($stream, substr($bytes, $offset)); if (!is_int($n) || $n < 1) { self::deny(); } $offset += $n; }
        if (!@fflush($stream)) { self::deny(); }
        } catch (Throwable) { self::deny(); }
    }
    public static function read(mixed $stream): array
    {
        try {
        if (!is_resource($stream)) { self::deny(); }
        @stream_set_timeout($stream, Stage15IndependentInspectionChannel::MAX_SECONDS);
        $bytes = @fgets($stream, self::MAX_BYTES + 1);
        if (!is_string($bytes) || strlen($bytes) > self::MAX_BYTES || !str_ends_with($bytes, "\n") || (stream_get_meta_data($stream)['timed_out'] ?? false)) { self::deny(); }
        $value = json_decode($bytes, true, 32, JSON_THROW_ON_ERROR);
        if (!is_array($value)) { self::deny(); } return $value;
        } catch (Throwable) { self::deny(); }
    }
    private static function deny(): never { throw new RuntimeException('Stage 15C blocked: private inspection channel failed.'); }
}

final class Stage15AnonymousInspectionTransport implements Stage15InspectionTransport
{
    public function __construct(private mixed $input, private mixed $output) { Stage15ProtectedNativeAdapter::nativeGate(); }
    public function exchange(array $request): array { Stage15InspectionFrames::write($this->output, $request); return Stage15InspectionFrames::read($this->input); }
    public function close(): void { $this->input = $this->output = null; }
}

/** One fixed child, four exchanges; OS anonymous handles are the trust boundary. */
final class Stage15IndependentSupervisorProcess
{
    private ?Closure $launch;
    public function __construct(private readonly Stage15IndependentInspectionSupervisor $supervisor, private readonly Stage15ProtectedMigrationGuard $guard, ?callable $launch = null)
    {
        if ($launch !== null && (!defined('STAGE15_SOURCE_ONLY') || STAGE15_SOURCE_ONLY !== true)) { self::deny(); }
        $this->launch = $launch === null ? null : Closure::fromCallable($launch);
    }
    /** Returns only a child environment, never inspector credentials or inherited DB settings. */
    public static function childEnvironment(#[\SensitiveParameter] array $inputs): array
    {
        if (array_keys($inputs) !== ['approval', 'migrator', 'evidence_directory'] || !is_array($inputs['approval']) || !is_array($inputs['migrator'])
            || array_keys($inputs['migrator']) !== ['username', 'password'] || $inputs['migrator']['username'] !== 'samass_stage15_migrator'
            || !is_string($inputs['migrator']['password']) || $inputs['migrator']['password'] === '' || !is_string($inputs['evidence_directory'])) { self::deny(); }
        $environment = [];
        foreach (['SystemRoot', 'WINDIR', 'SystemDrive', 'TEMP', 'TMP'] as $key) { $value = getenv($key); if (is_string($value)) { $environment[$key] = $value; } }
        return [...$environment, 'STAGE15C_MODE' => 'approved-protected', 'STAGE15C_APPROVAL_JSON' => json_encode($inputs['approval'], JSON_THROW_ON_ERROR),
            'STAGE15C_MIGRATOR_USERNAME' => 'samass_stage15_migrator', 'STAGE15C_MIGRATOR_PASSWORD' => $inputs['migrator']['password'], 'STAGE15C_EVIDENCE_DIRECTORY' => $inputs['evidence_directory']];
    }
    public function run(#[\SensitiveParameter] array $environment): array
    {
        $session = null; $ok = false;
        try {
            $allowed = ['SystemRoot', 'WINDIR', 'SystemDrive', 'TEMP', 'TMP', 'STAGE15C_MODE', 'STAGE15C_APPROVAL_JSON', 'STAGE15C_MIGRATOR_USERNAME', 'STAGE15C_MIGRATOR_PASSWORD', 'STAGE15C_EVIDENCE_DIRECTORY'];
            foreach ($environment as $key => $value) { if (!in_array($key, $allowed, true) || !is_string($value)) { self::deny(); } }
            if (($environment['STAGE15C_MODE'] ?? null) !== 'approved-protected' || ($environment['STAGE15C_MIGRATOR_USERNAME'] ?? null) !== 'samass_stage15_migrator' || ($environment['STAGE15C_MIGRATOR_PASSWORD'] ?? '') === '') { self::deny(); }
            $session = $this->launch !== null ? ($this->launch)($environment) : self::launch($environment);
            if (!is_array($session) || array_keys($session) !== ['input', 'output', 'finish', 'abort'] || !is_resource($session['input']) || !is_resource($session['output']) || !is_callable($session['finish']) || !is_callable($session['abort'])) { self::deny(); }
            foreach (Stage15IndependentInspectionChannel::PHASES as $phase) {
                $request = Stage15InspectionFrames::read($session['output']);
                if (($request['phase'] ?? null) !== $phase) { self::deny(); }
                Stage15InspectionFrames::write($session['input'], $this->supervisor->respond($request));
            }
            $terminal = Stage15InspectionFrames::read($session['output']);
            if (array_keys($terminal) !== ['status', 'result'] || $terminal['status'] !== 'COMPLETE' || !is_array($terminal['result'])
                || $terminal['result'] !== ['status' => 'PASS', 'phase' => 'verified', 'migration' => $this->guard->step()['filename'], 'batch' => $this->guard->step()['batch'], 'checkpoint' => Stage15ProtectedMigrationGuard::CHECKPOINT]) { self::deny(); }
            fclose($session['input']); fclose($session['output']);
            if (($session['finish'])() !== 0) { self::deny(); }
            $ok = true; return $terminal['result'];
        } catch (Throwable) { self::deny(); }
        finally {
            if (!$ok && is_array($session)) {
                foreach (['input', 'output'] as $key) { if (is_resource($session[$key] ?? null)) { fclose($session[$key]); } }
                if (is_callable($session['abort'] ?? null)) { try { ($session['abort'])(); } catch (Throwable) {} }
            }
            try { $this->supervisor->close(); } catch (Throwable) { self::deny(); }
        }
    }
    private static function launch(#[\SensitiveParameter] array $environment): array
    {
        Stage15ProtectedNativeAdapter::nativeGate();
        if (PHP_OS_FAMILY !== 'Windows' || str_replace('\\', '/', (string) realpath('C:/php84/php.exe')) !== 'C:/php84/php.exe') { self::deny(); }
        $code = "define('STAGE15C_NATIVE_ENABLED', true); define('STAGE15_SOURCE_ONLY', false); require 'tools/stage15c-migrate.php'; exit(stage15cSupervisedChildMain());";
        // Stderr is discarded to the Windows null device: no pipe deadlock or secret log.
        $process = @proc_open(['C:/php84/php.exe', '-d', 'zend.exception_ignore_args=1', '-d', 'display_errors=0', '-d', 'log_errors=0', '-r', $code],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['file', 'NUL', 'a']], $pipes, Stage15ProtectedMigrationGuard::ROOT, $environment, ['bypass_shell' => true, 'create_no_window' => true]);
        if (!is_resource($process)) { self::deny(); }
        return ['input' => $pipes[0], 'output' => $pipes[1], 'finish' => static fn (): int => proc_close($process),
            'abort' => static function () use ($process): void { if (is_resource($process)) { @proc_terminate($process); @proc_close($process); } }];
    }
    private static function deny(): never { throw new RuntimeException('Stage 15C blocked: supervised process stopped; retain all partial state.'); }
}
