<?php

declare(strict_types=1);

namespace App\Support;

use PDO;
use RuntimeException;
use Throwable;

/** Fixed development backups: legacy pre-auth by default, current pre-seller by explicit opt-in. No import IO. */
final class Stage16DevelopmentBackup
{
    public const DATABASE = 'samassmarket_dev_v2';
    public const ACCOUNT = 'samass_dev_v2_setup@127.0.0.1';
    public const MODES = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';
    public const TABLES = ['categorie', 'client', 'commande', 'information', 'ligne_commande', 'ligne_permission', 'migrations', 'permission', 'produit', 'role', 'seller', 'similaire', 'transaction', 'type_permission', 'user', 'vue'];
    public const COLUMN_FIELDS = ['COLUMN_NAME', 'ORDINAL_POSITION', 'COLUMN_TYPE', 'DATA_TYPE', 'IS_NULLABLE', 'COLUMN_DEFAULT', 'EXTRA', 'CHARACTER_SET_NAME', 'COLLATION_NAME', 'GENERATION_EXPRESSION', 'CHARACTER_MAXIMUM_LENGTH', 'NUMERIC_PRECISION', 'NUMERIC_SCALE', 'DATETIME_PRECISION', 'COLUMN_COMMENT'];
    public const INDEX_FIELDS = ['INDEX_NAME', 'NON_UNIQUE', 'SEQ_IN_INDEX', 'COLUMN_NAME', 'SUB_PART', 'COLLATION', 'INDEX_TYPE', 'NULLABLE', 'INDEX_COMMENT'];
    public const MIGRATIONS = [
        '2026_10_23_000001_create_information_table', '2026_10_23_000002_create_categorie_table',
        '2026_10_23_000003_create_client_table', '2026_10_23_000004_create_produit_table',
        '2026_10_23_000005_create_seller_table', '2026_10_23_000006_create_similaire_table',
        '2026_10_23_000007_create_role_table', '2026_10_23_000008_create_vue_table',
        '2026_10_23_000009_create_type_permission_table', '2026_10_23_000010_create_user_table',
        '2026_10_23_000011_create_commande_table', '2026_10_23_000012_create_ligne_commande_table',
        '2026_10_23_000013_create_transaction_table', '2026_10_23_000014_create_permission_table',
        '2026_10_23_000015_create_ligne_permission_table',
    ];
    public const SELLER_FORMAT = 'samass-stage18c-preseller-v1';

    /** Explicit fixed current development baseline; legacy callers remain pre-auth. */
    public static function tables(bool $sellerIntegration = false): array
    {
        $tables = self::TABLES;
        if ($sellerIntegration) { $tables[] = 'client_password_reset_tokens'; sort($tables, SORT_STRING); }
        return $tables;
    }

    public static function migrations(bool $sellerIntegration = false): array
    {
        return $sellerIntegration ? [...self::MIGRATIONS,
            '2026_10_24_000016_add_client_authentication_fields',
            '2026_10_24_000017_add_administrator_authentication_fields',
            '2026_10_24_000018_create_client_password_reset_tokens_table',
        ] : self::MIGRATIONS;
    }

