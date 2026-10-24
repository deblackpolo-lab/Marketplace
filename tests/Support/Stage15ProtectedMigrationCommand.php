<?php

declare(strict_types=1);

namespace Tests\Support;

use Closure;
use Illuminate\Container\Container;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Database\Migrations\DatabaseMigrationRepository;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Database\MySqlConnection;
use Illuminate\Database\QueryException;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Facade;
use PDO;
use RuntimeException;
use Throwable;

require_once __DIR__.'/Stage15IndependentInspection.php';

/** A future connector must provide one actual PDO, never an administrator fallback. */
interface Stage15ProtectedExecutionAdapter
{
    public function identity(): array;
    public function grants(): array;
    public function token(): object;
    public function initializeStrict(): void;
    public function close(): void;
}

interface Stage15ProtectedObservableAdapter extends Stage15ProtectedExecutionAdapter
{
    public function observe(int $tablesCompleted, int $ledgerCompleted): array;
}

/** Future native storage must independently enforce private ACLs and no reparse points. */
interface Stage15ProtectedEvidenceStore
{
    public function writeExclusive(string $name, array $receipt): void;
}

/** Future native adapter; neither import nor the current CLI can enable it. */
final class Stage15ProtectedNativeAdapter implements Stage15ProtectedObservableAdapter
{
    private ?PDO $pdo = null;
    private bool $strictInitialized = false;
    private ?Stage15ProtectedConnection $connection = null;
    private bool $closed = false;
    private ?int $connectionId = null;
    public function __construct(private readonly Stage15ProtectedMigrationGuard $guard, #[\SensitiveParameter] array $environment)
    {
        self::nativeGate();
        if ($guard->mode() !== 'approved-protected' || ($environment['STAGE15C_MODE'] ?? null) !== 'approved-protected'
            || ($environment['STAGE15C_MIGRATOR_USERNAME'] ?? null) !== 'samass_stage15_migrator'
            || !is_string($environment['STAGE15C_MIGRATOR_PASSWORD'] ?? null) || $environment['STAGE15C_MIGRATOR_PASSWORD'] === '') { self::deny(); }
        try {
            $this->pdo = new PDO('mysql:host=127.0.0.1;port=3306;dbname=samassmarketdb;charset=utf8mb4', 'samass_stage15_migrator', $environment['STAGE15C_MIGRATOR_PASSWORD'],
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false, PDO::ATTR_STRINGIFY_FETCHES => false,
                    PDO::ATTR_PERSISTENT => false, PDO::MYSQL_ATTR_MULTI_STATEMENTS => false]);
            $guard->assertIdentity($this->identity(), $this->grants(), false);
        } catch (Throwable) { $this->pdo = null; self::deny(); }
    }
    public static function nativeGate(): void
    {
        if (!defined('STAGE15C_NATIVE_ENABLED') || STAGE15C_NATIVE_ENABLED !== true || !defined('STAGE15_SOURCE_ONLY') || STAGE15_SOURCE_ONLY !== false) { self::deny(); }
    }
    private function actual(): PDO
    {
        try {
            self::nativeGate();
            if ($this->closed || !$this->pdo || $this->pdo->inTransaction() || $this->pdo->getAttribute(PDO::ATTR_ERRMODE) !== PDO::ERRMODE_EXCEPTION
                || !in_array($this->pdo->getAttribute(PDO::ATTR_EMULATE_PREPARES), [false, 0], true) || $this->pdo->getAttribute(PDO::ATTR_AUTOCOMMIT) != 1
                || !in_array($this->pdo->getAttribute(PDO::ATTR_PERSISTENT), [false, 0], true)
                || !preg_match('/^127\.0\.0\.1 via TCP\/IP$/D', (string) $this->pdo->getAttribute(PDO::ATTR_CONNECTION_STATUS))) { self::deny(); }
            return $this->pdo;
        } catch (Throwable) { self::deny(); }
    }
    public function identity(): array
    {
        try {
            $rows = $this->actual()->query('SELECT @@hostname AS hostname, @@port AS port, VERSION() AS version, DATABASE() AS db, @@character_set_database AS charset, @@collation_database AS collation, CURRENT_USER() AS account, CURRENT_ROLE() AS active_role, @@SESSION.sql_mode AS sql_mode, @@character_set_client AS client_charset, @@character_set_connection AS connection_charset, @@character_set_results AS results_charset, CONNECTION_ID() AS connection_id, @@server_id AS server_id, @@datadir AS datadir')->fetchAll(PDO::FETCH_ASSOC);
            if (count($rows) !== 1) { self::deny(); }
            if (!is_int($rows[0]['connection_id'] ?? null) || $rows[0]['connection_id'] < 1 || ($this->connectionId !== null && $this->connectionId !== $rows[0]['connection_id'])
                || ($rows[0]['server_id'] ?? null) !== 1 || ($rows[0]['datadir'] ?? null) !== 'C:\\xampp\\mysql\\data\\') { self::deny(); }
            $this->connectionId ??= $rows[0]['connection_id'];
            foreach (['client_charset', 'connection_charset', 'results_charset'] as $key) { if (($rows[0][$key] ?? null) !== 'utf8mb4') { self::deny(); } unset($rows[0][$key]); }
            return ['host' => '127.0.0.1', ...$rows[0]];
        } catch (Throwable) { self::deny(); }
    }
    public function grants(): array
    {
        try { return array_map(static fn (array $row): string => array_values($row)[0], $this->actual()->query('SHOW GRANTS')->fetchAll(PDO::FETCH_ASSOC)); }
        catch (Throwable) { self::deny(); }
    }
    public function token(): object { return $this->actual(); }
    /** All state visible to the exact scoped account, using its execution PDO. */
    public function observe(int $tablesCompleted, int $ledgerCompleted): array
    {
        try {
            $pdo = $this->actual(); $identity = $this->identity(); $this->guard->assertIdentity($identity, $this->grants());
            $read = static function (string $sql, array $bindings = []) use ($pdo): array {
                $statement = $pdo->prepare($sql); $statement->execute($bindings); return $statement->fetchAll(PDO::FETCH_ASSOC);
            };
            $id = $read('SELECT CONNECTION_ID() AS id');
            if (count($id) !== 1 || !is_int($id[0]['id'] ?? null) || $id[0]['id'] < 1) { self::deny(); }
            $ledger = $read('SELECT `id`, `migration`, `batch` FROM `migrations` ORDER BY `id`'); $this->guard->assertLedger($ledger, $ledgerCompleted);
            $tables = array_slice(array_column(Stage15ProtectedMigrationGuard::MIGRATIONS, 'table'), 0, $tablesCompleted);
            $visible = array_column($read("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = 'samassmarketdb' ORDER BY TABLE_NAME"), 'TABLE_NAME');
            $expectedVisible = [...$tables, 'migrations']; sort($expectedVisible);
            if ($visible !== $expectedVisible) { self::deny(); }
            $metadata = [];
            foreach ([...$tables, 'migrations'] as $table) {
                $this->guard->assertIdentity($this->identity(), $this->grants());
                $ddl = Stage15InspectionSchema::createText($table, $read('SHOW CREATE TABLE `'.$table.'`'));
                $value = Stage15InspectionSchema::metadata($table, $ddl, $ledgerCompleted);
                $columns = $read("SELECT COLUMN_NAME, ORDINAL_POSITION, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, EXTRA, CHARACTER_SET_NAME, COLLATION_NAME, GENERATION_EXPRESSION FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = 'samassmarketdb' AND TABLE_NAME = ? ORDER BY ORDINAL_POSITION", [$table]);
                $indexes = $read("SELECT INDEX_NAME, NON_UNIQUE, SEQ_IN_INDEX, COLUMN_NAME, SUB_PART, COLLATION, INDEX_TYPE FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = 'samassmarketdb' AND TABLE_NAME = ? ORDER BY INDEX_NAME, SEQ_IN_INDEX", [$table]);
                Stage15InspectionSchema::physical($table, $columns, $indexes);
                if ($table === 'migrations') { $ledgerMetadata = $value; } else { $metadata[$table] = $value; }
            }
            if ($this->actual() !== $pdo || $this->identity() !== $identity || $read('SELECT CONNECTION_ID() AS id') !== $id) { self::deny(); }
            return ['connection_id' => $id[0]['id'], 'identity' => $identity, 'ledger' => $ledger, 'ledger_metadata' => $ledgerMetadata, 'metadata' => $metadata, 'visible_inventory' => $visible];
        } catch (Throwable) { self::deny(); }
    }
    public function initializeStrict(): void
    {
        if ($this->strictInitialized) { self::deny(); }
        try {
            $this->guard->assertIdentity($this->identity(), $this->grants(), false); $this->strictInitialized = true;
            $this->actual()->exec(Stage15ProtectedMigrationGuard::SESSION_STATEMENT);
            $this->guard->assertIdentity($this->identity(), $this->grants());
        } catch (Throwable) { self::deny(); }
    }
    public function connection(callable $beforeStatement): Stage15ProtectedConnection
    {
        if (!$this->strictInitialized || $this->closed || $this->connection !== null) { self::deny(); }
        return $this->connection = new Stage15ProtectedConnection($this->actual(), $this->guard, function (): void { $this->guard->assertIdentity($this->identity(), $this->grants()); }, $beforeStatement);
    }
    public function close(): void { $this->closed = true; $this->connection?->release(); $this->connection = null; $this->pdo = null; }
    private static function deny(): never { throw new RuntimeException('Stage 15C blocked: scoped native connection unavailable or invalid.'); }
}

