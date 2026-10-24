<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Support\Stage15DevelopmentPlan as Plan;

require_once __DIR__.'/../Support/Stage15DevelopmentPlan.php';

/** Offline declarations and synthetic metadata only; no migration is included. */
final class Stage15DevelopmentPlanTest extends TestCase
{
    private static function state(): array
    {
        $paths = [];
        foreach (Plan::migrationHashes() as $file => $hash) {
            $paths[$file] = Plan::ROOT.'/database/migrations/'.$file;
        }
        return ['root' => Plan::ROOT, 'branch' => 'main', 'head' => Plan::CHECKPOINT,
            'php_version' => '8.4.27', 'laravel_version' => '13.38.0', 'cached_config' => false,
            'schema_dump' => false, 'paths' => $paths, 'hashes' => Plan::migrationHashes()];
    }

    private static function snapshot(): array
    {
        $tables = [];
        foreach (Plan::definitions() as $name => $definition) {
            $tables[$name] = ['ddl' => Plan::expectedDdl($name), 'count' => $name === 'migrations' ? 15 : 0,
                'next_id' => $name === 'migrations' ? 16 : 1];
        }
        $ledger = [];
        foreach (array_keys(Plan::migrationHashes()) as $index => $file) {
            $ledger[] = ['id' => $index + 1, 'migration' => substr($file, 0, -4), 'batch' => 1];
        }
        return ['database' => 'samassmarket_dev_v2', 'tables' => $tables, 'ledger' => $ledger];
    }

    private function blocked(callable $call): void
    {
        try { $call(); self::fail('Unsafe source or synthetic metadata was accepted.'); }
        catch (RuntimeException $error) {
            self::assertSame('Stage 15 development source/offline check blocked; review expected source and metadata.', $error->getMessage());
            self::assertNull($error->getPrevious());
            self::assertStringNotContainsString('synthetic-private-marker', $error->getMessage());
        }
    }

    public function testSourcePlanIsExplicitlyUnreadyAndContainsOnlyOneExactMigrationInvocation(): void
    {
        $plan = Plan::plan(self::state());
        self::assertSame('SOURCE_ONLY_PASS', $plan['status']);
        self::assertTrue($plan['source_only']);
        self::assertFalse($plan['native_ready']);
        self::assertFalse($plan['connection_attempted']);
        self::assertSame('UNKNOWN_INSUFFICIENT_VISIBILITY', $plan['availability']);
        self::assertSame('samassmarket_dev_v2', $plan['database']);
        self::assertSame(Plan::CHECKPOINT, $plan['checkpoint']);
        $argv = ['C:/php84/php.exe', 'artisan', 'migrate', '--database=mysql', '--no-interaction'];
        foreach (array_keys(Plan::migrationHashes()) as $file) { $argv[] = '--path=database/migrations/'.$file; }
        self::assertSame($argv, $plan['future_migrate_argv']);
        self::assertCount(20, $argv);
        foreach (['--force', '--step', '--seed', '--graceful', '--schema-path', 'migrate:fresh', 'migrate:reset', 'migrate:rollback'] as $unsafe) {
            self::assertNotContains($unsafe, $plan['future_migrate_argv']);
        }
        self::assertSame(['C:/php84/php.exe', 'artisan', 'db:seed', '--class=\\DevelopmentStorefrontSeeder', '--database=mysql', '--no-interaction'], $plan['future_seed_argv']);
        self::assertSame(['tables' => 16, 'business_columns' => 109, 'ledger_columns' => 3,
            'secondary_indexes' => 28, 'ledger_rows' => 15, 'batch' => 1, 'ledger_next_id' => 16,
            'business_rows_before_seed' => 0], $plan['expected']);
        self::assertNotEmpty($plan['prerequisites']);
    }

