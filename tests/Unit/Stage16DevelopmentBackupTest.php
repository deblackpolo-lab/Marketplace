<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\Stage16BackupVerifier as Verifier;
use App\Support\Stage16DevelopmentBackup as Backup;
use PDO;
use PDOException;
use PDOStatement;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Support\Stage15DevelopmentPlan;

require_once __DIR__.'/../Support/Stage15DevelopmentPlan.php';

final class Stage16DevelopmentBackupTest extends TestCase
{
    private ?string $directory = null;

    protected function tearDown(): void
    {
        if ($this->directory !== null) {
            // Only this test's newly created flat synthetic-artifact directory.
            foreach (scandir($this->directory) ?: [] as $name) {
                if ($name !== '.' && $name !== '..') { unlink($this->directory.'/'.$name); }
            }
            rmdir($this->directory);
        }
        parent::tearDown();
    }

    public function test_producer_and_independent_reader_use_different_queries_and_preserve_every_value(): void
    {
        $fixture = self::snapshot();
        $producer = new Stage16BackupFakePdo($fixture);
        $source = new Stage16BackupFakePdo($fixture);
        $archive = Backup::capture($producer);
        $independent = Verifier::sourceSnapshot($source);
        self::assertSame($fixture, $archive);
        self::assertSame($fixture, $independent);
        self::assertSame('INDEPENDENT_SNAPSHOT_MATCH', Verifier::verify($archive, $independent)['status']);
        self::assertContains('SET SESSION TRANSACTION READ ONLY', $producer->calls);
        self::assertContains('START TRANSACTION WITH CONSISTENT SNAPSHOT, READ ONLY', $source->calls);
        self::assertContains('SHOW TABLE STATUS FROM `samassmarket_dev_v2`', $source->calls);
        self::assertNotContains('SHOW TABLE STATUS FROM `samassmarket_dev_v2`', $producer->calls);
        self::assertFalse($producer->inTransaction());
        self::assertFalse($source->inTransaction());
        self::assertTrue($producer->committed);
        self::assertTrue($source->committed);
        self::assertSame($fixture['tables']['produit']['rows'], $archive['tables']['produit']['rows']);
        foreach ([...$producer->calls, ...$source->calls] as $sql) {
            self::assertDoesNotMatchRegularExpression('/\b(?:INSERT|UPDATE|DELETE|DROP|ALTER|CREATE USER|GRANT)\b/', $sql);
        }
    }

    #[DataProvider('identityFailures')]
    public function test_wrong_actual_connection_stops_before_any_source_table_read(string $field, mixed $value): void
    {
        $pdo = new Stage16BackupFakePdo(self::snapshot());
        $pdo->identity[$field] = $value;
        $this->assertBlocked(static fn () => Backup::capture($pdo));
        self::assertFalse($pdo->transaction);
        foreach ($pdo->calls as $sql) { self::assertStringNotContainsString('information_schema', $sql); }
    }

    public static function identityFailures(): array
    {
        return [['db', 'samassmarketdb'], ['db', 'samass_stage16_auth_test'], ['hostname', 'Other'],
            ['port', 3307], ['version', '10.4.33-MariaDB'], ['account', 'root@localhost'], ['active_role', 'admin'],
            ['charset', 'latin1'], ['collation', 'utf8mb4_general_ci'], ['connection_id', 0],
            ['sql_mode', 'STRICT_TRANS_TABLES'], ['sql_mode', Backup::MODES.',ANSI_QUOTES']];
    }

    #[DataProvider('attributeFailures')]
    public function test_unsafe_pdo_attributes_are_rejected_before_queries(int $attribute, mixed $value): void
    {
        $pdo = new Stage16BackupFakePdo(self::snapshot());
        $pdo->attributes[$attribute] = $value;
        $this->assertBlocked(static fn () => Backup::capture($pdo));
        self::assertSame([], $pdo->calls);
    }

    public static function attributeFailures(): array
    {
        return [[PDO::ATTR_DRIVER_NAME, 'sqlite'], [PDO::ATTR_CONNECTION_STATUS, 'localhost via named pipe'],
            [PDO::ATTR_ERRMODE, PDO::ERRMODE_SILENT], [PDO::ATTR_EMULATE_PREPARES, true],
            [PDO::ATTR_STRINGIFY_FETCHES, true], [PDO::ATTR_PERSISTENT, true]];
    }

