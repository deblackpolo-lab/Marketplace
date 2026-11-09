<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\Stage19BackupPlan as Plan;
use App\Support\Stage19DatabaseManifest as Manifest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/** Entirely synthetic archives/receipts; no credentials, filesystem archive IO or process execution. */
final class Stage19BackupPlanTest extends TestCase
{
    private const PRIVATE_DIRECTORY = 'C:/Users/Nana Kwadwo/.codex/backups/samassmarket/stage19b-synthetic-20261109T000000Z';
    private const RECORD_FLAGS = JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;

    public static function contracts(): iterable
    {
        foreach ([Manifest::TEST_DATABASE, Manifest::DEVELOPMENT_DATABASE] as $database) {
            foreach ([Manifest::PRE, Manifest::POST] as $stage) { yield $database.' '.$stage => [$database, $stage]; }
        }
    }

    #[DataProvider('contracts')]
    public function testInertDumpVectorHasFixedIdentityExactTablesAndNoDestructiveOrCredentialArguments(string $database, string $stage): void
    {
        $argv = Plan::dumpArgv($database, $stage, self::PRIVATE_DIRECTORY, true);
        self::assertSame('C:/xampp/mysql/bin/mysqldump.exe', $argv[0]);
        self::assertSame('--defaults-file='.self::PRIVATE_DIRECTORY.'/client.cnf', $argv[1]);
        foreach (['--host=127.0.0.1', '--port=3306', '--protocol=tcp', '--single-transaction', '--quick',
            '--skip-lock-tables', '--skip-add-locks', '--skip-add-drop-table', '--skip-disable-keys',
            '--hex-blob', '--complete-insert', '--order-by-primary', '--no-tablespaces',
            '--skip-triggers', '--skip-events', '--skip-routines'] as $flag) { self::assertContains($flag, $argv); }
        self::assertContains('--user='.($database === Manifest::TEST_DATABASE ? 'samass_stage16_test' : 'samass_dev_v2_setup'), $argv);
        self::assertContains('--result-file='.self::PRIVATE_DIRECTORY.'/backup.sql', $argv);
        $target = array_search($database, $argv, true); self::assertIsInt($target);
        self::assertSame(Manifest::tables($stage), array_slice($argv, $target + 1));
        foreach ($argv as $arg) {
            self::assertDoesNotMatchRegularExpression('/(?:--(?:all-databases|databases|password|force|add-drop-database|lock-all-tables|delete-master-logs)(?:=|$)|--user=(?:root|administrator)$)/i', $arg);
        }
        // This is a vector only: no process, file, backup provenance or restoration claim.
        self::assertFalse(function_exists('stream_socket_client')); self::assertFalse(function_exists('curl_exec'));
    }

    public function testFilesystemAttestationIsRequiredButNotProvenByThisPureFunction(): void
    {
        $this->expectException(RuntimeException::class);
        Plan::dumpArgv(Manifest::TEST_DATABASE, Manifest::PRE, self::PRIVATE_DIRECTORY);
    }

    public function testDumpPlanningItselfRejectsProtectedTargetsAndPartialSchemaModes(): void
    {
        foreach ([['samassmarketdb', Manifest::PRE], ['mysql', Manifest::PRE], ['--all-databases', Manifest::PRE],
            [Manifest::TEST_DATABASE.' --host=outside.invalid', Manifest::PRE],
            [Manifest::TEST_DATABASE, 'post20'], [Manifest::TEST_DATABASE, 'POST21']] as [$database, $stage]) {
            try { Plan::dumpArgv($database, $stage, self::PRIVATE_DIRECTORY, true); self::fail('An unauthorized dump plan was accepted.'); }
            catch (RuntimeException $error) { self::assertStringNotContainsString($database, $error->getMessage()); }
        }
    }

    public static function unsafePaths(): iterable
    {
        foreach (['', 'relative/private', 'C:relative', '../private', 'C:/private/../other', 'C:/private/./archive',
            'C:/private//archive', 'C:/private/--defaults-extra-file=other', 'C:/private/archive:stream',
            'C:/private/archive.', 'C:/private/ archive', 'C:/private/archive ', "C:/private/bad\0path",
            "C:/private/bad\npath", 'C:/private/"quote', '//unrelated-server/share/archive',
            'C:/Users/Nana Kwadwo/Documents/Marketplace',
            'C:/Users/Nana Kwadwo/Documents/Marketplace/private',
            'C:/USERS/NANA KWADWO/DOCUMENTS/MARKETPLACE/private'] as $index => $directory) {
            yield 'path '.$index => [$directory];
        }
    }

