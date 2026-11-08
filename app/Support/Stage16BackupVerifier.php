<?php

declare(strict_types=1);

namespace App\Support;

use PDO;
use RuntimeException;
use Throwable;

/** Independent source comparison; no SQL import, restore or migration API. */
final class Stage16BackupVerifier
{
    /** A separately approved read-only PDO snapshot, not a digest read from the archive. */
    public static function sourceSnapshot(PDO $pdo, bool $sellerIntegration = false): array
    {
        $started = false;
        try {
            $identity = Stage16DevelopmentBackup::assertConnection($pdo);
            if ($pdo->inTransaction()) { self::deny(); }
            $pdo->exec('SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ');
            $pdo->exec('SET SESSION TRANSACTION READ ONLY');
            Stage16DevelopmentBackup::assertReadOnly($pdo);
            $pdo->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT, READ ONLY');
            $started = true;
            if (!$pdo->inTransaction()) { self::deny(); }
            $statuses = self::read($pdo, 'SHOW TABLE STATUS FROM `samassmarket_dev_v2`');
            $inventory = [];
            foreach ($statuses as $row) { $inventory[$row['Name']] = $row; }
            ksort($inventory);
            if (array_keys($inventory) !== Stage16DevelopmentBackup::tables($sellerIntegration)
                || count($statuses) !== count(Stage16DevelopmentBackup::tables($sellerIntegration))) { self::deny(); }
            // Different metadata path/order from the producer's per-table projections.
            $allColumns = self::read($pdo, "SELECT * FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = 'samassmarket_dev_v2' ORDER BY TABLE_NAME DESC, ORDINAL_POSITION DESC");
            $allIndexes = self::read($pdo, "SELECT * FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = 'samassmarket_dev_v2' ORDER BY TABLE_NAME DESC, INDEX_NAME DESC, SEQ_IN_INDEX DESC");
            $tables = [];
            foreach (Stage16DevelopmentBackup::tables($sellerIntegration) as $table) {
                $columns = self::selectMetadata($allColumns, $table, Stage16DevelopmentBackup::COLUMN_FIELDS);
                usort($columns, static fn (array $a, array $b): int => (int) $a['ORDINAL_POSITION'] <=> (int) $b['ORDINAL_POSITION']);
                $indexes = self::selectMetadata($allIndexes, $table, Stage16DevelopmentBackup::INDEX_FIELDS);
                usort($indexes, static fn (array $a, array $b): int => strcmp($a['INDEX_NAME'], $b['INDEX_NAME']) ?: ((int) $a['SEQ_IN_INDEX'] <=> (int) $b['SEQ_IN_INDEX']));
                $names = array_column($columns, 'COLUMN_NAME');
                foreach ($names as $name) { if (!preg_match('/\A[a-z_][a-z0-9_]{0,63}\z/D', $name)) { self::deny(); } }
                $selection = '`'.implode('`, `', array_reverse($names)).'`';
                $key = $table === 'client_password_reset_tokens' ? 'email' : 'id';
                $sourceRows = self::read($pdo, 'SELECT '.$selection.' FROM `samassmarket_dev_v2`.`'.$table.'` ORDER BY `'.$key.'` DESC LIMIT 1001');
                $rows = [];
                foreach (array_reverse($sourceRows) as $row) {
                    $encoded = [];
                    if (array_keys($row) !== array_reverse($names)) { self::deny(); }
                    foreach ($names as $name) {
                        $value = $row[$name];
                        if ($value === null) { $encoded[] = ['type' => 'null']; }
                        elseif (is_int($value)) { $encoded[] = ['type' => 'integer', 'value' => (string) $value]; }
                        elseif (is_string($value)) { $encoded[] = ['type' => 'bytes', 'value' => base64_encode($value)]; }
                        else { self::deny(); }
                    }
                    $rows[] = $encoded;
                }
                $ddl = self::read($pdo, 'SHOW CREATE TABLE `samassmarket_dev_v2`.`'.$table.'`');
                if (count($ddl) !== 1 || !is_string($ddl[0]['Create Table'] ?? null)) { self::deny(); }
                $status = $inventory[$table];
                if (($status['Engine'] ?? null) !== 'InnoDB' || ($status['Collation'] ?? null) !== 'utf8mb4_unicode_ci') { self::deny(); }
                $tables[$table] = ['ddl' => $ddl[0]['Create Table'], 'columns' => $columns, 'indexes' => $indexes,
                    'engine' => $status['Engine'], 'collation' => $status['Collation'],
                    'next_id' => $sellerIntegration && $table === 'client_password_reset_tokens' && $status['Auto_increment'] === null ? null : (string) $status['Auto_increment'],
                    'count' => count($rows), 'rows' => $rows];
            }
            // No writer/DDL activity is permitted while producing or verifying the source snapshot.
            $again = self::read($pdo, 'SHOW TABLE STATUS FROM `samassmarket_dev_v2`');
            $stable = [];
            foreach ($again as $status) { $stable[$status['Name']] = [(string) $status['Auto_increment'], $status['Engine'], $status['Collation']]; }
            ksort($stable);
            $first = [];
            foreach ($inventory as $table => $status) { $first[$table] = [(string) $status['Auto_increment'], $status['Engine'], $status['Collation']]; }
            if ($stable !== $first || Stage16DevelopmentBackup::assertConnection($pdo) !== $identity) { self::deny(); }
            foreach ($tables as $table => $entry) {
                $againDdl = self::read($pdo, 'SHOW CREATE TABLE `samassmarket_dev_v2`.`'.$table.'`');
                if (($againDdl[0]['Create Table'] ?? null) !== $entry['ddl']) { self::deny(); }
            }
            Stage16DevelopmentBackup::assertReadOnly($pdo);
            $snapshot = ['format' => $sellerIntegration ? Stage16DevelopmentBackup::SELLER_FORMAT : 'samass-stage16-preauth-v1', 'database' => Stage16DevelopmentBackup::DATABASE, 'tables' => $tables];
            if ($sellerIntegration) { $snapshot['objects'] = Stage16DevelopmentBackup::visibleObjects($pdo); }
            self::assertSnapshot($snapshot);
            $pdo->commit(); $started = false;
            return $snapshot;
        } catch (Throwable) {
            if ($started) { try { if ($pdo->inTransaction()) { $pdo->rollBack(); } } catch (Throwable) {} }
            self::deny();
        }
    }

