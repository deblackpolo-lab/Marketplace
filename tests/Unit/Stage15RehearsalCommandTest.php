<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Support\Stage15DatabaseAdapter;
use Tests\Support\Stage15DatabaseGuard as Guard;
use Tests\Support\Stage15EvidenceStore;
use Tests\Support\Stage15RehearsalCommand as Command;

require_once dirname(__DIR__).'/Support/Stage15RehearsalCommand.php';

/** All collaborators below are in memory. No PDO, filesystem or native runner. */
final class Stage15RehearsalCommandTest extends TestCase
{
    private const RUN = '20261023T120000Z-aaaaaaaa';

    private static function approval(string $action = 'backup', string $evidenceHash = ''): array
    {
        return [
            'approval_id' => 'synthetic-approved-source-tests', 'run_id' => self::RUN,
            'host' => '127.0.0.1', 'port' => '3306', 'server_version' => '10.4.32-MariaDB',
            'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci',
            'evidence_directory' => 'C:/Users/Nana Kwadwo/.codex/backups/samassmarket/stage15b-'.self::RUN,
            'action' => $action,
            'operations' => match ($action) {
                'backup' => ['connect_backup', 'read_only_snapshot', 'write_private_evidence'],
                'create' => ['connect_writer', 'create_databases', 'write_private_evidence'],
                'restore' => ['connect_writer', 'set_session_sql_mode', 'restore', 'write_private_evidence'],
                'cleanup' => ['connect_backup', 'connect_writer', 'set_session_sql_mode', 'cleanup', 'write_private_evidence'],
            },
            'evidence_sha256' => $evidenceHash,
            'review' => $action === 'cleanup' ? ['human_review_reference' => 'synthetic-review', 'success_sha256' => str_repeat('a', 64), 'test_result_sha256' => str_repeat('b', 64)] : null,
        ];
    }

    private static function environment(): array
    {
        return ['STAGE15_DRIVER_MODE' => 'approved-driver'];
    }

    private static function blocked(callable $operation): RuntimeException
    {
        try {
            $operation();
            self::fail('Unsafe driver input reached an operation.');
        } catch (RuntimeException $exception) {
            self::assertMatchesRegularExpression('/^Stage 15(?: driver)? blocked:/', $exception->getMessage());
            self::assertStringNotContainsString('SYNTHETIC_PRIVATE_FAILURE', $exception->getMessage());
            self::assertNull($exception->getPrevious());

            return $exception;
        }
    }

    public static function unsafeApprovalInputs(): iterable
    {
        foreach ([
            ['host' => 'localhost'], ['host' => '192.0.2.1'], ['port' => '3307'],
            ['server_version' => '10.4.33-MariaDB'], ['charset' => 'latin1'], ['collation' => 'utf8mb4_general_ci'],
            ['approval_id' => ''], ['run_id' => '../other-run'], ['action' => 'migrate'],
            ['operations' => []], ['operations' => ['connect_backup', 'read_only_snapshot', 'write_private_evidence', 'cleanup']],
            ['evidence_directory' => 'C:/Users/Nana Kwadwo/Documents/Marketplace/private'],
            ['evidence_directory' => 'C:/Users/Nana Kwadwo/.codex/backups/samassmarket/stage15b-'.self::RUN.'/../other'],
            ['evidence_sha256' => str_repeat('a', 64)], ['review' => ['human_review_reference' => 'too early']],
        ] as $index => $change) {
            yield 'approval '.$index => [array_replace(self::approval(), $change), self::environment()];
        }
        yield 'extra target name input prohibited' => [self::approval() + ['database' => 'samassmarketdb'], self::environment()];
        foreach (['DATABASE_URL', 'DB_URL', 'DB_HOST', 'MYSQL_HOST', 'MYSQL_PWD', 'APP_CONFIG_CACHE'] as $override) {
            yield 'ambient '.$override => [self::approval(), self::environment() + [$override => 'SYNTHETIC_PRIVATE_FAILURE']];
        }
        yield 'missing execution mode' => [self::approval(), []];
        yield 'pure execution mode' => [self::approval(), ['STAGE15_DRIVER_MODE' => 'pure']];
        yield 'create missing evidence pin' => [self::approval('create'), self::environment()];
        foreach (['port', 'action', 'run_id', 'evidence_directory', 'approval_id'] as $key) {
            yield 'malformed '.$key => [array_replace(self::approval(), [$key => ['SYNTHETIC_PRIVATE_FAILURE']]), self::environment()];
        }
        yield 'malformed mode' => [self::approval(), ['STAGE15_DRIVER_MODE' => ['approved-driver']]];
        $cleanup = self::approval('cleanup', str_repeat('c', 64));
        $cleanup['review'] = null;
        yield 'cleanup requires separate success review' => [$cleanup, self::environment()];
    }

    #[DataProvider('unsafeApprovalInputs')]
    public function testRejectedApprovalCausesZeroStoreConnectionOrDatabaseEffects(array $approval, array $environment): void
    {
        $store = new Stage15MemoryEvidence;
        $connections = 0;
        self::blocked(static function () use ($approval, $environment, $store, &$connections): void {
            $command = new Command($approval, $environment, static function () use (&$connections): never {
                ++$connections;
                throw new RuntimeException('SYNTHETIC_PRIVATE_FAILURE');
            }, $store);
            $command->run('backup');
        });
        self::assertSame(0, $connections);
        self::assertSame([], $store->events);
    }

    public function testConstructorAndApprovalActionMismatchHaveNoSideEffects(): void
    {
        $store = new Stage15MemoryEvidence;
        $connections = 0;
        $command = new Command(self::approval(), self::environment(), static function () use (&$connections): never {
            ++$connections;
            throw new RuntimeException('SYNTHETIC_PRIVATE_FAILURE');
        }, $store);
        self::assertSame([], $store->events);
        self::assertSame(0, $connections);
        self::blocked(static fn () => $command->run('cleanup'));
        self::assertSame([], $store->events);
        self::assertSame(0, $connections);
    }