    #[DataProvider('unsafePaths')]
    public function testUnsafeOrCanonicalWorkspacePathsCannotDescribeAnExportDestination(string $directory): void
    {
        $this->expectException(RuntimeException::class);
        Plan::dumpArgv(Manifest::TEST_DATABASE, Manifest::PRE, $directory, true);
    }

    #[DataProvider('contracts')]
    public function testCompleteSyntheticArchiveMatchesIndependentReceiptWithoutClaimingNativeProvenance(string $database, string $stage): void
    {
        [$archive, $receipt] = $this->archive($database, $stage);
        $before = $archive;
        $result = Plan::verifyArchive($archive, $receipt, $database, $stage);
        self::assertSame('ARCHIVE_RECEIPT_MATCH', $result['status']);
        self::assertSame(Manifest::totals($stage)['tables'], $result['tables']);
        self::assertSame(Manifest::totals($stage)['columns'], $result['columns']);
        self::assertSame(Manifest::totals($stage)['migrations'], $result['migrations']);
        self::assertTrue($result['caller_provenance_required']); self::assertFalse($result['native_provenance_asserted']);
        self::assertFalse($result['restoration_tested']); self::assertSame($before, $archive);
        self::assertNull($archive['tables']['client_password_reset_tokens']['next_id']);
        if ($stage === Manifest::POST) { self::assertNull($archive['tables']['seller_product']['next_id']); }
        self::assertArrayNotHasKey('rows', $result); self::assertArrayNotHasKey('ddl', $result);
    }

    public function testTypedNullIntegerDecimalAndBinarySafeTextRetainExactBytes(): void
    {
        [$archive, $receipt] = $this->archive(Manifest::TEST_DATABASE, Manifest::PRE);
        $description = $this->position($archive, 'produit', 'description_fr');
        $price = $this->position($archive, 'produit', 'prix');
        $raw = "Synthetic\0line\r\né中\\\"";
        self::assertSame($raw, base64_decode($archive['tables']['produit']['rows'][0][$description]['value'], true));
        self::assertSame('12.30', base64_decode($archive['tables']['produit']['rows'][0][$price]['value'], true));
        self::assertSame(['type' => 'integer', 'value' => '1'], $archive['tables']['produit']['rows'][0][0]);
        self::assertSame(['type' => 'null'], $archive['tables']['produit']['rows'][0][$this->position($archive, 'produit', 'fou_id')]);
        self::assertSame('ARCHIVE_RECEIPT_MATCH', Plan::verifyArchive($archive, $receipt, Manifest::TEST_DATABASE, Manifest::PRE)['status']);
    }

    public function testEmptyTablesRemainInThePostMigrationArchiveAndNullGeneratedMetadataIsPreserved(): void
    {
        [$archive] = $this->archive(Manifest::TEST_DATABASE, Manifest::POST);
        foreach (['commande', 'ligne_commande', 'seller', 'similaire', 'client_password_reset_tokens',
            'seller_product', 'product_stock_movement'] as $table) {
            $archive['tables'][$table]['rows'] = []; $archive['tables'][$table]['count'] = 0;
            $archive['tables'][$table]['next_id'] = in_array($table, ['client_password_reset_tokens', 'seller_product'], true) ? null : 1;
        }
        $archive['tables']['produit']['columns'][0]['GENERATION_EXPRESSION'] = null;
        $receipt = $this->receipt($archive, Manifest::TEST_DATABASE, Manifest::POST);
        $result = Plan::verifyArchive($archive, $receipt, Manifest::TEST_DATABASE, Manifest::POST);
        self::assertSame('ARCHIVE_RECEIPT_MATCH', $result['status']); self::assertSame(21, $result['tables']);
        self::assertSame(0, $receipt['counts']['seller_product']); self::assertSame(0, $receipt['counts']['product_stock_movement']);
        self::assertSame(1, $receipt['next_ids']['product_stock_movement']);
        self::assertNull($archive['tables']['produit']['columns'][0]['GENERATION_EXPRESSION']);
    }

