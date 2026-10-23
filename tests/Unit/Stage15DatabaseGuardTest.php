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
            'host' => '127.0.0.1', 'port' => '3306',
            'database' => 'samass_stage15_test_synthetic',
            'server_version' => '10.4.32-MariaDB',
            'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci',
            'operations' => ['connect', 'migrate', 'fixtures'],
        ];
    }

    private static function config(): array
    {
        return [
            'name' => Guard::CONNECTION, 'driver' => 'mysql',
            'host' => '127.0.0.1', 'port' => '3306',
            'database' => 'samass_stage15_test_synthetic',
            'username' => 'synthetic_test_identity', 'password' => '',
            'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '', 'strict' => true,
        ];
    }

    public static function unsafeInputs(): iterable
    {
        yield 'missing approval' => [[], [], [], false];
        foreach (['samassmarketdb', 'SAMASSMARKETDB', 'forge', '', 'samass_stage15_test_x;DROP'] as $database) {
            yield 'denied database '.$database => [array_replace(self::approval(), ['database' => $database]), self::config(), ['STAGE15_MODE' => 'approved-disposable'], false];
        }
        foreach ([
            ['host' => 'localhost'], ['host' => '192.0.2.1'], ['port' => '3307'],
            ['driver' => 'pgsql'], ['database' => 'samassmarketdb'],
            ['name' => 'mysql'], ['url' => 'synthetic-url-must-not-leak'],
            ['unix_socket' => 'synthetic-socket'], ['prefix' => 'other_'],
            ['read' => ['host' => 'elsewhere']], ['write' => ['database' => 'samassmarketdb']],
            ['options' => [1002 => 'synthetic-init-command']], ['strict' => false],
        ] as $index => $change) {
            yield 'config override '.$index => [self::approval(), array_replace(self::config(), $change), ['STAGE15_MODE' => 'approved-disposable'], false];
        }
        foreach ([
            ['APP_ENV' => 'testing'],
            ['STAGE15_MODE' => 'pure'],
            ['STAGE15_MODE' => 'approved-disposable', 'APP_CONFIG_CACHE' => 'alternate-cache.php'],
            ['STAGE15_MODE' => 'approved-disposable', 'DATABASE_URL' => 'synthetic-url-must-not-leak'],
            ['STAGE15_MODE' => 'approved-disposable', 'DB_URL' => 'synthetic-url-must-not-leak'],
            ['STAGE15_MODE' => 'approved-disposable', 'DB_DATABASE' => 'samassmarketdb'],
            ['STAGE15_MODE' => 'approved-disposable', 'DB_CONNECTION' => 'mysql'],
            ['STAGE15_MODE' => 'approved-disposable', 'DB_SOCKET' => 'socket'],
            ['STAGE15_MODE' => 'approved-disposable', 'DB_HOST' => 'localhost'],
            ['STAGE15_MODE' => 'approved-disposable', 'DB_READ_HOST' => 'elsewhere'],
            ['STAGE15_MODE' => 'approved-disposable', 'STAGE15_DB_DATABASE' => 'samassmarketdb'],
            ['STAGE15_MODE' => 'approved-disposable', '__conflict' => true],
        ] as $index => $environment) {
            yield 'environment '.$index => [self::approval(), self::config(), $environment, false];
        }
        yield 'default cached config exists' => [self::approval(), self::config(), ['STAGE15_MODE' => 'approved-disposable'], true];
        yield 'no operation approval' => [array_replace(self::approval(), ['operations' => []]), self::config(), ['STAGE15_MODE' => 'approved-disposable'], false];
        yield 'malformed operation approval' => [array_replace(self::approval(), ['operations' => [['connect']]]), self::config(), ['STAGE15_MODE' => 'approved-disposable'], false];
        yield 'malformed port approval' => [array_replace(self::approval(), ['port' => ['3306']]), self::config(), ['STAGE15_MODE' => 'approved-disposable'], false];
        yield 'malformed environment override' => [self::approval(), self::config(), ['STAGE15_MODE' => 'approved-disposable', 'DB_PORT' => ['3306']], false];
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
        $result = Guard::afterPreflight(self::approval(), self::config(), ['STAGE15_MODE' => 'approved-disposable'], false, static function (Guard $guard) use (&$calls): string {
            ++$calls;
            self::assertSame('samass_stage15_test_synthetic', $guard->connectionConfig()['database']);

            return 'pure-callback';
        });
        self::assertSame('pure-callback', $result);
        self::assertSame(1, $calls);
    }

    public function testChangedResolvedConfigurationAndMigrationOverrideFailBeforeUse(): void
    {
        $guard = new Guard(self::approval(), self::config(), ['STAGE15_MODE' => 'approved-disposable']);
        foreach ([array_replace(self::config(), ['database' => 'samassmarketdb']), array_replace(self::config(), ['password' => 'synthetic-changed'])] as $changed) {
            try {
                $guard->assertConfiguration($changed, ['STAGE15_MODE' => 'approved-disposable']);
                self::fail('Changed resolved connection was accepted.');
            } catch (RuntimeException $exception) {
                self::assertStringNotContainsString('synthetic-changed', $exception->getMessage());
            }
        }
        $this->expectException(RuntimeException::class);
        $guard->assertConfiguration(self::config(), ['STAGE15_MODE' => 'approved-disposable'], false, Guard::CONNECTION);
    }

    public function testRuntimeIdentityIsCheckedOnEveryUse(): void
    {
        $guard = new Guard(self::approval(), self::config(), ['STAGE15_MODE' => 'approved-disposable']);
        $identity = ['db' => self::approval()['database'], 'port' => '3306', 'version' => '10.4.32-MariaDB', 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci', 'sql_mode' => 'STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION'];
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

    public function testRestoreAndDropAreNotImplicitlyAuthorized(): void
    {
        $guard = new Guard(self::approval(), self::config(), ['STAGE15_MODE' => 'approved-disposable']);
        foreach (['restore', 'drop_tables'] as $operation) {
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
        $guard = new Guard(self::approval(), self::config(), ['STAGE15_MODE' => 'approved-disposable']);
        $statement = $this->createMock(\PDOStatement::class);
        $statement->expects(self::once())->method('fetch')->willReturn([
            'db' => self::approval()['database'], 'port' => '3306', 'version' => '10.4.32-MariaDB',
            'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci', 'sql_mode' => 'STRICT_ALL_TABLES',
        ]);
        // PHPUnit disables native constructors; no connector, socket or real SQL.
        $pdo = $this->createMock(\PDO::class);
        $pdo->expects(self::once())->method('getAttribute')->with(\PDO::ATTR_DRIVER_NAME)->willReturn('mysql');
        $pdo->expects(self::once())->method('query')->willReturn($statement);
        $guard->assertPdoIdentity($pdo);
    }

    public function testPureRunnerCannotReachNativeConnectorEvenWithValidSyntheticApproval(): void
    {
        $guard = new Guard(self::approval(), self::config(), ['STAGE15_MODE' => 'approved-disposable']);
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('source-only runner cannot open connections');
        $guard->openPdo(dirname(__DIR__, 2));
    }

    public function testPdoFailureIsRedactedWithoutRetainingDriverException(): void
    {
        $guard = new Guard(self::approval(), self::config(), ['STAGE15_MODE' => 'approved-disposable']);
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
}