    public function testPrivateDirectoryRejectionIsRedactedAndPrecedesConnection(): void
    {
        $store = new Stage15MemoryEvidence;
        $store->privateFailure = true;
        $connections = 0;
        $command = new Command(self::approval(), self::environment(), static function () use (&$connections): never {
            ++$connections;
            throw new RuntimeException('SYNTHETIC_PRIVATE_FAILURE');
        }, $store);
        self::blocked(static fn () => $command->run('backup'));
        self::assertSame(0, $connections);
        self::assertSame([], $store->files);
    }

    private static function json(array $value): string
    {
        return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }

    private static function archive(): array
    {
        $tables = [];
        foreach (Command::definitions() as $table => $definition) {
            $rows = [];
            $count = ['categorie' => 3, 'information' => 1, 'migrations' => 6, 'produit' => 3][$table] ?? 0;
            for ($id = 1; $id <= $count; ++$id) {
                $row = array_fill_keys(array_keys($definition['columns']), null);
                $row['id'] = $id;
                if ($table === 'migrations') {
                    $row['migration'] = pathinfo(array_keys(Guard::MIGRATIONS)[$id - 1], PATHINFO_FILENAME);
                    $row['batch'] = $id;
                }
                if ($table === 'categorie') { $row['libelle_fr'] = 'Essai é / '.$id; }
                if ($table === 'information') { $row['slogan'] = "Synthetic path/é and quote '); DROP DATABASE other; --"; }
                if ($table === 'produit') { $row['prix'] = '15000.00'; }
                $rows[] = $row;
            }
            $counter = (string) ($count + 1);
            $tables[$table] = ['create' => Command::renderTable($table, $counter), 'counter' => $counter, 'rows' => $rows];
        }

        return ['format' => 'samass-stage15-v1', 'run_id' => self::RUN, 'source' => 'samassmarketdb', 'tables' => $tables];
    }

    private static function manifest(array $archive): array
    {
        $snapshot = [];
        foreach ($archive['tables'] as $table => $entry) {
            $snapshot[$table] = Guard::snapshotDigest($entry['create'], $entry['rows']);
        }

        return ['backup_reference' => self::RUN.'/archive.json', 'restoration_reference' => self::RUN.'/restore', 'tables' => ['categorie', 'client', 'information', 'migrations', 'produit', 'seller', 'similaire'], 'snapshot' => $snapshot];
    }

    private static function evidence(?array $archive = null, ?array $manifest = null): Stage15MemoryEvidence
    {
        $archive ??= self::archive();
        $manifest ??= self::manifest($archive);
        $store = new Stage15MemoryEvidence;
        $store->files['archive.json'] = self::json($archive);
        $store->files['manifest.json'] = self::json($manifest);
        $store->files['checksums.json'] = self::json(['run_id' => self::RUN, 'archive_sha256' => hash('sha256', $store->files['archive.json']), 'manifest_sha256' => hash('sha256', $store->files['manifest.json'])]);

        return $store;
    }

    public function testNativeAdaptersRefusePureRunnerBeforeAnyNativeOperation(): void
    {
        self::assertTrue(defined('STAGE15_SOURCE_ONLY') && STAGE15_SOURCE_ONLY);
        if (!defined('STAGE15_DRIVER_NATIVE_ENABLED')) { define('STAGE15_DRIVER_NATIVE_ENABLED', true); }
        self::assertTrue(STAGE15_DRIVER_NATIVE_ENABLED, 'A nominal native flag must not override the immutable pure gate.');
        self::blocked(static fn () => new \Tests\Support\Stage15NativeDatabaseAdapter('writer', null, []));
        $store = new \Tests\Support\Stage15NativeEvidenceStore;
        self::blocked(static fn () => $store->assertPrivateDirectory('SYNTHETIC_PRIVATE_FAILURE', true));
    }

    public function testValidArchiveRendersOnlyKnownSevenTablePlans(): void
    {
        $archive = self::archive();
        $plans = Command::validateArchive($archive, self::manifest($archive));
        self::assertSame(['categorie', 'client', 'information', 'migrations', 'produit', 'seller', 'similaire'], array_keys($plans));
        foreach ($plans as $table => $plan) {
            self::assertSame($archive['tables'][$table]['counter'], $plan['counter']);
            self::assertStringStartsWith('CREATE TABLE `'.$table.'` (', $plan['sql']);
            self::assertStringNotContainsString(';', $plan['sql']);
            self::assertStringNotContainsString('DROP DATABASE', $plan['sql']);
        }
    }

