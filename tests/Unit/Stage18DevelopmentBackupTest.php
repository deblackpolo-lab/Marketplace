<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\Stage16DevelopmentBackup as Backup;
use App\Support\Stage16BackupVerifier as Verifier;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

require_once __DIR__.'/Stage16DevelopmentBackupTest.php';

/** Constructor-free PDO doubles only; no native connector or existing database. */
final class Stage18DevelopmentBackupTest extends TestCase
{
    public function test_current_authenticated_baseline_is_captured_and_independently_read_without_retargeting_legacy(): void
    {
        $fixture = self::snapshot();
        $producer = new Stage16BackupFakePdo($fixture);
        $reader = new Stage16BackupFakePdo($fixture);
        $archive = Backup::capture($producer, true);
        $source = Verifier::sourceSnapshot($reader, true);
        self::assertSame($fixture, $archive);
        self::assertSame($fixture, $source);
        $result = Verifier::verify($archive, $source);
        self::assertSame(17, $result['tables']);
        self::assertSame(28, $result['rows']);
        self::assertSame(18, $result['ledger_rows']);
        self::assertFalse($result['hidden_objects_verified']);
        self::assertFalse($result['native_provenance_asserted']);
        self::assertFalse($result['restoration_tested']);
        self::assertNull($archive['tables']['client_password_reset_tokens']['next_id']);
        self::assertContains('SELECT * FROM `samassmarket_dev_v2`.`client_password_reset_tokens` ORDER BY `email` ASC LIMIT 1001', $producer->calls);
        self::assertContains('SELECT `created_at`, `token`, `email` FROM `samassmarket_dev_v2`.`client_password_reset_tokens` ORDER BY `email` DESC LIMIT 1001', $reader->calls);
        self::assertContains('SHOW TABLE STATUS FROM `samassmarket_dev_v2`', $reader->calls);
        self::assertNotContains('SHOW TABLE STATUS FROM `samassmarket_dev_v2`', $producer->calls);
        foreach ([...$producer->calls, ...$reader->calls] as $sql) {
            self::assertDoesNotMatchRegularExpression('/\b(?:INSERT INTO|UPDATE .*SET|DELETE FROM|DROP|ALTER|REPAIR|CHECK TABLE|CREATE USER|GRANT)\b/', $sql);
        }
        $legacy = Stage16DevelopmentBackupTest::snapshot();
        self::assertSame($legacy, Backup::capture(new Stage16BackupFakePdo($legacy)));
        self::assertSame(16, Verifier::verify($legacy, $legacy)['tables']);
        self::assertSame(15, count(Backup::MIGRATIONS));
    }

    public function test_explicit_current_mode_does_not_adopt_old_pre_auth_or_future_seller_schema(): void
    {
        $this->blocked(static fn () => Backup::capture(new Stage16BackupFakePdo(Stage16DevelopmentBackupTest::snapshot()), true));
        $this->blocked(static fn () => Backup::capture(new Stage16BackupFakePdo(self::snapshot())));
        $this->blocked(static fn () => Verifier::sourceSnapshot(new Stage16BackupFakePdo(self::snapshot())));
        $future = self::snapshot();
        $future['tables']['seller_application'] = $future['tables']['role'];
        $this->blocked(static fn () => Backup::capture(new Stage16BackupFakePdo($future), true));
    }

    public function test_visible_object_drift_is_rejected_without_claiming_authoritative_visibility(): void
    {
        foreach (['TRIGGERS', 'EVENTS', 'ROUTINES', 'CHECK_CONSTRAINTS', 'REFERENTIAL_CONSTRAINTS', 'PARTITIONS'] as $view) {
            $pdo = new Stage16BackupFakePdo(self::snapshot()); $pdo->visibleObjectCounts[$view] = 1;
            $this->blocked(static fn () => Backup::capture($pdo, true));
            self::assertTrue($pdo->rolledBack);
        }
    }