    #[DataProvider('badGrants')]
    public function test_privilege_widening_or_wildcard_scope_is_rejected(array $grants): void
    {
        $pdo = new Stage16BackupFakePdo(self::snapshot()); $pdo->grants = $grants;
        $this->assertBlocked(static fn () => Backup::capture($pdo));
        self::assertNotContains('SET SESSION TRANSACTION READ ONLY', $pdo->calls);
    }

    public static function badGrants(): array
    {
        $usage = 'GRANT USAGE ON *.* TO `samass_dev_v2_setup`@`127.0.0.1`';
        $scope = 'GRANT SELECT, INSERT, CREATE, ALTER ON `samassmarket\\_dev\\_v2`.* TO `samass_dev_v2_setup`@`127.0.0.1`';
        return [[[$usage]], [[$scope]], [[$usage, str_replace('\\_', '_', $scope)]],
            [[$usage, str_replace('SELECT, INSERT, CREATE, ALTER', 'ALL PRIVILEGES', $scope)]],
            [[$usage, $scope.' WITH GRANT OPTION']], [[$usage, $scope, $scope]],
            [[$usage, $scope, 'GRANT `administrator` TO `samass_dev_v2_setup`@`127.0.0.1`']]];
    }

    public function test_read_only_mode_must_be_measured_and_existing_transactions_are_not_adopted(): void
    {
        foreach (['transaction', 'ignoreReadOnly'] as $setting) {
            $pdo = new Stage16BackupFakePdo(self::snapshot()); $pdo->{$setting} = true;
            $this->assertBlocked(static fn () => Backup::capture($pdo));
            self::assertFalse($pdo->committed);
        }
    }

    public function test_mid_snapshot_failure_rolls_back_only_its_read_transaction_and_redacts_exception(): void
    {
        $pdo = new Stage16BackupFakePdo(self::snapshot()); $pdo->failureOn = 'SHOW CREATE TABLE';
        try { Backup::capture($pdo); self::fail('Must stop.'); }
        catch (RuntimeException $exception) {
            self::assertStringNotContainsString('private-proof', $exception->getMessage());
            self::assertNull($exception->getPrevious());
        }
        self::assertTrue($pdo->rolledBack);
        self::assertFalse($pdo->inTransaction());
    }

    #[DataProvider('snapshotTampering')]
    public function test_complete_snapshot_comparison_rejects_content_tampering(string $change): void
    {
        $source = self::snapshot(); $archive = $source;
        switch ($change) {
            case 'table': unset($archive['tables']['client']); break;
            case 'extra_table': $archive['tables']['client_password_reset_tokens'] = $archive['tables']['client']; break;
            case 'schema': $archive['tables']['produit']['ddl'] .= ' COMMENT=changed'; break;
            case 'precision': $archive['tables']['produit']['columns'][5]['COLUMN_TYPE'] = 'decimal(17,2)'; break;
            case 'index': $archive['tables']['client']['indexes'][1]['NON_UNIQUE'] = '0'; break;
            case 'index_order': $archive['tables']['client']['indexes'] = array_reverse($archive['tables']['client']['indexes']); break;
            case 'counter': $archive['tables']['produit']['next_id'] = '999'; break;
            case 'type': $archive['tables']['information']['rows'][0][0] = ['type' => 'bytes', 'value' => base64_encode('1')]; break;
            case 'null': $archive['tables']['information']['rows'][0][1] = ['type' => 'null']; break;
            case 'row': $archive['tables']['information']['rows'][0][1]['value'] = base64_encode('changed'); break;
            case 'duplicate': $archive['tables']['categorie']['rows'][1][0]['value'] = '1'; break;
            case 'ledger': $archive['tables']['migrations']['rows'][14][2]['value'] = '2'; break;
            case 'partial_ledger': array_pop($archive['tables']['migrations']['rows']); --$archive['tables']['migrations']['count']; break;
            case 'ledger_counter': $archive['tables']['migrations']['next_id'] = '19'; break;
            case 'noncanonical_integer': $archive['tables']['information']['rows'][0][0]['value'] = '01'; break;
            case 'invalid_base64': $archive['tables']['information']['rows'][0][1]['value'] = 'not-base64!'; break;
            case 'float_money':
                $i = array_search('prix', array_column($archive['tables']['produit']['columns'], 'COLUMN_NAME'), true);
                $archive['tables']['produit']['rows'][0][$i] = ['type' => 'float', 'value' => '12.30']; break;
            case 'database': $archive['database'] = 'samassmarketdb'; break;
        }
        $this->assertBlocked(static fn () => Verifier::verify($archive, $source));
    }