    public static function maliciousArchiveCases(): iterable
    {
        foreach (['; DROP DATABASE `samassmarketdb`', ' /* synthetic */', '-- synthetic', "\0", ' AS SELECT * FROM unrelated'] as $index => $suffix) {
            $archive = self::archive();
            $archive['tables']['information']['create'] .= $suffix;
            yield 'extra SQL '.$index => [$archive, self::manifest($archive)];
        }
        foreach ([
            ['ENGINE=InnoDB', 'ENGINE=MyISAM'],
            ['COLLATE=utf8mb4_unicode_ci', 'COLLATE=utf8mb4_general_ci'],
            ['`information`', '`unrelated`.`information`'],
            ['`information`', '`offre`'],
            ['`id` int(11)', '`id` bigint(20)'],
            ['`id` int(11)', '`id` int(11) unsigned'],
            ['PRIMARY KEY (`id`)', 'PRIMARY KEY (`id`), CONSTRAINT `x` FOREIGN KEY (`id`) REFERENCES `client` (`id`)'],
            ['`adresse` varchar(255)', '`adresse` varchar(256)'],
        ] as $index => [$search, $replacement]) {
            $archive = self::archive();
            $archive['tables']['information']['create'] = str_replace($search, $replacement, $archive['tables']['information']['create']);
            yield 'DDL semantics '.$index => [$archive, self::manifest($archive)];
        }
        foreach ([
            'missing column' => static function (array &$row): void { unset($row['adresse']); },
            'extra column' => static function (array &$row): void { $row['unknown'] = null; },
            'string id' => static function (array &$row): void { $row['id'] = '1'; },
            'zero id' => static function (array &$row): void { $row['id'] = 0; },
            'unsigned substitution' => static function (array &$row): void { $row['id'] = 2147483648; },
            'nested value' => static function (array &$row): void { $row['slogan'] = ['unexpected']; },
            'boolean value' => static function (array &$row): void { $row['slogan'] = true; },
            'oversized varchar' => static function (array &$row): void { $row['adresse'] = str_repeat('é', 256); },
            'invalid UTF8' => static function (array &$row): void { $row['slogan'] = "\xff"; },
        ] as $case => $mutate) {
            $archive = self::archive();
            $mutate($archive['tables']['information']['rows'][0]);
            // Invalid UTF-8 cannot be JSON digested; preserve original evidence to
            // ensure rejection is still before any connection/operation.
            yield $case => [$archive, $case === 'invalid UTF8' ? self::manifest(self::archive()) : self::manifest($archive)];
        }
        foreach (['duplicate IDs', 'reversed IDs', 'counter does not exceed ids', 'counter payload', 'counter metadata disagreement', 'decimal float', 'decimal overflow', 'date incompatible with strict mode', 'missing table', 'extra table', 'foreign source', 'archive hash mismatch', 'counter hash mismatch', 'foreign run', 'manifest provenance', 'manifest count'] as $case) {
            $archive = self::archive();
            $manifest = null;
            switch ($case) {
                case 'duplicate IDs': $archive['tables']['categorie']['rows'][1]['id'] = 1; break;
                case 'reversed IDs': $archive['tables']['categorie']['rows'] = array_reverse($archive['tables']['categorie']['rows']); break;
                case 'counter does not exceed ids': $archive['tables']['categorie']['counter'] = '1'; $archive['tables']['categorie']['create'] = Command::renderTable('categorie', '1'); break;
                case 'counter payload': $archive['tables']['categorie']['counter'] = '4;DROP'; break;
                case 'counter metadata disagreement': $archive['tables']['categorie']['counter'] = '5'; break;
                case 'decimal float': $archive['tables']['produit']['rows'][0]['prix'] = 15000.0; break;
                case 'decimal overflow': $archive['tables']['produit']['rows'][0]['prix'] = '10000000000000000.00'; break;
                case 'date incompatible with strict mode': $archive['tables']['produit']['rows'][0]['dateent'] = '2026-02-30'; break;
                case 'missing table': unset($archive['tables']['seller']); break;
                case 'extra table': $archive['tables']['offre'] = $archive['tables']['information']; break;
                case 'foreign source': $archive['source'] = 'unrelated'; break;
                case 'archive hash mismatch': $manifest = self::manifest($archive); $archive['tables']['information']['rows'][0]['slogan'] = 'changed'; break;
                case 'counter hash mismatch': $manifest = self::manifest($archive); $archive['tables']['information']['counter'] = '3'; $archive['tables']['information']['create'] = Command::renderTable('information', '3'); break;
                case 'foreign run': $archive['run_id'] = '20261023T120000Z-bbbbbbbb'; break;
                case 'manifest provenance': $manifest = self::manifest($archive); $manifest['backup_reference'] = 'different/archive.json'; break;
                case 'manifest count': $manifest = self::manifest($archive); ++$manifest['snapshot']['information']['count']; break;
            }
            $manifest ??= self::manifest($archive);
            yield $case => [$archive, $manifest];
        }
    }

    #[DataProvider('maliciousArchiveCases')]
    public function testMaliciousArchiveCannotProduceExecutablePlans(array $archive, array $manifest): void
    {
        self::blocked(static fn () => Command::validateArchive($archive, $manifest));
    }

    private static function world(): Stage15MemoryDatabaseWorld
    {
        return new Stage15MemoryDatabaseWorld(self::archive()['tables']);
    }

    private static function command(string $action, Stage15MemoryEvidence $store, Stage15MemoryDatabaseWorld $world, ?array $review = null): Command
    {
        $approval = self::approval($action, $action === 'backup' ? '' : hash('sha256', $store->files['checksums.json']));
        if ($review !== null) { $approval['review'] = $review; }

        return new Command($approval, self::environment(), $world->connect(...), $store);
    }

    private static function createdReceipts(Stage15MemoryEvidence $store): void
    {
        $targets = ['samass_stage15_rehearsal', 'samass_stage15_restore'];
        $store->files['created.json'] = self::json(['run_id' => self::RUN, 'targets' => $targets]);
        foreach ($targets as $index => $target) {
            $store->files['created-'.$index.'.json'] = self::json(['run_id' => self::RUN, 'database' => $target]);
        }
    }

    public function testBackupUsesOnlyReadOnlyProfileAndIndependentSnapshotReads(): void
    {
        $world = self::world();
        $before = $world->tables;
        $store = new Stage15MemoryEvidence;
        $result = self::command('backup', $store, $world)->run('backup');
        self::assertSame('backup', $result['action']);
        self::assertSame(7, $result['tables']);
        self::assertSame([['backup', 'samassmarketdb']], $world->connections);
        self::assertSame(['SET TRANSACTION ISOLATION LEVEL REPEATABLE READ', 'START TRANSACTION WITH CONSISTENT SNAPSHOT, READ ONLY', 'COMMIT'], $world->executedSql());
        self::assertSame($before, $world->tables);
        $archive = json_decode($store->files['archive.json'], true, 128, JSON_THROW_ON_ERROR);
        $manifest = json_decode($store->files['manifest.json'], true, 128, JSON_THROW_ON_ERROR);
        self::assertCount(7, Command::validateArchive($archive, $manifest));
        self::assertSame(hash('sha256', $store->files['checksums.json']), $result['evidence_sha256']);
        self::assertGreaterThanOrEqual(2, count(array_filter($world->events, static fn (array $event): bool => $event[0] === 'query' && $event[3] === 'SELECT * FROM `categorie` ORDER BY `id`')));
        self::assertSame(1, $world->adapters[0]->closed);
    }

