<?php

declare(strict_types=1);

namespace App\Support;

use RuntimeException;
use Throwable;

/** Inert plans/content comparison only. Never connects, executes, reads credentials, restores or performs IO. */
final class Stage19BackupPlan
{
    private const COLUMN_FIELDS = ['TABLE_NAME','COLUMN_NAME','ORDINAL_POSITION','COLUMN_TYPE','IS_NULLABLE','COLUMN_DEFAULT','EXTRA','CHARACTER_SET_NAME','COLLATION_NAME','GENERATION_EXPRESSION'];
    private const INDEX_FIELDS = ['TABLE_NAME','INDEX_NAME','NON_UNIQUE','SEQ_IN_INDEX','COLUMN_NAME','INDEX_TYPE','SUB_PART','COLLATION'];
    private const JSON_FLAGS = JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;

    /**
     * The caller must actually verify private ACLs, canonical paths and all reparse/hardlink ancestors,
     * plus a fresh destination so --result-file cannot overwrite existing evidence. Lexical checks
     * cannot discover filesystem aliases, existing files or file ownership.
     * The boolean records that prerequisite; this pure function cannot establish filesystem safety.
     * client.cnf must contain only the private password in a supported client group, no extra options.
     * The account/session/object/quiet-source preflight is separate; these arguments prove none of it.
     * This secondary SQL artifact is NOT independently verified or restoration-tested by this plan.
     */
    public static function dumpArgv(string $database, string $stage, string $privateDirectory,
        bool $privateAclVerified = false): array
    {
        Stage19DatabaseManifest::assertTarget($database);
        $tables = Stage19DatabaseManifest::tables($stage);
        $directory = rtrim(str_replace('\\', '/', $privateDirectory), '/');
        if (!$privateAclVerified || $directory === '' || preg_match('/[\x00-\x1f\x7f<>"|?*]/', $directory)
            || str_contains($directory, '//') || !preg_match('~\A(?:[A-Za-z]:/|/).+\z~D', $directory)) { self::deny(); }
        $parts = explode('/', preg_replace('~\A[A-Za-z]:/~', '', ltrim($directory, '/')));
        foreach ($parts as $part) {
            if ($part === '' || $part === '.' || $part === '..' || str_contains($part, ':')
                || str_starts_with($part, '-') || trim($part) !== $part || str_ends_with($part, '.')) { self::deny(); }
        }
        $canonical = 'c:/users/nana kwadwo/documents/marketplace';
        if ($directory[0] !== '/' && (strtolower($directory) === $canonical
            || str_starts_with(strtolower($directory), $canonical.'/'))) { self::deny(); }
        $account = $database === Stage19DatabaseManifest::TEST_DATABASE ? 'samass_stage16_test' : 'samass_dev_v2_setup';

        return ['C:/xampp/mysql/bin/mysqldump.exe', '--defaults-file='.$directory.'/client.cnf',
            '--host=127.0.0.1', '--port=3306', '--protocol=tcp', '--user='.$account,
            '--single-transaction', '--quick', '--skip-lock-tables', '--skip-add-locks',
            '--skip-add-drop-table', '--skip-disable-keys', '--hex-blob', '--complete-insert',
            '--order-by-primary', '--no-tablespaces', '--skip-comments', '--skip-dump-date',
            '--skip-triggers', '--skip-events', '--skip-routines',
            '--result-file='.$directory.'/backup.sql', $database, ...$tables];
    }