    /** Caller must supply a genuinely independent, trusted source snapshot. No native provenance is inferred. */
    public static function verify(#[\SensitiveParameter] array $archive, #[\SensitiveParameter] array $independentSource): array
    {
        try {
            self::assertSnapshot($archive); self::assertSnapshot($independentSource);
            if ($archive !== $independentSource) { self::deny(); }
            return ['status' => 'INDEPENDENT_SNAPSHOT_MATCH', 'database' => Stage16DevelopmentBackup::DATABASE,
                'tables' => count($archive['tables']), 'rows' => array_sum(array_column($archive['tables'], 'count')), 'ledger_rows' => $archive['tables']['migrations']['count'], 'native_provenance_asserted' => false,
                'hidden_objects_verified' => false, 'restoration_tested' => false];
        } catch (Throwable) { self::deny(); }
    }

    /** File hashes alone can never produce PASS: source content is always compared. */
    public static function verifyFiles(string $directory, #[\SensitiveParameter] array $independentSource, callable $verifyPrivateDirectory): array
    {
        try {
            $directory = Stage16DevelopmentBackup::privateDirectory($directory, $verifyPrivateDirectory);
            $names = array_values(array_diff(scandir($directory) ?: [], ['.', '..'])); sort($names);
            if ($names !== ['backup.json', 'backup.lock', 'manifest.json']) { self::deny(); }
            $payload = self::privateFile($directory.'/backup.json');
            $manifest = json_decode(self::privateFile($directory.'/manifest.json'), true, 512, JSON_THROW_ON_ERROR);
            $snapshot = json_decode($payload, true, 512, JSON_THROW_ON_ERROR);
            if (!is_array($snapshot) || !is_array($manifest) || $manifest !== Stage16DevelopmentBackup::manifest($snapshot, $payload)) { self::deny(); }
            return self::verify($snapshot, $independentSource);
        } catch (Throwable) { self::deny(); }
    }

    /** Two fixed, format-separated baselines; neither accepts future seller tables or a partial ledger. */
    public static function assertSnapshot(#[\SensitiveParameter] array $snapshot): void
    {
        try {
            $sellerIntegration = ($snapshot['format'] ?? null) === Stage16DevelopmentBackup::SELLER_FORMAT;
            if (array_keys($snapshot) !== ($sellerIntegration ? ['format', 'database', 'tables', 'objects'] : ['format', 'database', 'tables'])
                || !in_array($snapshot['format'], ['samass-stage16-preauth-v1', Stage16DevelopmentBackup::SELLER_FORMAT], true)
                || $snapshot['database'] !== Stage16DevelopmentBackup::DATABASE || !is_array($snapshot['tables'])
                || array_keys($snapshot['tables']) !== Stage16DevelopmentBackup::tables($sellerIntegration)) { self::deny(); }
            if ($sellerIntegration && $snapshot['objects'] !== ['triggers' => 0, 'events' => 0, 'routines' => 0, 'checks' => 0, 'foreign_keys' => 0, 'partitions' => 0]) { self::deny(); }
            $columnsTotal = $secondary = $primary = 0;
            foreach ($snapshot['tables'] as $table => $entry) {
                if (!is_array($entry) || array_keys($entry) !== ['ddl', 'columns', 'indexes', 'engine', 'collation', 'next_id', 'count', 'rows']
                    || !is_string($entry['ddl']) || strlen($entry['ddl']) > 65536 || !str_starts_with($entry['ddl'], 'CREATE TABLE `'.$table.'` (')
                    || $entry['engine'] !== 'InnoDB' || $entry['collation'] !== 'utf8mb4_unicode_ci'
                    || ($sellerIntegration && $table === 'client_password_reset_tokens'
                        ? $entry['next_id'] !== null
                        : (!is_string($entry['next_id']) || !preg_match('/\A[1-9][0-9]*\z/D', $entry['next_id'])))
                    || !is_array($entry['columns']) || !array_is_list($entry['columns']) || $entry['columns'] === []
                    || !is_array($entry['indexes']) || !array_is_list($entry['indexes']) || !is_array($entry['rows']) || !array_is_list($entry['rows'])
                    || !is_int($entry['count']) || $entry['count'] !== count($entry['rows'])) { self::deny(); }
                $expectedCount = match ($table) { 'information' => 1, 'categorie', 'produit' => 3,
                    'migrations' => $sellerIntegration ? 18 : 15, 'client' => $sellerIntegration ? 2 : 0, 'user' => $sellerIntegration ? 1 : 0, default => 0 };
                if ($entry['count'] !== $expectedCount || ($table === 'migrations' && $entry['next_id'] !== ($sellerIntegration ? '19' : '16'))) { self::deny(); }
                if ($sellerIntegration && $table !== 'client_password_reset_tokens' && $entry['next_id'] !== (string) ($expectedCount + 1)) { self::deny(); }
                $columnsTotal += count($entry['columns']);
                $names = [];
                foreach ($entry['columns'] as $index => $column) {
                    self::metadataShape($column, Stage16DevelopmentBackup::COLUMN_FIELDS);
                    if ($column['ORDINAL_POSITION'] !== (string) ($index + 1) || !preg_match('/\A[a-z_][a-z0-9_]{0,63}\z/D', $column['COLUMN_NAME'])
                        || in_array($column['COLUMN_NAME'], $names, true)) { self::deny(); }
                    $names[] = $column['COLUMN_NAME'];
                }
                $keyName = $sellerIntegration && $table === 'client_password_reset_tokens' ? 'email' : 'id';
                if ($names[0] !== $keyName) { self::deny(); }
                $indexNames = []; $previous = null;
                foreach ($entry['indexes'] as $index) {
                    self::metadataShape($index, Stage16DevelopmentBackup::INDEX_FIELDS);
                    if (!in_array($index['COLUMN_NAME'], $names, true) || !preg_match('/\A[1-9][0-9]*\z/D', $index['SEQ_IN_INDEX'])
                        || !in_array($index['NON_UNIQUE'], ['0', '1'], true)) { self::deny(); }
                    $order = [$index['INDEX_NAME'], (int) $index['SEQ_IN_INDEX']];
                    if ($previous !== null && (strcmp($previous[0], $order[0]) > 0 || ($previous[0] === $order[0] && $previous[1] >= $order[1]))) { self::deny(); }
                    $previous = $order;
                    if (!isset($indexNames[$index['INDEX_NAME']])) {
                        $indexNames[$index['INDEX_NAME']] = 0;
                        if ($index['INDEX_NAME'] === 'PRIMARY') {
                            if ($index['NON_UNIQUE'] !== '0' || $index['COLUMN_NAME'] !== $keyName) { self::deny(); }
                            ++$primary;
                        } else {
                            $authUnique = $sellerIntegration && (($table === 'client' && $index['INDEX_NAME'] === 'client_email_unique' && $index['COLUMN_NAME'] === 'email')
                                || ($table === 'user' && $index['INDEX_NAME'] === 'user_login_unique' && $index['COLUMN_NAME'] === 'login'));
                            if ($index['NON_UNIQUE'] !== ($authUnique ? '0' : '1')) { self::deny(); }
                            ++$secondary;
                        }
                    }
                    if (++$indexNames[$index['INDEX_NAME']] !== (int) $index['SEQ_IN_INDEX']) { self::deny(); }
                }
                if (($indexNames['PRIMARY'] ?? null) !== 1) { self::deny(); }
                if ($sellerIntegration && (($table === 'client' && ($indexNames['client_email_unique'] ?? null) !== 1)
                    || ($table === 'user' && ($indexNames['user_login_unique'] ?? null) !== 1))) { self::deny(); }
                $previousId = null;
                foreach ($entry['rows'] as $row) {
                    if (!is_array($row) || !array_is_list($row) || count($row) !== count($names)) { self::deny(); }
                    foreach ($row as $i => $cell) {
                        $value = self::decodeCell($cell);
                        $column = $entry['columns'][$i];
                        if ($value === null && $column['IS_NULLABLE'] !== 'YES') { self::deny(); }
                        $integer = $column['DATA_TYPE'] === 'int' || ($sellerIntegration && $column['DATA_TYPE'] === 'tinyint');
                        if ($value !== null && (($integer && !is_int($value)) || (!$integer && !is_string($value)))) { self::deny(); }
                        if ($column['DATA_TYPE'] === 'decimal' && $value !== null && (!preg_match('/\A-?[0-9]{1,16}\.[0-9]{2}\z/D', $value) || $column['COLUMN_TYPE'] !== 'decimal(18,2)')) { self::deny(); }
                    }
                    $id = self::decodeCell($row[0]);
                    if (!is_int($id) || ($previousId !== null && $id <= $previousId)) { self::deny(); }
                    $previousId = $id;
                }
            }
            if ($columnsTotal !== ($sellerIntegration ? 118 : 112) || $primary !== ($sellerIntegration ? 17 : 16) || $secondary !== ($sellerIntegration ? 30 : 28)) { self::deny(); }
            $ledger = [];
            foreach ($snapshot['tables']['migrations']['rows'] as $row) { $ledger[] = array_map(self::decodeCell(...), $row); }
            $expectedLedger = [];
            foreach (Stage16DevelopmentBackup::migrations($sellerIntegration) as $i => $name) { $expectedLedger[] = [$i + 1, $name, $sellerIntegration && $i >= 15 ? 2 : 1]; }
            if ($ledger !== $expectedLedger) { self::deny(); }
        } catch (Throwable) { self::deny(); }
    }

    private static function decodeCell(mixed $cell): int|string|null
    {
        if (!is_array($cell)) { self::deny(); }
        if ($cell === ['type' => 'null']) { return null; }
        if (array_keys($cell) !== ['type', 'value'] || !is_string($cell['value'])) { self::deny(); }
        if ($cell['type'] === 'integer' && preg_match('/\A(?:0|-?[1-9][0-9]*)\z/D', $cell['value']) && (string) (int) $cell['value'] === $cell['value']) { return (int) $cell['value']; }
        if ($cell['type'] === 'bytes') {
            $decoded = base64_decode($cell['value'], true);
            if ($decoded !== false && base64_encode($decoded) === $cell['value']) { return $decoded; }
        }
        self::deny();
    }

    private static function metadataShape(mixed $row, array $fields): void
    {
        if (!is_array($row) || array_keys($row) !== $fields) { self::deny(); }
        foreach ($row as $value) { if ($value !== null && !is_string($value)) { self::deny(); } }
    }

    private static function selectMetadata(array $rows, string $table, array $fields): array
    {
        $result = [];
        foreach ($rows as $row) {
            if (($row['TABLE_NAME'] ?? null) !== $table) { continue; }
            $selected = [];
            foreach ($fields as $field) {
                if (!array_key_exists($field, $row)) { self::deny(); }
                $selected[$field] = $row[$field] === null ? null : (string) $row[$field];
            }
            $result[] = $selected;
        }
        return $result;
    }

    private static function read(PDO $pdo, string $sql): array
    {
        $statement = $pdo->query($sql);
        if ($statement === false) { self::deny(); }
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    private static function privateFile(string $path): string
    {
        if (is_link($path) || !is_file($path)) { self::deny(); }
        $size = filesize($path);
        if (!is_int($size) || $size < 1 || $size > 16777216) { self::deny(); }
        $content = file_get_contents($path);
        if (!is_string($content) || strlen($content) !== $size) { self::deny(); }
        return $content;
    }

    private static function deny(): never
    { throw new RuntimeException('Stage16 backup verification blocked; retain private evidence and independently inspect the approved source.'); }
}
