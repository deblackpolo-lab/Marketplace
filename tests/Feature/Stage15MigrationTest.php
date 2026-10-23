<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Container\Container;
use Illuminate\Database\Connection;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Database\Migrations\DatabaseMigrationRepository;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Database\MySqlConnection;
use Illuminate\Database\QueryException;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Facade;
use PDO;
use PDOException;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Support\Stage15DatabaseGuard as Guard;
use Throwable;

// Even explicit-file execution under the stock config must encounter this gate.
require_once dirname(__DIR__).'/stage15-bootstrap.php';

/**
 * FUTURE ONLY. No application TestCase, HTTP, providers, reset traits or seeders.
 * Default phpunit.stage15.xml excludes this file and forces source-only mode.
 * After separate target/operation approval, use --no-configuration, the dedicated
 * bootstrap and this explicit file, STAGE15_MODE=approved-disposable, explicit
 * STAGE15_DB_* process variables and STAGE15_APPROVAL_JSON (never a .env file).
 * Exactly rehearsal/samass_stage15_rehearsal or verify-restored-backup/
 * samass_stage15_restore is accepted. Explicit set_session_sql_mode approval
 * permits one fixed SET SESSION only, between matching target identity checks.
 * The target must already exist. No database is created/dropped automatically.
 * Rehearsal leaves synthetic tables/data for inspection, including after failure.
 * Backup/restore is a separate approved native operation; the restore scenario
 * compares its target to an independently captured manifest, never imports SQL.
 */
final class Stage15MigrationTest extends TestCase
{
    private Guard $guard;
    private MySqlConnection $connection;
    private DatabaseMigrationRepository $repository;
    private Migrator $migrator;
    private string $root;
    private string $scenario;
    private ?array $restoreManifest = null;

    protected function setUp(): void
    {
        if (!defined('STAGE15_SOURCE_ONLY') || STAGE15_SOURCE_ONLY) {
            self::markTestSkipped('Database tests disabled before any application bootstrap or connection.');
        }
        try {
            $this->initializeApprovedScenario();
        } catch (QueryException|PDOException) {
            throw new RuntimeException('Stage 15 database setup failed; driver details redacted.');
        }
    }

    private function initializeApprovedScenario(): void
    {
        $this->scenario = getenv('STAGE15_SCENARIO') ?: '';
        $expected = $this->name() === 'testSeparatelyRestoredBackupMatchesApprovedManifest' ? 'verify-restored-backup' : 'rehearsal';
        if ($this->scenario !== $expected) {
            self::markTestSkipped('Select exactly one separately approved Stage 15 database scenario.');
        }
        $this->root = dirname(__DIR__, 2);
        $this->guard = Guard::fromEnvironment($this->root);
        if ($expected === 'rehearsal') {
            foreach (['migrate', 'fixtures', 'drop_tables'] as $operation) {
                $this->guard->assertOperation($operation);
            }
        } else {
            $this->guard->assertOperation('restore');
            $this->restoreManifest = $this->readRestoreManifest();
        }
        Guard::assertMigrationPaths($this->root, $this->paths());
        $pdo = $this->guard->openPdo($this->root);
        $config = $this->guard->connectionConfig();
        $this->connection = new class($pdo, $config['database'], '', $config) extends MySqlConnection {
            protected function run($query, $bindings, \Closure $callback)
            {
                try {
                    return parent::run($query, $bindings, $callback);
                } catch (QueryException|PDOException) {
                    // Never let PHPUnit render SQL, bindings or driver exception chains.
                    throw new RuntimeException('Stage 15 database operation failed; target retained for approved inspection.');
                }
            }
        };
        $guard = $this->guard;
        $root = $this->root;
        $this->connection->beforeExecuting(static function (string $sql, array $bindings, Connection $connection) use ($guard, $root, $pdo): void {
            $guard->assertConfiguration($connection->getConfig(), Guard::environment(), is_file($root.'/bootstrap/cache/config.php'));
            if ($connection->getPdo() !== $pdo || $connection->getReadPdo() !== $pdo
                || preg_match('/^\s*(?:USE|SET|GRANT|REVOKE|CREATE\s+DATABASE|DROP\s+DATABASE)\b/i', $sql)) {
                throw new RuntimeException('Stage 15 blocked: connection/session alteration.');
            }
            $guard->assertPdoIdentity($pdo);
        });

        // Minimal container only; no Foundation Application or application config.
        $resolver = new class($this->connection, $this->guard, $this->root) implements ConnectionResolverInterface {
            public function __construct(private Connection $connection, private Guard $guard, private string $root) {}

            public function connection($name = null)
            {
                if ($name !== null && $name !== Guard::CONNECTION) {
                    throw new RuntimeException('Stage 15 blocked: alternate connection.');
                }
                $this->guard->assertConfiguration($this->connection->getConfig(), Guard::environment(), is_file($this->root.'/bootstrap/cache/config.php'));

                return $this->connection;
            }

            public function getDefaultConnection() { return Guard::CONNECTION; }

            public function setDefaultConnection($name)
            {
                if ($name !== Guard::CONNECTION) {
                    throw new RuntimeException('Stage 15 blocked: default connection change.');
                }
            }
        };
        $container = new Container;
        $container->instance('db', $resolver);
        $container->instance('db.schema', $this->connection->getSchemaBuilder());
        Container::setInstance($container);
        Facade::setFacadeApplication($container);
        $this->repository = new class($resolver, 'migrations') extends DatabaseMigrationRepository {
            public bool $failNextLog = false;

            public function log($file, $batch)
            {
                if ($this->failNextLog) {
                    $this->failNextLog = false;
                    throw new RuntimeException('Stage 15 synthetic ledger failure.');
                }
                parent::log($file, $batch);
            }
        };
        $this->migrator = new Migrator($this->repository, $resolver, new Filesystem);
    }

