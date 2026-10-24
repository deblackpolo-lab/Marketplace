<?php

declare(strict_types=1);

namespace Tests\Unit;

use DevelopmentDatabaseGuard as Guard;
use DevelopmentStorefrontSeeder as Seeder;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Database\MySqlConnection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Facade;
use PDO;
use PDOStatement;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

require_once dirname(__DIR__, 2).'/database/seeds/DevelopmentStorefrontSeeder.php';

/** Fictional rows and constructor-free PDO mocks only; no Application is created. */
final class DevelopmentStorefrontSeederTest extends TestCase
{
    public static function settings(): array
    {
        return ['name' => 'mysql', 'driver' => 'mysql', 'url' => null, 'host' => '127.0.0.1', 'port' => '3306',
            'database' => 'samassmarket_dev_v2', 'username' => 'samass_dev_v2_setup', 'password' => 'synthetic-never-connect',
            'unix_socket' => '', 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci', 'prefix' => '',
            'prefix_indexes' => true, 'strict' => true, 'engine' => null, 'options' => []];
    }
    public static function identity(): array
    {
        return ['db' => 'samassmarket_dev_v2', 'hostname' => 'King', 'port' => 3306, 'version' => '10.4.32-MariaDB',
            'account' => 'samass_dev_v2_setup@127.0.0.1', 'active_role' => null, 'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci', 'sql_mode' => Guard::SQL_MODE, 'connection_id' => 404];
    }
    public static function grants(): array
    {
        return ['GRANT USAGE ON *.* TO `samass_dev_v2_setup`@`127.0.0.1`',
            'GRANT SELECT, INSERT, CREATE, ALTER ON `samassmarket\\_dev\\_v2`.* TO `samass_dev_v2_setup`@`127.0.0.1`'];
    }
    public static function attributes(): array
    {
        return ['driver' => 'mysql', 'tcp' => '127.0.0.1 via TCP/IP', 'emulated' => false, 'stringify' => false, 'persistent' => false, 'exceptions' => true];
    }
    public static function tables(): array
    {
        $tables = [...Guard::TABLES, 'migrations']; sort($tables);
        return array_map(static fn (string $table): array => ['table_name' => $table, 'table_type' => 'BASE TABLE', 'engine' => 'InnoDB', 'collation' => 'utf8mb4_unicode_ci'], $tables);
    }
    public static function ledger(): array
    {
        return array_map(static fn (string $migration, int $i): array => ['id' => $i + 1, 'migration' => $migration, 'batch' => 1], Guard::MIGRATIONS, array_keys(Guard::MIGRATIONS));
    }
    private static function blocked(callable $operation): void
    {
        try { $operation(); self::fail('Unsafe development fixture input was accepted.'); }
        catch (RuntimeException $error) {
            self::assertMatchesRegularExpression('/^Development fixture/', $error->getMessage());
            self::assertStringNotContainsString('SYNTHETIC_PRIVATE_FAILURE', $error->getMessage()); self::assertNull($error->getPrevious());
        }
    }

    public function testExactTargetRuntimeAndEmptyAllSixteenTableBaselineAreAcceptedWithoutEffects(): void
    {
        Guard::assertConfiguration(self::settings(), 'local', false);
        Guard::assertRuntime(self::identity(), self::grants(), self::attributes());
        Guard::assertSchema(self::tables(), self::ledger()); Guard::assertCounts(array_fill_keys(Guard::TABLES, 0));
        self::assertCount(15, Guard::TABLES); self::assertCount(15, Guard::MIGRATIONS); self::assertCount(16, self::tables());
        self::assertStringContainsString('ONLY_FULL_GROUP_BY', Guard::SQL_MODE);
        self::assertFalse(class_exists(\Illuminate\Foundation\Application::class, false));
    }