    /** Inject an already approved PDO; never constructs a connector or reads credentials. */
    public static function capture(PDO $pdo, bool $sellerIntegration = false): array
    {
        $started = false;
        try {
            $before = self::assertConnection($pdo);
            if ($pdo->inTransaction()) { self::deny(); }
            $pdo->exec('SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ');
            $pdo->exec('SET SESSION TRANSACTION READ ONLY');
            self::assertReadOnly($pdo);
            $pdo->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT, READ ONLY');
            $started = true;
            if (!$pdo->inTransaction()) { self::deny(); }
            $inventory = self::inventory($pdo, $sellerIntegration);
            $objects = $sellerIntegration ? self::visibleObjects($pdo) : null;
            $tables = [];
            foreach (self::tables($sellerIntegration) as $table) {
                $columns = self::metadata($pdo, 'COLUMNS', self::COLUMN_FIELDS, $table, 'ORDINAL_POSITION');
                $indexes = self::metadata($pdo, 'STATISTICS', self::INDEX_FIELDS, $table, 'INDEX_NAME, SEQ_IN_INDEX');
                usort($indexes, self::indexOrder(...));
                $names = array_column($columns, 'COLUMN_NAME');
                foreach ($names as $name) { if (!is_string($name) || !preg_match('/\A[a-z_][a-z0-9_]{0,63}\z/D', $name)) { self::deny(); } }
                $key = $table === 'client_password_reset_tokens' ? 'email' : 'id';
                $rows = self::query($pdo, 'SELECT * FROM `'.self::DATABASE.'`.`'.$table.'` ORDER BY `'.$key.'` ASC LIMIT 1001');
                $tables[$table] = ['ddl' => self::ddl($pdo, $table), 'columns' => $columns, 'indexes' => $indexes,
                    'engine' => $inventory[$table]['ENGINE'], 'collation' => $inventory[$table]['TABLE_COLLATION'],
                    'next_id' => $inventory[$table]['AUTO_INCREMENT'], 'count' => count($rows),
                    'rows' => array_map(static function (array $row) use ($names): array {
                        if (array_keys($row) !== $names) { self::deny(); }
                        return array_map(self::cell(...), array_values($row));
                    }, $rows)];
            }
            // Metadata and AUTO_INCREMENT are not MVCC: reject concurrent changes.
            if (self::inventory($pdo, $sellerIntegration) !== $inventory || self::assertConnection($pdo) !== $before
                || ($sellerIntegration && self::visibleObjects($pdo) !== $objects)) { self::deny(); }
            self::assertReadOnly($pdo);
            foreach (self::tables($sellerIntegration) as $table) {
                if (self::ddl($pdo, $table) !== $tables[$table]['ddl']) { self::deny(); }
            }
            $snapshot = ['format' => $sellerIntegration ? self::SELLER_FORMAT : 'samass-stage16-preauth-v1', 'database' => self::DATABASE, 'tables' => $tables];
            if ($sellerIntegration) { $snapshot['objects'] = $objects; }
            Stage16BackupVerifier::assertSnapshot($snapshot);
            $pdo->commit();
            $started = false;
            return $snapshot;
        } catch (Throwable) {
            if ($started) { try { if ($pdo->inTransaction()) { $pdo->rollBack(); } } catch (Throwable) {} }
            self::deny();
        }
    }

    /** Fixed identity/grants before source reads; no hidden-object visibility claim. */
    public static function assertConnection(PDO $pdo): array
    {
        try {
            if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'mysql'
                || $pdo->getAttribute(PDO::ATTR_CONNECTION_STATUS) !== '127.0.0.1 via TCP/IP'
                || $pdo->getAttribute(PDO::ATTR_ERRMODE) !== PDO::ERRMODE_EXCEPTION
                || (bool) $pdo->getAttribute(PDO::ATTR_EMULATE_PREPARES)
                || (bool) $pdo->getAttribute(PDO::ATTR_STRINGIFY_FETCHES)
                || (bool) $pdo->getAttribute(PDO::ATTR_PERSISTENT)) { self::deny(); }
            $rows = self::query($pdo, 'SELECT DATABASE() AS db, @@hostname AS hostname, @@port AS port, VERSION() AS version, CURRENT_USER() AS account, CURRENT_ROLE() AS active_role, @@character_set_database AS charset, @@collation_database AS collation, @@SESSION.sql_mode AS sql_mode, @@GLOBAL.sql_mode AS global_mode, CONNECTION_ID() AS connection_id');
            if (count($rows) !== 1) { self::deny(); }
            $row = $rows[0];
            foreach (['db' => self::DATABASE, 'hostname' => 'King', 'version' => '10.4.32-MariaDB', 'account' => self::ACCOUNT,
                'active_role' => null, 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'] as $key => $value) {
                if (!array_key_exists($key, $row) || $row[$key] !== $value) { self::deny(); }
            }
            if ((string) ($row['port'] ?? '') !== '3306' || !is_int($row['connection_id'] ?? null) || $row['connection_id'] < 1
                || !is_string($row['sql_mode'] ?? null) || !is_string($row['global_mode'] ?? null)) { self::deny(); }
            $modes = explode(',', $row['sql_mode']); $expected = explode(',', self::MODES); sort($modes); sort($expected);
            if ($modes !== $expected) { self::deny(); }
            $usage = $scope = 0;
            foreach (self::query($pdo, 'SHOW GRANTS') as $grantRow) {
                $grant = array_values($grantRow)[0] ?? null;
                if (!is_string($grant) || !preg_match('/\AGRANT ([A-Z ,]+) ON (\*|`[^`]+`)\.\* TO `samass_dev_v2_setup`@`127\.0\.0\.1`(?: IDENTIFIED BY PASSWORD \'[^\'\r\n]*\')?\z/D', $grant, $match)) { self::deny(); }
                $privileges = explode(', ', $match[1]); sort($privileges);
                if ($match[2] === '*' && $privileges === ['USAGE']) { ++$usage; }
                elseif ($match[2] === '`samassmarket\\_dev\\_v2`' && $privileges === ['ALTER', 'CREATE', 'INSERT', 'SELECT']) { ++$scope; }
                else { self::deny(); }
            }
            if ($usage !== 1 || $scope !== 1) { self::deny(); }
            return $row;
        } catch (Throwable) { self::deny(); }
    }