/** Exact Stage15C private directory only; no mkdir, chmod, ACL repair or cleanup. */
final class Stage15ProtectedNativeEvidenceStore implements Stage15ProtectedEvidenceStore
{
    public const ROOT = 'C:/Users/Nana Kwadwo/.codex/backups/samassmarket/';
    private string $directory;
    public function __construct(string $directory)
    {
        Stage15ProtectedNativeAdapter::nativeGate();
        $this->directory = str_replace('\\', '/', $directory);
        if (PHP_OS_FAMILY !== 'Windows' || !preg_match('~^'.preg_quote(self::ROOT, '~').'stage15c-[0-9]{8}T[0-9]{6}Z-[a-f0-9]{8}-step-0000(?:0[7-9]|1[0-5])$~D', $this->directory)
            || !is_dir($directory) || str_replace('\\', '/', (string) realpath($directory)) !== $this->directory || is_link($directory)) { self::deny(); }
        $this->verifyAcl($this->directory);
        if (array_values(array_diff(scandir($directory), ['.', '..'])) !== []) { self::deny(); }
    }
    public function writeExclusive(string $name, array $receipt): void
    {
        Stage15ProtectedNativeAdapter::nativeGate();
        if (!in_array($name, ['intent.json', 'ddl-verified.json', 'complete.json', 'failure.json'], true) && !preg_match('/^statement-[0-5]-intent\.json$/D', $name)) { self::deny(); }
        $contents = json_encode($receipt, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        if (strlen($contents) > 16384) { self::deny(); }
        $this->verifyAcl($this->directory); $path = $this->directory.'/'.$name;
        if (is_link($path)) { self::deny(); }
        $handle = @fopen($path, 'xb'); if ($handle === false) { self::deny(); }
        try {
            $this->verifyAcl($path); $offset = 0;
            while ($offset < strlen($contents)) { $written = @fwrite($handle, substr($contents, $offset)); if ($written === false || $written === 0) { self::deny(); } $offset += $written; }
            if (!@fflush($handle) || !@fsync($handle)) { self::deny(); }
            $this->verifyAcl($path);
        } finally { fclose($handle); }
    }
    private function verifyAcl(string $path): void
    {
        Stage15ProtectedNativeAdapter::nativeGate();
        // Same audited owner/admin/SYSTEM-only policy as B; separate fixed paths/names.
        $script = <<<'POWERSHELL'
$ErrorActionPreference = 'Stop'
try {
    $path = $env:STAGE15C_ACL_AUDIT_PATH
    $target = if ([IO.Directory]::Exists($path)) { [IO.DirectoryInfo]::new($path) } else { [IO.FileInfo]::new($path) }
    $cursor = $target
    while ($null -ne $cursor) {
        if (($cursor.Attributes -band [IO.FileAttributes]::ReparsePoint) -ne 0) { exit 20 }
        $cursor = if ($cursor -is [IO.FileInfo]) { $cursor.Directory } else { $cursor.Parent }
    }
    $acl = $target.GetAccessControl()
    $sid = [Security.Principal.WindowsIdentity]::GetCurrent().User.Value
    if ($acl.GetOwner([Security.Principal.SecurityIdentifier]).Value -ne $sid) { exit 21 }
    $seen = $false
    foreach ($rule in $acl.GetAccessRules($true, $true, [Security.Principal.SecurityIdentifier])) {
        if ($rule.AccessControlType -eq [Security.AccessControl.AccessControlType]::Allow) {
            if ($rule.IdentityReference.Value -notin @($sid, 'S-1-5-18', 'S-1-5-32-544')) { exit 22 }
            if ($rule.IdentityReference.Value -eq $sid) { $seen = $true }
        }
    }
    if (-not $seen) { exit 23 }
    exit 0
} catch { exit 24 }
POWERSHELL;
        $encoded = base64_encode(iconv('UTF-8', 'UTF-16LE', $script)); $pipes = [];
        $environment = ['STAGE15C_ACL_AUDIT_PATH' => $path];
        foreach (['SystemRoot', 'WINDIR', 'SystemDrive', 'TEMP', 'TMP'] as $key) { $value = getenv($key); if (is_string($value)) { $environment[$key] = $value; } }
        $executable = 'C:/Windows/System32/WindowsPowerShell/v1.0/powershell.exe';
        if (str_replace('\\', '/', (string) realpath($executable)) !== $executable || is_link($executable)) { self::deny(); }
        $process = @proc_open([$executable, '-NoProfile', '-NonInteractive', '-EncodedCommand', $encoded], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $environment, ['bypass_shell' => true, 'create_no_window' => true]);
        if (!is_resource($process)) { self::deny(); }
        foreach ($pipes as $pipe) { fclose($pipe); }
        if (proc_close($process) !== 0) { self::deny(); }
    }
    private static function deny(): never { throw new RuntimeException('Stage 15C blocked: private exclusive evidence unavailable.'); }
}

/** Pure orchestration; callbacks in tests mutate arrays, never a database. */
final class Stage15ProtectedMigrationCommand
{
    private Closure $connector;
    private Closure $inspector;
    private Closure $executor;
    private bool $used = false;
    private ?Stage15IndependentInspectionChannel $liveInspector;