    public function testFixedSourceInspectionMatchesCanonicalMetadataWithoutLoadingApplication(): void
    {
        $actual = Plan::sourceState();
        self::assertMatchesRegularExpression('/^[a-f0-9]{40}$/D', $actual['head']);
        $expected = self::state();
        $expected['head'] = $actual['head'];
        self::assertSame($expected, $actual);
        if ($actual['head'] === Plan::CHECKPOINT) {
            self::assertSame(Plan::plan(self::state()), Plan::plan());
        } else {
            // Later publication does not renew this historical source approval.
            $this->blocked(static fn () => Plan::plan());
        }
        self::assertFalse(class_exists('Illuminate\\Foundation\\Application', false));
        self::assertCount(15, Plan::migrationHashes());
        foreach (Plan::migrationHashes() as $file => $hash) {
            self::assertMatchesRegularExpression('/^2026_10_23_0000(?:0[1-9]|1[0-5])_create_[a-z_]+_table\\.php$/D', $file);
            self::assertSame($hash, hash_file('sha256', Plan::ROOT.'/database/migrations/'.$file));
        }
    }

    public static function unsafeStates(): iterable
    {
        foreach (['root' => 'C:/Users/Nana Kwadwo/Documents/marketsamassgroup', 'branch' => 'feature',
            'head' => str_repeat('0', 40), 'php_version' => '8.3.0', 'laravel_version' => '13.39.0',
            'cached_config' => true, 'schema_dump' => true] as $field => $value) {
            $state = self::state(); $state[$field] = $value; yield $field => [$state];
        }
        foreach (['root', 'branch', 'head', 'php_version', 'laravel_version', 'cached_config', 'schema_dump', 'paths', 'hashes'] as $field) {
            $state = self::state(); unset($state[$field]); yield 'missing '.$field => [$state];
            $state = self::state(); $state[$field] = null; yield 'null '.$field => [$state];
        }
        foreach (['cached_config', 'schema_dump'] as $field) {
            $state = self::state(); $state[$field] = 0; yield 'false type '.$field => [$state];
        }
        $state = self::state(); $state['future_migrate_argv'] = ['migrate:fresh']; yield 'injected command' => [$state];
        $state = self::state(); $state['hashes'][array_key_first($state['hashes'])] = str_repeat('a', 64); yield 'changed hash' => [$state];
        $state = self::state(); $state['hashes'] = array_reverse($state['hashes'], true); yield 'hash order' => [$state];
        $state = self::state(); $state['paths'] = array_reverse($state['paths'], true); yield 'path order' => [$state];
        $state = self::state(); $state['paths'][array_key_first($state['paths'])] = 'synthetic-private-marker'; yield 'foreign path' => [$state];
        $state = self::state(); array_pop($state['paths']); yield 'incomplete paths' => [$state];
        $state = self::state(); $state['paths']['offre.php'] = Plan::ROOT.'/database/migrations/offre.php'; yield 'offre path' => [$state];
    }

    #[DataProvider('unsafeStates')]
    public function testUnsafeSourceStateFailsClosed(array $state): void
    { $this->blocked(static fn () => Plan::plan($state)); }

