<?php

declare(strict_types=1);

namespace Tests\Support;

use PDO;
use RuntimeException;
use Throwable;

require_once __DIR__.'/Stage15DatabaseGuard.php';

interface Stage15DatabaseAdapter
{
    public function query(string $sql, #[\SensitiveParameter] array $bindings = []): array;
    public function execute(string $sql, #[\SensitiveParameter] array $bindings = []): int;
    public function close(): void;
}

interface Stage15EvidenceStore
{
    public function assertPrivateDirectory(string $directory, bool $fresh): void;
    public function exists(string $name): bool;
    public function read(string $name): string;
    public function writeExclusive(string $name, #[\SensitiveParameter] string $contents): void;
}

/**
 * Bounded preparation tool. Importing this file does nothing beyond declarations.
 * A JSON envelope is an execution input, never a substitute for human approval.
 * The connector/store injection points are trusted test adapters, not caller SQL.
 */
final class Stage15RehearsalCommand
{
    public const SOURCE = 'samassmarketdb';
    public const TARGETS = ['samass_stage15_rehearsal', 'samass_stage15_restore'];
    public const TABLES = ['categorie', 'client', 'information', 'migrations', 'produit', 'seller', 'similaire'];
    public const EVIDENCE_ROOT = 'C:/Users/Nana Kwadwo/.codex/backups/samassmarket/';
    public const MAX_EVIDENCE_BYTES = 209715200;
    public const OPERATIONS = [
        'backup' => ['connect_backup', 'read_only_snapshot', 'write_private_evidence'],
        'create' => ['connect_writer', 'create_databases', 'write_private_evidence'],
        'restore' => ['connect_writer', 'set_session_sql_mode', 'restore', 'write_private_evidence'],
        'cleanup' => ['connect_backup', 'connect_writer', 'set_session_sql_mode', 'cleanup', 'write_private_evidence'],
    ];

    public function __construct(
        #[\SensitiveParameter] private readonly array $approval,
        #[\SensitiveParameter] private readonly array $environment,
        private readonly mixed $connector,
        private readonly Stage15EvidenceStore $store,
    ) {
        self::validateApproval($approval, $environment);
        if (!is_callable($connector)) {
            self::deny('trusted connector required');
        }
    }

    public static function validateApproval(#[\SensitiveParameter] array $approval, #[\SensitiveParameter] array $environment): void
    {
        self::keys($approval, ['approval_id', 'run_id', 'host', 'port', 'server_version', 'charset', 'collation', 'evidence_directory', 'action', 'operations', 'evidence_sha256', 'review']);
        if (!is_string($approval['approval_id']) || trim($approval['approval_id']) === ''
            || !is_string($approval['run_id']) || !preg_match('/^[0-9]{8}T[0-9]{6}Z-[a-f0-9]{8}$/D', $approval['run_id'])
            || $approval['host'] !== '127.0.0.1' || !(is_int($approval['port']) || is_string($approval['port'])) || (string) $approval['port'] !== '3306'
            || $approval['server_version'] !== '10.4.32-MariaDB' || $approval['charset'] !== 'utf8mb4'
            || $approval['collation'] !== 'utf8mb4_unicode_ci' || !is_string($approval['action']) || !isset(self::OPERATIONS[$approval['action']])
            || !is_array($approval['operations']) || !array_is_list($approval['operations'])
            || $approval['operations'] !== self::OPERATIONS[$approval['action']]
            || !is_string($approval['evidence_directory'])
            || str_replace('\\', '/', $approval['evidence_directory']) !== self::EVIDENCE_ROOT.'stage15b-'.$approval['run_id']
            || ($environment['STAGE15_DRIVER_MODE'] ?? '') !== 'approved-driver' || !empty($environment['__conflict'])) {
            self::deny('explicit exact driver approval required');
        }
        foreach ($environment as $key => $value) {
            if ((preg_match('/^(DB_|DATABASE_|MYSQL_)/', (string) $key) || $key === 'APP_CONFIG_CACHE') && $value !== '' && $value !== null && $value !== false) {
                self::deny('ambient connection or cache override');
            }
        }
        if ($approval['action'] === 'backup') {
            if ($approval['evidence_sha256'] !== '' || $approval['review'] !== null) {
                self::deny('backup must start fresh');
            }
        } else {
            self::hashValue($approval['evidence_sha256']);
            if ($approval['action'] !== 'cleanup' && $approval['review'] !== null) {
                self::deny('unexpected cleanup review');
            }
            if ($approval['action'] === 'cleanup') {
                if (!is_array($approval['review'])) {
                    self::deny('separate post-success human review required');
                }
                self::keys($approval['review'], ['human_review_reference', 'success_sha256', 'test_result_sha256']);
                if (!is_string($approval['review']['human_review_reference']) || trim($approval['review']['human_review_reference']) === '') {
                    self::deny('separate post-success human review required');
                }
                self::hashValue($approval['review']['success_sha256']);
                self::hashValue($approval['review']['test_result_sha256']);
            }
        }
    }

    public function run(string $action): array
    {
        if ($action !== $this->approval['action']) {
            self::deny('action differs from approval');
        }
        try {
            $this->store->assertPrivateDirectory($this->approval['evidence_directory'], $action === 'backup');
            return match ($action) {
                'backup' => $this->backup(),
                'create' => $this->create(),
                'restore' => $this->restore(),
                'cleanup' => $this->cleanup(),
                default => self::deny('unknown action'),
            };
        } catch (Throwable) {
            // No driver exception chains, grant/account/hash details or raw rows.
            // Failure deliberately retains all files and partially created targets.
            self::deny('operation failed; retain evidence and targets for review');
        }
    }

    private function connect(string $profile, ?string $database): Stage15DatabaseAdapter
    {
        $db = ($this->connector)($profile, $database);
        if (!$db instanceof Stage15DatabaseAdapter) {
            self::deny('unexpected connector result');
        }
        try {
            $this->check($db, $profile, $database);
        } catch (Throwable $failure) {
            $db->close();
            throw $failure;
        }

        return $db;
    }

    /** Recheck effective grants and exact identity before each sensitive phase. */
    private function check(Stage15DatabaseAdapter $db, string $profile, ?string $database, bool $strict = false): array
    {
        $identity = $db->query('SELECT DATABASE() AS db, @@port AS port, VERSION() AS version, @@character_set_database AS charset, @@collation_database AS collation, @@sql_mode AS sql_mode, CURRENT_USER() AS account, CURRENT_ROLE() AS active_role');
        if (count($identity) !== 1) {
            self::deny('server identity missing');
        }
        $identity = $identity[0];
        if (!array_key_exists('active_role', $identity) || $identity['active_role'] !== null
            || ($identity['db'] ?? null) !== $database || (string) ($identity['port'] ?? '') !== '3306'
            || ($identity['version'] ?? '') !== '10.4.32-MariaDB'
            || ($database !== null && (($identity['charset'] ?? '') !== 'utf8mb4' || ($identity['collation'] ?? '') !== 'utf8mb4_unicode_ci'))) {
            self::deny('server or database identity mismatch');
        }
        $grants = array_map(static fn (array $row): string => (string) array_values($row)[0], $db->query('SHOW GRANTS'));
        Stage15DatabaseGuard::assertScopedGrants($grants, $profile, $identity['account'] ?? '');
        if ($strict) {
            $actual = explode(',', $identity['sql_mode'] ?? '');
            $expected = explode(',', Stage15DatabaseGuard::SESSION_SQL_MODE);
            sort($actual);
            sort($expected);
            if ($actual !== $expected) {
                self::deny('strict disposable session drift');
            }
        }

        return $identity;
    }

    private function strict(Stage15DatabaseAdapter $db, string $database = self::TARGETS[1]): void
    {
        if (!in_array($database, self::TARGETS, true)) { self::deny('strict target outside allowlist'); }
        $this->check($db, 'writer', $database);
        $db->execute(Stage15DatabaseGuard::SESSION_MODE_STATEMENT);
        $this->check($db, 'writer', $database, true);
    }

    private function tableNames(Stage15DatabaseAdapter $db, string $database): array
    {
        return array_column($db->query('SELECT TABLE_NAME AS name FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? ORDER BY TABLE_NAME', [$database]), 'name');
    }

    private function capture(Stage15DatabaseAdapter $db): array
    {
        $this->check($db, 'backup', self::SOURCE);
        if ($this->tableNames($db, self::SOURCE) !== self::TABLES
            || $db->query('SELECT TRIGGER_NAME AS name FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = ?', [self::SOURCE]) !== []) {
            self::deny('protected inventory or trigger mismatch');
        }
        $archive = [];
        $snapshot = [];
        foreach (self::TABLES as $table) {
            $this->check($db, 'backup', self::SOURCE);
            $ddl = self::ddlResult($table, $db->query('SHOW CREATE TABLE `'.$table.'`'));
            $plan = self::canonicalTable($table, $ddl);
            $rows = $db->query('SELECT * FROM `'.$table.'` ORDER BY `id`');
            self::validateRows($table, $rows);
            $archive[$table] = ['create' => $ddl, 'counter' => $plan['counter'], 'rows' => $rows];
            $snapshot[$table] = Stage15DatabaseGuard::snapshotDigest($ddl, $rows);
        }

        return [$archive, $snapshot];
    }

    private function backup(): array
    {
        $db = $this->connect('backup', self::SOURCE);
        $transaction = false;
        try {
            $before = $this->check($db, 'backup', self::SOURCE);
            $db->execute('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
            $db->execute('START TRANSACTION WITH CONSISTENT SNAPSHOT, READ ONLY');
            $transaction = true;
            [$tables, $first] = $this->capture($db);
            // Independent reads within the SAME snapshot, not a digest of archive bytes.
            [$secondTables, $second] = $this->capture($db);
            if ($first !== $second || array_column($tables, 'create') !== array_column($secondTables, 'create')
                || $before !== $this->check($db, 'backup', self::SOURCE)) {
                self::deny('protected source drift during capture');
            }
            $db->execute('COMMIT');
            $transaction = false;
            // Transactions do not protect DDL/counters; detect post-capture drift.
            [, $after] = $this->capture($db);
            if ($after !== $second) { self::deny('protected source changed after snapshot'); }
            $archive = ['format' => 'samass-stage15-v1', 'run_id' => $this->approval['run_id'], 'source' => self::SOURCE, 'tables' => $tables];
            $manifest = ['backup_reference' => $this->approval['run_id'].'/archive.json', 'restoration_reference' => $this->approval['run_id'].'/restore', 'tables' => self::TABLES, 'snapshot' => $second];
            self::validateArchive($archive, $manifest);
            $archiveBytes = self::json($archive);
            $manifestBytes = self::json($manifest);
            $checksums = ['run_id' => $this->approval['run_id'], 'archive_sha256' => hash('sha256', $archiveBytes), 'manifest_sha256' => hash('sha256', $manifestBytes)];
            $this->store->writeExclusive('archive.json', $archiveBytes);
            $this->store->writeExclusive('manifest.json', $manifestBytes);
            $this->store->writeExclusive('checksums.json', self::json($checksums));

            return ['action' => 'backup', 'tables' => 7, 'evidence_sha256' => hash('sha256', self::json($checksums))];
        } finally {
            if ($transaction) {
                try { $db->execute('ROLLBACK'); } catch (Throwable) { /* retain failure */ }
            }
            $db->close();
        }
    }

    private function evidence(): array
    {
        $bytes = $this->store->read('checksums.json');
        if (!hash_equals($this->approval['evidence_sha256'], hash('sha256', $bytes))) {
            self::deny('independent evidence checksum mismatch');
        }
        $checksums = self::decode($bytes);
        self::keys($checksums, ['run_id', 'archive_sha256', 'manifest_sha256']);
        if ($checksums['run_id'] !== $this->approval['run_id']) {
            self::deny('evidence belongs to another run');
        }
        foreach (['archive', 'manifest'] as $name) {
            self::hashValue($checksums[$name.'_sha256']);
            $contents[$name] = $this->store->read($name.'.json');
            if (!hash_equals($checksums[$name.'_sha256'], hash('sha256', $contents[$name]))) {
                self::deny('archive or manifest checksum mismatch');
            }
        }
        $archive = self::decode($contents['archive']);
        $manifest = Stage15DatabaseGuard::validateRestoreManifest(self::decode($contents['manifest']));
        if (($archive['run_id'] ?? null) !== $this->approval['run_id']) {
            self::deny('archive run mismatch');
        }
        $plans = self::validateArchive($archive, $manifest);

        return [$archive, $manifest, $plans];
    }

    private function create(): array
    {
        $this->evidence();
        if ($this->store->exists('created.json')) {
            self::deny('creation already attempted');
        }
        $db = $this->connect('writer', null);
        try {
            foreach (self::TARGETS as $target) {
                $this->check($db, 'writer', null);
                if ($db->query('SELECT SCHEMA_NAME AS name FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?', [$target]) !== []) {
                    self::deny('target already exists');
                }
            }
            // Exclusive intent record precedes DDL. Any partial result is retained.
            $this->store->writeExclusive('creation-intent.json', self::json(['run_id' => $this->approval['run_id'], 'targets' => self::TARGETS]));
            $created = [];
            foreach (self::TARGETS as $index => $target) {
                $this->check($db, 'writer', null);
                if ($db->query('SELECT SCHEMA_NAME AS name FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?', [$target]) !== []) {
                    self::deny('target appeared before creation');
                }
                $db->execute('CREATE DATABASE `'.$target.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
                $created[] = $target;
                $this->store->writeExclusive('created-'.$index.'.json', self::json(['run_id' => $this->approval['run_id'], 'database' => $target]));
            }
            $this->store->writeExclusive('created.json', self::json(['run_id' => $this->approval['run_id'], 'targets' => $created]));

            return ['action' => 'create', 'databases' => 2];
        } finally { $db->close(); }
    }

    private function assertCreated(): void
    {
        $receipt = self::decode($this->store->read('created.json'));
        if ($receipt !== ['run_id' => $this->approval['run_id'], 'targets' => self::TARGETS]) {
            self::deny('both targets must be created by this run');
        }
        foreach (self::TARGETS as $index => $target) {
            if (self::decode($this->store->read('created-'.$index.'.json')) !== ['run_id' => $this->approval['run_id'], 'database' => $target]) {
                self::deny('creation provenance mismatch');
            }
        }
    }

    private function restore(): array
    {
        [$archive, $manifest, $plans] = $this->evidence();
        $this->assertCreated();
        $db = $this->connect('writer', self::TARGETS[1]);
        try {
            $this->strict($db);
            if ($this->tableNames($db, self::TARGETS[1]) !== []) {
                self::deny('restore target must be empty');
            }
            foreach (self::TABLES as $table) {
                $this->check($db, 'writer', self::TARGETS[1], true);
                // Rendered from trusted fixed schema; NEVER execute archive SQL.
                $db->execute($plans[$table]['sql']);
                $columns = array_keys(self::definitions()[$table]['columns']);
                $insert = 'INSERT INTO `'.$table.'` (`'.implode('`, `', $columns).'`) VALUES ('.implode(', ', array_fill(0, count($columns), '?')).')';
                foreach ($archive['tables'][$table]['rows'] as $row) {
                    $this->check($db, 'writer', self::TARGETS[1], true);
                    $db->execute($insert, array_values($row));
                }
            }
            $actual = $this->targetSnapshot($db, self::TARGETS[1], self::TABLES);
            if ($actual !== $manifest['snapshot']) {
                self::deny('restore differs from independent source manifest');
            }
            $this->store->writeExclusive('restoreverified.json', self::json(['run_id' => $this->approval['run_id'], 'snapshot' => $actual, 'evidence_sha256' => $this->approval['evidence_sha256']]));

            return ['action' => 'restore', 'tables' => 7];
        } finally { $db->close(); }
    }

    private function targetSnapshot(Stage15DatabaseAdapter $db, string $database, array $tables): array
    {
        sort($tables);
        if ($this->tableNames($db, $database) !== $tables) {
            self::deny('target table inventory mismatch');
        }
        $result = [];
        foreach ($tables as $table) {
            if (!in_array($table, [...array_values(Stage15DatabaseGuard::MIGRATIONS), 'migrations'], true)) {
                self::deny('snapshot table outside allowlist');
            }
            $this->check($db, 'writer', $database, true);
            $ddl = self::ddlResult($table, $db->query('SHOW CREATE TABLE `'.$table.'`'));
            $result[$table] = Stage15DatabaseGuard::snapshotDigest($ddl, $db->query('SELECT * FROM `'.$table.'` ORDER BY `id`'));
        }

        return $result;
    }

    private function cleanup(): array
    {
        [, $manifest] = $this->evidence();
        $this->assertCreated();
        $successBytes = $this->store->read('success.json');
        $testBytes = $this->store->read('test-result.json');
        if (!hash_equals($this->approval['review']['success_sha256'], hash('sha256', $successBytes))
            || !hash_equals($this->approval['review']['test_result_sha256'], hash('sha256', $testBytes))) {
            self::deny('reviewed test evidence checksum mismatch');
        }
        $success = self::decode($successBytes);
        self::keys($success, ['run_id', 'human_review_reference', 'rehearsal_snapshot', 'restore_snapshot', 'protected_snapshot', 'test_result_sha256']);
        if ($success['run_id'] !== $this->approval['run_id'] || $success['human_review_reference'] !== $this->approval['review']['human_review_reference']
            || $success['test_result_sha256'] !== hash('sha256', $testBytes)
            || $success['protected_snapshot'] !== $manifest['snapshot'] || $success['restore_snapshot'] !== $manifest['snapshot']) {
            self::deny('independent successful review evidence mismatch');
        }
        $test = self::decode($testBytes);
        self::keys($test, ['run_id', 'command', 'exit_code', 'tests', 'assertions', 'review_reference']);
        if ($test['run_id'] !== $this->approval['run_id'] || $test['command'] !== 'testExplicitDisposableRehearsalPreservesSixTablesAndExercisesRecovery'
            || $test['exit_code'] !== 0 || !is_int($test['tests']) || $test['tests'] < 1 || !is_int($test['assertions']) || $test['assertions'] < 1
            || $test['review_reference'] !== $this->approval['review']['human_review_reference']) {
            self::deny('reviewed Feature PASS evidence required');
        }
        $restored = self::decode($this->store->read('restoreverified.json'));
        if ($restored !== ['run_id' => $this->approval['run_id'], 'snapshot' => $manifest['snapshot'], 'evidence_sha256' => $this->approval['evidence_sha256']]) {
            self::deny('restore verification receipt mismatch');
        }
        $source = $this->connect('backup', self::SOURCE);
        try {
            [, $protected] = $this->capture($source);
            if ($protected !== $manifest['snapshot']) {
                self::deny('protected baseline changed');
            }
        } finally { $source->close(); }
        $full = [...array_values(Stage15DatabaseGuard::MIGRATIONS), 'migrations'];
        $expectedSnapshots = [$success['rehearsal_snapshot'], $success['restore_snapshot']];
        foreach (self::TARGETS as $index => $target) {
            $db = $this->connect('writer', $target);
            try {
                $this->strict($db, $target);
                $actual = $this->targetSnapshot($db, $target, $index === 0 ? $full : self::TABLES);
                if ($actual !== $expectedSnapshots[$index] || ($index === 0 && ($actual['migrations']['count'] ?? null) !== 15)) {
                    self::deny('target changed since successful review');
                }
            } finally { $db->close(); }
        }
        $db = $this->connect('writer', null);
        try {
            $this->store->writeExclusive('cleanup-intent.json', self::json(['run_id' => $this->approval['run_id'], 'review' => $this->approval['review']]));
            foreach (self::TARGETS as $index => $target) {
                $selected = $this->connect('writer', $target);
                try {
                    $this->strict($selected, $target);
                    if ($this->targetSnapshot($selected, $target, $index === 0 ? $full : self::TABLES) !== $expectedSnapshots[$index]) {
                        self::deny('target drift immediately before cleanup');
                    }
                } finally { $selected->close(); }
                $this->check($db, 'writer', null);
                $db->execute('DROP DATABASE `'.$target.'`');
                $this->store->writeExclusive('dropped-'.$index.'.json', self::json(['run_id' => $this->approval['run_id'], 'database' => $target]));
            }

            return ['action' => 'cleanup', 'databases' => 2];
        } finally { $db->close(); }
    }

    public static function validateArchive(#[\SensitiveParameter] array $archive, #[\SensitiveParameter] array $manifest): array
    {
        self::keys($archive, ['format', 'run_id', 'source', 'tables']);
        if ($archive['format'] !== 'samass-stage15-v1' || $archive['source'] !== self::SOURCE || !is_string($archive['run_id'])
            || !preg_match('/^[0-9]{8}T[0-9]{6}Z-[a-f0-9]{8}$/D', $archive['run_id']) || !is_array($archive['tables']) || array_keys($archive['tables']) !== self::TABLES) {
            self::deny('invalid archive inventory');
        }
        $manifest = Stage15DatabaseGuard::validateRestoreManifest($manifest);
        if ($manifest['tables'] !== self::TABLES || $manifest['backup_reference'] !== $archive['run_id'].'/archive.json' || $manifest['restoration_reference'] !== $archive['run_id'].'/restore') {
            self::deny('invalid independent manifest provenance');
        }
        $plans = [];
        foreach (self::TABLES as $table) {
            $entry = $archive['tables'][$table];
            if (!is_array($entry)) { self::deny('invalid archive table'); }
            self::keys($entry, ['create', 'counter', 'rows']);
            if (!is_string($entry['create']) || !is_array($entry['rows'])) { self::deny('invalid archive table payload'); }
            $plans[$table] = self::canonicalTable($table, $entry['create']);
            self::validateRows($table, $entry['rows']);
            $maxPositiveId = max([0, ...array_column($entry['rows'], 'id')]);
            if ((int) $entry['counter'] <= $maxPositiveId) { self::deny('archive auto-increment counter inconsistent'); }
            if ($entry['counter'] !== $plans[$table]['counter'] || Stage15DatabaseGuard::snapshotDigest($entry['create'], $entry['rows']) !== $manifest['snapshot'][$table]) {
                self::deny('archive differs from independent source evidence');
            }
        }

        return $plans;
    }

    private static function validateRows(string $table, #[\SensitiveParameter] array $rows): void
    {
        $columns = array_keys(self::definitions()[$table]['columns']);
        if (!array_is_list($rows)) { self::deny('rows must be an ordered list'); }
        $previous = PHP_INT_MIN;
        foreach ($rows as $row) {
            if (!is_array($row) || array_keys($row) !== $columns || !is_int($row['id']) || $row['id'] === 0 || $row['id'] <= $previous) {
                self::deny('row shape or ordered identifier mismatch');
            }
            foreach ($row as $column => $value) {
                $type = self::definitions()[$table]['columns'][$column];
                if ($value === null) {
                    if (str_contains($type, 'NOT NULL')) { self::deny('nonnullable archive value'); }
                    continue;
                }
                if (str_starts_with($type, 'int(')) {
                    $unsigned = str_contains($type, 'unsigned');
                    if (!is_int($value) || $value < ($unsigned ? 0 : -2147483648) || $value > ($unsigned ? 4294967295 : 2147483647)) { self::deny('archive integer type or range'); }
                } elseif (str_starts_with($type, 'decimal(')) {
                    if (!is_string($value) || !preg_match('/^-?[0-9]{1,16}\.[0-9]{2}$/D', $value)) { self::deny('archive exact decimal type or range'); }
                } else {
                    if (!is_string($value) || !preg_match('//u', $value)) { self::deny('archive text scalar or encoding'); }
                    if (preg_match('/^varchar\(([0-9]+)\)/', $type, $length) && preg_match_all('/./us', $value) > (int) $length[1]) { self::deny('archive varchar length'); }
                    if (str_starts_with($type, 'text ') && strlen($value) > 65535) { self::deny('archive text length'); }
                    if (str_starts_with($type, 'date ') && (!preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/D', $value, $date) || !checkdate((int) $date[2], (int) $date[3], (int) $date[1]))) { self::deny('archive date incompatible with fixed strict mode'); }
                }
            }
            $previous = $row['id'];
        }
        if ($table === 'migrations') {
            $expected = [];
            foreach (array_slice(array_keys(Stage15DatabaseGuard::MIGRATIONS), 0, 6) as $index => $name) {
                $expected[] = ['id' => $index + 1, 'migration' => substr($name, 0, -4), 'batch' => $index + 1];
            }
            if ($rows !== $expected) { self::deny('protected six-entry migration ledger drift'); }
        }
    }

    /** Fixed six applied migration definitions plus Laravel's existing ledger. */
    public static function definitions(): array
    {
        $id = 'int(11) NOT NULL AUTO_INCREMENT';
        $i = 'int(11) DEFAULT NULL';
        $v = 'varchar(255) DEFAULT NULL';
        $v100 = 'varchar(100) DEFAULT NULL';
        return [
            'categorie' => ['columns' => ['id' => $id, 'libelle_fr' => $v, 'libelle_en' => $v, 'image_categorie' => $v], 'indexes' => ['categorie_libelle_fr_index' => ['libelle_fr'], 'categorie_libelle_en_index' => ['libelle_en']]],
            'client' => ['columns' => ['id' => $id, 'nom' => $v, 'prenom' => $v, 'password' => $v, 'email' => $v, 'profil' => $v, 'code' => $v, 'adresse' => $v, 'raison_sociale' => $v, 'profile' => $v100, 'ville' => $v100, 'pays' => $v, 'etat' => $v100, 'tel' => $v100, 'roles' => 'int(11) NOT NULL DEFAULT 1', 'photo' => $v], 'indexes' => ['client_email_index' => ['email'], 'client_profil_nom_index' => ['profil', 'nom'], 'client_roles_index' => ['roles']]],
            'information' => ['columns' => ['id' => $id, 'adresse' => $v, 'telephone1' => $v, 'telephone2' => $v, 'email' => $v, 'slogan' => 'text DEFAULT NULL', 'nom_logo' => $v, 'logo' => $v], 'indexes' => []],
            'migrations' => ['columns' => ['id' => 'int(10) unsigned NOT NULL AUTO_INCREMENT', 'migration' => 'varchar(255) NOT NULL', 'batch' => 'int(11) NOT NULL'], 'indexes' => []],
            'produit' => ['columns' => ['id' => $id, 'designation_en' => $v, 'image_produit' => $v, 'nom_image_produit' => $v, 'categorie_id' => $i, 'designation_fr' => $v, 'description_fr' => 'text DEFAULT NULL', 'description_en' => 'text DEFAULT NULL', 'prix' => 'decimal(18,2) DEFAULT NULL', 'etat_dispo' => $v100, 'etat_pub' => $v100, 'fou_id' => $i, 'client_id' => $i, 'dispo' => $v100, 'dateent' => 'date DEFAULT NULL', 'statent' => $v100], 'indexes' => ['produit_categorie_id_index' => ['categorie_id'], 'produit_fou_id_index' => ['fou_id'], 'produit_client_id_index' => ['client_id'], 'produit_etat_pub_dispo_id_index' => ['etat_pub', 'dispo', 'id']]],
            'seller' => ['columns' => ['id' => $id, 'produit_id' => $i, 'qte_vendu' => $i, 'commande_id' => $i], 'indexes' => ['seller_produit_id_index' => ['produit_id'], 'seller_qte_vendu_index' => ['qte_vendu'], 'seller_commande_id_index' => ['commande_id']]],
            'similaire' => ['columns' => ['id' => $id, 'produit_id' => $i, 'img' => $v, 'typefichier' => $v100], 'indexes' => ['similaire_produit_id_index' => ['produit_id']]],
        ];
    }

    public static function renderTable(string $table, string $counter = '1'): string
    {
        if (!isset(self::definitions()[$table]) || !preg_match('/^[1-9][0-9]{0,9}$/D', $counter)
            || (int) $counter > ($table === 'migrations' ? 4294967296 : 2147483648)) {
            self::deny('invalid canonical table or counter');
        }
        $definition = self::definitions()[$table];
        $clauses = [];
        foreach ($definition['columns'] as $name => $sql) { $clauses[] = '`'.$name.'` '.$sql; }
        $clauses[] = 'PRIMARY KEY (`id`)';
        foreach ($definition['indexes'] as $name => $columns) { $clauses[] = 'KEY `'.$name.'` (`'.implode('`,`', $columns).'`)'; }
        return 'CREATE TABLE `'.$table.'` ('.implode(', ', $clauses).') ENGINE=InnoDB AUTO_INCREMENT='.$counter.' DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    }

    /** Accept only the exact structured baseline; render rather than replay DDL. */
    public static function canonicalTable(string $table, string $ddl): array
    {
        if (!isset(self::definitions()[$table]) || preg_match('/;|--|\/\*|#|\x00/', $ddl)
            || !preg_match('/\ACREATE TABLE `'.preg_quote($table, '/').'`\s*\((.*)\) ENGINE=InnoDB(?: AUTO_INCREMENT=([1-9][0-9]{0,9}))? DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci\z/sD', $ddl, $match)) {
            self::deny('archive DDL outside canonical grammar');
        }
        $counter = $match[2] ?? '1';
        $canonical = self::renderTable($table, $counter);
        preg_match('/\ACREATE TABLE `[^`]+`\s*\((.*)\) ENGINE=/s', $canonical, $expected);
        $normalize = static function (string $sql): string {
            $sql = strtolower(trim($sql));
            $sql = preg_replace('/\s+/', ' ', $sql);
            $sql = preg_replace('/\s*([(),])\s*/', '$1', $sql);
            return str_replace("default '1'", 'default 1', $sql);
        };
        if ($normalize($match[1]) !== $normalize($expected[1])) {
            self::deny('archive columns types indexes or constraints differ');
        }
        return ['sql' => $canonical, 'counter' => $counter];
    }

    private static function json(#[\SensitiveParameter] array $value): string
    {
        return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }

    private static function ddlResult(string $table, array $result): string
    {
        if (count($result) !== 1 || !is_array($result[0]) || array_keys($result[0]) !== ['Table', 'Create Table']
            || $result[0]['Table'] !== $table || !is_string($result[0]['Create Table'])) {
            self::deny('unexpected SHOW CREATE metadata shape');
        }
        return $result[0]['Create Table'];
    }

    private static function decode(#[\SensitiveParameter] string $value): array
    {
        $result = json_decode($value, true, 128, JSON_THROW_ON_ERROR);
        if (!is_array($result)) { self::deny('evidence must be an object'); }
        return $result;
    }

    private static function keys(array $value, array $expected): void
    {
        $actual = array_keys($value);
        sort($actual);
        sort($expected);
        if ($actual !== $expected) { self::deny('unexpected evidence fields'); }
    }

    private static function hashValue(mixed $value): void
    {
        if (!is_string($value) || !preg_match('/^[a-f0-9]{64}$/D', $value)) { self::deny('SHA-256 evidence required'); }
    }

    private static function deny(string $reason): never
    {
        throw new RuntimeException('Stage 15 driver blocked: '.$reason.'.');
    }
}

/** Native adapters are declarations only; importing this file cannot call them. */
final class Stage15NativeDatabaseAdapter implements Stage15DatabaseAdapter
{
    private ?PDO $pdo;

    public function __construct(string $profile, ?string $database, #[\SensitiveParameter] array $environment)
    {
        if (!defined('STAGE15_DRIVER_NATIVE_ENABLED') || !STAGE15_DRIVER_NATIVE_ENABLED || (defined('STAGE15_SOURCE_ONLY') && STAGE15_SOURCE_ONLY)) {
            throw new RuntimeException('Stage 15 driver blocked: native adapter disabled.');
        }
        $prefix = match ($profile) { 'backup' => 'STAGE15_BACKUP_', 'writer' => 'STAGE15_WRITER_', default => throw new RuntimeException('Stage 15 driver blocked: account profile.') };
        $expected = $profile === 'backup' ? 'samass_stage15_backup' : 'samass_stage15_test';
        if (($environment[$prefix.'USERNAME'] ?? '') !== $expected || !is_string($environment[$prefix.'PASSWORD'] ?? null) || $environment[$prefix.'PASSWORD'] === ''
            || ($profile === 'backup' && $database !== Stage15RehearsalCommand::SOURCE)
            || ($profile === 'writer' && $database !== null && !in_array($database, Stage15RehearsalCommand::TARGETS, true))) {
            throw new RuntimeException('Stage 15 driver blocked: exact scoped credentials required.');
        }
        $dsn = 'mysql:host=127.0.0.1;port=3306;charset=utf8mb4'.($database === null ? '' : ';dbname='.$database);
        try {
            $this->pdo = new PDO($dsn, $expected, $environment[$prefix.'PASSWORD'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false, PDO::ATTR_STRINGIFY_FETCHES => false, PDO::MYSQL_ATTR_MULTI_STATEMENTS => false]);
        } catch (Throwable) {
            throw new RuntimeException('Stage 15 driver blocked: native connection failed.');
        }
    }

    public function query(string $sql, #[\SensitiveParameter] array $bindings = []): array
    {
        try {
            $statement = $this->pdo->prepare($sql);
            $statement->execute($bindings);
            return $statement->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable) {
            throw new RuntimeException('Stage 15 driver blocked: native read failed.');
        }
    }

    public function execute(string $sql, #[\SensitiveParameter] array $bindings = []): int
    {
        try {
            $statement = $this->pdo->prepare($sql);
            $statement->execute($bindings);
            return $statement->rowCount();
        } catch (Throwable) {
            throw new RuntimeException('Stage 15 driver blocked: native operation failed.');
        }
    }

    public function close(): void { $this->pdo = null; }
}

/** No directory creation, ACL repair, weak chmod or fallback on unsupported hosts. */
final class Stage15NativeEvidenceStore implements Stage15EvidenceStore
{
    private ?string $directory = null;

    public function assertPrivateDirectory(string $directory, bool $fresh): void
    {
        if (!defined('STAGE15_DRIVER_NATIVE_ENABLED') || !STAGE15_DRIVER_NATIVE_ENABLED || (defined('STAGE15_SOURCE_ONLY') && STAGE15_SOURCE_ONLY) || PHP_OS_FAMILY !== 'Windows'
            || !preg_match('~^'.preg_quote(Stage15RehearsalCommand::EVIDENCE_ROOT, '~').'stage15b-[0-9]{8}T[0-9]{6}Z-[a-f0-9]{8}$~D', str_replace('\\', '/', $directory))
            || !is_dir($directory) || is_link($directory) || realpath($directory) === false
            || strcasecmp(str_replace('\\', '/', realpath($directory)), str_replace('\\', '/', $directory)) !== 0) {
            throw new RuntimeException('Stage 15 driver blocked: private Windows directory required.');
        }
        $this->verifyAcl($directory);
        $listing = @scandir($directory);
        if (!is_array($listing) || ($fresh && array_values(array_diff($listing, ['.', '..'])) !== [])) {
            throw new RuntimeException('Stage 15 driver blocked: fresh evidence directory required.');
        }
        $this->directory = $directory;
    }

    private function path(string $name): string
    {
        if ($this->directory === null || !in_array($name, ['archive.json', 'manifest.json', 'checksums.json', 'creation-intent.json', 'created-0.json', 'created-1.json', 'created.json', 'restoreverified.json', 'success.json', 'test-result.json', 'cleanup-intent.json', 'dropped-0.json', 'dropped-1.json'], true)) {
            throw new RuntimeException('Stage 15 driver blocked: evidence name outside allowlist.');
        }
        $this->verifyAcl($this->directory);
        $path = $this->directory.'/'.$name;
        if (is_link($path)) { throw new RuntimeException('Stage 15 driver blocked: linked evidence prohibited.'); }
        return $path;
    }

    public function exists(string $name): bool { return file_exists($this->path($name)); }

    public function read(string $name): string
    {
        $path = $this->path($name);
        $this->verifyAcl($path);
        $size = @filesize($path);
        if (!is_file($path) || $size === false || $size > Stage15RehearsalCommand::MAX_EVIDENCE_BYTES) { throw new RuntimeException('Stage 15 driver blocked: invalid evidence file.'); }
        $bytes = @file_get_contents($path);
        if (!is_string($bytes)) { throw new RuntimeException('Stage 15 driver blocked: evidence read failed.'); }
        return $bytes;
    }

    public function writeExclusive(string $name, #[\SensitiveParameter] string $contents): void
    {
        if (strlen($contents) > Stage15RehearsalCommand::MAX_EVIDENCE_BYTES) { throw new RuntimeException('Stage 15 driver blocked: evidence size limit.'); }
        $path = $this->path($name);
        $handle = @fopen($path, 'xb');
        if ($handle === false) { throw new RuntimeException('Stage 15 driver blocked: exclusive evidence creation failed.'); }
        try {
            $this->verifyAcl($path);
            $offset = 0;
            while ($offset < strlen($contents)) {
                $written = @fwrite($handle, substr($contents, $offset));
                if ($written === false || $written === 0) { throw new RuntimeException('Stage 15 driver blocked: evidence write failed.'); }
                $offset += $written;
            }
            if (!@fflush($handle)) { throw new RuntimeException('Stage 15 driver blocked: evidence flush failed.'); }
        } finally { fclose($handle); }
    }

    private function verifyAcl(string $path): void
    {
        if (PHP_OS_FAMILY !== 'Windows') { throw new RuntimeException('Stage 15 driver blocked: Windows ACL audit required.'); }
        // Read-only native ACL/reparse audit. No user-controlled script/command.
        // Path goes through a process-only environment entry, never shell text.
        $script = <<<'POWERSHELL'
$ErrorActionPreference = 'Stop'
try {
    $path = $env:STAGE15_ACL_AUDIT_PATH
    $target = if ([IO.Directory]::Exists($path)) { [IO.DirectoryInfo]::new($path) } else { [IO.FileInfo]::new($path) }
    $cursor = $target
    while ($null -ne $cursor) {
        if (($cursor.Attributes -band [IO.FileAttributes]::ReparsePoint) -ne 0) { exit 20 }
        $cursor = if ($cursor -is [IO.FileInfo]) { $cursor.Directory } else { $cursor.Parent }
    }
    $acl = $target.GetAccessControl()
    $sid = [Security.Principal.WindowsIdentity]::GetCurrent().User.Value
    if ($acl.GetOwner([Security.Principal.SecurityIdentifier]).Value -ne $sid) { exit 21 }
    $rules = $acl.GetAccessRules($true, $true, [Security.Principal.SecurityIdentifier])
    $seen = $false
    foreach ($rule in $rules) {
        if ($rule.AccessControlType -eq [Security.AccessControl.AccessControlType]::Allow) {
            if ($rule.IdentityReference.Value -notin @($sid, 'S-1-5-18', 'S-1-5-32-544')) { exit 22 }
            if ($rule.IdentityReference.Value -eq $sid) { $seen = $true }
        }
    }
    if (-not $seen) { exit 23 }
    exit 0
} catch { exit 24 }
POWERSHELL;
        $encoded = base64_encode(iconv('UTF-8', 'UTF-16LE', $script));
        $pipes = [];
        $environment = ['STAGE15_ACL_AUDIT_PATH' => $path];
        // Minimal OS-only child environment, never inherited service credentials.
        foreach (['SystemRoot', 'WINDIR', 'SystemDrive', 'TEMP', 'TMP'] as $key) {
            $value = getenv($key);
            if (is_string($value)) { $environment[$key] = $value; }
        }
        $executable = 'C:/Windows/System32/WindowsPowerShell/v1.0/powershell.exe';
        if (!is_file($executable) || realpath($executable) === false || strcasecmp(str_replace('\\', '/', realpath($executable)), $executable) !== 0) {
            throw new RuntimeException('Stage 15 driver blocked: trusted ACL runtime unavailable.');
        }
        $process = @proc_open([$executable, '-NoProfile', '-NonInteractive', '-EncodedCommand', $encoded], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $environment, ['bypass_shell' => true, 'create_no_window' => true]);
        if (!is_resource($process)) { throw new RuntimeException('Stage 15 driver blocked: ACL audit unavailable.'); }
        foreach ($pipes as $pipe) { fclose($pipe); }
        if (proc_close($process) !== 0) { throw new RuntimeException('Stage 15 driver blocked: private ACL or reparse audit failed.'); }
    }
}

// Direct-file CLI execution only. Including this file in pure tests is inert.
if (PHP_SAPI === 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    ini_set('zend.exception_ignore_args', '1');
    try {
        if (ini_get('zend.exception_ignore_args') !== '1' || count($argv ?? []) !== 2 || !in_array($argv[1], array_keys(Stage15RehearsalCommand::OPERATIONS), true)) {
            throw new RuntimeException('Stage 15 driver blocked.');
        }
        $environment = Stage15DatabaseGuard::environment();
        if (($environment['STAGE15_MODE'] ?? '') === 'pure' || (defined('STAGE15_SOURCE_ONLY') && STAGE15_SOURCE_ONLY)) { throw new RuntimeException('Stage 15 driver blocked.'); }
        $approval = json_decode($environment['STAGE15_DRIVER_APPROVAL_JSON'] ?? '', true, 32, JSON_THROW_ON_ERROR);
        if (!is_array($approval) || is_file(dirname(__DIR__, 2).'/bootstrap/cache/config.php')) { throw new RuntimeException('Stage 15 driver blocked.'); }
        Stage15RehearsalCommand::validateApproval($approval, $environment);
        if ($approval['action'] !== $argv[1]) { throw new RuntimeException('Stage 15 driver blocked.'); }
        define('STAGE15_DRIVER_NATIVE_ENABLED', true);
        $command = new Stage15RehearsalCommand($approval, $environment, static fn (string $profile, ?string $database): Stage15DatabaseAdapter => new Stage15NativeDatabaseAdapter($profile, $database, $environment), new Stage15NativeEvidenceStore);
        $result = $command->run($argv[1]);
        // Metadata-only result; never echo approvals, paths, credentials or rows.
        fwrite(STDOUT, json_encode($result, JSON_THROW_ON_ERROR).PHP_EOL);
        exit(0);
    } catch (Throwable) {
        fwrite(STDERR, 'Stage 15 driver blocked; retain evidence and targets for approved review.'.PHP_EOL);
        exit(1);
    }
}