    protected function tearDown(): void
    {
        // No drops, migrations, rollback, data cleanup or network calls on failure.
        if (isset($this->connection)) {
            $this->connection->disconnect();
            Facade::clearResolvedInstances();
            Facade::setFacadeApplication(null);
            Container::setInstance(null);
        }
    }

    public function testExplicitDisposableRehearsalPreservesSixTablesAndExercisesRecovery(): void
    {
        $this->databaseBoundary(fn () => $this->rehearse());
    }

    private function rehearse(): void
    {
        self::assertSame([], $this->tableNames(), 'Rehearsal refuses a nonempty target, including leftover previous runs.');
        $this->repository->createRepository();
        $this->runPaths(array_slice($this->paths(), 0, 6));
        $this->insertSyntheticFixture();
        $baseline = $this->snapshot(array_slice(array_values(Guard::MIGRATIONS), 0, 6));
        $ledger = $this->ledger();
        self::assertCount(6, $ledger);

        // Simulate incompatible/unledgered pre-existing role; never silently skip it.
        $this->connection->getSchemaBuilder()->create('role', static function ($table): void {
            $table->integer('incompatible_column');
        });
        $this->expectRunFailure($this->paths()[6], 'existing incompatible table');
        self::assertSame($ledger, $this->ledger());
        self::assertSame($baseline, $this->snapshot(array_slice(array_values(Guard::MIGRATIONS), 0, 6)));
        $this->dropSyntheticRole();

        // DDL succeeds but ledger recording fails: do not claim transaction rollback.
        $this->repository->failNextLog = true;
        $this->expectRunFailure($this->paths()[6], 'injected ledger failure');
        self::assertFalse($this->repository->failNextLog, 'Failure must occur at ledger logging after DDL.');
        self::assertContains('role', $this->tableNames());
        self::assertSame($ledger, $this->ledger());
        self::assertSame($baseline, $this->snapshot(array_slice(array_values(Guard::MIGRATIONS), 0, 6)));
        $this->expectRunFailure($this->paths()[6], 'retry after unledgered DDL must conflict');
        $this->dropSyntheticRole(); // Explicitly approved recovery, this synthetic table only.

        $this->runPaths(array_slice($this->paths(), 6));
        self::assertCount(15, $this->ledger());
        self::assertSame($ledger, array_slice($this->ledger(), 0, 6));
        self::assertSame($baseline, $this->snapshot(array_slice(array_values(Guard::MIGRATIONS), 0, 6)));
        $expected = [...array_values(Guard::MIGRATIONS), 'migrations'];
        sort($expected);
        self::assertSame($expected, $this->tableNames());
        $allBeforeRetry = $this->snapshot($expected);
        self::assertSame([], $this->runPaths($this->paths()));
        self::assertSame($allBeforeRetry, $this->snapshot($expected));
        $this->assertRuntimeDefinitions();
        $this->assertSyntheticCompatibility();
        // These writes must not alter any original six-table fixture/schema/ledger.
        self::assertSame($baseline, $this->snapshot(array_slice(array_values(Guard::MIGRATIONS), 0, 6)));
        self::assertSame($ledger, array_slice($this->ledger(), 0, 6));
    }

    public function testSeparatelyRestoredBackupMatchesApprovedManifest(): void
    {
        $this->databaseBoundary(fn () => $this->verifyRestoredBackup());
    }

    private function verifyRestoredBackup(): void
    {
        $manifest = $this->restoreManifest;
        self::assertNotNull($manifest);
        self::assertSame($manifest['tables'], $this->tableNames());
        self::assertSame($manifest['snapshot'], $this->snapshot($manifest['tables']), 'Exact restored schema, ordered record digests/counts and migration ledger.');
        // This verifies an independently restored target, not backup execution.
    }