    #[DataProvider('tampering')]
    public function test_current_contract_rejects_malformed_keys_ledger_money_indexes_and_source_content(string $change): void
    {
        $source = self::snapshot(); $archive = $source;
        switch ($change) {
            case 'format': $archive['format'] = 'samass-stage16-preauth-v1'; break;
            case 'target': $archive['database'] = 'samassmarketdb'; break;
            case 'token_counter': $archive['tables']['client_password_reset_tokens']['next_id'] = '1'; break;
            case 'token_key': $archive['tables']['client_password_reset_tokens']['indexes'][0]['COLUMN_NAME'] = 'token'; break;
            case 'client_counter': $archive['tables']['client']['next_id'] = '4'; break;
            case 'ledger_counter': $archive['tables']['migrations']['next_id'] = '20'; break;
            case 'ledger_batch': $archive['tables']['migrations']['rows'][17][2]['value'] = '1'; break;
            case 'ledger_name': $archive['tables']['migrations']['rows'][17][1]['value'] = base64_encode('unapproved_migration'); break;
            case 'missing_auth_unique': foreach ($archive['tables']['client']['indexes'] as &$index) { if ($index['INDEX_NAME'] === 'client_email_unique') { $index['NON_UNIQUE'] = '1'; } } unset($index); break;
            case 'tinyint_type': $archive['tables']['user']['rows'][0][array_key_last($archive['tables']['user']['columns'])] = ['type' => 'bytes', 'value' => base64_encode('1')]; break;
            case 'precision': foreach ($archive['tables']['produit']['columns'] as &$column) { if ($column['DATA_TYPE'] === 'decimal') { $column['COLUMN_TYPE'] = 'decimal(18,3)'; } } unset($column); break;
            case 'objects': $archive['objects']['routines'] = 1; break;
            case 'record': $archive['tables']['client']['rows'][0][1] = ['type' => 'bytes', 'value' => base64_encode('changed')]; break;
        }
        $this->blocked(static fn () => Verifier::verify($archive, $source));
    }

    public static function tampering(): array
    { return array_map(static fn (string $case): array => [$case], ['format','target','token_counter','token_key','client_counter','ledger_counter','ledger_batch','ledger_name','missing_auth_unique','tinyint_type','precision','objects','record']); }

    public function test_current_private_archive_is_reread_and_compared_to_independent_source(): void
    {
        $directory = sys_get_temp_dir().'/samass-stage18-backup-source-'.bin2hex(random_bytes(8));
        self::assertTrue(mkdir($directory, 0700));
        try {
            $source = self::snapshot();
            $written = Backup::writePrivate($source, $directory, static fn (): bool => true);
            self::assertSame(17, $written['tables']); self::assertSame(28, $written['rows']);
            self::assertSame('INDEPENDENT_SNAPSHOT_MATCH', Verifier::verifyFiles($directory, $source, static fn (): bool => true)['status']);
            $manifest = json_decode((string) file_get_contents($directory.'/manifest.json'), true, 512, JSON_THROW_ON_ERROR);
            self::assertSame('samass-stage18c-manifest-v1', $manifest['format']);
            $tampered = $source; $tampered['tables']['client']['rows'][0][1] = ['type' => 'bytes', 'value' => base64_encode('different-content')];
            $payload = Backup::json($tampered);
            file_put_contents($directory.'/backup.json', $payload);
            file_put_contents($directory.'/manifest.json', Backup::json(Backup::manifest($tampered, $payload)));
            $this->blocked(static fn () => Verifier::verifyFiles($directory, $source, static fn (): bool => true));
        } finally {
            foreach (scandir($directory) ?: [] as $name) { if ($name !== '.' && $name !== '..') { unlink($directory.'/'.$name); } }
            rmdir($directory);
        }
    }

    private function blocked(callable $operation): void
    { try { $operation(); self::fail('Expected fixed-contract rejection.'); } catch (RuntimeException $error) { self::assertStringContainsString('blocked', $error->getMessage()); } }

