<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Support\Stage15DatabaseGuard as Guard;

final class Stage15DatabaseGuardTest extends TestCase
{
    private static function approval(): array
    {
        return [
            'approval_id' => 'synthetic-unit-test-only',
            'scenario' => 'rehearsal',
            'host' => '127.0.0.1', 'port' => '3306',
            'database' => 'samass_stage15_rehearsal',
            'server_version' => '10.4.32-MariaDB',
            'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci',
            'operations' => ['connect', 'migrate', 'fixtures', 'drop_tables', 'set_session_sql_mode'],
        ];
    }

    private static function config(): array
    {
        return [
            'name' => Guard::CONNECTION, 'driver' => 'mysql',
            'host' => '127.0.0.1', 'port' => '3306',
            'database' => 'samass_stage15_rehearsal',
            'username' => 'synthetic_test_identity', 'password' => '',
            'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '', 'strict' => true,
        ];
    }

    private static function identity(): array
    {
        return ['db' => 'samass_stage15_rehearsal', 'port' => '3306', 'version' => '10.4.32-MariaDB', 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci', 'sql_mode' => Guard::SESSION_SQL_MODE];
    }

    public static function unsafeInputs(): iterable
    {
        yield 'missing approval' => [[], [], [], false];
        foreach (['samassmarketdb', 'SAMASSMARKETDB', 'forge', '', 'samass_stage15_test_x;DROP', 'samass_stage15_restore', 'samass_stage15_test_synthetic'] as $database) {
            yield 'denied database '.$database => [array_replace(self::approval(), ['database' => $database]), self::config(), ['STAGE15_MODE' => 'approved-disposable', 'STAGE15_SCENARIO' => 'rehearsal'], false];
        }
        foreach ([
            ['host' => 'localhost'], ['host' => '192.0.2.1'], ['port' => '3307'],
            ['driver' => 'pgsql'], ['database' => 'samassmarketdb'],
            ['name' => 'mysql'], ['url' => 'synthetic-url-must-not-leak'],
            ['unix_socket' => 'synthetic-socket'], ['prefix' => 'other_'],
            ['read' => ['host' => 'elsewhere']], ['write' => ['database' => 'samassmarketdb']],
            ['options' => [1002 => 'synthetic-init-command']], ['strict' => false],
        ] as $index => $change) {
            yield 'config override '.$index => [self::approval(), array_replace(self::config(), $change), ['STAGE15_MODE' => 'approved-disposable', 'STAGE15_SCENARIO' => 'rehearsal'], false];
        }
        foreach ([
            ['APP_ENV' => 'testing'],
            ['STAGE15_MODE' => 'pure'],
            ['STAGE15_MODE' => 'approved-disposable', 'STAGE15_SCENARIO' => 'rehearsal', 'APP_CONFIG_CACHE' => 'alternate-cache.php'],
            ['STAGE15_MODE' => 'approved-disposable', 'STAGE15_SCENARIO' => 'rehearsal', 'DATABASE_URL' => 'synthetic-url-must-not-leak'],
            ['STAGE15_MODE' => 'approved-disposable', 'STAGE15_SCENARIO' => 'rehearsal', 'DB_URL' => 'synthetic-url-must-not-leak'],
            ['STAGE15_MODE' => 'approved-disposable', 'STAGE15_SCENARIO' => 'rehearsal', 'DB_DATABASE' => 'samassmarketdb'],
            ['STAGE15_MODE' => 'approved-disposable', 'STAGE15_SCENARIO' => 'rehearsal', 'DB_CONNECTION' => 'mysql'],
            ['STAGE15_MODE' => 'approved-disposable', 'STAGE15_SCENARIO' => 'rehearsal', 'DB_SOCKET' => 'socket'],
            ['STAGE15_MODE' => 'approved-disposable', 'STAGE15_SCENARIO' => 'rehearsal', 'DB_HOST' => 'localhost'],
            ['STAGE15_MODE' => 'approved-disposable', 'STAGE15_SCENARIO' => 'rehearsal', 'DB_READ_HOST' => 'elsewhere'],
            ['STAGE15_MODE' => 'approved-disposable', 'STAGE15_SCENARIO' => 'rehearsal', 'STAGE15_DB_DATABASE' => 'samassmarketdb'],
            ['STAGE15_MODE' => 'approved-disposable', 'STAGE15_SCENARIO' => 'rehearsal', '__conflict' => true],
        ] as $index => $environment) {
            yield 'environment '.$index => [self::approval(), self::config(), $environment, false];
        }
        yield 'default cached config exists' => [self::approval(), self::config(), ['STAGE15_MODE' => 'approved-disposable', 'STAGE15_SCENARIO' => 'rehearsal'], true];
        yield 'no operation approval' => [array_replace(self::approval(), ['operations' => []]), self::config(), ['STAGE15_MODE' => 'approved-disposable', 'STAGE15_SCENARIO' => 'rehearsal'], false];
        yield 'malformed operation approval' => [array_replace(self::approval(), ['operations' => [['connect']]]), self::config(), ['STAGE15_MODE' => 'approved-disposable', 'STAGE15_SCENARIO' => 'rehearsal'], false];
        yield 'malformed port approval' => [array_replace(self::approval(), ['port' => ['3306']]), self::config(), ['STAGE15_MODE' => 'approved-disposable', 'STAGE15_SCENARIO' => 'rehearsal'], false];
        yield 'malformed environment override' => [self::approval(), self::config(), ['STAGE15_MODE' => 'approved-disposable', 'STAGE15_SCENARIO' => 'rehearsal', 'DB_PORT' => ['3306']], false];
        yield 'wrong approved scenario' => [array_replace(self::approval(), ['scenario' => 'verify-restored-backup']), self::config(), ['STAGE15_MODE' => 'approved-disposable', 'STAGE15_SCENARIO' => 'rehearsal'], false];
        yield 'wrong environment scenario' => [self::approval(), self::config(), ['STAGE15_MODE' => 'approved-disposable', 'STAGE15_SCENARIO' => 'verify-restored-backup'], false];
        yield 'missing environment scenario' => [self::approval(), self::config(), ['STAGE15_MODE' => 'approved-disposable'], false];
        yield 'missing fixed session operation' => [array_replace(self::approval(), ['operations' => ['connect', 'migrate', 'fixtures', 'drop_tables']]), self::config(), ['STAGE15_MODE' => 'approved-disposable', 'STAGE15_SCENARIO' => 'rehearsal'], false];
        yield 'extra global session operation' => [array_replace(self::approval(), ['operations' => [...self::approval()['operations'], 'set_global_sql_mode']]), self::config(), ['STAGE15_MODE' => 'approved-disposable', 'STAGE15_SCENARIO' => 'rehearsal'], false];
        yield 'duplicate operation' => [array_replace(self::approval(), ['operations' => [...self::approval()['operations'], 'connect']]), self::config(), ['STAGE15_MODE' => 'approved-disposable', 'STAGE15_SCENARIO' => 'rehearsal'], false];
        yield 'matched but out-of-scope port' => [array_replace(self::approval(), ['port' => '3307']), array_replace(self::config(), ['port' => '3307']), ['STAGE15_MODE' => 'approved-disposable', 'STAGE15_SCENARIO' => 'rehearsal'], false];
        yield 'matched but out-of-scope collation' => [array_replace(self::approval(), ['collation' => 'utf8mb4_general_ci']), array_replace(self::config(), ['collation' => 'utf8mb4_general_ci']), ['STAGE15_MODE' => 'approved-disposable', 'STAGE15_SCENARIO' => 'rehearsal'], false];
        yield 'changed server cannot be approved implicitly' => [array_replace(self::approval(), ['server_version' => '10.4.33-MariaDB']), self::config(), ['STAGE15_MODE' => 'approved-disposable', 'STAGE15_SCENARIO' => 'rehearsal'], false];
    }

    #[DataProvider('unsafeInputs')]
    public function testRejectionPrecedesAllSideEffects(array $approval, array $config, array $environment, bool $cached): void
    {
        $calls = ['bootstrap' => 0, 'pdo' => 0, 'migration' => 0, 'teardown' => 0];
        try {
            Guard::afterPreflight($approval, $config, $environment, $cached, static function () use (&$calls): void {
                // Pure spies: never call application/PDO/migration/destructive APIs.
                foreach ($calls as &$count) {
                    ++$count;
                }
            });
            self::fail('Unsafe configuration reached the side-effect callback.');
        } catch (RuntimeException $exception) {
            self::assertStringStartsWith('Stage 15 blocked:', $exception->getMessage());
            self::assertStringNotContainsString('synthetic-url-must-not-leak', $exception->getMessage());
            self::assertNull($exception->getPrevious());
        }
        self::assertSame(['bootstrap' => 0, 'pdo' => 0, 'migration' => 0, 'teardown' => 0], $calls);
    }

    public function testAcceptedPreflightHasNoImplicitSideEffects(): void
    {
        $calls = 0;
        $result = Guard::afterPreflight(self::approval(), self::config(), ['STAGE15_MODE' => 'approved-disposable', 'STAGE15_SCENARIO' => 'rehearsal'], false, static function (Guard $guard) use (&$calls): string {
            ++$calls;
            self::assertSame('samass_stage15_rehearsal', $guard->connectionConfig()['database']);

            return 'pure-callback';
        });
        self::assertSame('pure-callback', $result);
        self::assertSame(1, $calls);
    }

    public function testChangedResolvedConfigurationAndMigrationOverrideFailBeforeUse(): void
    {
        $guard = new Guard(self::approval(), self::config(), ['STAGE15_MODE' => 'approved-disposable', 'STAGE15_SCENARIO' => 'rehearsal']);
        foreach ([array_replace(self::config(), ['database' => 'samassmarketdb']), array_replace(self::config(), ['password' => 'synthetic-changed'])] as $changed) {
            try {
                $guard->assertConfiguration($changed, ['STAGE15_MODE' => 'approved-disposable', 'STAGE15_SCENARIO' => 'rehearsal']);
                self::fail('Changed resolved connection was accepted.');
            } catch (RuntimeException $exception) {
                self::assertStringNotContainsString('synthetic-changed', $exception->getMessage());
            }
        }
        $this->expectException(RuntimeException::class);
        $guard->assertConfiguration(self::config(), ['STAGE15_MODE' => 'approved-disposable', 'STAGE15_SCENARIO' => 'rehearsal'], false, Guard::CONNECTION);
    }

    public function testRuntimeIdentityIsCheckedOnEveryUse(): void
    {
        $guard = new Guard(self::approval(), self::config(), ['STAGE15_MODE' => 'approved-disposable', 'STAGE15_SCENARIO' => 'rehearsal']);
        $identity = self::identity();
        $guard->assertIdentity($identity);
        foreach (['db' => 'samassmarketdb', 'port' => '3307', 'version' => '8.0-MySQL', 'charset' => 'latin1', 'collation' => 'utf8mb4_general_ci', 'sql_mode' => ''] as $key => $value) {
            try {
                $guard->assertIdentity(array_replace($identity, [$key => $value]));
                self::fail('Changed runtime identity was accepted.');
            } catch (RuntimeException $exception) {
                self::assertStringStartsWith('Stage 15 blocked:', $exception->getMessage());
            }
        }
    }

    public function testScenarioOperationsCannotBeBroadened(): void
    {
        $guard = new Guard(self::approval(), self::config(), ['STAGE15_MODE' => 'approved-disposable', 'STAGE15_SCENARIO' => 'rehearsal']);
        foreach (['restore', 'set_global_sql_mode', 'arbitrary_sql'] as $operation) {
            try {
                $guard->assertOperation($operation);
                self::fail('Unapproved recovery operation was accepted.');
            } catch (RuntimeException $exception) {
                self::assertStringContainsString('operation lacks explicit approval', $exception->getMessage());
            }
        }
    }

    public function testPdoIdentityUsesMockObjectsWithoutOpeningAnyConnection(): void
    {
        $guard = new Guard(self::approval(), self::config(), ['STAGE15_MODE' => 'approved-disposable', 'STAGE15_SCENARIO' => 'rehearsal']);
        $statement = $this->createMock(\PDOStatement::class);
        $statement->expects(self::once())->method('fetch')->willReturn([
            'db' => self::approval()['database'], 'port' => '3306', 'version' => '10.4.32-MariaDB',
            'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci', 'sql_mode' => Guard::SESSION_SQL_MODE,
            'account' => 'samass_stage15_test@127.0.0.1', 'active_role' => null,
        ]);
        $grantStatement = $this->createMock(\PDOStatement::class);
        $grantStatement->expects(self::once())->method('fetchAll')->willReturn(array_map(static fn (string $grant): array => ['grant' => $grant], self::scopedGrants('writer')));
        // PHPUnit disables native constructors; no connector, socket or real SQL.
        $pdo = $this->createMock(\PDO::class);
        $pdo->expects(self::once())->method('getAttribute')->with(\PDO::ATTR_DRIVER_NAME)->willReturn('mysql');
        $queries = [];
        $pdo->expects(self::exactly(2))->method('query')->willReturnCallback(static function (string $sql) use (&$queries, $statement, $grantStatement): \PDOStatement {
            $queries[] = $sql;

            return $sql === 'SHOW GRANTS' ? $grantStatement : $statement;
        });
        $guard->assertPdoIdentity($pdo);
        self::assertStringContainsString('CURRENT_USER() AS account, CURRENT_ROLE() AS active_role', $queries[0]);
        self::assertSame('SHOW GRANTS', $queries[1]);
    }

    public function testPureRunnerCannotReachNativeConnectorEvenWithValidSyntheticApproval(): void
    {
        $guard = new Guard(self::approval(), self::config(), ['STAGE15_MODE' => 'approved-disposable', 'STAGE15_SCENARIO' => 'rehearsal']);
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('source-only runner cannot open connections');
        $guard->openPdo(dirname(__DIR__, 2));
    }

    public function testPdoFailureIsRedactedWithoutRetainingDriverException(): void
    {
        $guard = new Guard(self::approval(), self::config(), ['STAGE15_MODE' => 'approved-disposable', 'STAGE15_SCENARIO' => 'rehearsal']);
        $pdo = $this->createMock(\PDO::class);
        $pdo->expects(self::once())->method('getAttribute')->willThrowException(new \PDOException('synthetic-driver-secret'));
        try {
            $guard->assertPdoIdentity($pdo);
            self::fail('Driver failure was accepted.');
        } catch (RuntimeException $exception) {
            self::assertStringNotContainsString('synthetic-driver-secret', $exception->getMessage());
            self::assertNull($exception->getPrevious());
        }
    }

    public function testFixedSessionInitializationChecksIdentityBeforeAndAfterOneSetter(): void
    {
        $guard = new Guard(self::approval(), self::config(), ['STAGE15_MODE' => 'approved-disposable', 'STAGE15_SCENARIO' => 'rehearsal']);
        $events = [];
        $reads = 0;
        $guard->initializeSessionUsing(
            static function () use (&$events, &$reads): array {
                $events[] = ++$reads === 1 ? 'select-before' : 'select-after';

                return array_replace(self::identity(), ['sql_mode' => $reads === 1 ? 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' : Guard::SESSION_SQL_MODE]);
            },
            static function (string $sql) use (&$events): int {
                $events[] = $sql;

                return 0; // Spy only: no PDO or SQL execution.
            },
            false, // Simulate non-pure policy; native connector still immutable-gated.
        );
        self::assertSame(['select-before', "SET SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'", 'select-after'], $events);
    }

    public static function mismatchedSessionTargets(): iterable
    {
        foreach (['db' => 'samassmarketdb', 'port' => '3307', 'version' => '10.4.31-MariaDB', 'charset' => 'latin1', 'collation' => 'utf8mb4_general_ci'] as $key => $value) {
            yield $key => [array_replace(self::identity(), [$key => $value])];
        }
        yield 'other disposable scenario' => [array_replace(self::identity(), ['db' => 'samass_stage15_restore'])];
    }

    #[DataProvider('mismatchedSessionTargets')]
    public function testMismatchedTargetCausesZeroSessionSetterCalls(array $identity): void
    {
        $guard = new Guard(self::approval(), self::config(), ['STAGE15_MODE' => 'approved-disposable', 'STAGE15_SCENARIO' => 'rehearsal']);
        $setCalls = 0;
        try {
            $guard->initializeSessionUsing(static fn (): array => $identity, static function () use (&$setCalls): int { return ++$setCalls; }, false);
            self::fail('Target mismatch reached the session setter.');
        } catch (RuntimeException $exception) {
            self::assertStringStartsWith('Stage 15 blocked:', $exception->getMessage());
        }
        self::assertSame(0, $setCalls);
    }

    public function testPureModeCausesZeroIdentityReadOrSessionSetterCalls(): void
    {
        $guard = new Guard(self::approval(), self::config(), ['STAGE15_MODE' => 'approved-disposable', 'STAGE15_SCENARIO' => 'rehearsal']);
        $calls = 0;
        try {
            $guard->initializeSessionUsing(static function () use (&$calls): array { ++$calls; return self::identity(); }, static function () use (&$calls): int { return ++$calls; });
            self::fail('Pure mode reached a session callback.');
        } catch (RuntimeException $exception) {
            self::assertStringContainsString('source-only runner cannot initialize sessions', $exception->getMessage());
        }
        self::assertSame(0, $calls);
    }

    public function testMissingSessionApprovalCausesZeroIdentityReadOrSetterCalls(): void
    {
        $calls = 0;
        $approval = self::approval();
        $approval['operations'] = ['connect', 'migrate', 'fixtures', 'drop_tables'];
        try {
            $guard = new Guard($approval, self::config(), ['STAGE15_MODE' => 'approved-disposable', 'STAGE15_SCENARIO' => 'rehearsal']);
            $guard->initializeSessionUsing(static function () use (&$calls): array { ++$calls; return self::identity(); }, static function () use (&$calls): int { return ++$calls; }, false);
            self::fail('Missing explicit session approval was accepted.');
        } catch (RuntimeException $exception) {
            self::assertStringContainsString('scenario operation approval mismatch', $exception->getMessage());
        }
        self::assertSame(0, $calls);
    }

    public static function incorrectPostSessionModes(): iterable
    {
        foreach (['', 'STRICT_TRANS_TABLES', 'STRICT_ALL_TABLES', Guard::SESSION_SQL_MODE.',ALLOW_INVALID_DATES', Guard::SESSION_SQL_MODE.',STRICT_TRANS_TABLES'] as $index => $mode) {
            yield 'post mode '.$index => [$mode];
        }
    }

    #[DataProvider('incorrectPostSessionModes')]
    public function testSessionSetterMustBeFollowedByExactApprovedMode(string $mode): void
    {
        $guard = new Guard(self::approval(), self::config(), ['STAGE15_MODE' => 'approved-disposable', 'STAGE15_SCENARIO' => 'rehearsal']);
        $reads = 0;
        $sets = 0;
        try {
            $guard->initializeSessionUsing(static function () use (&$reads, $mode): array {
                return array_replace(self::identity(), ['sql_mode' => ++$reads === 1 ? '' : $mode]);
            }, static function () use (&$sets): int { ++$sets; return 0; }, false);
            self::fail('Incorrect post-initialization mode was accepted.');
        } catch (RuntimeException $exception) {
            self::assertStringContainsString('exact approved strict session mode required', $exception->getMessage());
        }
        self::assertSame(2, $reads);
        self::assertSame(1, $sets);
    }

    public function testPostInitializationTargetIsRecheckedAndModeOrderIsSemanticallyExact(): void
    {
        $guard = new Guard(self::approval(), self::config(), ['STAGE15_MODE' => 'approved-disposable', 'STAGE15_SCENARIO' => 'rehearsal']);
        $guard->assertIdentity(array_replace(self::identity(), ['sql_mode' => implode(',', array_reverse(explode(',', Guard::SESSION_SQL_MODE)))]));
        $reads = 0;
        try {
            $guard->initializeSessionUsing(static function () use (&$reads): array {
                return array_replace(self::identity(), ['db' => ++$reads === 1 ? 'samass_stage15_rehearsal' : 'samassmarketdb']);
            }, static fn (): int => 0, false);
            self::fail('Changed post-initialization target was accepted.');
        } catch (RuntimeException $exception) {
            self::assertStringContainsString('runtime identity mismatch', $exception->getMessage());
        }
        self::assertSame(2, $reads);
    }

    public function testFailedSessionSetterStopsBeforeSecondIdentityRead(): void
    {
        $guard = new Guard(self::approval(), self::config(), ['STAGE15_MODE' => 'approved-disposable', 'STAGE15_SCENARIO' => 'rehearsal']);
        $reads = 0;
        try {
            $guard->initializeSessionUsing(static function () use (&$reads): array { ++$reads; return self::identity(); }, static fn (): bool => false, false);
            self::fail('Failed session initialization was accepted.');
        } catch (RuntimeException $exception) {
            self::assertStringContainsString('session initialization failed', $exception->getMessage());
        }
        self::assertSame(1, $reads);
    }

    public function testRestoreScenarioUsesOnlyItsExactTargetAndOperationSet(): void
    {
        $approval = array_replace(self::approval(), ['scenario' => 'verify-restored-backup', 'database' => 'samass_stage15_restore', 'operations' => ['connect', 'restore', 'set_session_sql_mode']]);
        $guard = new Guard($approval, array_replace(self::config(), ['database' => 'samass_stage15_restore']), ['STAGE15_MODE' => 'approved-disposable', 'STAGE15_SCENARIO' => 'verify-restored-backup']);
        $guard->assertOperation('restore');
        foreach (['migrate', 'fixtures', 'drop_tables'] as $operation) {
            try {
                $guard->assertOperation($operation);
                self::fail('Restore scenario gained rehearsal operations.');
            } catch (RuntimeException $exception) {
                self::assertStringContainsString('operation lacks explicit approval', $exception->getMessage());
            }
        }
    }

    public function testSnapshotDigestPinsUnicodeSlashOrderAndScalarTypeCodec(): void
    {
        $schema = 'CREATE TABLE `synthetic` (`id` int)';
        $rows = [['id' => 1, 'path' => 'essai/é', 'amount' => '1.00']];
        $snapshot = Guard::snapshotDigest($schema, $rows);
        self::assertSame(['schema_sha256' => hash('sha256', $schema), 'rows_sha256' => hash('sha256', '[{"id":1,"path":"essai\\/é","amount":"1.00"}]'), 'count' => 1], $snapshot);
        self::assertNotSame($snapshot['rows_sha256'], Guard::snapshotDigest($schema, [['id' => '1', 'path' => 'essai/é', 'amount' => '1.00']])['rows_sha256']);
        self::assertNotSame($snapshot['rows_sha256'], hash('sha256', json_encode($rows, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)));
        self::assertNotSame($snapshot['rows_sha256'], hash('sha256', json_encode($rows, JSON_THROW_ON_ERROR)));
        self::assertNotSame(Guard::snapshotDigest($schema, [['id' => 1], ['id' => 2]])['rows_sha256'], Guard::snapshotDigest($schema, [['id' => 2], ['id' => 1]])['rows_sha256']);
    }

    public function testMigrationAllowlistRejectsScaffoldAndDirectoryDiscovery(): void
    {
        $root = dirname(__DIR__, 2);
        foreach ([$root.'/database/migrations', $root.'/database/migrations/2014_10_12_000000_create_users_table.php', $root.'/database/migrations/missing.php'] as $path) {
            try {
                Guard::assertMigrationPaths($root, [$path]);
                self::fail('Path outside explicit business allowlist was accepted.');
            } catch (RuntimeException $exception) {
                self::assertStringContainsString('migration path outside allowlist', $exception->getMessage());
            }
        }
    }

    public function testDefaultRunnerIsPureAndApplicationWasNotBootstrapped(): void
    {
        self::assertSame('1', ini_get('zend.exception_ignore_args'));
        self::assertTrue(defined('STAGE15_SOURCE_ONLY') && STAGE15_SOURCE_ONLY);
        $included = array_map(static fn (string $path): string => str_replace('\\', '/', $path), get_included_files());
        foreach (['/bootstrap/app.php', '/tests/CreatesApplication.php', '/tests/Feature/Stage15MigrationTest.php'] as $suffix) {
            self::assertSame([], array_filter($included, static fn (string $path): bool => str_ends_with($path, $suffix)));
        }
    }

    private static function restoreManifest(bool $complete): array
    {
        $tables = ['information', 'categorie', 'client', 'produit', 'seller', 'similaire', 'migrations'];
        if ($complete) {
            $tables = [...$tables, 'role', 'vue', 'type_permission', 'user', 'commande', 'ligne_commande', 'transaction', 'permission', 'ligne_permission'];
        }
        sort($tables);
        $snapshot = [];
        foreach ($tables as $table) {
            $snapshot[$table] = ['schema_sha256' => str_repeat('a', 64), 'rows_sha256' => str_repeat('b', 64), 'count' => 0];
        }

        return ['backup_reference' => 'synthetic-backup-reference', 'restoration_reference' => 'synthetic-restoration-reference', 'tables' => $tables, 'snapshot' => $snapshot];
    }

    public static function validRestoreManifests(): iterable
    {
        yield 'preserved baseline seven tables' => [self::restoreManifest(false), 7];
        yield 'post-upgrade sixteen tables' => [self::restoreManifest(true), 16];
    }

    #[DataProvider('validRestoreManifests')]
    public function testRestoreManifestAcceptsOnlyCompleteApprovedInventories(array $manifest, int $count): void
    {
        self::assertCount($count, Guard::validateRestoreManifest($manifest)['tables']);
        $unorderedSnapshot = $manifest;
        $unorderedSnapshot['snapshot'] = array_reverse($manifest['snapshot'], true);
        foreach ($unorderedSnapshot['snapshot'] as &$entry) {
            $entry = array_reverse($entry, true);
        }
        unset($entry);
        self::assertSame($manifest, Guard::validateRestoreManifest($unorderedSnapshot));
    }

    public static function invalidRestoreManifests(): iterable
    {
        yield 'not an object' => [null];
        foreach ([false, true] as $complete) {
            $prefix = $complete ? 'complete ' : 'baseline ';
            $valid = self::restoreManifest($complete);
            $table = $valid['tables'][0];
            $subset = $valid;
            array_pop($subset['tables']);
            yield $prefix.'subset' => [$subset];
            foreach (['offre', 'users', 'password_resets', 'failed_jobs'] as $extra) {
                $manifest = $valid;
                $manifest['tables'][] = $extra;
                sort($manifest['tables']);
                yield $prefix.'extra '.$extra => [$manifest];
            }
            $manifest = $valid;
            $manifest['tables'][] = $table;
            sort($manifest['tables']);
            yield $prefix.'duplicate' => [$manifest];
            $manifest = $valid;
            $manifest['tables'] = array_reverse($manifest['tables']);
            yield $prefix.'unsorted' => [$manifest];
            $manifest = $valid;
            $manifest['tables'] = array_combine(range(1, count($manifest['tables'])), $manifest['tables']);
            yield $prefix.'non-list table indexes' => [$manifest];
            $manifest = $valid;
            unset($manifest['snapshot'][$table]);
            yield $prefix.'missing snapshot table' => [$manifest];
            $manifest = $valid;
            $manifest['snapshot']['offre'] = $manifest['snapshot'][$table];
            yield $prefix.'extra snapshot table' => [$manifest];
            foreach (['backup_reference', 'restoration_reference'] as $reference) {
                foreach (['', '   ', null, false, ['synthetic-secret']] as $badReference) {
                    $manifest = $valid;
                    $manifest[$reference] = $badReference;
                    yield $prefix.$reference.' '.get_debug_type($badReference).' '.json_encode($badReference) => [$manifest];
                }
                $manifest = $valid;
                unset($manifest[$reference]);
                yield $prefix.'missing '.$reference => [$manifest];
            }
            foreach (['schema_sha256', 'rows_sha256'] as $hash) {
                foreach (['', str_repeat('a', 63), str_repeat('a', 65), str_repeat('A', 64), str_repeat('g', 64), null, []] as $badHash) {
                    $manifest = $valid;
                    $manifest['snapshot'][$table][$hash] = $badHash;
                    yield $prefix.$hash.' '.get_debug_type($badHash).' '.json_encode($badHash) => [$manifest];
                }
            }
            foreach ([-1, 0.0, '0', true, null, []] as $badCount) {
                $manifest = $valid;
                $manifest['snapshot'][$table]['count'] = $badCount;
                yield $prefix.'count '.get_debug_type($badCount) => [$manifest];
            }
            $manifest = $valid;
            $manifest['snapshot'][$table]['extra'] = 'synthetic-secret';
            yield $prefix.'extra digest field' => [$manifest];
            $manifest = $valid;
            $manifest['snapshot'][$table] = 'synthetic-secret';
            yield $prefix.'invalid digest shape' => [$manifest];
        }
    }

    #[DataProvider('invalidRestoreManifests')]
    public function testRestoreManifestRejectsMalformedOrPartialEvidenceBeforeSideEffects(mixed $manifest): void
    {
        $sideEffects = 0;
        try {
            Guard::validateRestoreManifest($manifest);
            ++$sideEffects;
            self::fail('Invalid restore evidence was accepted.');
        } catch (RuntimeException $exception) {
            self::assertStringStartsWith('Stage 15 blocked:', $exception->getMessage());
            self::assertStringNotContainsString('synthetic-secret', $exception->getMessage());
            self::assertNull($exception->getPrevious());
        }
        self::assertSame(0, $sideEffects);
    }

    private static function scopedGrants(string $profile): array
    {
        $user = $profile === 'backup' ? 'samass_stage15_backup' : 'samass_stage15_test';
        $subject = '`'.$user.'`@`127.0.0.1`';
        $grants = ["GRANT USAGE ON *.* TO ".$subject." IDENTIFIED BY PASSWORD '*SYNTHETIC_PRIVATE_HASH'"];
        if ($profile === 'backup') {
            foreach (['categorie', 'client', 'information', 'migrations', 'produit', 'seller', 'similaire'] as $table) {
                $grants[] = 'GRANT SELECT ON `samassmarketdb`.`'.$table.'` TO '.$subject;
            }
        } else {
            foreach (['samass\\_stage15\\_rehearsal', 'samass\\_stage15\\_restore'] as $schema) {
                $grants[] = 'GRANT SELECT, INSERT, CREATE, ALTER, DROP ON `'.$schema.'`.* TO '.$subject;
            }
        }

        return $grants;
    }

    public static function validScopedPrivilegeEvidence(): iterable
    {
        foreach (['writer' => 'samass_stage15_test@127.0.0.1', 'backup' => 'samass_stage15_backup@127.0.0.1'] as $profile => $account) {
            yield $profile.' with global USAGE' => [self::scopedGrants($profile), $profile, $account];
            yield $profile.' without optional USAGE' => [array_slice(self::scopedGrants($profile), 1), $profile, $account];
        }
    }

    #[DataProvider('validScopedPrivilegeEvidence')]
    public function testScopedGrantParserAcceptsExactLeastPrivilegeEvidence(array $grants, string $profile, string $account): void
    {
        Guard::assertScopedGrants($grants, $profile, $account);
        self::assertTrue(true, 'Exact schema/table scopes and authenticated account accepted in pure parsing only.');
    }

    public static function unsafeScopedPrivilegeEvidence(): iterable
    {
        $writer = self::scopedGrants('writer');
        $backup = self::scopedGrants('backup');
        $writerAccount = 'samass_stage15_test@127.0.0.1';
        $backupAccount = 'samass_stage15_backup@127.0.0.1';
        yield 'empty evidence' => [[], 'writer', $writerAccount];
        yield 'non-list evidence' => [['grant' => $writer[1]], 'writer', $writerAccount];
        yield 'non-string evidence' => [[null], 'writer', $writerAccount];
        yield 'unknown profile' => [$writer, 'administrator', $writerAccount];
        yield 'no admin fallback' => [$writer, 'writer', 'root@127.0.0.1'];
        yield 'writer cannot be backup' => [$writer, 'backup', $writerAccount];
        yield 'backup cannot be writer' => [$backup, 'writer', $backupAccount];
        yield 'missing one writer scope' => [array_slice($writer, 0, 2), 'writer', $writerAccount];
        yield 'missing one backup table' => [array_slice($backup, 0, 7), 'backup', $backupAccount];
        yield 'duplicate writer scope' => [[...$writer, $writer[1]], 'writer', $writerAccount];
        yield 'duplicate backup table' => [[...$backup, $backup[1]], 'backup', $backupAccount];
        yield 'USAGE alone supplies no privileges' => [[$writer[0]], 'writer', $writerAccount];
        foreach ([
            'global all' => 'GRANT ALL PRIVILEGES ON *.* TO `samass_stage15_test`@`127.0.0.1`',
            'global select' => 'GRANT SELECT ON *.* TO `samass_stage15_test`@`127.0.0.1`',
            'grant option' => $writer[1].' WITH GRANT OPTION',
            'role inheritance' => 'GRANT `synthetic_role` TO `samass_stage15_test`@`127.0.0.1`',
            'proxy' => 'GRANT PROXY ON `root`@`localhost` TO `samass_stage15_test`@`127.0.0.1`',
            'unescaped schema wildcards' => str_replace('samass\\_stage15\\_rehearsal', 'samass_stage15_rehearsal', $writer[1]),
            'wildcard percentage' => str_replace('samass\\_stage15\\_rehearsal', 'samass\\_stage15\\_%', $writer[1]),
            'unrelated database' => str_replace('samass\\_stage15\\_rehearsal', 'unrelated', $writer[1]),
            'protected schema writer access' => str_replace('samass\\_stage15\\_rehearsal', 'samassmarketdb', $writer[1]),
            'table-level writer substitute' => str_replace('`.*', '`.`role`', $writer[1]),
            'unapproved update' => str_replace('SELECT, INSERT', 'SELECT, UPDATE, INSERT', $writer[1]),
            'unapproved index' => str_replace('SELECT, INSERT', 'SELECT, INDEX, INSERT', $writer[1]),
            'column-limited substitute' => str_replace('SELECT, INSERT', 'SELECT (`id`), INSERT', $writer[1]),
            'statement suffix' => $writer[1].'; SELECT 1',
            'unknown syntax' => 'synthetic_private_grant_payload',
        ] as $case => $grant) {
            yield $case => [[...$writer, $grant], 'writer', $writerAccount];
        }
        foreach (['writer', 'backup'] as $profile) {
            $localhost = array_map(static fn (string $grant): string => str_replace('@`127.0.0.1`', '@`localhost`', $grant), self::scopedGrants($profile));
            yield 'matching localhost forbidden '.$profile => [$localhost, $profile, ($profile === 'backup' ? 'samass_stage15_backup' : 'samass_stage15_test').'@localhost'];
        }
        yield 'backup schema wildcard' => [[...$backup, 'GRANT SELECT ON `samassmarketdb`.* TO `samass_stage15_backup`@`127.0.0.1`'], 'backup', $backupAccount];
        yield 'backup additional table' => [[...$backup, 'GRANT SELECT ON `samassmarketdb`.`offre` TO `samass_stage15_backup`@`127.0.0.1`'], 'backup', $backupAccount];
        yield 'backup write privilege' => [[...$backup, 'GRANT INSERT ON `samassmarketdb`.`produit` TO `samass_stage15_backup`@`127.0.0.1`'], 'backup', $backupAccount];
    }

    #[DataProvider('unsafeScopedPrivilegeEvidence')]
    public function testScopedGrantParserFailsClosedWithoutExposingPrivateClauses(array $grants, string $profile, string $account): void
    {
        try {
            Guard::assertScopedGrants($grants, $profile, $account);
            self::fail('Unsafe grants or authenticated identity were accepted.');
        } catch (RuntimeException $exception) {
            self::assertStringStartsWith('Stage 15 blocked:', $exception->getMessage());
            self::assertStringNotContainsString('SYNTHETIC_PRIVATE_HASH', $exception->getMessage());
            self::assertStringNotContainsString('synthetic_private_grant_payload', $exception->getMessage());
            self::assertNull($exception->getPrevious());
        }
    }
}