    /**
     * Compare a PRIVATE typed archive to a genuinely independent source receipt.
     * Caller provenance, separate read-only connection, quiet source and object visibility remain
     * mandatory external evidence. Passing arrays cannot prove those properties or a restoration.
     */
    public static function verifyArchive(#[\SensitiveParameter] array $archive,
        #[\SensitiveParameter] array $independentReceipt, string $database, string $stage): array
    {
        try {
            Stage19DatabaseManifest::assertTarget($database);
            $specifications = Stage19DatabaseManifest::columns($stage);
            $names = array_keys($specifications);
            $totals = Stage19DatabaseManifest::totals($stage);
            $keys = Stage19DatabaseManifest::primaryKeys($stage);
            $format = $stage === Stage19DatabaseManifest::PRE
                ? 'samass-stage18-auth-baseline-v1' : 'samass-stage19-inventory-baseline-v1';
            if (array_keys($archive) !== ['format','database','tables'] || $archive['format'] !== $format
                || $archive['database'] !== $database || !is_array($archive['tables'])
                || array_keys($archive['tables']) !== $names || ($independentReceipt['full_objects_verified'] ?? null) !== true) { self::deny(); }
            foreach (['tables','columns','primary_indexes','secondary_indexes'] as $field) {
                if (($independentReceipt[$field] ?? null) !== $totals[$field]) { self::deny(); }
            }
            foreach (['counts','next_ids','record_sha256','schema_sha256'] as $field) {
                if (!is_array($independentReceipt[$field] ?? null) || array_keys($independentReceipt[$field]) !== $names) { self::deny(); }
            }
            $allColumns = $allIndexes = [];
            $primaryCount = $secondaryCount = $rowsTotal = 0;
            $decodedLedger = [];
            foreach ($archive['tables'] as $table => $entry) {
                if (!is_array($entry) || array_keys($entry) !== ['ddl','columns','indexes','count','next_id','rows']
                    || !is_string($entry['ddl']) || !str_starts_with($entry['ddl'], 'CREATE TABLE `'.$table.'` (')
                    || strlen($entry['ddl']) > 65536 || !is_array($entry['columns']) || !array_is_list($entry['columns'])
                    || !is_array($entry['indexes']) || !array_is_list($entry['indexes'])
                    || !is_int($entry['count']) || $entry['count'] < 0 || $entry['count'] > 1000
                    || !is_array($entry['rows']) || !array_is_list($entry['rows']) || count($entry['rows']) !== $entry['count']) { self::deny(); }
                $columns = $specifications[$table];
                if (array_column($entry['columns'], 'COLUMN_NAME') !== array_keys($columns)) { self::deny(); }
                foreach ($entry['columns'] as $index => $metadata) {
                    self::metadata($metadata, self::COLUMN_FIELDS);
                    $name = $metadata['COLUMN_NAME'];
                    if ($metadata['TABLE_NAME'] !== $table || $metadata['ORDINAL_POSITION'] !== (string) ($index + 1)
                        || $metadata['COLUMN_TYPE'] !== $columns[$name]['type']
                        || $metadata['IS_NULLABLE'] !== ($columns[$name]['nullable'] ? 'YES' : 'NO')
                        || !in_array($metadata['GENERATION_EXPRESSION'], ['',null], true)) { self::deny(); }
                }
                $allColumns = [...$allColumns, ...$entry['columns']];
                $indexes = []; $previousIndex = null;
                foreach ($entry['indexes'] as $metadata) {
                    self::metadata($metadata, self::INDEX_FIELDS);
                    if ($metadata['TABLE_NAME'] !== $table || !isset($columns[$metadata['COLUMN_NAME']])
                        || !in_array($metadata['NON_UNIQUE'], ['0','1'], true)
                        || !preg_match('/\A[1-9][0-9]*\z/D', $metadata['SEQ_IN_INDEX'])
                        || $metadata['INDEX_TYPE'] !== 'BTREE') { self::deny(); }
                    $order = [$metadata['INDEX_NAME'], (int) $metadata['SEQ_IN_INDEX']];
                    if ($previousIndex !== null && (strcmp($previousIndex[0], $order[0]) > 0
                        || ($previousIndex[0] === $order[0] && $previousIndex[1] >= $order[1]))) { self::deny(); }
                    $previousIndex = $order;
                    $indexes[$metadata['INDEX_NAME']][] = $metadata;
                    if (count($indexes[$metadata['INDEX_NAME']]) !== (int) $metadata['SEQ_IN_INDEX']) { self::deny(); }
                }
                $primary = $indexes['PRIMARY'] ?? [];
                if (count($primary) !== 1 || $primary[0]['COLUMN_NAME'] !== $keys[$table] || $primary[0]['NON_UNIQUE'] !== '0') { self::deny(); }
                ++$primaryCount; $secondaryCount += count($indexes) - 1;
                foreach ($entry['indexes'] as $metadata) {
                    if ($database === Stage19DatabaseManifest::TEST_DATABASE) { unset($metadata['COLLATION']); }
                    $allIndexes[] = $metadata;
                }
                $counter = $entry['next_id'];
                $withoutCounter = in_array($table, ['client_password_reset_tokens','seller_product'], true);
                if ($withoutCounter) {
                    if ($counter !== null) { self::deny(); }
                } elseif (!self::counter($counter, $table === 'product_stock_movement')) { self::deny(); }
                if ($counter !== $independentReceipt['next_ids'][$table]
                    || $entry['count'] !== $independentReceipt['counts'][$table]
                    || !self::digestMatches($entry['ddl'], $independentReceipt['schema_sha256'][$table])) { self::deny(); }
                $records = []; $seen = []; $previousKey = null;
                foreach ($entry['rows'] as $typed) {
                    if (!is_array($typed) || !array_is_list($typed) || count($typed) !== count($columns)) { self::deny(); }
                    $record = [];
                    foreach (array_keys($columns) as $offset => $column) {
                        $record[$column] = self::cell($typed[$offset], $columns[$column]);
                    }
                    $key = $record[$keys[$table]];
                    if ($table === 'client_password_reset_tokens') {
                        if (!is_string($key) || $key === '' || isset($seen[$key])) { self::deny(); }
                        // MariaDB's Unicode collation order is bound by the independent ordered-record hash,
                        // not invented from PHP byte ordering. No local collation equivalence is asserted.
                        $seen[$key] = true;
                    } else {
                        if ((!is_int($key) && !is_string($key)) || !preg_match('/\A[1-9][0-9]*\z/D', (string) $key)
                            || ($previousKey !== null && self::compareUnsigned((string) $previousKey, (string) $key) >= 0)) { self::deny(); }
                        $previousKey = $key;
                    }
                    $records[] = $record;
                }
                if (!$withoutCounter && $previousKey !== null && self::compareUnsigned((string) $counter, (string) $previousKey) <= 0) { self::deny(); }
                if (!self::digestMatches(json_encode($records, self::JSON_FLAGS), $independentReceipt['record_sha256'][$table])) { self::deny(); }
                if ($table === 'migrations') { $decodedLedger = $records; }
                $rowsTotal += $entry['count'];
            }
            if (count($allColumns) !== $totals['columns'] || $primaryCount !== $totals['primary_indexes']
                || $secondaryCount !== $totals['secondary_indexes']
                || !self::digestMatches(json_encode([$allColumns,$allIndexes], JSON_THROW_ON_ERROR), $independentReceipt['metadata_sha256'] ?? null)) { self::deny(); }
            $migrations = Stage19DatabaseManifest::migrations($stage);
            if (count($decodedLedger) !== count($migrations) || ($independentReceipt['ledger'] ?? null) !== $decodedLedger) { self::deny(); }
            $batch = 0;
            foreach ($decodedLedger as $index => $row) {
                if (array_keys($row) !== ['id','migration','batch'] || $row['id'] !== $index + 1
                    || $row['migration'] !== $migrations[$index] || !is_int($row['batch']) || $row['batch'] < 1 || $row['batch'] < $batch) { self::deny(); }
                $batch = $row['batch'];
            }

            return ['status'=>'ARCHIVE_RECEIPT_MATCH','database'=>$database,'stage'=>$stage,
                'tables'=>$totals['tables'],'columns'=>$totals['columns'],'migrations'=>count($migrations),'records'=>$rowsTotal,
                'caller_provenance_required'=>true,'native_provenance_asserted'=>false,'restoration_tested'=>false];
        } catch (Throwable) { self::deny(); }
    }

    private static function metadata(mixed $row, array $fields): void
    {
        if (!is_array($row) || array_keys($row) !== $fields) { self::deny(); }
        foreach ($row as $value) { if ($value !== null && !is_string($value)) { self::deny(); } }
    }

    private static function cell(mixed $cell, array $column): int|string|null
    {
        if ($cell === ['type'=>'null']) {
            if (!$column['nullable']) { self::deny(); }
            return null;
        }
        if (!is_array($cell) || array_keys($cell) !== ['type','value'] || !is_string($cell['value'])) { self::deny(); }
        if ($cell['type'] === 'integer') {
            $value = $cell['value'];
            if (!preg_match('/\A(?:0|-?[1-9][0-9]*)\z/D', $value) || (string) (int) $value !== $value) { self::deny(); }
            $number = (int) $value;
            $valid = match ($column['type']) {
                'int(11)' => $number >= -2147483648 && $number <= 2147483647,
                'int(10) unsigned' => $number >= 0 && $number <= 4294967295,
                'tinyint(1)' => $number >= -128 && $number <= 127,
                'bigint(20) unsigned' => $number >= 0,
                default => false,
            };
            if (!$valid) { self::deny(); }
            return $number;
        }
        if ($cell['type'] !== 'bytes') { self::deny(); }
        $bytes = base64_decode($cell['value'], true);
        if ($bytes === false || base64_encode($bytes) !== $cell['value']) { self::deny(); }
        if ($column['type'] === 'bigint(20) unsigned') {
            if (!preg_match('/\A[1-9][0-9]*\z/D', $bytes) || self::compareUnsigned($bytes, (string) PHP_INT_MAX) <= 0
                || self::compareUnsigned($bytes, '18446744073709551615') > 0) { self::deny(); }
        } elseif (in_array($column['type'], ['int(11)','int(10) unsigned','tinyint(1)'], true)) { self::deny(); }
        elseif ($column['type'] === 'decimal(18,2)' && !preg_match('/\A-?[0-9]{1,16}\.[0-9]{2}\z/D', $bytes)) { self::deny(); }
        return $bytes;
    }

    private static function compareUnsigned(string $left, string $right): int
    {
        return strlen($left) <=> strlen($right) ?: strcmp($left, $right);
    }

    /** Preserve PDO's lossless BIGINT representation; never cast a counter through a float. */
    private static function counter(mixed $value, bool $unsignedBigint): bool
    {
        if (is_int($value)) { return $value >= 1; }
        return $unsignedBigint && is_string($value) && preg_match('/\A[1-9][0-9]*\z/D', $value) === 1
            && self::compareUnsigned($value, (string) PHP_INT_MAX) > 0
            && self::compareUnsigned($value, '18446744073709551615') <= 0;
    }

    private static function digestMatches(string $value, mixed $digest): bool
    {
        return is_string($digest) && preg_match('/\A[a-f0-9]{64}\z/D', $digest) === 1
            && hash_equals($digest, hash('sha256', $value));
    }

    private static function deny(): never { throw new RuntimeException('Stage19 backup readiness comparison rejected.'); }
}