    public static function snapshot(): array
    {
        $snapshot = Stage16DevelopmentBackupTest::snapshot();
        $snapshot['format'] = Backup::SELLER_FORMAT;
        foreach (['client' => [['email_verified_at','timestamp',true],['auth_status','varchar(20)',false]], 'user' => [['auth_enabled','tinyint(1)',false]]] as $table => $additions) {
            foreach ($additions as [$name,$type,$nullable]) { $snapshot['tables'][$table]['columns'][] = self::column($name, $type, count($snapshot['tables'][$table]['columns']) + 1, $nullable); }
            $name = $table === 'client' ? 'client_email_unique' : 'user_login_unique';
            $field = $table === 'client' ? 'email' : 'login';
            $snapshot['tables'][$table]['indexes'][] = self::index($name, $field);
            usort($snapshot['tables'][$table]['indexes'], static fn (array $a, array $b): int => strcmp($a['INDEX_NAME'], $b['INDEX_NAME']) ?: ((int) $a['SEQ_IN_INDEX'] <=> (int) $b['SEQ_IN_INDEX']));
            $count = $table === 'client' ? 2 : 1;
            $snapshot['tables'][$table]['count'] = $count; $snapshot['tables'][$table]['next_id'] = (string) ($count + 1);
            for ($i = 1; $i <= $count; ++$i) {
                $row = [];
                foreach ($snapshot['tables'][$table]['columns'] as $column) {
                    $value = match (true) {
                        $column['COLUMN_NAME'] === 'id' => $i,
                        $column['COLUMN_NAME'] === 'auth_enabled' => 1,
                        $column['COLUMN_NAME'] === 'auth_status' => $i === 1 ? 'suspended' : 'active',
                        $column['COLUMN_NAME'] === 'email' => 'fixture-'.$i.'@samass.invalid',
                        $column['IS_NULLABLE'] === 'YES' => null,
                        $column['DATA_TYPE'] === 'int' => 1,
                        default => 'fictional-value',
                    };
                    $row[] = self::cell($value);
                }
                $snapshot['tables'][$table]['rows'][] = $row;
            }
            $extra = $table === 'client' ? ",\n  `email_verified_at` timestamp NULL DEFAULT NULL,\n  `auth_status` varchar(20) NOT NULL DEFAULT 'pending',\n  UNIQUE KEY `client_email_unique` (`email`)\n" : ",\n  `auth_enabled` tinyint(1) NOT NULL DEFAULT 0,\n  UNIQUE KEY `user_login_unique` (`login`)\n";
            $snapshot['tables'][$table]['ddl'] = str_replace(') ENGINE=InnoDB', $extra.') ENGINE=InnoDB', $snapshot['tables'][$table]['ddl']);
        }
        foreach (array_slice(Backup::migrations(true), 15) as $i => $name) { $snapshot['tables']['migrations']['rows'][] = [self::cell(16 + $i), self::cell($name), self::cell(2)]; }
        $snapshot['tables']['migrations']['count'] = 18; $snapshot['tables']['migrations']['next_id'] = '19';
        $snapshot['tables']['client_password_reset_tokens'] = ['ddl' => "CREATE TABLE `client_password_reset_tokens` (\n `email` varchar(255) NOT NULL,\n `token` varchar(255) NOT NULL,\n `created_at` timestamp NULL DEFAULT NULL,\n PRIMARY KEY (`email`)\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci", 'columns' => [self::column('email','varchar(255)',1,false),self::column('token','varchar(255)',2,false),self::column('created_at','timestamp',3,true)], 'indexes' => [self::index('PRIMARY','email')], 'engine' => 'InnoDB', 'collation' => 'utf8mb4_unicode_ci', 'next_id' => null, 'count' => 0, 'rows' => []];
        ksort($snapshot['tables']);
        $snapshot['objects'] = ['triggers'=>0,'events'=>0,'routines'=>0,'checks'=>0,'foreign_keys'=>0,'partitions'=>0];
        return $snapshot;
    }

    private static function column(string $name, string $type, int $position, bool $nullable): array
    {
        preg_match('/\A[a-z]+/', $type, $dataType);
        $text = $dataType[0] === 'varchar';
        return array_replace(array_fill_keys(Backup::COLUMN_FIELDS, null), ['COLUMN_NAME'=>$name,'ORDINAL_POSITION'=>(string)$position,'COLUMN_TYPE'=>$type,'DATA_TYPE'=>$dataType[0],'IS_NULLABLE'=>$nullable?'YES':'NO','EXTRA'=>'','CHARACTER_SET_NAME'=>$text?'utf8mb4':null,'COLLATION_NAME'=>$text?'utf8mb4_unicode_ci':null,'GENERATION_EXPRESSION'=>'','COLUMN_COMMENT'=>'']);
    }

    private static function index(string $name, string $column): array
    { return array_combine(Backup::INDEX_FIELDS, [$name,'0','1',$column,null,'A','BTREE','','']); }

    private static function cell(int|string|null $value): array
    { return $value === null ? ['type'=>'null'] : (is_int($value) ? ['type'=>'integer','value'=>(string)$value] : ['type'=>'bytes','value'=>base64_encode($value)]); }
}