    public static function unsafeConfigurations(): iterable
    {
        foreach (['database' => 'samassmarketdb', 'other target' => 'samassmarket_dev', 'host' => 'localhost', 'port' => 3307,
            'driver' => 'pgsql', 'username' => 'root', 'password' => '', 'charset' => 'latin1', 'collation' => 'utf8mb4_general_ci',
            'prefix' => 'other_', 'strict' => false, 'url' => 'SYNTHETIC_PRIVATE_FAILURE', 'unix_socket' => '/socket', 'engine' => 'MyISAM',
            'options' => [PDO::MYSQL_ATTR_INIT_COMMAND => 'SYNTHETIC_PRIVATE_FAILURE'], 'read' => ['host' => 'other'], 'write' => ['database' => 'other'], 'name' => 'alternate'] as $key => $value) {
            $key = $key === 'other target' ? 'database' : $key;
            yield $key.' '.(is_scalar($value) ? (string) $value : 'structured') => [array_replace(self::settings(), [$key => $value]), 'local', false, [], 'mysql'];
        }
        yield 'production app' => [self::settings(), 'production', false, [], 'mysql'];
        yield 'cached config' => [self::settings(), 'local', true, [], 'mysql'];
        yield 'alternate name' => [self::settings(), 'local', false, [], 'other'];
        foreach (['DB_URL', 'DATABASE_URL', 'MYSQL_HOST', 'DB_SOCKET', 'APP_CONFIG_CACHE', '__conflict'] as $name) {
            yield 'ambient '.$name => [self::settings(), 'local', false, [$name => 'SYNTHETIC_PRIVATE_FAILURE'], 'mysql'];
        }
        yield 'ambient target mismatch' => [self::settings(), 'local', false, ['DB_DATABASE' => 'samassmarketdb'], 'mysql'];
        yield 'ambient password mismatch' => [self::settings(), 'local', false, ['DB_PASSWORD' => 'SYNTHETIC_PRIVATE_FAILURE'], 'mysql'];
    }

    #[DataProvider('unsafeConfigurations')]
    public function testUnsafeConfigurationIsRejectedBeforeAnyConnection(array $settings, string $environment, bool $cached, array $inputs, string $name): void
    {
        $connected = false;
        self::blocked(static function () use ($settings, $environment, $cached, $inputs, $name, &$connected): void { Guard::assertConfiguration($settings, $environment, $cached, $inputs, $name); $connected = true; });
        self::assertFalse($connected);
    }

    public static function unsafeRuntime(): iterable
    {
        foreach (['db' => 'samassmarketdb', 'hostname' => 'Other', 'port' => 3307, 'version' => '10.4.31-MariaDB',
            'account' => 'root@127.0.0.1', 'active_role' => 'admin', 'charset' => 'latin1', 'collation' => 'utf8mb4_general_ci',
            'sql_mode' => 'STRICT_TRANS_TABLES', 'connection_id' => '404'] as $key => $value) {
            yield 'identity '.$key => [array_replace(self::identity(), [$key => $value]), self::grants(), self::attributes()];
        }
        foreach (['driver' => 'pgsql', 'tcp' => 'localhost via named pipe', 'emulated' => true, 'stringify' => true, 'persistent' => true, 'exceptions' => false] as $key => $value) {
            yield 'attribute '.$key => [self::identity(), self::grants(), array_replace(self::attributes(), [$key => $value])];
        }
        $subject = '`samass_dev_v2_setup`@`127.0.0.1`';
        foreach (['GRANT ALL PRIVILEGES ON *.* TO '.$subject, 'GRANT SELECT ON `samassmarketdb`.* TO '.$subject,
            'GRANT DROP ON `samassmarket\\_dev\\_v2`.* TO '.$subject, 'GRANT UPDATE ON `samassmarket\\_dev\\_v2`.* TO '.$subject,
            'GRANT `admin` TO '.$subject, 'GRANT PROXY ON `root`@`localhost` TO '.$subject] as $i => $grant) {
            yield 'extra grant '.$i => [self::identity(), [...self::grants(), $grant], self::attributes()];
        }
        yield 'unescaped wildcard scope' => [self::identity(), str_replace('samassmarket\\_dev\\_v2', 'samassmarket_dev_v2', self::grants()), self::attributes()];
        yield 'localhost subject' => [self::identity(), str_replace('`127.0.0.1`', '`localhost`', self::grants()), self::attributes()];
        yield 'missing scope' => [self::identity(), [self::grants()[0]], self::attributes()];
        yield 'grant option' => [self::identity(), [self::grants()[0], self::grants()[1].' WITH GRANT OPTION'], self::attributes()];
    }