    /** ACL/reparse verification is mandatory platform-specific operator input, never inferred from chmod on Windows. */
    public static function privateDirectory(string $directory, callable $verifyPrivateDirectory): string
    {
        $resolved = realpath($directory);
        $root = realpath(__DIR__.'/../..');
        if ($resolved === false || !is_dir($resolved) || $root === false
            || str_starts_with(strtolower(str_replace('\\', '/', $resolved)).'/', strtolower(str_replace('\\', '/', $root)).'/')) { self::deny(); }
        for ($path = $resolved; ; $path = dirname($path)) {
            if (is_link($path)) { self::deny(); }
            if (dirname($path) === $path) { break; }
        }
        if ($verifyPrivateDirectory($resolved) !== true) { self::deny(); }
        return $resolved;
    }

    /** New private directory only. Completion manifest is published last; partial state is retained. */
    public static function writePrivate(#[\SensitiveParameter] array $snapshot, string $directory, callable $verifyPrivateDirectory): array
    {
        try {
            Stage16BackupVerifier::assertSnapshot($snapshot);
            $directory = self::privateDirectory($directory, $verifyPrivateDirectory);
            if (array_values(array_diff(scandir($directory) ?: [], ['.', '..'])) !== []) { self::deny(); }
            $lock = @fopen($directory.'/backup.lock', 'x+b');
            if ($lock === false) { self::deny(); }
            fclose($lock);
            $payload = self::json($snapshot);
            self::publish($directory, 'backup.json', $payload);
            $manifest = self::manifest($snapshot, $payload);
            self::publish($directory, 'manifest.json', self::json($manifest));
            return ['status' => 'PRIVATE_ARCHIVE_WRITTEN', 'tables' => count($snapshot['tables']), 'rows' => array_sum(array_column($snapshot['tables'], 'count')), 'sha256' => $manifest['sha256'],
                'independently_verified' => false, 'restoration_tested' => false];
        } catch (Throwable) { self::deny(); }
    }

    public static function manifest(#[\SensitiveParameter] array $snapshot, #[\SensitiveParameter] string $payload): array
    {
        $hashes = [];
        foreach ($snapshot['tables'] as $table => $entry) { $hashes[$table] = hash('sha256', self::json($entry)); }
        return ['format' => ($snapshot['format'] ?? null) === self::SELLER_FORMAT ? 'samass-stage18c-manifest-v1' : 'samass-stage16-manifest-v1', 'database' => self::DATABASE, 'bytes' => strlen($payload),
            'sha256' => hash('sha256', $payload), 'table_sha256' => $hashes];
    }

    public static function json(#[\SensitiveParameter] array $value): string
    { return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n"; }

    private static function query(PDO $pdo, string $sql): array
    {
        $statement = $pdo->query($sql);
        if ($statement === false) { self::deny(); }
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function assertReadOnly(PDO $pdo): void
    {
        $rows = self::query($pdo, 'SELECT @@SESSION.tx_read_only AS read_only, @@SESSION.tx_isolation AS isolation_level');
        if (count($rows) !== 1 || (string) ($rows[0]['read_only'] ?? '') !== '1'
            || ($rows[0]['isolation_level'] ?? null) !== 'REPEATABLE-READ') { self::deny(); }
    }

    private static function inventory(PDO $pdo, bool $sellerIntegration): array
    {
        $rows = self::query($pdo, "SELECT TABLE_NAME, TABLE_TYPE, ENGINE, TABLE_COLLATION, AUTO_INCREMENT FROM information_schema.TABLES WHERE TABLE_SCHEMA = '".self::DATABASE."' ORDER BY TABLE_NAME");
        $result = [];
        foreach ($rows as $row) {
            if (($row['TABLE_TYPE'] ?? null) !== 'BASE TABLE' || ($row['ENGINE'] ?? null) !== 'InnoDB'
                || ($row['TABLE_COLLATION'] ?? null) !== 'utf8mb4_unicode_ci') { self::deny(); }
            $result[$row['TABLE_NAME']] = ['ENGINE' => $row['ENGINE'], 'TABLE_COLLATION' => $row['TABLE_COLLATION'],
                'AUTO_INCREMENT' => $sellerIntegration && $row['TABLE_NAME'] === 'client_password_reset_tokens' && $row['AUTO_INCREMENT'] === null ? null : (string) $row['AUTO_INCREMENT']];
        }
        ksort($result);
        if (array_keys($result) !== self::tables($sellerIntegration) || count($rows) !== count(self::tables($sellerIntegration))) { self::deny(); }
        return $result;
    }

    /** Visible object absence only: a separate authorized metadata inspector must establish completeness. */
    public static function visibleObjects(PDO $pdo): array
    {
        $objects = [];
        foreach (['triggers' => ['TRIGGERS', 'TRIGGER_SCHEMA'], 'events' => ['EVENTS', 'EVENT_SCHEMA'],
            'routines' => ['ROUTINES', 'ROUTINE_SCHEMA'], 'checks' => ['CHECK_CONSTRAINTS', 'CONSTRAINT_SCHEMA'],
            'foreign_keys' => ['REFERENTIAL_CONSTRAINTS', 'CONSTRAINT_SCHEMA'], 'partitions' => ['PARTITIONS', 'TABLE_SCHEMA']] as $name => [$view, $field]) {
            $rows = self::query($pdo, 'SELECT COUNT(*) AS n FROM information_schema.'.$view." WHERE BINARY ".$field." = '".self::DATABASE."'".($name === 'partitions' ? ' AND PARTITION_NAME IS NOT NULL' : ''));
            if (count($rows) !== 1 || !isset($rows[0]['n']) || (string) $rows[0]['n'] !== '0') { self::deny(); }
            $objects[$name] = 0;
        }
        return $objects;
    }

    private static function metadata(PDO $pdo, string $view, array $fields, string $table, string $order): array
    {
        $rows = self::query($pdo, 'SELECT '.implode(', ', $fields).' FROM information_schema.'.$view." WHERE TABLE_SCHEMA = '".self::DATABASE."' AND TABLE_NAME = '".$table."' ORDER BY ".$order);
        return array_map(static function (array $row) use ($fields): array {
            if (array_keys($row) !== $fields) { self::deny(); }
            return array_map(static fn ($value) => $value === null ? null : (string) $value, $row);
        }, $rows);
    }

    private static function ddl(PDO $pdo, string $table): string
    {
        $rows = self::query($pdo, 'SHOW CREATE TABLE `'.self::DATABASE.'`.`'.$table.'`');
        $ddl = $rows[0]['Create Table'] ?? null;
        if (count($rows) !== 1 || !is_string($ddl) || strlen($ddl) > 65536 || !str_starts_with($ddl, 'CREATE TABLE `'.$table.'` (')) { self::deny(); }
        return $ddl;
    }

    private static function cell(mixed $value): array
    {
        return match (true) {
            $value === null => ['type' => 'null'],
            is_int($value) => ['type' => 'integer', 'value' => (string) $value],
            is_string($value) => ['type' => 'bytes', 'value' => base64_encode($value)],
            default => self::deny(), // DECIMAL must remain a string; never float/round money.
        };
    }

    private static function indexOrder(array $a, array $b): int
    { return strcmp($a['INDEX_NAME'], $b['INDEX_NAME']) ?: ((int) $a['SEQ_IN_INDEX'] <=> (int) $b['SEQ_IN_INDEX']); }

    private static function publish(string $directory, string $name, #[\SensitiveParameter] string $payload): void
    {
        $pending = $directory.'/'.$name.'.pending';
        $stream = @fopen($pending, 'x+b');
        if ($stream === false) { self::deny(); }
        try {
            $offset = 0;
            while ($offset < strlen($payload)) {
                $written = fwrite($stream, substr($payload, $offset));
                if ($written === false || $written === 0) { self::deny(); }
                $offset += $written;
            }
            if (!fflush($stream) || (function_exists('fsync') && !fsync($stream))) { self::deny(); }
        } finally { fclose($stream); }
        // Same-volume hard link publishes atomically and cannot replace an existing name.
        if (!@link($pending, $directory.'/'.$name) || !@unlink($pending)) { self::deny(); }
    }

    private static function deny(): never
    { throw new RuntimeException('Stage16 development backup blocked; retain private partial evidence and review the approved target.'); }
}