    public function testBigintUnsignedValuesAndCountersAbovePhpIntegerRangeAreComparedWithoutTruncation(): void
    {
        [$archive] = $this->archive(Manifest::TEST_DATABASE, Manifest::POST);
        $archive['tables']['product_stock_movement']['rows'][0][0] = ['type' => 'bytes', 'value' => base64_encode('9223372036854775808')];
        $archive['tables']['product_stock_movement']['next_id'] = '9223372036854775809';
        $receipt = $this->receipt($archive, Manifest::TEST_DATABASE, Manifest::POST);
        self::assertSame('ARCHIVE_RECEIPT_MATCH', Plan::verifyArchive($archive, $receipt, Manifest::TEST_DATABASE, Manifest::POST)['status']);
        self::assertSame('9223372036854775809', $receipt['next_ids']['product_stock_movement']);
    }

    public static function tampering(): iterable
    {
        foreach (['database', 'format', 'missing-table', 'extra-table', 'reordered-tables', 'column-type', 'column-order',
            'column-extra', 'nullable-null', 'integer-noncanonical', 'integer-overflow', 'integer-as-bytes',
            'text-as-integer', 'base64-invalid', 'base64-noncanonical', 'decimal-format', 'row-count', 'ddl-digest',
            'row-digest', 'counter', 'null-auto-counter', 'token-counter', 'metadata-digest', 'receipt-count',
            'receipt-map', 'objects-unverified', 'ledger-name', 'ledger-batch', 'ledger-row-order',
            'duplicate-numeric-key', 'unordered-numeric-key', 'duplicate-email-key', 'counter-not-above-key',
            'sidecar-counter', 'sidecar-primary-key', 'bigint-overflow', 'bigint-counter-noncanonical',
            'generated-expression', 'invalid-utf8'] as $case) { yield $case => [$case]; }
    }