    public function __construct(
        private readonly Stage15ProtectedMigrationGuard $guard,
        callable $connector,
        callable $inspector,
        callable $executor,
        private readonly Stage15ProtectedEvidenceStore $evidence,
    ) {
        $this->connector = Closure::fromCallable($connector);
        $this->inspector = Closure::fromCallable($inspector);
        $this->executor = Closure::fromCallable($executor);
        $this->liveInspector = $inspector instanceof Stage15IndependentInspectionChannel ? $inspector : null;
        if ($guard->mode() === 'approved-protected' && $this->liveInspector === null) { throw new RuntimeException('Stage 15C blocked: live supervisor channel required.'); }
    }

    public function run(string $action, string $path): array
    {
        if ($action !== 'up' || $this->used) { throw new RuntimeException('Stage 15C blocked: one up invocation only.'); }
        $this->guard->assertPath($path);
        $this->used = true;
        $step = $this->guard->step(); $adapter = null; $phase = 'preflight'; $issued = 0;
        try {
            // This is a LIVE external observer boundary, not a file/JSON attestation loader.
            // Its future implementation needs separate review and operation authority.
            $initial = ($this->inspector)('preflight', $step);
            if (!is_array($initial)) { throw new RuntimeException('Invalid inspection.'); }
            $baseline = $this->guard->assertInspection($initial, $step['index'], $step['index']);
            $this->evidence->writeExclusive('intent.json', ['phase' => $phase, 'migration' => $step['filename'], 'batch' => $step['batch'], 'checkpoint' => Stage15ProtectedMigrationGuard::CHECKPOINT]);
            $phase = 'connect'; $adapter = ($this->connector)();
            if (!$adapter instanceof Stage15ProtectedExecutionAdapter) { throw new RuntimeException('Invalid connector.'); }
            $token = $adapter->token();
            $verify = function (bool $strict = true) use ($adapter, $token): void {
                if ($adapter->token() !== $token) { throw new RuntimeException('Execution PDO changed.'); }
                $this->guard->assertIdentity($adapter->identity(), $adapter->grants(), $strict);
                if ($adapter->token() !== $token) { throw new RuntimeException('Execution PDO changed during inspection.'); }
            };
            $verify(false); $phase = 'strict'; $adapter->initializeStrict(); $verify();
            if ($this->liveInspector !== null) {
                if (!$adapter instanceof Stage15ProtectedObservableAdapter) { throw new RuntimeException('Live scoped observation required.'); }
                $this->liveInspector->bindExecution(function (int $tables, int $ledger) use ($adapter, $verify): array {
                    $verify(); $state = $adapter->observe($tables, $ledger); $verify(); return $state;
                });
                $phase = 'ready'; $ready = ($this->inspector)('ready', $step); $verify();
                $this->guard->assertInspection($ready, $step['index'], $step['index'], $baseline);
            }
            $statements = $this->guard->expectedStatements(); $ledgerReady = false;
            $beforeStatement = function (string $sql, array $bindings, object $actualToken) use ($verify, $token, &$issued, &$phase, &$ledgerReady, $statements, $step): void {
                $verify();
                $this->liveInspector?->assertFresh();
                if ($actualToken !== $token || ($issued === count($statements) - 1 && !$ledgerReady)) { throw new RuntimeException('Invalid write boundary.'); }
                $this->guard->assertStatement($sql, $bindings, $issued);
                $phase = $issued === count($statements) - 1 ? 'ledger-issued' : 'ddl-issued';
                // Issued is deliberately distinct from completed: failed DDL can partially persist.
                $this->evidence->writeExclusive('statement-'.$issued.'-intent.json', ['phase' => $phase, 'sequence' => $issued, 'migration' => $step['filename']]);
                $verify(); $this->liveInspector?->assertFresh(); ++$issued;
            };
            $beforeLedger = function () use ($adapter, $verify, $step, $baseline, $statements, &$issued, &$phase, &$ledgerReady): void {
                if ($ledgerReady || $issued !== count($statements) - 1) { throw new RuntimeException('Incomplete ordered DDL.'); }
                $phase = 'ddl-inspection'; $verify();
                $inspection = ($this->inspector)('ddl-complete', $step);
                $verify(); // An observer may mutate application/PDO state; never trust it afterward.
                if (!is_array($inspection)) { throw new RuntimeException('Invalid inspection.'); }
                $this->guard->assertInspection($inspection, $step['index'] + 1, $step['index'], $baseline);
                $this->evidence->writeExclusive('ddl-verified.json', ['phase' => 'ddl-verified', 'migration' => $step['filename'], 'ledger_appended' => false]);
                $verify(); $ledgerReady = true;
            };
            $phase = 'execute'; ($this->executor)($path, $adapter, $beforeStatement, $beforeLedger);
            $verify();
            if (!$ledgerReady || $issued !== count($statements)) { throw new RuntimeException('Incomplete ordered execution.'); }
            $phase = 'final-inspection'; $inspection = ($this->inspector)('complete', $step); $verify();
            if (!is_array($inspection)) { throw new RuntimeException('Invalid inspection.'); }
            $this->guard->assertInspection($inspection, $step['index'] + 1, $step['index'] + 1, $baseline);
            $result = ['status' => 'PASS', 'phase' => 'verified', 'migration' => $step['filename'], 'batch' => $step['batch'], 'checkpoint' => Stage15ProtectedMigrationGuard::CHECKPOINT];
            $verify(); $this->liveInspector?->assertFresh(); unset($verify, $beforeStatement, $beforeLedger, $token);
            $adapter->close(); $adapter = null;
            $this->liveInspector?->assertFresh();
            $this->liveInspector?->close();
            // Final receipt follows verification and adapter revocation. Actual TCP
            // teardown follows release of all scoped PDO references; no reconnect.
            // A failure receipt/exception always stops acceptance; never consume intent as success.
            $this->evidence->writeExclusive('complete.json', $result);
            return $result;
        } catch (Throwable) {
            $stored = true;
            try { $this->evidence->writeExclusive('failure.json', ['status' => 'STOP', 'phase' => $phase, 'issued_statements' => $issued, 'migration' => $step['filename'], 'retain_partial_state' => true]); }
            catch (Throwable) { $stored = false; }
            if ($adapter instanceof Stage15ProtectedExecutionAdapter) { try { $adapter->close(); } catch (Throwable) {} }
            try { $this->liveInspector?->close(); } catch (Throwable) {}
            throw new RuntimeException($stored ? 'Stage 15C blocked: stopped; retain partial state and private evidence for owner review.' : 'Stage 15C blocked: evidence failure; retain all partial state for owner review.');
        }
    }
}

/** One immutable framework connection, with a fence at the actual query callback. */
final class Stage15ProtectedConnection extends MySqlConnection
{
    private ?PDO $pinned;
    private Closure $verifySession;
    private Closure $beforeStatement;
    private Stage15ProtectedMigrationGuard $policy;
    private bool $inQuery = false;