    #[DataProvider('unsafeRuntime')]
    public function testUnexpectedEffectiveIdentityPrivilegesAttributesAndStrictModeBlock(array $identity, array $grants, array $attributes): void
    { self::blocked(fn () => Guard::assertRuntime($identity, $grants, $attributes)); }

    public function testExactSemanticStrictModeAndMatchingEnvironmentAliasesAreAccepted(): void
    {
        $identity = self::identity(); $identity['sql_mode'] = implode(',', array_reverse(explode(',', Guard::SQL_MODE)));
        Guard::assertRuntime($identity, array_reverse(self::grants()), self::attributes());
        Guard::assertConfiguration(self::settings(), 'local', false, ['APP_ENV' => 'local', 'DB_CONNECTION' => 'mysql', 'DB_DATABASE' => Guard::DATABASE, 'DB_USERNAME' => Guard::USERNAME, 'DB_PASSWORD' => 'synthetic-never-connect']);
        self::assertSame(Guard::fingerprint(self::settings()), Guard::fingerprint(array_replace(self::settings(), ['name' => 'mysql'])));
        self::assertNotSame(Guard::fingerprint(self::settings()), Guard::fingerprint(array_replace(self::settings(), ['database' => 'samassmarketdb'])));
    }

    public static function badSchemas(): iterable
    {
        $tables = self::tables(); $ledger = self::ledger();
        yield 'missing table' => [array_slice($tables, 1), $ledger];
        yield 'extra table' => [[...$tables, ['table_name' => 'offre', 'table_type' => 'BASE TABLE', 'engine' => 'InnoDB', 'collation' => 'utf8mb4_unicode_ci']], $ledger];
        yield 'wrong table order' => [array_reverse($tables), $ledger];
        foreach (['table_type' => 'VIEW', 'engine' => 'MyISAM', 'collation' => 'utf8mb4_general_ci'] as $key => $value) { $copy = $tables; $copy[0][$key] = $value; yield $key => [$copy, $ledger]; }
        foreach (['id' => 99, 'batch' => 7, 'migration' => 'unrelated'] as $key => $value) { $copy = $ledger; $copy[0][$key] = $value; yield 'ledger '.$key => [$tables, $copy]; }
        yield 'missing ledger row' => [$tables, array_slice($ledger, 1)];
        yield 'unordered ledger' => [$tables, array_reverse($ledger)];
        yield 'duplicate ledger' => [$tables, [...$ledger, $ledger[0]]];
    }

    #[DataProvider('badSchemas')]
    public function testUnexpectedSchemaAndLedgerBlockBeforeSeeding(array $tables, array $ledger): void { self::blocked(fn () => Guard::assertSchema($tables, $ledger)); }

    public function testEveryBusinessTableMustBeEmptyAndOnlySevenFictionalRecordsMayAppearAfterSeeding(): void
    {
        foreach (Guard::TABLES as $table) {
            $counts = array_fill_keys(Guard::TABLES, 0); $counts[$table] = 1;
            self::blocked(fn () => Guard::assertCounts($counts));
        }
        $seeded = array_fill_keys(Guard::TABLES, 0); $seeded['information'] = 1; $seeded['categorie'] = $seeded['produit'] = 3;
        Guard::assertCounts($seeded, true); self::assertSame(7, array_sum($seeded));
        foreach ([array_reverse($seeded, true), array_replace($seeded, ['transaction' => 1]), array_replace($seeded, ['client' => '0'])] as $bad) { self::blocked(fn () => Guard::assertCounts($bad, true)); }
    }