    #[DataProvider('tampering')]
    public function testMalformedMissingExtraOrTamperedContentFailsClosed(string $case): void
    {
        [$archive, $receipt] = $this->archive(Manifest::TEST_DATABASE, Manifest::POST);
        $id = $this->position($archive, 'produit', 'id');
        $name = $this->position($archive, 'produit', 'designation_en');
        switch ($case) {
            case 'database': $archive['database'] = 'samassmarketdb'; break;
            case 'format': $archive['format'] = 'samass-stage18-auth-baseline-v1'; break;
            case 'missing-table': unset($archive['tables']['seller_product']); break;
            case 'extra-table': $archive['tables']['offre'] = $archive['tables']['produit']; break;
            case 'reordered-tables': $archive['tables'] = array_reverse($archive['tables'], true); break;
            case 'column-type': $archive['tables']['seller_product']['columns'][0]['COLUMN_TYPE'] = 'bigint(20) unsigned'; break;
            case 'column-order': $archive['tables']['produit']['columns'] = array_reverse($archive['tables']['produit']['columns']); break;
            case 'column-extra': $archive['tables']['produit']['columns'][0]['unexpected'] = 'metadata'; break;
            case 'nullable-null': $archive['tables']['produit']['rows'][0][$id] = ['type' => 'null']; break;
            case 'integer-noncanonical': $archive['tables']['produit']['rows'][0][$id] = ['type' => 'integer', 'value' => '01']; break;
            case 'integer-overflow': $archive['tables']['produit']['rows'][0][$id] = ['type' => 'integer', 'value' => '2147483648']; break;
            case 'integer-as-bytes': $archive['tables']['produit']['rows'][0][$id] = ['type' => 'bytes', 'value' => base64_encode('1')]; break;
            case 'text-as-integer': $archive['tables']['produit']['rows'][0][$name] = ['type' => 'integer', 'value' => '1']; break;
            case 'base64-invalid': $archive['tables']['produit']['rows'][0][$name]['value'] = '!invalid!'; break;
            case 'base64-noncanonical': $archive['tables']['produit']['rows'][0][$name]['value'] = 'QR=='; break; // Decodes to the same A; only canonical encoding is accepted.
            case 'decimal-format': $archive['tables']['produit']['rows'][0][$this->position($archive, 'produit', 'prix')]['value'] = base64_encode('12.3'); break;
            case 'row-count': ++$archive['tables']['produit']['count']; break;
            case 'ddl-digest': $archive['tables']['produit']['ddl'] .= ' '; break;
            case 'row-digest': $archive['tables']['produit']['rows'][0][$name]['value'] = base64_encode('Changed synthetic value'); break;
            case 'counter': ++$archive['tables']['produit']['next_id']; break;
            case 'null-auto-counter': $archive['tables']['produit']['next_id'] = null; break;
            case 'token-counter': $archive['tables']['client_password_reset_tokens']['next_id'] = 2; break;
            case 'metadata-digest': $receipt['metadata_sha256'] = str_repeat('0', 64); break;
            case 'receipt-count': ++$receipt['counts']['produit']; break;
            case 'receipt-map': unset($receipt['record_sha256']['produit']); break;
            case 'objects-unverified': $receipt['full_objects_verified'] = false; break;
            case 'ledger-name': $archive['tables']['migrations']['rows'][0][1]['value'] = base64_encode('unapproved_migration'); $receipt = $this->receipt($archive, Manifest::TEST_DATABASE, Manifest::POST); break;
            case 'ledger-batch': $archive['tables']['migrations']['rows'][1][2]['value'] = '0'; $receipt = $this->receipt($archive, Manifest::TEST_DATABASE, Manifest::POST); break;
            case 'ledger-row-order': $archive['tables']['migrations']['rows'] = array_reverse($archive['tables']['migrations']['rows']); $receipt = $this->receipt($archive, Manifest::TEST_DATABASE, Manifest::POST); break;
            case 'duplicate-numeric-key': $archive['tables']['produit']['rows'][] = $archive['tables']['produit']['rows'][0]; $archive['tables']['produit']['count'] = 2; $archive['tables']['produit']['next_id'] = 3; $receipt = $this->receipt($archive, Manifest::TEST_DATABASE, Manifest::POST); break;
            case 'unordered-numeric-key': $other = $archive['tables']['produit']['rows'][0]; $other[$id]['value'] = '2'; array_unshift($archive['tables']['produit']['rows'], $other); $archive['tables']['produit']['count'] = 2; $archive['tables']['produit']['next_id'] = 3; $receipt = $this->receipt($archive, Manifest::TEST_DATABASE, Manifest::POST); break;
            case 'duplicate-email-key': $archive['tables']['client_password_reset_tokens']['rows'][] = $archive['tables']['client_password_reset_tokens']['rows'][0]; $archive['tables']['client_password_reset_tokens']['count'] = 2; $receipt = $this->receipt($archive, Manifest::TEST_DATABASE, Manifest::POST); break;
            case 'counter-not-above-key': $archive['tables']['produit']['next_id'] = 1; $receipt = $this->receipt($archive, Manifest::TEST_DATABASE, Manifest::POST); break;
            case 'sidecar-counter': $archive['tables']['seller_product']['next_id'] = 2; break;
            case 'sidecar-primary-key': foreach ($archive['tables']['seller_product']['indexes'] as &$index) { if ($index['INDEX_NAME'] === 'PRIMARY') { $index['COLUMN_NAME'] = 'seller_store_profile_id'; } } unset($index); $receipt = $this->receipt($archive, Manifest::TEST_DATABASE, Manifest::POST); break;
            case 'bigint-overflow': $archive['tables']['product_stock_movement']['rows'][0][0] = ['type' => 'bytes', 'value' => base64_encode('18446744073709551616')]; break;
            case 'bigint-counter-noncanonical': $archive['tables']['product_stock_movement']['next_id'] = '09223372036854775809'; break;
            case 'generated-expression': $archive['tables']['produit']['columns'][0]['GENERATION_EXPRESSION'] = '1 + 1'; $receipt = $this->receipt($archive, Manifest::TEST_DATABASE, Manifest::POST); break;
            case 'invalid-utf8': $archive['tables']['produit']['rows'][0][$name]['value'] = base64_encode("\xff"); break;
        }
        $this->expectException(RuntimeException::class);
        Plan::verifyArchive($archive, $receipt, Manifest::TEST_DATABASE, Manifest::POST);
    }