    public static function snapshotTampering(): array
    { return array_map(static fn (string $name): array => [$name], ['table', 'extra_table', 'schema', 'precision', 'index', 'index_order', 'counter', 'type', 'null', 'row', 'duplicate', 'ledger', 'partial_ledger', 'ledger_counter', 'noncanonical_integer', 'invalid_base64', 'float_money', 'database']); }

    public function test_private_archive_requires_acl_attestation_and_never_writes_inside_repository(): void
    {
        $directory = $this->privateDirectory();
        $this->assertBlocked(static fn () => Backup::writePrivate(self::snapshot(), $directory, static fn () => false));
        self::assertSame(['.', '..'], scandir($directory));
        $this->assertBlocked(static fn () => Backup::writePrivate(self::snapshot(), dirname(__DIR__, 2), static fn () => true));
    }

    public function test_private_files_compare_against_independent_source_not_just_recomputed_hashes(): void
    {
        $directory = $this->privateDirectory(); $source = self::snapshot();
        $receipt = Backup::writePrivate($source, $directory, static fn () => true);
        self::assertSame('PRIVATE_ARCHIVE_WRITTEN', $receipt['status']);
        self::assertFalse($receipt['independently_verified']);
        self::assertSame('INDEPENDENT_SNAPSHOT_MATCH', Verifier::verifyFiles($directory, $source, static fn () => true)['status']);
        $archive = $source;
        $archive['tables']['information']['rows'][0][1]['value'] = base64_encode('recomputed-digest-must-not-pass');
        $payload = Backup::json($archive);
        file_put_contents($directory.'/backup.json', $payload);
        file_put_contents($directory.'/manifest.json', Backup::json(Backup::manifest($archive, $payload)));
        $this->assertBlocked(static fn () => Verifier::verifyFiles($directory, $source, static fn () => true));
    }

    public function test_missing_completion_manifest_and_partial_files_are_never_accepted_or_overwritten(): void
    {
        $directory = $this->privateDirectory(); $source = self::snapshot();
        file_put_contents($directory.'/backup.json.pending', '{partial');
        $this->assertBlocked(static fn () => Verifier::verifyFiles($directory, $source, static fn () => true));
        $this->assertBlocked(static fn () => Backup::writePrivate($source, $directory, static fn () => true));
        self::assertSame('{partial', file_get_contents($directory.'/backup.json.pending'));
    }

    public function test_archive_success_does_not_claim_hidden_objects_or_restoration_or_native_test_execution(): void
    {
        $result = Verifier::verify(self::snapshot(), self::snapshot());
        self::assertFalse($result['hidden_objects_verified']);
        self::assertFalse($result['restoration_tested']);
        self::assertFalse($result['native_provenance_asserted']);
        self::assertSame(22, $result['rows']);
    }

    private function privateDirectory(): string
    {
        $this->directory = sys_get_temp_dir().'/samass-stage16-backup-unit-'.bin2hex(random_bytes(8));
        self::assertTrue(mkdir($this->directory, 0700));
        return $this->directory;
    }

    private function assertBlocked(callable $operation): void
    {
        try { $operation(); self::fail('Expected a generic stop.'); }
        catch (RuntimeException $exception) { self::assertStringContainsString('blocked', $exception->getMessage()); }
    }