    private function databaseBoundary(callable $scenario): void
    {
        try {
            $scenario();
        } catch (QueryException|PDOException) {
            // Also covers PDO attribute reads during grammar/schema compilation.
            // Assertion failures are deliberately preserved, never swallowed.
            throw new RuntimeException('Stage 15 database scenario failed; driver details redacted.');
        }
    }

    private function paths(): array
    {
        return array_map(fn (string $name): string => $this->root.'/database/migrations/'.$name, array_keys(Guard::MIGRATIONS));
    }

    private function runPaths(array $paths): array
    {
        $this->guard->assertOperation('migrate');
        Guard::assertMigrationPaths($this->root, $paths);

        return $this->migrator->run($paths);
    }

    private function expectRunFailure(string $path, string $case): void
    {
        $failed = false;
        try {
            $this->runPaths([$path]);
        } catch (Throwable) {
            $failed = true;
        }
        self::assertTrue($failed, $case.' must fail without modifying the ledger.');
    }

    private function dropSyntheticRole(): void
    {
        $this->guard->assertOperation('drop_tables');
        $this->connection->getSchemaBuilder()->drop('role');
    }

    private function insertSyntheticFixture(): void
    {
        $this->guard->assertOperation('fixtures');
        // Deliberately populate all six tables with synthetic edge values; no accounts.
        $fixtures = [
            'information' => ['id' => 41, 'slogan' => 'Synthetic bilingual fixture / essai'],
            'categorie' => ['id' => 42, 'libelle_fr' => 'Essai', 'libelle_en' => 'Synthetic'],
            'client' => ['id' => 43, 'nom' => 'Synthetic', 'profil' => 'fixture-only', 'profile' => 'distinct-field'],
            'produit' => ['id' => 44, 'categorie_id' => 42, 'prix' => '15000.00', 'fou_id' => null, 'client_id' => null, 'description_fr' => 'Préserver'],
            'seller' => ['id' => 45, 'produit_id' => 44, 'qte_vendu' => 0, 'commande_id' => null],
            'similaire' => ['id' => 46, 'produit_id' => 44, 'img' => null, 'typefichier' => 'Photo'],
        ];
        foreach ($fixtures as $table => $row) {
            $this->connection->table($table)->insert($row);
        }
    }

    private function tableNames(): array
    {
        $rows = $this->connection->select('SELECT TABLE_NAME AS name FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() ORDER BY TABLE_NAME');

        return array_map(static fn ($row): string => $row->name, $rows);
    }

    private function ledger(): array
    {
        return array_map(static fn ($row): array => (array) $row, $this->connection->table('migrations')->orderBy('id')->get()->all());
    }

    /** No rows are logged or exported; only schema/ordered-row hashes and counts. */
    private function snapshot(array $tables): array
    {
        sort($tables);
        $result = [];
        foreach ($tables as $table) {
            self::assertContains($table, [...array_values(Guard::MIGRATIONS), 'migrations']);
            $create = (array) $this->connection->selectOne('SHOW CREATE TABLE `'.$table.'`');
            $rows = array_map(static fn ($row): array => (array) $row, $this->connection->table($table)->orderBy('id')->get()->all());
            $result[$table] = Guard::snapshotDigest((string) array_values($create)[1], $rows);
        }

        return $result;
    }