    public function testBackupDriftRollsBackReadOnlySnapshotAndWritesNoEvidence(): void
    {
        $world = self::world();
        $reads = 0;
        $world->queryOverride = static function (string $sql) use (&$reads, $world): ?array {
            if ($sql === 'SELECT * FROM `information` ORDER BY `id`' && ++$reads === 2) {
                $rows = $world->tables['samassmarketdb']['information']['rows'];
                $rows[0]['slogan'] = 'synthetic source drift';

                return $rows;
            }

            return null;
        };
        $store = new Stage15MemoryEvidence;
        self::blocked(static fn () => self::command('backup', $store, $world)->run('backup'));
        self::assertSame([], $store->files);
        self::assertContains('ROLLBACK', $world->executedSql());
        self::assertSame([], array_filter($world->executedSql(), static fn (string $sql): bool => str_starts_with($sql, 'CREATE') || str_starts_with($sql, 'DROP')));
    }

    public function testBackupStoreFailureRetainsAlreadyWrittenEvidenceWithoutCleanup(): void
    {
        $world = self::world();
        $store = new Stage15MemoryEvidence;
        $store->failWrite = 'manifest.json';
        self::blocked(static fn () => self::command('backup', $store, $world)->run('backup'));
        self::assertArrayHasKey('archive.json', $store->files);
        self::assertArrayNotHasKey('checksums.json', $store->files);
        self::assertSame([['backup', 'samassmarketdb']], $world->connections);
    }

    public function testCreateRequiresVerifiedEvidenceAndRecordsOnlyTwoExactTargets(): void
    {
        $world = self::world();
        $store = self::evidence();
        $result = self::command('create', $store, $world)->run('create');
        self::assertSame(['action' => 'create', 'databases' => 2], $result);
        self::assertSame([['writer', null]], $world->connections);
        self::assertSame(['CREATE DATABASE `samass_stage15_rehearsal` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci', 'CREATE DATABASE `samass_stage15_restore` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'], $world->executedSql());
        self::assertSame(['run_id' => self::RUN, 'targets' => ['samass_stage15_rehearsal', 'samass_stage15_restore']], json_decode($store->files['created.json'], true, 32, JSON_THROW_ON_ERROR));
        self::assertArrayHasKey('creation-intent.json', $store->files);
        self::assertArrayHasKey('created-0.json', $store->files);
        self::assertArrayHasKey('created-1.json', $store->files);
    }

    public function testMidCreateFailureRetainsFirstTargetAndPreventsAutomaticRepairOrCleanup(): void
    {
        $world = self::world();
        $world->executeOverride = static function (string $sql): ?int {
            if (str_starts_with($sql, 'CREATE DATABASE `samass_stage15_restore`')) {
                throw new RuntimeException('SYNTHETIC_PRIVATE_FAILURE');
            }

            return null;
        };
        $store = self::evidence();
        self::blocked(static fn () => self::command('create', $store, $world)->run('create'));
        self::assertArrayHasKey('samass_stage15_rehearsal', $world->tables);
        self::assertArrayNotHasKey('samass_stage15_restore', $world->tables);
        self::assertArrayHasKey('created-0.json', $store->files);
        self::assertArrayNotHasKey('created.json', $store->files);
        self::assertSame([], array_filter($world->executedSql(), static fn (string $sql): bool => str_starts_with($sql, 'DROP')));
        $attempts = count($world->executedSql());
        self::blocked(static fn () => self::command('create', $store, $world)->run('create'));
        self::assertCount($attempts, $world->executedSql());
    }

    public function testExclusiveIntentFailurePreventsAnyCreation(): void
    {
        $world = self::world();
        $store = self::evidence();
        $store->failWrite = 'creation-intent.json';
        self::blocked(static fn () => self::command('create', $store, $world)->run('create'));
        self::assertSame([], $world->executedSql());
        self::assertSame(['samassmarketdb'], array_keys($world->tables));
    }

    public static function evidenceTampering(): iterable
    {
        yield 'archive bytes' => ['archive.json'];
        yield 'manifest bytes' => ['manifest.json'];
        yield 'checksum run' => ['checksums.json'];
    }

    #[DataProvider('evidenceTampering')]
    public function testEvidenceTamperingStopsBeforeConnector(string $file): void
    {
        $world = self::world();
        $store = self::evidence();
        $approval = self::approval('create', hash('sha256', $store->files['checksums.json']));
        $store->files[$file] .= ' ';
        $command = new Command($approval, self::environment(), $world->connect(...), $store);
        self::blocked(static fn () => $command->run('create'));
        self::assertSame([], $world->connections);
        self::assertSame([], $world->executedSql());
    }

    public function testRestoreUsesOneStrictSessionPreparedRowsAndPreservesSource(): void
    {
        $world = self::world();
        $before = $world->tables['samassmarketdb'];
        $world->tables['samass_stage15_rehearsal'] = [];
        $world->tables['samass_stage15_restore'] = [];
        $store = self::evidence();
        self::createdReceipts($store);
        $result = self::command('restore', $store, $world)->run('restore');
        self::assertSame(['action' => 'restore', 'tables' => 7], $result);
        self::assertSame([['writer', 'samass_stage15_restore']], $world->connections);
        self::assertSame(Guard::SESSION_MODE_STATEMENT, $world->executedSql()[0]);
        self::assertSame(1, count(array_filter($world->executedSql(), static fn (string $sql): bool => $sql === Guard::SESSION_MODE_STATEMENT)));
        self::assertSame($before, $world->tables['samassmarketdb']);
        self::assertSame($before, $world->tables['samass_stage15_restore']);
        self::assertArrayHasKey('restoreverified.json', $store->files);
        $preparedQuote = false;
        foreach ($world->events as $event) {
            if ($event[0] === 'execute' && str_starts_with($event[3], 'INSERT')) {
                self::assertStringNotContainsString('DROP DATABASE other', $event[3]);
                foreach ($event[4] as $binding) {
                    $preparedQuote = $preparedQuote || (is_string($binding) && str_contains($binding, 'DROP DATABASE other'));
                }
            }
        }
        self::assertTrue($preparedQuote, 'SQL-like text must remain a prepared value, never replayed SQL.');
    }