    public function testFictionalFixturePayloadExactlyMatchesPreservedOriginalStaticExpressions(): void
    {
        $source = file_get_contents(dirname(__DIR__, 2).'/database/seeds/LocalStorefrontSeeder.php');
        $original = DevelopmentFixtureExpressionReader::fixtures($source, '2026-10-24');
        $fixtures = Seeder::fixtures('2026-10-24');
        self::assertSame($original, $fixtures);
        self::assertSame(['information', 'categorie', 'produit'], array_keys($fixtures));
        self::assertSame([1, 3, 3], array_map('count', array_values($fixtures)));
        foreach ($fixtures['produit'] as $row) {
            self::assertNull($row['fou_id']); self::assertNull($row['client_id']); self::assertNull($row['image_produit']);
            self::assertIsString($row['prix']); self::assertMatchesRegularExpression('/^[0-9]+\.00$/', $row['prix']);
        }
        foreach (['2026-02-30', '2026-1-01', 'not-a-date', '', "2026-10-24\0"] as $date) {
            try { Seeder::fixtures($date); self::fail('Invalid date accepted.'); } catch (RuntimeException $error) { self::assertSame('A valid fixture date is required.', $error->getMessage()); }
        }
        self::assertFalse(class_exists('LocalStorefrontSeeder', false), 'Original seeder class/run is never loaded.');
    }