    public function testEmailCollationOrderingIsBoundToReceiptRatherThanInventedPhpOrdering(): void
    {
        [$archive] = $this->archive(Manifest::DEVELOPMENT_DATABASE, Manifest::PRE);
        $first = $archive['tables']['client_password_reset_tokens']['rows'][0];
        $first[0]['value'] = base64_encode('z-synthetic@example.test');
        $second = $first; $second[0]['value'] = base64_encode('A-synthetic@example.test');
        $archive['tables']['client_password_reset_tokens']['rows'] = [$first, $second];
        $archive['tables']['client_password_reset_tokens']['count'] = 2;
        $receipt = $this->receipt($archive, Manifest::DEVELOPMENT_DATABASE, Manifest::PRE);
        self::assertSame('ARCHIVE_RECEIPT_MATCH', Plan::verifyArchive($archive, $receipt, Manifest::DEVELOPMENT_DATABASE, Manifest::PRE)['status']);
        // The caller must independently attest native collation order; PHP cannot establish it.
        self::assertFalse(Plan::verifyArchive($archive, $receipt, Manifest::DEVELOPMENT_DATABASE, Manifest::PRE)['native_provenance_asserted']);
    }

    private function archive(string $database, string $stage): array
    {
        $spec = Manifest::columns($stage); $keys = Manifest::primaryKeys($stage); $tables = [];
        foreach ($spec as $table => $columns) {
            $metadata = []; $position = 0;
            foreach ($columns as $name => $definition) {
                $text = preg_match('/\A(?:varchar|char|text)/', $definition['type']) === 1;
                $metadata[] = ['TABLE_NAME' => $table, 'COLUMN_NAME' => $name, 'ORDINAL_POSITION' => (string) ++$position,
                    'COLUMN_TYPE' => $definition['type'], 'IS_NULLABLE' => $definition['nullable'] ? 'YES' : 'NO',
                    'COLUMN_DEFAULT' => null, 'EXTRA' => $name === 'id' ? 'auto_increment' : '',
                    'CHARACTER_SET_NAME' => $text ? ($name === 'idempotency_key' ? 'ascii' : 'utf8mb4') : null,
                    'COLLATION_NAME' => $text ? ($name === 'idempotency_key' ? 'ascii_bin' : 'utf8mb4_unicode_ci') : null,
                    'GENERATION_EXPRESSION' => ''];
            }
            $indexes = [$this->index($table, 'PRIMARY', $keys[$table], 1, false)];
            $rows = [];
            if ($table === 'migrations') {
                foreach (Manifest::migrations($stage) as $i => $migration) {
                    $rows[] = [$this->cell($i + 1), $this->cell($migration), $this->cell($i < 15 ? 1 : ($i < 18 ? 2 : ($i < 20 ? 4 : 5)))];
                }
            } else {
                $row = [];
                foreach ($columns as $name => $definition) {
                    $value = $definition['nullable'] ? null : 'Synthetic value';
                    if (preg_match('/\A(?:tinyint|int|bigint)\(/', $definition['type'])) { $value = $definition['nullable'] ? null : 1; }
                    if (in_array($definition['type'], ['timestamp', 'datetime'], true) && !$definition['nullable']) { $value = '2026-11-09 12:00:00'; }
                    if ($name === $keys[$table]) { $value = $name === 'email' ? 'synthetic@example.test' : 1; }
                    if ($table === 'produit' && $name === 'designation_en') { $value = 'A'; }
                    if ($table === 'produit' && $name === 'description_fr') { $value = "Synthetic\0line\r\né中\\\""; }
                    if ($definition['type'] === 'decimal(18,2)') { $value = '12.30'; }
                    if ($name === 'idempotency_key') { $value = '4d529a56-5f2d-4ec8-b7c4-dc886aac673f'; }
                    if ($table === 'product_stock_movement') {
                        $value = match ($name) { 'quantity_before' => 0, 'delta', 'quantity_after' => 2, default => $value };
                    }
                    $row[] = $this->cell($value);
                }
                $rows[] = $row;
            }
            $withoutCounter = in_array($table, ['client_password_reset_tokens', 'seller_product'], true);
            $tables[$table] = ['ddl' => 'CREATE TABLE `'.$table.'` (`'.$keys[$table].'` synthetic) /* INERT SYNTHETIC DDL, NOT EXECUTABLE EVIDENCE */',
                'columns' => $metadata, 'indexes' => $indexes, 'count' => count($rows),
                'next_id' => $withoutCounter ? null : count($rows) + 1, 'rows' => $rows];
        }
        // Synthetic secondary metadata is compared by exact independent digest, not guessed as native schema.
        for ($i = 1; $i <= 35; ++$i) { $tables['categorie']['indexes'][] = $this->index('categorie', sprintf('synthetic_index_%02d', $i), 'id', 1, true); }
        if ($stage === Manifest::POST) {
            $tables['seller_product']['indexes'][] = $this->index('seller_product', 'synthetic_store_product', 'seller_store_profile_id', 1, true);
            foreach (['synthetic_actor', 'synthetic_history', 'synthetic_request'] as $name) {
                $tables['product_stock_movement']['indexes'][] = $this->index('product_stock_movement', $name, 'produit_id', 1, $name !== 'synthetic_request');
            }
        }
        foreach ($tables as &$entry) { usort($entry['indexes'], static fn ($a, $b): int => strcmp($a['INDEX_NAME'], $b['INDEX_NAME']) ?: ((int) $a['SEQ_IN_INDEX'] <=> (int) $b['SEQ_IN_INDEX'])); }
        unset($entry);
        $archive = ['format' => $stage === Manifest::PRE ? 'samass-stage18-auth-baseline-v1' : 'samass-stage19-inventory-baseline-v1',
            'database' => $database, 'tables' => $tables];
        return [$archive, $this->receipt($archive, $database, $stage)];
    }