    public function testRestoreRequiresBothCreationReceiptsBeforeConnecting(): void
    {
        $world = self::world();
        $store = self::evidence();
        self::createdReceipts($store);
        unset($store->files['created-1.json']);
        self::blocked(static fn () => self::command('restore', $store, $world)->run('restore'));
        self::assertSame([], $world->connections);
    }

    public function testWrongIdentityOrActiveRolePreventsSessionSetAndTableWrites(): void
    {
        foreach ([['db' => 'samassmarketdb'], ['port' => '3307'], ['version' => '10.4.33-MariaDB'], ['active_role' => 'synthetic_role'], ['account' => 'root@127.0.0.1']] as $change) {
            $world = self::world();
            $world->identityOverride = $change;
            $store = self::evidence();
            self::createdReceipts($store);
            self::blocked(static fn () => self::command('restore', $store, $world)->run('restore'));
            self::assertSame([], $world->executedSql());
            self::assertSame([['writer', 'samass_stage15_restore']], $world->connections);
            self::assertSame(1, $world->adapters[0]->closed);
        }
    }

    public function testFailureToEstablishStrictModePreventsAnyRestoreDdl(): void
    {
        $world = self::world();
        $world->tables['samass_stage15_rehearsal'] = [];
        $world->tables['samass_stage15_restore'] = [];
        $world->executeOverride = static fn (string $sql): ?int => $sql === Guard::SESSION_MODE_STATEMENT ? 0 : null;
        $store = self::evidence();
        self::createdReceipts($store);
        self::blocked(static fn () => self::command('restore', $store, $world)->run('restore'));
        self::assertSame([Guard::SESSION_MODE_STATEMENT], $world->executedSql());
        self::assertArrayNotHasKey('restoreverified.json', $store->files);
    }

    public function testPartialRestoreFailureRetainsCreatedTablesAndEvidence(): void
    {
        $world = self::world();
        $world->tables['samass_stage15_rehearsal'] = [];
        $world->tables['samass_stage15_restore'] = [];
        $world->executeOverride = static function (string $sql): ?int {
            if (str_starts_with($sql, 'CREATE TABLE `client`')) { throw new RuntimeException('SYNTHETIC_PRIVATE_FAILURE'); }

            return null;
        };
        $store = self::evidence();
        self::createdReceipts($store);
        self::blocked(static fn () => self::command('restore', $store, $world)->run('restore'));
        self::assertArrayHasKey('categorie', $world->tables['samass_stage15_restore']);
        self::assertArrayHasKey('archive.json', $store->files);
        self::assertArrayNotHasKey('restoreverified.json', $store->files);
        self::assertSame([], array_filter($world->executedSql(), static fn (string $sql): bool => str_starts_with($sql, 'DROP') || $sql === 'ROLLBACK'));
    }

    public function testExistingCreationTargetRefusesAllDdl(): void
    {
        $world = self::world();
        $world->tables['samass_stage15_restore'] = [];
        $store = self::evidence();
        self::blocked(static fn () => self::command('create', $store, $world)->run('create'));
        self::assertSame([], $world->executedSql());
    }

    public function testGlobalWriterPrivilegesPreventStrictSetOrRestoreWrites(): void
    {
        $world = self::world();
        $world->queryOverride = static fn (string $sql): ?array => $sql === 'SHOW GRANTS' ? [['grant' => 'GRANT ALL PRIVILEGES ON *.* TO `samass_stage15_test`@`127.0.0.1`']] : null;
        $store = self::evidence();
        self::createdReceipts($store);
        self::blocked(static fn () => self::command('restore', $store, $world)->run('restore'));
        self::assertSame([], $world->executedSql());
        self::assertSame([['writer', 'samass_stage15_restore']], $world->connections);
    }

    public function testNonemptyRestoreAndInsertFailureNeverTriggerDestructiveRepair(): void
    {
        foreach ([true, false] as $nonempty) {
            $world = self::world();
            $world->tables['samass_stage15_restore'] = $nonempty ? self::archive()['tables'] : [];
            if (!$nonempty) {
                $world->executeOverride = static function (string $sql): ?int {
                    if (str_starts_with($sql, 'INSERT INTO')) { throw new RuntimeException('SYNTHETIC_PRIVATE_FAILURE'); }

                    return null;
                };
            }
            $store = self::evidence();
            self::createdReceipts($store);
            self::blocked(static fn () => self::command('restore', $store, $world)->run('restore'));
            self::assertArrayNotHasKey('restoreverified.json', $store->files);
            self::assertSame([], array_filter($world->executedSql(), static fn (string $sql): bool => str_starts_with($sql, 'DROP') || $sql === 'ROLLBACK'));
            if ($nonempty) { self::assertSame([Guard::SESSION_MODE_STATEMENT], $world->executedSql()); }
            else { self::assertArrayHasKey('categorie', $world->tables['samass_stage15_restore']); }
        }
    }

    private static function snapshot(array $tables): array
    {
        ksort($tables);
        $snapshot = [];
        foreach ($tables as $table => $entry) { $snapshot[$table] = Guard::snapshotDigest($entry['create'], $entry['rows']); }

        return $snapshot;
    }