    private function world(): DevelopmentSeederMemoryWorld
    {
        $world = new DevelopmentSeederMemoryWorld;
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::never())->method('exec');
        $pdo->method('getAttribute')->willReturnCallback(static fn (int $attribute): mixed => match ($attribute) {
            PDO::ATTR_DRIVER_NAME => 'mysql', PDO::ATTR_CONNECTION_STATUS => '127.0.0.1 via TCP/IP',
            PDO::ATTR_EMULATE_PREPARES, PDO::ATTR_STRINGIFY_FETCHES, PDO::ATTR_PERSISTENT => false,
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_SERVER_VERSION => '10.4.32-MariaDB', default => null,
        });
        $pdo->method('query')->willReturnCallback(function (string $sql) use ($world): PDOStatement {
            $statement = $this->createStub(PDOStatement::class);
            if (str_starts_with($sql, 'SELECT DATABASE() AS db,')) {
                ++$world->identityReads;
                if ($world->identityHook !== null) { ($world->identityHook)(); }
                $statement->method('fetch')->willReturn($world->identity);
            } elseif ($sql === 'SHOW GRANTS') {
                $statement->method('fetchAll')->willReturn(array_map(static fn (string $grant): array => ['grant' => $grant], $world->grants));
            } else { throw new RuntimeException('SYNTHETIC_PRIVATE_FAILURE unexpected direct SQL'); }
            return $statement;
        });
        $pdo->method('prepare')->willReturnCallback(function (string $sql) use ($world): PDOStatement {
            $world->events[] = 'prepare'; $bindings = []; $result = [];
            $statement = $this->createStub(PDOStatement::class);
            $statement->method('bindValue')->willReturnCallback(static function (int $position, mixed $value, int $type) use (&$bindings): bool { $bindings[$position] = $value; return true; });
            $statement->method('setFetchMode')->willReturn(true);
            $statement->method('execute')->willReturnCallback(static function () use ($world, $sql, &$bindings, &$result): bool { ksort($bindings); $result = $world->dispatch($sql, array_values($bindings)); return true; });
            $statement->method('fetchAll')->willReturnCallback(static function () use (&$result): array { return array_map(static fn (array $row): object => (object) $row, $result); });
            return $statement;
        });
        $pdo->method('beginTransaction')->willReturnCallback(static function () use ($world): bool { ++$world->begins; $world->active = true; $world->snapshot = $world->rows; $world->events[] = 'begin'; return true; });
        $pdo->method('commit')->willReturnCallback(static function () use ($world): bool { ++$world->commits; $world->active = false; $world->events[] = 'commit'; return true; });
        $pdo->method('rollBack')->willReturnCallback(static function () use ($world): bool { ++$world->rollbacks; $world->rows = $world->snapshot; $world->active = false; $world->events[] = 'rollback'; return true; });
        $pdo->method('inTransaction')->willReturnCallback(static fn (): bool => $world->active);
        $pdo->method('lastInsertId')->willReturn('1');
        $world->pdo = $pdo;
        $world->connection = new MySqlConnection($pdo, Guard::DATABASE, '', self::settings());
        return $world;
    }

    private function runSeeder(DevelopmentSeederMemoryWorld $world, ?array $configuration = null, string $environment = 'local', bool $cached = false): void
    {
        $oldContainer = Container::getInstance(); $oldFacade = Facade::getFacadeApplication();
        $resolved = new \ReflectionProperty(Facade::class, 'resolvedInstance'); $oldResolved = $resolved->getValue();
        $container = new DevelopmentSeederTestContainer($environment, $cached);
        $container->instance('config', new Repository(['database' => ['default' => 'mysql', 'connections' => ['mysql' => $configuration ?? self::settings()]]]));
        $container->instance('db', new class($world) {
            public function __construct(private DevelopmentSeederMemoryWorld $world) {}
            public function connection(string $name): MySqlConnection { ++$this->world->managerCalls; if ($name !== 'mysql') { throw new RuntimeException('SYNTHETIC_PRIVATE_FAILURE unexpected name'); } return $this->world->connection; }
        });
        $container->instance('date', new class { public function now(mixed $timezone = null): Carbon { return Carbon::parse('2026-10-24 12:00:00', 'UTC'); } });
        Container::setInstance($container); Facade::clearResolvedInstances(); Facade::setFacadeApplication($container);
        try { (new Seeder)->run(); }
        finally { Facade::clearResolvedInstances(); Facade::setFacadeApplication($oldFacade); $resolved->setValue(null, $oldResolved); Container::setInstance($oldContainer); }
    }

    public function testActualNewSeederRunUsesRealFrameworkTransactionWithOnlyMockPdoAndThreeFixtureInsertGroups(): void
    {
        $world = $this->world(); $this->runSeeder($world);
        self::assertSame(1, $world->managerCalls); self::assertSame(1, $world->begins); self::assertSame(1, $world->commits); self::assertSame(0, $world->rollbacks);
        self::assertSame(['information', 'categorie', 'produit'], $world->insertedTables);
        foreach (Seeder::fixtures('2026-10-24') as $table => $rows) {
            $expected = array_map(static function (array $row): array { ksort($row); return $row; }, $rows);
            self::assertSame($expected, $world->rows[$table]);
        }
        foreach (array_diff(Guard::TABLES, ['information', 'categorie', 'produit']) as $table) { self::assertSame([], $world->rows[$table]); }
        self::assertGreaterThan(30, $world->identityReads); self::assertNull($world->connection->getRawPdo());
        self::assertFalse(class_exists(\Illuminate\Foundation\Application::class, false));
    }

    public function testUnsafeResolvedConfigurationBlocksStandardSeederBeforeDbManagerOrMockSql(): void
    {
        foreach ([['database' => 'samassmarketdb'], ['url' => 'SYNTHETIC_PRIVATE_FAILURE'], ['read' => ['host' => 'elsewhere']]] as $changes) {
            $world = $this->world(); self::blocked(fn () => $this->runSeeder($world, array_replace(self::settings(), $changes)));
            self::assertSame(0, $world->managerCalls); self::assertSame(0, $world->identityReads); self::assertSame([], $world->events);
        }
    }

    public function testNonemptyAccountTableAndUnexpectedLedgerOrIdentityPreventTransactionAndAllFixtureWrites(): void
    {
        foreach (['nonempty', 'ledger', 'schema', 'account', 'mode'] as $case) {
            $world = $this->world();
            if ($case === 'nonempty') { $world->rows['user'][] = ['id' => 1, 'fictional' => true]; }
            if ($case === 'ledger') { $world->ledger[0]['batch'] = 7; }
            if ($case === 'schema') { $world->tables[0]['engine'] = 'MyISAM'; }
            if ($case === 'account') { $world->identity['account'] = 'root@127.0.0.1'; }
            if ($case === 'mode') { $world->identity['sql_mode'] = ''; }
            $before = $world->rows;
            self::blocked(fn () => $this->runSeeder($world));
            self::assertSame(0, $world->begins); self::assertSame([], $world->insertedTables); self::assertSame($before, $world->rows);
            self::assertNull($world->connection->getRawPdo());
        }
    }

    public function testMockedInsertFailureRollsBackTheActualFrameworkTransactionWithoutRetryOrOverwriting(): void
    {
        $world = $this->world(); $world->failInsert = 2;
        self::blocked(fn () => $this->runSeeder($world));
        self::assertSame(1, $world->begins); self::assertSame(0, $world->commits); self::assertSame(1, $world->rollbacks);
        self::assertSame(2, $world->insertAttempts); self::assertSame(['information'], $world->insertedTables);
        self::assertSame(array_fill_keys(Guard::TABLES, []), $world->rows); self::assertNull($world->connection->getRawPdo());
    }

    public function testPostInsertCountDriftRollsBackAllThreeGroupsAtomicallyInMockedFramework(): void
    {
        $world = $this->world(); $world->corruptPostCounts = true;
        self::blocked(fn () => $this->runSeeder($world));
        self::assertSame(1, $world->begins); self::assertSame(0, $world->commits); self::assertSame(1, $world->rollbacks);
        self::assertSame(3, $world->insertAttempts); self::assertSame(array_fill_keys(Guard::TABLES, []), $world->rows);
    }

    public function testPdoReplacementDuringIdentityReadCannotReachAnyReplacementQueryOrPreparedWrite(): void
    {
        $world = $this->world(); $replacement = $this->createMock(PDO::class);
        $replacement->expects(self::never())->method('query'); $replacement->expects(self::never())->method('prepare'); $replacement->expects(self::never())->method('exec');
        $world->identityHook = static function () use ($world, $replacement): void { $world->connection->setPdo($replacement); };
        self::blocked(fn () => $this->runSeeder($world));
        self::assertSame(0, $world->begins); self::assertSame([], $world->insertedTables); self::assertNull($world->connection->getRawPdo());
    }

    public function testRuntimePrefixDatabaseAndSessionIdChangesAreRejectedBeforeAnyWrite(): void
    {
        foreach (['prefix', 'database', 'session'] as $case) {
            $world = $this->world();
            $world->identityHook = static function () use ($world, $case): void {
                if ($case === 'prefix') { $world->connection->setTablePrefix('unexpected_'); }
                if ($case === 'database') { $world->connection->setDatabaseName('samassmarketdb'); }
                if ($case === 'session' && $world->identityReads > 1) { ++$world->identity['connection_id']; }
            };
            self::blocked(fn () => $this->runSeeder($world));
            self::assertSame(0, $world->begins); self::assertSame([], $world->insertedTables);
        }
    }

    public function testExistingReadOrDirectPdoIsRejectedBeforeAnyIdentityQuery(): void
    {
        foreach (['setReadPdo', 'setDirectPdo'] as $method) {
            $world = $this->world(); $alternate = $this->createMock(PDO::class);
            $alternate->expects(self::never())->method('query'); $alternate->expects(self::never())->method('prepare'); $alternate->expects(self::never())->method('exec');
            $world->connection->$method($alternate);
            self::blocked(fn () => $this->runSeeder($world));
            self::assertSame(0, $world->identityReads); self::assertSame(0, $world->begins); self::assertSame([], $world->insertedTables);
        }
    }

    public function testStrictSessionDriftInsideTransactionRollsBackWithoutFixtureInsertion(): void
    {
        $world = $this->world();
        $world->identityHook = static function () use ($world): void { if ($world->active) { $world->identity['sql_mode'] = ''; } };
        self::blocked(fn () => $this->runSeeder($world));
        self::assertSame(1, $world->begins); self::assertSame(1, $world->rollbacks); self::assertSame(0, $world->commits);
        self::assertSame([], $world->insertedTables); self::assertSame(array_fill_keys(Guard::TABLES, []), $world->rows);
    }

    public function testLostConnectionCannotInvokeAutomaticReconnectAndRetryFixtureInsertion(): void
    {
        $world = $this->world(); $world->failInsert = 1; $world->lostConnection = true;
        self::blocked(fn () => $this->runSeeder($world));
        self::assertSame(1, $world->begins); self::assertSame(1, $world->rollbacks); self::assertSame(0, $world->commits);
        self::assertSame(1, $world->insertAttempts); self::assertSame(array_fill_keys(Guard::TABLES, []), $world->rows);
    }

    public function testDisconnectFailureIsRedactedAndDoesNotPretendCommittedFixturesWereRolledBack(): void
    {
        $world = $this->world();
        $world->connection = new class($world->pdo, Guard::DATABASE, '', self::settings()) extends MySqlConnection {
            public function disconnect() { parent::disconnect(); throw new RuntimeException('SYNTHETIC_PRIVATE_FAILURE close'); }
        };
        self::blocked(fn () => $this->runSeeder($world));
        self::assertSame(1, $world->commits); self::assertSame(0, $world->rollbacks);
        self::assertSame(7, array_sum(array_map('count', $world->rows))); self::assertNull($world->connection->getRawPdo());
    }

    public function testExistingFrameworkTransactionOrUnmatchedPdoTransactionCannotBeNestedOrCommittedBySeeder(): void
    {
        foreach (['framework', 'pdo'] as $case) {
            $world = $this->world();
            if ($case === 'framework') { (new \ReflectionProperty(\Illuminate\Database\Connection::class, 'transactions'))->setValue($world->connection, 1); }
            else { $world->active = true; }
            self::blocked(fn () => $this->runSeeder($world));
            self::assertSame(0, $world->begins); self::assertSame(0, $world->commits); self::assertSame(0, $world->rollbacks);
            self::assertSame([], $world->insertedTables); self::assertSame(array_fill_keys(Guard::TABLES, []), $world->rows);
        }
    }
}