    private function index(string $table, string $name, string $column, int $sequence, bool $nonUnique): array
    {
        return ['TABLE_NAME' => $table, 'INDEX_NAME' => $name, 'NON_UNIQUE' => $nonUnique ? '1' : '0',
            'SEQ_IN_INDEX' => (string) $sequence, 'COLUMN_NAME' => $column, 'INDEX_TYPE' => 'BTREE', 'SUB_PART' => null, 'COLLATION' => 'A'];
    }

    private function cell(mixed $value): array
    {
        return $value === null ? ['type' => 'null'] : (is_int($value)
            ? ['type' => 'integer', 'value' => (string) $value] : ['type' => 'bytes', 'value' => base64_encode($value)]);
    }

    /** Synthetic independent endpoint for tests only; this is not evidence of native provenance. */
    private function receipt(array $archive, string $database, string $stage): array
    {
        $totals = Manifest::totals($stage);
        $receipt = ['tables' => $totals['tables'], 'columns' => $totals['columns'],
            'primary_indexes' => $totals['primary_indexes'], 'secondary_indexes' => $totals['secondary_indexes'],
            'ledger' => [], 'counts' => [], 'next_ids' => [], 'record_sha256' => [], 'schema_sha256' => [],
            'metadata_sha256' => '', 'full_objects_verified' => true];
        $allColumns = $allIndexes = [];
        foreach ($archive['tables'] as $table => $entry) {
            $records = [];
            foreach ($entry['rows'] as $row) {
                $record = [];
                foreach ($entry['columns'] as $position => $column) {
                    $cell = $row[$position];
                    $record[$column['COLUMN_NAME']] = match ($cell['type']) {
                        'null' => null, 'integer' => (int) $cell['value'], 'bytes' => base64_decode($cell['value'], true),
                    };
                }
                $records[] = $record;
            }
            if ($table === 'migrations') { $receipt['ledger'] = $records; }
            $receipt['counts'][$table] = $entry['count']; $receipt['next_ids'][$table] = $entry['next_id'];
            $receipt['record_sha256'][$table] = hash('sha256', json_encode($records, self::RECORD_FLAGS));
            $receipt['schema_sha256'][$table] = hash('sha256', $entry['ddl']);
            $allColumns = [...$allColumns, ...$entry['columns']];
            foreach ($entry['indexes'] as $index) {
                if ($database === Manifest::TEST_DATABASE) { unset($index['COLLATION']); }
                $allIndexes[] = $index;
            }
        }
        $receipt['metadata_sha256'] = hash('sha256', json_encode([$allColumns, $allIndexes], JSON_THROW_ON_ERROR));
        return $receipt;
    }

    private function position(array $archive, string $table, string $column): int
    {
        $position = array_search($column, array_column($archive['tables'][$table]['columns'], 'COLUMN_NAME'), true);
        if (!is_int($position)) { throw new RuntimeException('Invalid synthetic test column.'); }
        return $position;
    }
}