    private static function cleanupEvidence(Stage15MemoryEvidence $store, Stage15MemoryDatabaseWorld $world): array
    {
        self::createdReceipts($store);
        $world->tables['samass_stage15_restore'] = self::archive()['tables'];
        $world->tables['samass_stage15_rehearsal'] = self::archive()['tables'];
        foreach (array_slice(Guard::MIGRATIONS, 6, null, true) as $file => $table) {
            // These stand in for externally reviewed Feature evidence; they are
            // not claimed as actual migration/Feature acceptance or real DDL.
            $world->tables['samass_stage15_rehearsal'][$table] = ['create' => 'SYNTHETIC REVIEWED SCHEMA '.$table, 'counter' => '1', 'rows' => []];
            $id = count($world->tables['samass_stage15_rehearsal']['migrations']['rows']) + 1;
            $world->tables['samass_stage15_rehearsal']['migrations']['rows'][] = ['id' => $id, 'migration' => pathinfo($file, PATHINFO_FILENAME), 'batch' => 7];
        }
        $world->tables['samass_stage15_rehearsal']['migrations']['counter'] = '16';
        $world->tables['samass_stage15_rehearsal']['migrations']['create'] = Command::renderTable('migrations', '16');
        $manifest = json_decode($store->files['manifest.json'], true, 128, JSON_THROW_ON_ERROR);
        $pin = hash('sha256', $store->files['checksums.json']);
        $store->files['restoreverified.json'] = self::json(['run_id' => self::RUN, 'snapshot' => $manifest['snapshot'], 'evidence_sha256' => $pin]);
        $store->files['test-result.json'] = self::json(['run_id' => self::RUN, 'command' => 'testExplicitDisposableRehearsalPreservesSixTablesAndExercisesRecovery', 'exit_code' => 0, 'tests' => 1, 'assertions' => 100, 'review_reference' => 'synthetic-review']);
        $store->files['success.json'] = self::json(['run_id' => self::RUN, 'human_review_reference' => 'synthetic-review', 'rehearsal_snapshot' => self::snapshot($world->tables['samass_stage15_rehearsal']), 'restore_snapshot' => $manifest['snapshot'], 'protected_snapshot' => $manifest['snapshot'], 'test_result_sha256' => hash('sha256', $store->files['test-result.json'])]);

        return self::review($store);
    }

    private static function review(Stage15MemoryEvidence $store): array
    {
        return ['human_review_reference' => 'synthetic-review', 'success_sha256' => hash('sha256', $store->files['success.json']), 'test_result_sha256' => hash('sha256', $store->files['test-result.json'])];
    }

    public function testCleanupDropsOnlyBothReviewedUnchangedTargetsAfterFreshChecks(): void
    {
        $world = self::world();
        $before = $world->tables['samassmarketdb'];
        $store = self::evidence();
        $review = self::cleanupEvidence($store, $world);
        $result = self::command('cleanup', $store, $world, $review)->run('cleanup');
        self::assertSame(['action' => 'cleanup', 'databases' => 2], $result);
        self::assertSame(['samassmarketdb'], array_keys($world->tables));
        self::assertSame($before, $world->tables['samassmarketdb']);
        $drops = array_values(array_filter($world->executedSql(), static fn (string $sql): bool => str_starts_with($sql, 'DROP')));
        self::assertSame(['DROP DATABASE `samass_stage15_rehearsal`', 'DROP DATABASE `samass_stage15_restore`'], $drops);
        self::assertArrayHasKey('cleanup-intent.json', $store->files);
        self::assertArrayHasKey('dropped-0.json', $store->files);
        self::assertArrayHasKey('dropped-1.json', $store->files);
        self::assertArrayHasKey('archive.json', $store->files);
        foreach ($world->adapters as $adapter) { self::assertSame(1, $adapter->closed); }
    }

    public static function incompleteCleanupEvidence(): iterable
    {
        foreach (['created.json', 'created-0.json', 'created-1.json', 'success.json', 'restoreverified.json', 'test-result.json'] as $file) { yield 'missing '.$file => ['missing', $file]; }
        foreach (['nonzero exit', 'zero assertions', 'zero tests', 'wrong command', 'wrong reviewer', 'wrong run', 'wrong protected hash', 'wrong restore receipt', 'foreign creation receipt'] as $case) { yield $case => [$case, '']; }
    }

    #[DataProvider('incompleteCleanupEvidence')]
    public function testCleanupRequiresCompleteReviewedSuccessBeforeAnyConnector(string $case, string $file): void
    {
        $world = self::world();
        $store = self::evidence();
        $review = self::cleanupEvidence($store, $world);
        if ($case === 'missing') { unset($store->files[$file]); }
        elseif (in_array($case, ['nonzero exit', 'zero assertions', 'zero tests', 'wrong command'], true)) {
            $test = json_decode($store->files['test-result.json'], true, 128, JSON_THROW_ON_ERROR);
            $field = ['nonzero exit' => 'exit_code', 'zero assertions' => 'assertions', 'zero tests' => 'tests', 'wrong command' => 'command'][$case];
            $test[$field] = $case === 'wrong command' ? 'unreviewed-command' : ($case === 'nonzero exit' ? 1 : 0);
            $store->files['test-result.json'] = self::json($test);
            $success = json_decode($store->files['success.json'], true, 128, JSON_THROW_ON_ERROR);
            $success['test_result_sha256'] = hash('sha256', $store->files['test-result.json']);
            $store->files['success.json'] = self::json($success);
            $review = self::review($store); // Re-pin bytes so semantic rejection is tested.
        } elseif (in_array($case, ['wrong reviewer', 'wrong run', 'wrong protected hash'], true)) {
            $success = json_decode($store->files['success.json'], true, 128, JSON_THROW_ON_ERROR);
            if ($case === 'wrong reviewer') { $success['human_review_reference'] = 'another-review'; }
            elseif ($case === 'wrong run') { $success['run_id'] = '20261023T120000Z-bbbbbbbb'; }
            else { $success['protected_snapshot']['information']['rows_sha256'] = str_repeat('0', 64); }
            $store->files['success.json'] = self::json($success);
            $review = self::review($store);
        } elseif ($case === 'wrong restore receipt') { $store->files['restoreverified.json'] = '{}'; }
        else { $store->files['created-0.json'] = self::json(['run_id' => 'another-run', 'database' => 'samass_stage15_rehearsal']); }
        self::blocked(static fn () => self::command('cleanup', $store, $world, $review)->run('cleanup'));
        self::assertSame([], $world->connections);
        self::assertSame([], $world->executedSql());
        self::assertArrayHasKey('samass_stage15_rehearsal', $world->tables);
        self::assertArrayHasKey('samass_stage15_restore', $world->tables);
    }