    public function testCombinedDefinitionsKeepIndependentKnownCompatibilityContracts(): void
    {
        $definitions = Plan::definitions();
        self::assertSame(['categorie', 'client', 'commande', 'information', 'ligne_commande', 'ligne_permission',
            'migrations', 'permission', 'produit', 'role', 'seller', 'similaire', 'transaction', 'type_permission', 'user', 'vue'], array_keys($definitions));
        self::assertSame('int(11) NOT NULL AUTO_INCREMENT', $definitions['produit']['columns']['id']);
        self::assertSame('int(10) unsigned NOT NULL AUTO_INCREMENT', $definitions['migrations']['columns']['id']);
        self::assertSame('int(11) NOT NULL DEFAULT 1', $definitions['client']['columns']['roles']);
        self::assertSame('varchar(100) DEFAULT NULL', $definitions['client']['columns']['profile']);
        self::assertSame('varchar(255) DEFAULT NULL', $definitions['client']['columns']['profil']);
        self::assertSame('varchar(255) DEFAULT NULL', $definitions['transaction']['columns']['stripe_id']);
        self::assertSame('varchar(255) DEFAULT NULL', $definitions['transaction']['columns']['email']);
        self::assertSame('text DEFAULT NULL', $definitions['transaction']['columns']['fichier_preuve']);
        foreach ([['produit', 'prix'], ['commande', 'montant'], ['ligne_commande', 'somligne'], ['transaction', 'montant']] as [$table, $column]) {
            self::assertSame('decimal(18,2) DEFAULT NULL', $definitions[$table]['columns'][$column]);
        }
        self::assertSame(['client_id', 'status', 'id'], $definitions['transaction']['indexes']['transaction_client_id_status_id_index']);
        self::assertSame(['commande_id', 'client_id', 'produit_id'], $definitions['ligne_commande']['indexes']['ligne_commande_commande_id_client_id_produit_id_index']);
        self::assertSame(109, array_sum(array_map(static fn (array $definition): int => count($definition['columns']), array_diff_key($definitions, ['migrations' => true]))));
        self::assertSame(28, array_sum(array_map(static fn (array $definition): int => count($definition['indexes']), $definitions)));
        $this->blocked(static fn () => Plan::expectedDdl('offre'));
    }

    public function testSyntheticFoundationSnapshotIsOnlyOfflineAcceptance(): void
    {
        $result = Plan::verifySnapshot(self::snapshot());
        self::assertSame('OFFLINE_SNAPSHOT_PASS', $result['status']);
        self::assertFalse($result['native_verified']);
        self::assertFalse($result['execution_authorized']);
        self::assertSame('UNKNOWN_INSUFFICIENT_VISIBILITY', $result['availability']);
        self::assertSame(16, $result['tables']); self::assertSame(28, $result['secondary_indexes']);
        self::assertSame(15, $result['ledger_rows']);
        self::assertStringContainsString('cannot prove provenance', $result['limits']);
    }

    public function testOrdinaryShowCreateFormattingDoesNotChangeOfflineDefinition(): void
    {
        $snapshot = self::snapshot();
        foreach ($snapshot['tables'] as $name => &$metadata) {
            $metadata['ddl'] = str_replace(', ', ",\n  ", $metadata['ddl']);
            if ($name !== 'migrations') { $metadata['ddl'] = str_replace(' AUTO_INCREMENT=1 ', ' ', $metadata['ddl']); }
        }
        unset($metadata);
        $snapshot['tables']['client']['ddl'] = str_replace('DEFAULT 1', "DEFAULT '1'", $snapshot['tables']['client']['ddl']);
        self::assertSame('OFFLINE_SNAPSHOT_PASS', Plan::verifySnapshot($snapshot)['status']);
    }