final class DevelopmentSeederTestContainer extends Container
{
    public function __construct(private string $appEnvironment, private bool $cached) {}
    public function environment(mixed ...$environments): string|bool { return $environments === [] ? $this->appEnvironment : in_array($this->appEnvironment, $environments, true); }
    public function configurationIsCached(): bool { return $this->cached; }
}

final class DevelopmentSeederMemoryWorld
{
    public PDO $pdo;
    public MySqlConnection $connection;
    public array $identity;
    public array $grants;
    public array $tables;
    public array $ledger;
    public array $rows;
    public array $snapshot = [];
    public array $events = [];
    public array $insertedTables = [];
    public int $identityReads = 0;
    public int $managerCalls = 0;
    public int $begins = 0;
    public int $commits = 0;
    public int $rollbacks = 0;
    public int $insertAttempts = 0;
    public bool $active = false;
    public bool $corruptPostCounts = false;
    public bool $lostConnection = false;
    public ?int $failInsert = null;
    public mixed $identityHook = null;
    public function __construct()
    {
        $this->identity = DevelopmentStorefrontSeederTest::identity(); $this->grants = DevelopmentStorefrontSeederTest::grants();
        $this->tables = DevelopmentStorefrontSeederTest::tables(); $this->ledger = DevelopmentStorefrontSeederTest::ledger(); $this->rows = array_fill_keys(Guard::TABLES, []);
    }
    public function dispatch(string $sql, array $bindings): array
    {
        $this->events[] = 'dispatch:'.$sql;
        if (str_starts_with($sql, 'SELECT TABLE_NAME AS table_name,')) { if ($bindings !== [Guard::DATABASE]) { throw new RuntimeException('SYNTHETIC_PRIVATE_FAILURE metadata target'); } return $this->tables; }
        if ($sql === 'select * from `migrations` order by `id` asc') { return $this->ledger; }
        if (preg_match('/^select count\(\*\) as `?aggregate`? from `([a-z_]+)`$/D', $sql, $match)) {
            if (!array_key_exists($match[1], $this->rows)) { throw new RuntimeException('SYNTHETIC_PRIVATE_FAILURE unknown count'); }
            $count = count($this->rows[$match[1]]);
            if ($this->corruptPostCounts && $this->insertAttempts === 3 && $match[1] === 'produit') { ++$count; }
            return [['aggregate' => $count]];
        }
        if (preg_match('/^insert into `(information|categorie|produit)` \(([^)]+)\) values /D', $sql, $match)) {
            if (!$this->active) { throw new RuntimeException('SYNTHETIC_PRIVATE_FAILURE insert outside transaction'); }
            ++$this->insertAttempts;
            if ($this->insertAttempts === $this->failInsert) { throw new \PDOException(($this->lostConnection ? 'server has gone away ' : '').'SYNTHETIC_PRIVATE_FAILURE simulated insert'); }
            preg_match_all('/`([^`]+)`/', $match[2], $columns);
            foreach (array_chunk($bindings, count($columns[1])) as $values) { $this->rows[$match[1]][] = array_combine($columns[1], $values); }
            $this->insertedTables[] = $match[1]; $this->events[] = 'insert:'.$match[1]; return [];
        }
        throw new RuntimeException('SYNTHETIC_PRIVATE_FAILURE SQL outside fictional fixture contract');
    }
}