    public function testChangedProtectedOrDisposableDataPreventsCleanupDrops(): void
    {
        foreach (['samassmarketdb', 'samass_stage15_rehearsal', 'samass_stage15_restore'] as $target) {
            $world = self::world();
            $store = self::evidence();
            $review = self::cleanupEvidence($store, $world);
            $world->tables[$target]['information']['rows'][0]['slogan'] = 'unreviewed change';
            self::blocked(static fn () => self::command('cleanup', $store, $world, $review)->run('cleanup'));
            self::assertSame([], array_filter($world->executedSql(), static fn (string $sql): bool => str_starts_with($sql, 'DROP')));
            self::assertArrayNotHasKey('cleanup-intent.json', $store->files);
        }
    }

    public function testSecondDropFailureRetainsRemainingTargetAndFirstDropReceipt(): void
    {
        $world = self::world();
        $store = self::evidence();
        $review = self::cleanupEvidence($store, $world);
        $world->executeOverride = static function (string $sql): ?int {
            if ($sql === 'DROP DATABASE `samass_stage15_restore`') { throw new RuntimeException('SYNTHETIC_PRIVATE_FAILURE'); }

            return null;
        };
        self::blocked(static fn () => self::command('cleanup', $store, $world, $review)->run('cleanup'));
        self::assertArrayNotHasKey('samass_stage15_rehearsal', $world->tables);
        self::assertArrayHasKey('samass_stage15_restore', $world->tables);
        self::assertArrayHasKey('dropped-0.json', $store->files);
        self::assertArrayNotHasKey('dropped-1.json', $store->files);
        self::assertSame([], array_filter($world->executedSql(), static fn (string $sql): bool => str_starts_with($sql, 'CREATE')));
    }

    public function testExhaustedSignedAndLedgerSequenceCountersArePreserved(): void
    {
        foreach (['information' => [2147483647, '2147483648'], 'migrations' => [4294967295, '4294967296']] as $table => [$maximum, $counter]) {
            $plan = Command::canonicalTable($table, Command::renderTable($table, $counter));
            self::assertSame($counter, $plan['counter']);
            if ($table === 'information') {
                $archive = self::archive();
                $archive['tables'][$table]['rows'][0]['id'] = $maximum;
                $archive['tables'][$table]['counter'] = $counter;
                $archive['tables'][$table]['create'] = Command::renderTable($table, $counter);
                self::assertSame($counter, Command::validateArchive($archive, self::manifest($archive))[$table]['counter']);
            }
        }
    }

    public static function invalidLedgerCases(): iterable
    {
        foreach (['missing row', 'extra row', 'wrong id', 'wrong batch', 'wrong migration', 'wrong order'] as $case) { yield $case => [$case]; }
    }

    #[DataProvider('invalidLedgerCases')]
    public function testLedgerMustMatchSixApprovedOriginalPathsIdsAndBatches(string $case): void
    {
        $archive = self::archive();
        $rows = &$archive['tables']['migrations']['rows'];
        match ($case) {
            'missing row' => array_pop($rows),
            'extra row' => $rows[] = ['id' => 7, 'migration' => 'unapproved', 'batch' => 7],
            'wrong id' => $rows[0]['id'] = 11,
            'wrong batch' => $rows[0]['batch'] = 7,
            'wrong migration' => $rows[0]['migration'] = '2014_10_12_000000_create_users_table',
            'wrong order' => $rows = array_reverse($rows),
        };
        self::blocked(static fn () => Command::validateArchive($archive, self::manifest($archive)));
    }
}

/** Fake store: no path is created/read/written on the real filesystem. */
final class Stage15MemoryEvidence implements Stage15EvidenceStore
{
    public array $files = [];
    public array $events = [];
    public bool $privateFailure = false;
    public ?string $failWrite = null;

    public function assertPrivateDirectory(string $directory, bool $fresh): void
    {
        $this->events[] = ['private', $directory, $fresh];
        if ($this->privateFailure || ($fresh && $this->files !== [])) {
            throw new RuntimeException('SYNTHETIC_PRIVATE_FAILURE');
        }
    }

    public function exists(string $name): bool
    {
        $this->events[] = ['exists', $name];

        return array_key_exists($name, $this->files);
    }

    public function read(string $name): string
    {
        $this->events[] = ['read', $name];
        if (!array_key_exists($name, $this->files)) {
            throw new RuntimeException('SYNTHETIC_PRIVATE_FAILURE');
        }

        return $this->files[$name];
    }

    public function writeExclusive(string $name, string $contents): void
    {
        $this->events[] = ['write', $name];
        if ($this->failWrite === $name || array_key_exists($name, $this->files)) {
            throw new RuntimeException('SYNTHETIC_PRIVATE_FAILURE');
        }
        $this->files[$name] = $contents;
    }
}

/** Small fail-closed in-memory protocol fake, not a SQL/database emulator. */
final class Stage15MemoryDatabaseWorld
{
    public array $tables;
    public array $connections = [];
    public array $events = [];
    public array $adapters = [];
    public array $identityOverride = [];
    public mixed $queryOverride = null;
    public mixed $executeOverride = null;

    public function __construct(array $sourceTables)
    {
        $this->tables = ['samassmarketdb' => $sourceTables];
    }

    public function connect(string $profile, ?string $database): Stage15DatabaseAdapter
    {
        $this->connections[] = [$profile, $database];
        if (!in_array($profile, ['backup', 'writer'], true)) { throw new RuntimeException('SYNTHETIC_PRIVATE_FAILURE'); }
        $adapter = new Stage15MemoryDatabase($this, $profile, $database);
        $this->adapters[] = $adapter;

        return $adapter;
    }