    public static function unsafeSnapshots(): iterable
    {
        $change = static function (callable $mutate): array { $value = self::snapshot(); $mutate($value); return [$value]; };
        yield 'protected target' => $change(static function (&$s) { $s['database'] = 'samassmarketdb'; });
        yield 'other target' => $change(static function (&$s) { $s['database'] = 'synthetic-private-marker'; });
        foreach (['database', 'tables', 'ledger'] as $key) {
            yield 'missing '.$key => $change(static function (&$s) use ($key) { unset($s[$key]); });
            yield 'null '.$key => $change(static function (&$s) use ($key) { $s[$key] = null; });
        }
        yield 'extra provenance claim' => $change(static function (&$s) { $s['native_verified'] = true; });
        yield 'extra table' => $change(static function (&$s) { $s['tables']['offre'] = $s['tables']['role']; ksort($s['tables']); });
        yield 'missing table' => $change(static function (&$s) { unset($s['tables']['user']); });
        yield 'unsorted tables' => $change(static function (&$s) { $s['tables'] = array_reverse($s['tables'], true); });
        yield 'table metadata null' => $change(static function (&$s) { $s['tables']['role'] = null; });
        foreach (['ddl', 'count', 'next_id'] as $key) {
            yield 'missing table '.$key => $change(static function (&$s) use ($key) { unset($s['tables']['role'][$key]); });
        }
        yield 'extra object key' => $change(static function (&$s) { $s['tables']['role']['triggers'] = []; });
        foreach ([['role', 'count', 1], ['role', 'count', '0'], ['role', 'count', 0.0], ['role', 'count', false],
            ['role', 'count', -1], ['role', 'next_id', 2], ['role', 'next_id', '1'],
            ['migrations', 'count', 14], ['migrations', 'next_id', 15], ['migrations', 'next_id', '16']] as $i => [$table, $key, $value]) {
            yield 'numeric '.$i => $change(static function (&$s) use ($table, $key, $value) { $s['tables'][$table][$key] = $value; });
        }
        foreach ([['id', '1'], ['id', 2], ['batch', 2], ['batch', '1'], ['migration', 'offre'], ['migration', 'synthetic-private-marker']] as $i => [$key, $value]) {
            yield 'ledger field '.$i => $change(static function (&$s) use ($key, $value) { $s['ledger'][0][$key] = $value; });
        }
        yield 'ledger missing' => $change(static function (&$s) { array_pop($s['ledger']); });
        yield 'ledger duplicate' => $change(static function (&$s) { $s['ledger'][1] = $s['ledger'][0]; });
        yield 'ledger order' => $change(static function (&$s) { $s['ledger'] = array_reverse($s['ledger']); });
        yield 'ledger extra record' => $change(static function (&$s) { $s['ledger'][] = $s['ledger'][0]; });
        yield 'ledger extra field' => $change(static function (&$s) { $s['ledger'][0]['checksum'] = 'untrusted'; });
        $ddlChanges = [
            'signed IDs' => ['role', 'int(11) NOT NULL AUTO_INCREMENT', 'int(11) unsigned NOT NULL AUTO_INCREMENT'],
            'ledger unsigned' => ['migrations', 'int(10) unsigned', 'int(11)'],
            'decimal precision' => ['transaction', 'decimal(18,2)', 'decimal(10,2)'],
            'decimal float' => ['produit', 'decimal(18,2)', 'double'],
            'nullability' => ['role', '`lib` varchar(255) DEFAULT NULL', '`lib` varchar(255) NOT NULL'],
            'default role' => ['client', 'NOT NULL DEFAULT 1', 'NOT NULL DEFAULT 2'],
            'provider field' => ['transaction', '`stripe_id` varchar(255)', '`stripe_id` int(11)'],
            'long evidence' => ['transaction', '`fichier_preuve` text', '`fichier_preuve` varchar(255)'],
            'index order' => ['transaction', '(`client_id`,`status`,`id`)', '(`status`,`client_id`,`id`)'],
            'index unique' => ['vue', 'KEY `vue_lib_index`', 'UNIQUE KEY `vue_lib_index`'],
            'engine' => ['role', 'ENGINE=InnoDB', 'ENGINE=MyISAM'],
            'collation' => ['role', 'utf8mb4_unicode_ci', 'utf8mb4_general_ci'],
            'counter DDL' => ['role', 'AUTO_INCREMENT=1 ', 'AUTO_INCREMENT=2 '],
            'ledger counter DDL' => ['migrations', 'AUTO_INCREMENT=16 ', 'AUTO_INCREMENT=1 '],
            'foreign constraint' => ['permission', ') ENGINE=', ', FOREIGN KEY (`role_id`) REFERENCES `role` (`id`)) ENGINE='],
            'extra column' => ['role', ') ENGINE=', ', `private_extra` text DEFAULT NULL) ENGINE='],
            'check constraint' => ['role', ') ENGINE=', ', CHECK (`id` > 0)) ENGINE='],
            'primary missing' => ['role', ', PRIMARY KEY (`id`)', ''],
            'column order' => ['role', '`id` int(11) NOT NULL AUTO_INCREMENT, `lib` varchar(255) DEFAULT NULL', '`lib` varchar(255) DEFAULT NULL, `id` int(11) NOT NULL AUTO_INCREMENT'],
        ];
        foreach ($ddlChanges as $name => [$table, $from, $to]) {
            yield 'ddl '.$name => $change(static function (&$s) use ($table, $from, $to) {
                $s['tables'][$table]['ddl'] = str_replace($from, $to, $s['tables'][$table]['ddl']);
            });
        }
        foreach (['; DROP TABLE role', ' -- synthetic-private-marker', ' /* comment */', ' # comment', "\0", str_repeat(' ', 32769)] as $i => $suffix) {
            yield 'unsafe SQL '.$i => $change(static function (&$s) use ($suffix) { $s['tables']['role']['ddl'] .= $suffix; });
        }
    }