    public static function snapshot(): array
    {
        $tables = [];
        foreach (Stage15DevelopmentPlan::definitions() as $table => $definition) {
            $columns = [];
            foreach ($definition['columns'] as $name => $type) {
                preg_match('/\A(.+?)(?: DEFAULT NULL| NOT NULL.*)\z/D', $type, $match);
                $columnType = $match[1];
                preg_match('/\A[a-z]+/', $columnType, $dataType);
                $text = in_array($dataType[0], ['varchar', 'text'], true);
                $column = array_fill_keys(Backup::COLUMN_FIELDS, null);
                $column = array_replace($column, ['COLUMN_NAME' => $name, 'ORDINAL_POSITION' => (string) (count($columns) + 1),
                    'COLUMN_TYPE' => $columnType, 'DATA_TYPE' => $dataType[0], 'IS_NULLABLE' => str_contains($type, 'DEFAULT NULL') ? 'YES' : 'NO',
                    'COLUMN_DEFAULT' => str_contains($type, 'DEFAULT 1') ? '1' : null,
                    'EXTRA' => str_contains($type, 'AUTO_INCREMENT') ? 'auto_increment' : '', 'CHARACTER_SET_NAME' => $text ? 'utf8mb4' : null,
                    'COLLATION_NAME' => $text ? 'utf8mb4_unicode_ci' : null, 'GENERATION_EXPRESSION' => '', 'COLUMN_COMMENT' => '']);
                if ($dataType[0] === 'decimal') { $column['NUMERIC_PRECISION'] = '18'; $column['NUMERIC_SCALE'] = '2'; }
                $columns[] = $column;
            }
            $indexes = [];
            foreach (['PRIMARY' => ['id']] + $definition['indexes'] as $index => $names) {
                foreach ($names as $i => $name) {
                    $indexes[] = array_combine(Backup::INDEX_FIELDS, [$index, $index === 'PRIMARY' ? '0' : '1', (string) ($i + 1), $name, null, 'A', 'BTREE', $name === 'id' ? '' : 'YES', '']);
                }
            }
            usort($indexes, static fn (array $a, array $b): int => strcmp($a['INDEX_NAME'], $b['INDEX_NAME']) ?: ((int) $a['SEQ_IN_INDEX'] <=> (int) $b['SEQ_IN_INDEX']));
            $count = match ($table) { 'information' => 1, 'categorie', 'produit' => 3, 'migrations' => 15, default => 0 };
            $rows = [];
            for ($i = 0; $i < $count; ++$i) {
                $row = [];
                foreach ($columns as $column) {
                    $value = match (true) {
                        $column['COLUMN_NAME'] === 'id' => $i + 1,
                        $table === 'migrations' && $column['COLUMN_NAME'] === 'migration' => Backup::MIGRATIONS[$i],
                        $table === 'migrations' && $column['COLUMN_NAME'] === 'batch' => 1,
                        $table === 'information' && $column['COLUMN_NAME'] === 'adresse' => "Fictional café / français / 日本語\0\xff",
                        $column['DATA_TYPE'] === 'decimal' => $i === 0 ? '9999999999999999.99' : '0.00',
                        $column['IS_NULLABLE'] === 'YES' => null,
                        $column['DATA_TYPE'] === 'int' => 1,
                        default => 'fictional',
                    };
                    $row[] = $value === null ? ['type' => 'null'] : (is_int($value) ? ['type' => 'integer', 'value' => (string) $value] : ['type' => 'bytes', 'value' => base64_encode($value)]);
                }
                $rows[] = $row;
            }
            $tables[$table] = ['ddl' => Stage15DevelopmentPlan::expectedDdl($table), 'columns' => $columns, 'indexes' => $indexes,
                'engine' => 'InnoDB', 'collation' => 'utf8mb4_unicode_ci', 'next_id' => (string) ($count + 1), 'count' => $count, 'rows' => $rows];
        }
        return ['format' => 'samass-stage16-preauth-v1', 'database' => Backup::DATABASE, 'tables' => $tables];
    }
}