    public function executedSql(): array
    {
        return array_values(array_map(static fn (array $event): string => $event[3], array_filter($this->events, static fn (array $event): bool => $event[0] === 'execute')));
    }
}

final class Stage15MemoryDatabase implements Stage15DatabaseAdapter
{
    public int $closed = 0;
    private string $mode = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION';

    public function __construct(private Stage15MemoryDatabaseWorld $world, private string $profile, private ?string $database) {}

    public function query(string $sql, array $bindings = []): array
    {
        $this->world->events[] = ['query', $this->profile, $this->database, $sql, $bindings];
        if (is_callable($this->world->queryOverride)) {
            $overridden = ($this->world->queryOverride)($sql, $bindings, $this->profile, $this->database);
            if ($overridden !== null) { return $overridden; }
        }
        if (str_starts_with($sql, 'SELECT DATABASE() AS db,')) {
            return [array_replace(['db' => $this->database, 'port' => '3306', 'version' => '10.4.32-MariaDB', 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci', 'sql_mode' => $this->mode, 'account' => ($this->profile === 'backup' ? 'samass_stage15_backup' : 'samass_stage15_test').'@127.0.0.1', 'active_role' => null], $this->world->identityOverride)];
        }
        if ($sql === 'SHOW GRANTS') {
            $subject = '`'.($this->profile === 'backup' ? 'samass_stage15_backup' : 'samass_stage15_test').'`@`127.0.0.1`';
            $rows = [['grant' => 'GRANT USAGE ON *.* TO '.$subject]];
            if ($this->profile === 'backup') {
                foreach (['categorie', 'client', 'information', 'migrations', 'produit', 'seller', 'similaire'] as $table) { $rows[] = ['grant' => 'GRANT SELECT ON `samassmarketdb`.`'.$table.'` TO '.$subject]; }
            } else {
                foreach (['samass\\_stage15\\_rehearsal', 'samass\\_stage15\\_restore'] as $schema) { $rows[] = ['grant' => 'GRANT SELECT, INSERT, CREATE, ALTER, DROP ON `'.$schema.'`.* TO '.$subject]; }
            }

            return $rows;
        }
        if (str_contains($sql, 'FROM information_schema.TABLES')) {
            $names = array_keys($this->world->tables[$bindings[0]] ?? []);
            sort($names);

            return array_map(static fn (string $name): array => ['name' => $name], $names);
        }
        if (str_contains($sql, 'FROM information_schema.TRIGGERS')) { return []; }
        if (str_contains($sql, 'FROM information_schema.SCHEMATA')) { return array_key_exists($bindings[0], $this->world->tables) ? [['name' => $bindings[0]]] : []; }
        if (preg_match('/^SHOW CREATE TABLE `([a-z_]+)`$/D', $sql, $match)) {
            return [['Table' => $match[1], 'Create Table' => $this->world->tables[$this->database][$match[1]]['create']]];
        }
        if (preg_match('/^SELECT \* FROM `([a-z_]+)` ORDER BY `id`$/D', $sql, $match)) {
            return $this->world->tables[$this->database][$match[1]]['rows'];
        }
        throw new RuntimeException('SYNTHETIC_PRIVATE_FAILURE: unknown fake query');
    }

    public function execute(string $sql, array $bindings = []): int
    {
        $this->world->events[] = ['execute', $this->profile, $this->database, $sql, $bindings];
        if (is_callable($this->world->executeOverride)) {
            $overridden = ($this->world->executeOverride)($sql, $bindings, $this->profile, $this->database);
            if ($overridden !== null) { return $overridden; }
        }
        if ($this->profile === 'backup') {
            if (in_array($sql, ['SET TRANSACTION ISOLATION LEVEL REPEATABLE READ', 'START TRANSACTION WITH CONSISTENT SNAPSHOT, READ ONLY', 'COMMIT', 'ROLLBACK'], true) && $bindings === []) { return 0; }
            throw new RuntimeException('SYNTHETIC_PRIVATE_FAILURE: backup write attempted');
        }
        if ($sql === Guard::SESSION_MODE_STATEMENT && $this->database !== null) { $this->mode = Guard::SESSION_SQL_MODE; return 0; }
        if ($this->database === null && preg_match('/^CREATE DATABASE `(samass_stage15_rehearsal|samass_stage15_restore)` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci$/D', $sql, $match)) {
            if (isset($this->world->tables[$match[1]])) { throw new RuntimeException('SYNTHETIC_PRIVATE_FAILURE: target exists'); }
            $this->world->tables[$match[1]] = [];

            return 1;
        }
        if ($this->database === null && preg_match('/^DROP DATABASE `(samass_stage15_rehearsal|samass_stage15_restore)`$/D', $sql, $match)) {
            unset($this->world->tables[$match[1]]);

            return 1;
        }
        if ($this->database === 'samass_stage15_restore' && preg_match('/^CREATE TABLE `([a-z_]+)` /', $sql, $match)) {
            $this->world->tables[$this->database][$match[1]] = ['create' => $sql, 'counter' => Command::canonicalTable($match[1], $sql)['counter'], 'rows' => []];

            return 1;
        }
        if ($this->database === 'samass_stage15_restore' && preg_match('/^INSERT INTO `([a-z_]+)` \(([^)]+)\) VALUES \(([^)]+)\)$/D', $sql, $match)) {
            preg_match_all('/`([^`]+)`/', $match[2], $columns);
            if (count($columns[1]) !== count($bindings) || substr_count($match[3], '?') !== count($bindings)) { throw new RuntimeException('SYNTHETIC_PRIVATE_FAILURE: unprepared row'); }
            $this->world->tables[$this->database][$match[1]]['rows'][] = array_combine($columns[1], $bindings);

            return 1;
        }
        throw new RuntimeException('SYNTHETIC_PRIVATE_FAILURE: unknown fake operation');
    }

    public function close(): void { ++$this->closed; }
}