    #[DataProvider('unsafeSnapshots')]
    public function testSyntheticSnapshotDriftCannotClaimAcceptance(array $snapshot): void
    { $this->blocked(static fn () => Plan::verifySnapshot($snapshot)); }

    /** A minimal-environment PHP process executes only the audited inert tool. */
    private function child(array $arguments): array
    {
        $environment = [];
        foreach (['SystemRoot', 'WINDIR', 'SystemDrive', 'TEMP', 'TMP'] as $key) {
            $value = getenv($key); if ($value !== false) { $environment[$key] = $value; }
        }
        $process = proc_open([PHP_BINARY, '-d', 'zend.exception_ignore_args=1', '-d', 'display_errors=0', '-d', 'log_errors=0', ...$arguments],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, Plan::ROOT, $environment);
        self::assertIsResource($process); fclose($pipes[0]);
        $out = stream_get_contents($pipes[1]); $error = stream_get_contents($pipes[2]);
        fclose($pipes[1]); fclose($pipes[2]);
        return [proc_close($process), $out, $error];
    }

    public static function validCli(): iterable
    { yield 'default' => [[]]; yield 'check' => [['--check']]; yield 'plan' => [['--plan']]; }

    #[DataProvider('validCli')]
    public function testCliHonorsHistoricalCheckpointWithoutNativeExecution(array $options): void
    {
        [$exit, $out, $error] = $this->child(['tools/stage15-dev-plan.php', ...$options]);
        if (Plan::sourceState()['head'] === Plan::CHECKPOINT) {
            self::assertSame(0, $exit); self::assertSame('', $error);
            self::assertSame(Plan::plan(self::state()), json_decode($out, true, 64, JSON_THROW_ON_ERROR));
        } else {
            self::assertSame(2, $exit); self::assertSame('', $out);
            self::assertSame('Stage 15 development plan blocked; no database connection or execution is available.'.PHP_EOL, $error);
        }
    }

    public static function invalidCli(): iterable
    {
        foreach ([['up'], ['--execute'], ['--force'], ['--snapshot=synthetic-private-marker'], ['--check', '--plan'], ['--plan', 'synthetic-private-marker']] as $i => $options) { yield (string) $i => [$options]; }
    }

    #[DataProvider('invalidCli')]
    public function testUnknownCliInputsStopWithRedactedError(array $options): void
    {
        [$exit, $out, $error] = $this->child(['tools/stage15-dev-plan.php', ...$options]);
        self::assertSame(2, $exit); self::assertSame('', $out);
        self::assertSame('Stage 15 development plan blocked; no database connection or execution is available.'.PHP_EOL, $error);
    }

    public function testCliImportIsDeclarationOnlyWithoutAutoloadOrInputInspection(): void
    {
        $code = 'require "tools/stage15-dev-plan.php"; echo json_encode([class_exists("Tests\\\\Support\\\\Stage15DevelopmentPlan", false), class_exists("Illuminate\\\\Foundation\\\\Application", false), array_values(array_filter(get_included_files(), static fn($p) => str_contains(str_replace("\\\\", "/", $p), "/vendor/") || str_contains($p, ".env")))]);';
        [$exit, $out, $error] = $this->child(['-r', $code]);
        self::assertSame(0, $exit); self::assertSame('', $error);
        self::assertSame([true, false, []], json_decode($out, true, 32, JSON_THROW_ON_ERROR));
    }
}