/** Small literal-only token reader: it never evals PHP or calls the old seeder. */
final class DevelopmentFixtureExpressionReader
{
    private array $tokens;
    private array $variables;
    private int $at = 0;
    private function __construct(string $source, string $date)
    {
        $this->tokens = array_values(array_filter(token_get_all($source, TOKEN_PARSE), static fn (mixed $token): bool => !is_array($token) || !in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)));
        $this->variables = ['$date' => $date];
    }
    private function text(?int $index = null): string { $token = $this->tokens[$index ?? $this->at] ?? ''; return is_array($token) ? $token[1] : $token; }
    private function take(string $expected): void { if ($this->text() !== $expected) { throw new RuntimeException('Original fixture expression requires review.'); } ++$this->at; }
    public static function fixtures(string $source, string $date): array
    {
        $reader = new self($source, $date); $result = [];
        foreach ($reader->tokens as $i => $token) {
            if ($reader->text($i) === '$common' && $reader->text($i + 1) === '=') { $reader->at = $i + 2; $reader->variables['$common'] = $reader->expression(); }
        }
        foreach ($reader->tokens as $i => $token) {
            if ($reader->text($i) !== '$connection' || $reader->text($i + 1) !== '->' || $reader->text($i + 2) !== 'table' || $reader->text($i + 3) !== '(') { continue; }
            if (!is_array($reader->tokens[$i + 4] ?? null) || $reader->tokens[$i + 4][0] !== T_CONSTANT_ENCAPSED_STRING) { continue; }
            $reader->at = $i + 4; $table = $reader->expression(); $reader->take(')');
            if ($reader->text() !== '->' || $reader->text($reader->at + 1) !== 'insert') { continue; }
            $reader->at += 2; $reader->take('('); $rows = $reader->expression(); $reader->take(')');
            if (!is_string($table) || !is_array($rows) || isset($result[$table])) { throw new RuntimeException('Original fixture insertion requires review.'); }
            $result[$table] = array_is_list($rows) ? $rows : [$rows];
        }
        return $result;
    }
    private function expression(): mixed
    {
        $text = $this->text(); $token = $this->tokens[$this->at] ?? null;
        if ($text === '[') {
            ++$this->at; $array = [];
            while ($this->text() !== ']') {
                $value = $this->expression();
                if ($this->text() === '=>') { ++$this->at; $array[$value] = $this->expression(); } else { $array[] = $value; }
                if ($this->text() === ',') { ++$this->at; } elseif ($this->text() !== ']') { throw new RuntimeException('Unexpected original array syntax.'); }
            }
            ++$this->at; return $array;
        }
        if (is_array($token) && $token[0] === T_CONSTANT_ENCAPSED_STRING && str_starts_with($text, "'")) { ++$this->at; return str_replace(["\\'", '\\\\'], ["'", '\\'], substr($text, 1, -1)); }
        if (is_array($token) && $token[0] === T_LNUMBER) { ++$this->at; return (int) $text; }
        if (in_array(strtolower($text), ['null', 'true', 'false'], true)) { ++$this->at; return match (strtolower($text)) { 'null' => null, 'true' => true, default => false }; }
        if (array_key_exists($text, $this->variables)) { ++$this->at; return $this->variables[$text]; }
        if ($text === 'array_merge') {
            ++$this->at; $this->take('('); $a = $this->expression(); $this->take(','); $b = $this->expression(); $this->take(')');
            if (!is_array($a) || !is_array($b)) { throw new RuntimeException('Original fixture merge requires arrays.'); } return array_merge($a, $b);
        }
        throw new RuntimeException('Only original literal fixture expressions are accepted.');
    }
}