/** Constructor-free PDO test double: no connector, sockets, credentials or database exists. */
final class Stage16BackupFakePdo extends PDO
{
    public array $calls = [];
    public bool $transaction = false;
    public bool $ignoreReadOnly = false;
    public bool $committed = false;
    public bool $rolledBack = false;
    public ?string $failureOn = null;
    public array $visibleObjectCounts = [];
    private bool $readOnly = false;
    public array $attributes = [PDO::ATTR_DRIVER_NAME => 'mysql', PDO::ATTR_CONNECTION_STATUS => '127.0.0.1 via TCP/IP',
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false, PDO::ATTR_STRINGIFY_FETCHES => false, PDO::ATTR_PERSISTENT => false];
    public array $identity = ['db' => Backup::DATABASE, 'hostname' => 'King', 'port' => 3306, 'version' => '10.4.32-MariaDB',
        'account' => Backup::ACCOUNT, 'active_role' => null, 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci',
        'sql_mode' => Backup::MODES, 'global_mode' => 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION', 'connection_id' => 19];
    public array $grants = ['GRANT USAGE ON *.* TO `samass_dev_v2_setup`@`127.0.0.1`',
        'GRANT SELECT, INSERT, CREATE, ALTER ON `samassmarket\\_dev\\_v2`.* TO `samass_dev_v2_setup`@`127.0.0.1`'];

    public function __construct(private array $snapshot) {}
    public function getAttribute(int $attribute): mixed { return $this->attributes[$attribute] ?? null; }
    public function inTransaction(): bool { return $this->transaction; }
    public function commit(): bool { $this->committed = true; $this->transaction = false; return true; }
    public function rollBack(): bool { $this->rolledBack = true; $this->transaction = false; return true; }
    public function exec(string $statement): int|false
    {
        $this->calls[] = $statement;
        if ($statement === 'SET SESSION TRANSACTION READ ONLY' && !$this->ignoreReadOnly) { $this->readOnly = true; }
        if (str_starts_with($statement, 'START TRANSACTION')) { $this->transaction = true; }
        return 0;
    }
    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false
    {
        $this->calls[] = $query;
        if ($this->failureOn !== null && str_contains($query, $this->failureOn)) { throw new PDOException('private-proof-must-not-be-logged'); }
        if (str_starts_with($query, 'SELECT DATABASE()')) { return new Stage16BackupFakeStatement([$this->identity]); }
        if ($query === 'SHOW GRANTS') { return new Stage16BackupFakeStatement(array_map(static fn (string $grant): array => ['Grants' => $grant], $this->grants)); }
        if (str_starts_with($query, 'SELECT @@SESSION.tx_read_only')) { return new Stage16BackupFakeStatement([['read_only' => (int) $this->readOnly, 'isolation_level' => 'REPEATABLE-READ']]); }
        if (preg_match('/\ASELECT COUNT\(\*\) AS n FROM information_schema\.([A-Z_]+)/', $query, $match)) {
            return new Stage16BackupFakeStatement([['n' => $this->visibleObjectCounts[$match[1]] ?? 0]]);
        }
        $rows = [];
        foreach ($this->snapshot['tables'] as $table => $entry) {
            if (str_contains($query, 'FROM information_schema.TABLES')) {
                $rows[] = ['TABLE_NAME' => $table, 'TABLE_TYPE' => 'BASE TABLE', 'ENGINE' => $entry['engine'], 'TABLE_COLLATION' => $entry['collation'], 'AUTO_INCREMENT' => $entry['next_id']];
            } elseif (str_starts_with($query, 'SHOW TABLE STATUS')) {
                $rows[] = ['Name' => $table, 'Engine' => $entry['engine'], 'Collation' => $entry['collation'], 'Auto_increment' => $entry['next_id']];
            } elseif (str_contains($query, 'FROM information_schema.COLUMNS') || str_contains($query, 'FROM information_schema.STATISTICS')) {
                $key = str_contains($query, '.COLUMNS') ? 'columns' : 'indexes';
                if (str_contains($query, "AND TABLE_NAME = '".$table."'")) { return new Stage16BackupFakeStatement($entry[$key]); }
                if (!str_contains($query, 'AND TABLE_NAME =')) {
                    foreach ($entry[$key] as $row) { $rows[] = ['TABLE_NAME' => $table] + $row; }
                }
            } elseif ($query === 'SHOW CREATE TABLE `samassmarket_dev_v2`.`'.$table.'`') {
                return new Stage16BackupFakeStatement([['Table' => $table, 'Create Table' => $entry['ddl']]]);
            } elseif (str_contains($query, 'FROM `samassmarket_dev_v2`.`'.$table.'` ORDER BY `'.($table === 'client_password_reset_tokens' ? 'email' : 'id').'`')) {
                $names = array_column($entry['columns'], 'COLUMN_NAME');
                foreach ($entry['rows'] as $encoded) {
                    $values = array_map(static fn (array $cell): int|string|null => match ($cell['type']) {
                        'null' => null, 'integer' => (int) $cell['value'], 'bytes' => base64_decode($cell['value']),
                    }, $encoded);
                    $row = array_combine($names, $values);
                    $rows[] = str_contains($query, ' DESC LIMIT 1001') ? array_reverse($row, true) : $row;
                }
                if (str_contains($query, ' DESC LIMIT 1001')) { $rows = array_reverse($rows); }
                return new Stage16BackupFakeStatement($rows);
            }
        }
        if (str_contains($query, 'ORDER BY TABLE_NAME DESC')) { $rows = array_reverse($rows); }
        return new Stage16BackupFakeStatement($rows);
    }
}

final class Stage16BackupFakeStatement extends PDOStatement
{
    public function __construct(private array $rows) {}
    public function fetchAll(int $mode = PDO::FETCH_DEFAULT, mixed ...$args): array { return $this->rows; }
}