    public function __construct(PDO $pdo, Stage15ProtectedMigrationGuard $guard, callable $verifySession, callable $beforeStatement)
    {
        $this->pinned = $pdo; $this->policy = $guard;
        $this->verifySession = Closure::fromCallable($verifySession); $this->beforeStatement = Closure::fromCallable($beforeStatement);
        parent::__construct($pdo, Stage15ProtectedMigrationGuard::DATABASE, '', ['name' => Stage15ProtectedMigrationGuard::CONNECTION, 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci']);
        $this->readPdo = $pdo;
        $this->useDefaultSchemaGrammar();
    }

    public function assertPinned(): void
    {
        if (!$this->pinned || $this->pdo !== $this->pinned || $this->readPdo !== $this->pinned || $this->directPdo !== null
            || $this->readPdoConfig !== [] || $this->directPdoConfig !== [] || $this->getDatabaseName() !== Stage15ProtectedMigrationGuard::DATABASE
            || $this->getName() !== Stage15ProtectedMigrationGuard::CONNECTION || $this->readWriteType !== null || $this->tablePrefix !== ''
            || $this->pretending || $this->loggingQueries || $this->events !== null || $this->transactions !== 0 || $this->reconnector !== null
            || $this->beforeExecutingCallbacks !== [] || $this->beforeStartingTransaction !== [] || $this->queryDurationHandlers !== [] || $this->transactionsManager !== null) { self::blocked(); }
    }
    protected function run($query, $bindings, Closure $callback)
    {
        $this->assertPinned();
        if ($this->inQuery) { self::blocked(); }
        $this->inQuery = true;
        try { return parent::run($query, $bindings, $callback); }
        catch (Throwable) { throw new RuntimeException('Stage 15C blocked: framework query failed; no retry permitted.'); }
        finally { $this->inQuery = false; }
    }
    protected function runQueryCallback($query, $bindings, Closure $callback)
    {
        $this->assertPinned(); ($this->verifySession)(); $this->assertPinned();
        if (is_string($query) && str_starts_with($query, 'select ')) { $this->policy->assertRead($query, $bindings); }
        else { ($this->beforeStatement)($query, $bindings, $this->pinned); }
        $this->assertPinned();
        try { return $callback($query, $bindings); }
        catch (Throwable) { throw new RuntimeException('Stage 15C blocked: SQL failed; retain state without retry.'); }
    }
    protected function tryAgainIfCausedByLostConnection(QueryException $e, $query, $bindings, Closure $callback) { self::blocked(); }
    public function getPdo() { $this->assertPinned(); return $this->pinned; }
    public function getReadPdo() { $this->assertPinned(); return $this->pinned; }
    public function getDirectPdo() { self::blocked(); }
    public function reconnect() { self::blocked(); }
    public function reconnectIfMissingConnection() { $this->assertPinned(); }
    public function disconnect() { self::blocked(); }
    public function setPdo($pdo) { self::blocked(); }
    public function setReadPdo($pdo) { self::blocked(); }
    public function setDirectPdo($pdo) { self::blocked(); }
    public function setReadPdoConfig(array $config) { self::blocked(); }
    public function setDirectPdoConfig(array $config) { self::blocked(); }
    public function setReconnector(callable $reconnector) { self::blocked(); }
    public function setReadWriteType($readWriteType) { self::blocked(); }
    public function setDatabaseName($database) { self::blocked(); }
    public function setTablePrefix($prefix) { self::blocked(); }
    public function pretend(Closure $callback) { self::blocked(); }
    public function enableQueryLog() { self::blocked(); }
    public function beforeExecuting(Closure $callback) { self::blocked(); }
    public function beforeStartingTransaction(Closure $callback) { self::blocked(); }
    public function whenQueryingForLongerThan($threshold, $handler) { self::blocked(); }
    public function listen(Closure $callback) { self::blocked(); }
    public function setEventDispatcher(\Illuminate\Contracts\Events\Dispatcher $events) { self::blocked(); }
    public function setTransactionManager($manager) { self::blocked(); }
    public function transaction(Closure $callback, $attempts = 1) { self::blocked(); }
    public function beginTransaction() { self::blocked(); }
    public function commit() { self::blocked(); }
    public function rollBack($toLevel = null) { self::blocked(); }
    public function isMaria() { $this->assertPinned(); return true; }
    public function getServerVersion(): string { $this->assertPinned(); return '10.4.32'; }
    public function release(): void
    {
        $this->pdo = $this->readPdo = $this->directPdo = $this->pinned = null;
        // Revoke retained callbacks as well: their capture may own the old PDO token.
        $this->verifySession = $this->beforeStatement = static function (): never { self::blocked(); };
    }
    private static function blocked(): never { throw new RuntimeException('Stage 15C blocked: immutable execution connection required.'); }
}

/** No DB manager, alternate names, replicas, cache, application or providers. */
final class Stage15ProtectedResolver implements ConnectionResolverInterface
{
    public function __construct(private readonly Stage15ProtectedConnection $connection) {}
    public function connection($name = null)
    {
        if ($name !== null && $name !== Stage15ProtectedMigrationGuard::CONNECTION) { throw new RuntimeException('Stage 15C blocked: alternate connection.'); }
        $this->connection->assertPinned(); return $this->connection;
    }
    public function getDefaultConnection() { return Stage15ProtectedMigrationGuard::CONNECTION; }
    public function setDefaultConnection($name) { if ($name !== Stage15ProtectedMigrationGuard::CONNECTION) { throw new RuntimeException('Stage 15C blocked: alternate default.'); } }
}

/** Existing ledger only; observer must verify physical DDL before the prepared append. */
final class Stage15ProtectedRepository extends DatabaseMigrationRepository
{
    public function __construct(Stage15ProtectedResolver $resolver, private readonly Stage15ProtectedMigrationGuard $policy, private readonly Closure $beforeLedger)
    { parent::__construct($resolver, 'migrations'); }
    public function log($file, $batch)
    {
        if ([$file, $batch] !== $this->policy->ledgerBindings()) { throw new RuntimeException('Stage 15C blocked: wrong ledger append.'); }
        ($this->beforeLedger)(); parent::log($file, $batch);
    }
    public function createRepository() { throw new RuntimeException('Stage 15C blocked: existing ledger only.'); }
    public function delete($migration) { throw new RuntimeException('Stage 15C blocked: no ledger deletion.'); }
    public function deleteRepository() { throw new RuntimeException('Stage 15C blocked: no ledger deletion.'); }
}

/** Installed Laravel integration; callable only with a reviewed future adapter. */
final class Stage15ProtectedFrameworkExecutor
{
    public function __construct(private readonly Stage15ProtectedMigrationGuard $guard) {}
    public function __invoke(string $path, Stage15ProtectedExecutionAdapter $adapter, callable $beforeStatement, callable $beforeLedger): void
    {
        if (!$adapter instanceof Stage15ProtectedNativeAdapter) { throw new RuntimeException('Stage 15C blocked: reviewed native execution adapter required.'); }
        self::run($path, $adapter->connection($beforeStatement), $this->guard, $beforeLedger);
    }
    public static function run(string $path, Stage15ProtectedConnection $connection, Stage15ProtectedMigrationGuard $guard, callable $beforeLedger): void
    {
        $guard->assertPath($path); $step = $guard->step();
        if (class_exists(\Illuminate\Foundation\Application::class, false) || Facade::getFacadeApplication() !== null) { throw new RuntimeException('Stage 15C blocked: isolated framework context required.'); }
        foreach (['connectionResolverCallback' => null, 'requiredPathCache' => [], 'withoutMigrations' => []] as $property => $expected) {
            if ((new \ReflectionProperty(Migrator::class, $property))->getValue() !== $expected) { throw new RuntimeException('Stage 15C blocked: framework static migration drift.'); }
        }
        if (realpath($path) === false || str_replace('\\', '/', realpath($path)) !== $path || hash_file('sha256', $path) !== Stage15ProtectedMigrationGuard::MIGRATIONS[$step['filename']]['sha256']) { throw new RuntimeException('Stage 15C blocked: execution source drift.'); }
        $resolver = new Stage15ProtectedResolver($connection);
        $repository = new Stage15ProtectedRepository($resolver, $guard, Closure::fromCallable($beforeLedger));
        $container = new Container; $container->instance('db', $resolver); $container->bind('db.schema', static fn () => $connection->getSchemaBuilder());
        $previous = Facade::getFacadeApplication(); Facade::clearResolvedInstances(); Facade::setFacadeApplication($container);
        try {
            $migrator = new Migrator($repository, $resolver, new Filesystem);
            $ran = $migrator->run([$path], ['pretend' => false, 'step' => false]);
            if ($ran !== [$path]) { throw new RuntimeException('Incomplete migration invocation.'); }
        } catch (Throwable) { throw new RuntimeException('Stage 15C blocked: one-file framework execution stopped; retain state.'); }
        finally { Facade::clearResolvedInstances(); Facade::setFacadeApplication($previous); $connection->release(); }
    }
}