    private function assertRuntimeDefinitions(): void
    {
        // Shared APPROVED test matrix, independent of source parsing; do not infer
        // types from *_id because provider stripe_id/paypal_id/zelle_id are strings.
        foreach (\Tests\Unit\Stage15MigrationDefinitionTest::definitions() as [$table, $expectedColumns, $expectedIndexes]) {
            $metadata = $this->connection->selectOne('SELECT ENGINE AS engine, TABLE_COLLATION AS collation_value FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?', [$table]);
            self::assertSame('InnoDB', $metadata->engine);
            self::assertSame($this->guard->connectionConfig()['collation'], $metadata->collation_value);
            $columns = $this->connection->select('SELECT COLUMN_NAME AS name, DATA_TYPE AS type, COLUMN_TYPE AS definition, IS_NULLABLE AS nullable, NUMERIC_PRECISION AS precision_value, NUMERIC_SCALE AS scale_value, CHARACTER_MAXIMUM_LENGTH AS max_length, COLUMN_KEY AS key_value, EXTRA AS extra_value FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? ORDER BY ORDINAL_POSITION', [$table]);
            self::assertSame(array_keys($expectedColumns), array_map(static fn ($column): string => $column->name, $columns));
            foreach ($columns as $column) {
                [$expectedType, $arguments, $nullable] = $expectedColumns[$column->name];
                self::assertSame(['integer' => 'int', 'string' => 'varchar'][$expectedType] ?? $expectedType, $column->type);
                self::assertSame($nullable ? 'YES' : 'NO', $column->nullable);
                if ($expectedType === 'integer') {
                    self::assertStringNotContainsString('unsigned', $column->definition);
                }
                if ($expectedType === 'string') {
                    self::assertSame($arguments[0], (int) $column->max_length);
                }
                if ($expectedType === 'decimal') {
                    self::assertSame($arguments[0], (int) $column->precision_value);
                    self::assertSame($arguments[1], (int) $column->scale_value);
                }
                if ($column->name === 'id') {
                    self::assertSame('PRI', $column->key_value);
                    self::assertStringContainsString('auto_increment', $column->extra_value);
                } else {
                    self::assertSame('', $column->extra_value);
                }
            }
            $constraints = $this->connection->select('SELECT CONSTRAINT_TYPE AS type FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?', [$table]);
            self::assertSame(['PRIMARY KEY'], array_map(static fn ($row): string => $row->type, $constraints));
        }
        foreach (\Tests\Unit\Stage15MigrationDefinitionTest::definitions() as [$table, $unusedColumns, $indexes]) {
            $actual = [];
            foreach ($this->connection->select('SELECT INDEX_NAME AS name, NON_UNIQUE AS nonunique_value, COLUMN_NAME AS col FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND INDEX_NAME<>? ORDER BY INDEX_NAME, SEQ_IN_INDEX', [$table, 'PRIMARY']) as $row) {
                self::assertSame(1, (int) $row->nonunique_value);
                $actual[$row->name][] = $row->col;
            }
            $actual = array_values($actual);
            $sort = static function (array &$values): void { usort($values, static fn (array $a, array $b): int => strcmp(json_encode($a), json_encode($b))); };
            $sort($indexes);
            $sort($actual);
            self::assertSame($indexes, $actual, 'Runtime index order for '.$table);
        }
    }

    private function assertSyntheticCompatibility(): void
    {
        $this->guard->assertOperation('fixtures');
        $email = str_repeat('e', 243).'@example.org';
        self::assertSame(255, strlen($email));
        $proof = json_encode([str_repeat('synthetic/path/', 50)], JSON_THROW_ON_ERROR);
        $optionalSets = [
            [], ['stripe_id' => 'synthetic-stripe'], ['paypal_id' => 'synthetic-payer'],
            ['zelle_id' => 'synthetic-zelle', 'fichier_preuve' => $proof],
            ['tel' => '0000000000', 'tx_reference' => 'synthetic-reference', 'message' => str_repeat('é', 1000), 'updated_at' => '2026-10-23 12:34:56'],
        ];
        foreach ($optionalSets as $index => $optional) {
            $id = $this->connection->table('transaction')->insertGetId(array_merge(['commande_id' => -2147483648, 'client_id' => 2147483647, 'montant' => $index === 0 ? '-0.01' : '9999999999999999.99', 'email' => $email], $optional));
            $row = $this->connection->table('transaction')->where('id', $id)->first();
            self::assertSame($email, $row->email);
            self::assertSame($index === 0 ? '-0.01' : '9999999999999999.99', $row->montant);
            self::assertSame(-2147483648, (int) $row->commande_id);
            self::assertSame(2147483647, (int) $row->client_id);
            foreach ($optional as $field => $value) {
                self::assertSame($value, $row->$field);
            }
        }
        // Missing references, duplicate business keys and negative quantities are
        // intentionally allowed by the approved compatibility schema, not secure rules.
        $this->connection->table('ligne_commande')->insert([['commande_id' => null, 'produit_id' => -1, 'client_id' => null, 'qte' => -1, 'somligne' => '-1.00'], ['commande_id' => null, 'produit_id' => -1, 'client_id' => null, 'qte' => -1, 'somligne' => '-1.00']]);
        self::assertSame(2, $this->connection->table('ligne_commande')->whereNull('etat1')->count());
        foreach ([['montant' => '10000000000000000.00'], ['client_id' => '2147483648'], ['email' => str_repeat('x', 256)]] as $tooLarge) {
            $before = $this->connection->table('transaction')->count();
            $failed = false;
            try {
                $this->connection->table('transaction')->insert($tooLarge);
            } catch (Throwable) {
                $failed = true;
            }
            self::assertTrue($failed, 'Strict mode must reject overflowing synthetic input.');
            self::assertSame($before, $this->connection->table('transaction')->count());
        }
    }

    private function readRestoreManifest(): array
    {
        try {
            $manifest = json_decode(getenv('STAGE15_RESTORE_MANIFEST_JSON') ?: '', true, 64, JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            throw new RuntimeException('Stage 15 blocked: approved restore manifest required.');
        }
        // Exact baseline seven-table OR post-upgrade sixteen-table evidence only.
        // This gate runs during setup before openPdo(), not after connection.
        return Guard::validateRestoreManifest($manifest);
    }
}
