<?php

declare(strict_types=1);

namespace Tests\Unit;

use Illuminate\Database\ConnectionResolver;
use Illuminate\Database\Migrations\DatabaseMigrationRepository;
use Illuminate\Database\MySqlConnection;
use Illuminate\Database\Schema\Blueprint;
use PDO;
use PDOStatement;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Support\Stage15ProtectedExecutionAdapter;
use Tests\Support\Stage15ProtectedObservableAdapter;
use Tests\Support\Stage15ProtectedEvidenceStore;
use Tests\Support\Stage15ProtectedMigrationCommand as Command;
use Tests\Support\Stage15ProtectedMigrationGuard as Guard;
use Tests\Support\Stage15ProtectedConnection;
use Tests\Support\Stage15ProtectedRepository;
use Tests\Support\Stage15ProtectedResolver;
use Tests\Support\Stage15ProtectedNativeAdapter;
use Tests\Support\Stage15ProtectedNativeEvidenceStore;

require_once __DIR__.'/Stage15ProtectedMigrationGuardTest.php';
require_once dirname(__DIR__).'/Support/Stage15ProtectedMigrationCommand.php';

/** Pure framework contracts only. Every PDO object is a constructor-free mock. */
final class Stage15ProtectedMigrationCommandTest extends TestCase
{
    public function testInstalledGrammarKeepsSignedIdentifiersAndCompositeIndexOrderWithoutDatabaseAccess(): void
    {
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::never())->method('query');
        $pdo->expects(self::never())->method('exec');
        $pdo->expects(self::never())->method('prepare');
        $pdo->method('getAttribute')->willReturn('10.4.32-MariaDB');
        $connection = new MySqlConnection($pdo, 'samassmarketdb', '', [
            'name' => 'stage15c_protected', 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci',
        ]);
        $connection->useDefaultSchemaGrammar();
        $blueprint = new Blueprint($connection, 'synthetic_definition', static function (Blueprint $table): void {
            $table->create();
            $table->engine = 'InnoDB';
            $table->integer('id', true);
            $table->integer('client_id')->nullable();
            $table->string('etat', 100)->nullable();
            $table->decimal('montant', 18, 2)->nullable();
            $table->index(['client_id', 'etat']);
        });
        $sql = $blueprint->toSql();
        self::assertCount(2, $sql);
        self::assertStringContainsString('`id` int not null auto_increment primary key', $sql[0]);
        self::assertStringContainsString('`montant` decimal(18, 2) null', $sql[0]);
        self::assertStringContainsString('default character set utf8mb4 collate', $sql[0]);
        self::assertStringContainsString('engine = InnoDB', $sql[0]);
        self::assertSame('alter table `synthetic_definition` add index `synthetic_definition_client_id_etat_index`(`client_id`, `etat`)', $sql[1]);
        self::assertStringNotContainsString('unsigned', implode(' ', $sql));
    }

    public function testInstalledRepositoryAppendsPreparedMigrationAndBatchOnTheSameMockPdo(): void
    {
        $statement = $this->createMock(PDOStatement::class);
        $bindings = [];
        $statement->expects(self::exactly(2))->method('bindValue')->willReturnCallback(
            static function (int $position, mixed $value, int $type) use (&$bindings): bool {
                $bindings[$position] = [$value, $type];
                return true;
            },
        );
        $statement->expects(self::once())->method('execute')->willReturn(true);
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::once())->method('prepare')
            ->with('insert into `migrations` (`migration`, `batch`) values (?, ?)')->willReturn($statement);
        $pdo->expects(self::once())->method('lastInsertId')->willReturn('7');
        $pdo->expects(self::never())->method('query');
        $pdo->expects(self::never())->method('exec');
        $connection = new MySqlConnection($pdo, 'samassmarketdb', '', ['name' => 'stage15c_protected']);
        $resolver = new ConnectionResolver(['stage15c_protected' => $connection]);
        $resolver->setDefaultConnection('stage15c_protected');
        $repository = new DatabaseMigrationRepository($resolver, 'migrations');
        $repository->log('2026_10_23_000007_create_role_table', 7);
        self::assertSame([
            1 => ['2026_10_23_000007_create_role_table', PDO::PARAM_STR],
            2 => [7, PDO::PARAM_INT],
        ], $bindings);
        self::assertSame($pdo, $connection->getRawPdo());
        self::assertFalse(class_exists(\Illuminate\Foundation\Application::class, false), 'No application/provider bootstrap.');
    }

    public static function withInspector(Stage15CWorld $world, callable $inspector): Command { return self::command($world, $inspector); }

    private static function command(Stage15CWorld $world, ?callable $inspector = null): Command
    {
        return new Command($world->guard,
            function () use ($world): Stage15ProtectedExecutionAdapter {
                $world->events[] = 'connect';
                if ($world->connectFailure) { throw new RuntimeException('SYNTHETIC_PRIVATE_FAILURE bad password'); }
                return $world->adapter;
            },
            $inspector ?? function (string $phase, array $step) use ($world): array {
                $world->events[] = 'inspect:'.$phase;
                if ($world->inspectFailure === $phase) { throw new RuntimeException('SYNTHETIC_PRIVATE_FAILURE inspector'); }
                $evidence = Stage15CFixtures::inspection($world->tablesCompleted, $world->ledgerCompleted);
                if ($world->inspectionMutation !== null) { $evidence = ($world->inspectionMutation)($phase, $evidence); }
                return $evidence;
            },
            function (string $path, Stage15ProtectedExecutionAdapter $adapter, callable $beforeStatement, callable $beforeLedger) use ($world): void {
                $world->events[] = 'execute';
                if ($world->executeOverride !== null) { ($world->executeOverride)($beforeStatement, $beforeLedger); return; }
                $statements = $world->guard->expectedStatements();
                foreach ($statements as $i => $sql) {
                    $isLedger = $i === count($statements) - 1;
                    if ($isLedger) { $world->events[] = 'before-ledger'; $beforeLedger(); }
                    if ($world->beforeMutation !== null) { ($world->beforeMutation)($i, $world); }
                    $token = $world->replacementToken ? new \stdClass : $adapter->token();
                    $bindings = $isLedger ? $world->guard->ledgerBindings() : [];
                    $beforeStatement($sql, $bindings, $token);
                    if ($world->statementFailure === $i) { throw new RuntimeException('SYNTHETIC_PRIVATE_FAILURE statement'); }
                    $world->statements[] = [$sql, $bindings];
                    $world->events[] = 'statement:'.$i;
                    if ($i === count($statements) - 2) { ++$world->tablesCompleted; }
                    if ($isLedger) { ++$world->ledgerCompleted; }
                }
            }, $world->store,
        );
    }

    private static function runWorld(Stage15CWorld $world): array
    {
        return self::command($world)->run('up', Stage15CFixtures::ROOT.'/database/migrations/'.$world->guard->step()['filename']);
    }

    public static function steps(): iterable { foreach (range(0, 8) as $step) { yield 'ordered step '.($step + 7) => [$step]; } }

    #[DataProvider('steps')]
    public function testEachSingleFileRunUsesVerifiedStrictSameTokenAndIndependentInspectionBeforeLedger(int $index): void
    {
        $world = new Stage15CWorld($index);
        $result = self::runWorld($world);
        self::assertNotEmpty($result);
        self::assertSame($index + 1, $world->tablesCompleted);
        self::assertSame($index + 1, $world->ledgerCompleted);
        self::assertSame(1, $world->adapter->setCount);
        self::assertSame(1, $world->adapter->closeCount);
        self::assertSame($world->guard->expectedStatements(), array_column($world->statements, 0));
        self::assertSame($world->guard->ledgerBindings(), $world->statements[array_key_last($world->statements)][1]);
        self::assertLessThan(array_search('execute', $world->events, true), array_search('strict', $world->events, true));
        self::assertLessThan(array_search('statement:'.(count($world->statements) - 1), $world->events, true), array_search('inspect:ddl-complete', $world->events, true));
        self::assertContains('inspect:preflight', $world->events);
        self::assertContains('inspect:complete', $world->events);
        self::assertNotEmpty($world->store->receipts);
    }

    public function testConstructionAndInvalidActionOrPathCannotConnectInspectExecuteOrPersist(): void
    {
        foreach ([['down', Stage15CFixtures::ROOT.'/database/migrations/'.array_key_first(Stage15CFixtures::FILES)],
            ['up', 'database/migrations'], ['up', Stage15CFixtures::ROOT.'/database/migrations/'.array_keys(Stage15CFixtures::FILES)[1]]] as [$action, $path]) {
            $world = new Stage15CWorld;
            $command = self::command($world);
            self::assertSame([], $world->events);
            Stage15ProtectedMigrationGuardTest::blocked(fn () => $command->run($action, $path));
            self::assertSame([], $world->events);
            self::assertSame([], $world->store->receipts);
        }
    }

    public static function ledgerDriftPhases(): iterable
    {
        yield 'before connection' => ['preflight', 0, 0];
        yield 'after DDL before ledger' => ['ddl-complete', 1, 0];
        yield 'after ledger' => ['complete', 2, 1];
    }

    #[DataProvider('ledgerDriftPhases')]
    public function testLedgerSchemaDriftStopsAtEveryLiveObservationPhase(string $phase, int $issued, int $ledger): void
    {
        $world = new Stage15CWorld;
        $world->inspectionMutation = static function (string $actual, array $evidence) use ($phase): array {
            if ($actual === $phase) { ++$evidence['ledger_metadata']['auto_increment']['next']; }
            return $evidence;
        };
        Stage15ProtectedMigrationGuardTest::blocked(fn () => self::runWorld($world));
        self::assertCount($issued, $world->statements);
        self::assertSame($ledger, $world->ledgerCompleted);
        self::assertArrayNotHasKey('complete.json', $world->store->receipts);
        if ($phase === 'preflight') { self::assertNotContains('connect', $world->events); }
    }

    public static function badInitialSessions(): iterable
    {
        foreach (['host' => 'localhost', 'port' => 3307, 'hostname' => 'other', 'version' => '10.4.31-MariaDB',
            'db' => 'other', 'charset' => 'latin1', 'collation' => 'utf8mb4_general_ci',
            'account' => 'root@127.0.0.1', 'active_role' => 'admin'] as $key => $value) {
            yield $key => [$key, $value];
        }
    }

    #[DataProvider('badInitialSessions')]
    public function testWrongInitialIdentityOrRolesPreventStrictSetterAndExecution(string $key, mixed $value): void
    {
        $world = new Stage15CWorld;
        $world->adapter->identity[$key] = $value;
        Stage15ProtectedMigrationGuardTest::blocked(fn () => self::runWorld($world));
        self::assertSame(0, $world->adapter->setCount);
        self::assertSame([], $world->statements);
        self::assertNotContains('execute', $world->events);
        self::assertSame(1, $world->adapter->closeCount);
    }

    public function testUnexpectedEffectiveGrantsPreventStrictSetterAndNoAdministratorFallbackOccurs(): void
    {
        $world = new Stage15CWorld;
        $world->adapter->grantRows[] = 'GRANT ALL PRIVILEGES ON *.* TO `samass_stage15_migrator`@`127.0.0.1`';
        Stage15ProtectedMigrationGuardTest::blocked(fn () => self::runWorld($world));
        self::assertSame(0, $world->adapter->setCount);
        self::assertSame(1, count(array_filter($world->events, static fn (string $event): bool => $event === 'connect')));
        self::assertSame([], $world->statements);
    }

    public function testWrongCredentialsAreRedactedWithoutAnyFallbackOrExecution(): void
    {
        $world = new Stage15CWorld;
        $world->connectFailure = true;
        Stage15ProtectedMigrationGuardTest::blocked(fn () => self::runWorld($world));
        self::assertNotContains('execute', $world->events);
        self::assertSame([], $world->statements);
        self::assertSame(0, $world->adapter->setCount);
    }

    public function testFailedOrMissingStrictInitializationStopsBeforeAnyDdl(): void
    {
        foreach (['fails', 'ineffective', 'changes-target'] as $case) {
            $world = new Stage15CWorld;
            $world->adapter->strictFailure = $case === 'fails';
            $world->adapter->ineffectiveStrict = $case === 'ineffective';
            $world->adapter->strictChangesTarget = $case === 'changes-target';
            Stage15ProtectedMigrationGuardTest::blocked(fn () => self::runWorld($world));
            self::assertSame(1, $world->adapter->setCount);
            self::assertSame([], $world->statements);
            self::assertNotContains('execute', $world->events);
        }
    }

    public static function badPreflightStates(): iterable
    {
        foreach (['ledger', 'inventory', 'original_six', 'metadata', 'reference', 'no_extra_objects', 'empty_tables'] as $field) { yield $field => [$field]; }
    }

    #[DataProvider('badPreflightStates')]
    public function testBadIndependentPreflightStopsBeforeConnectorOrDdl(string $field): void
    {
        $world = new Stage15CWorld;
        $world->inspectionMutation = static function (string $phase, array $evidence) use ($field): array {
            $evidence[$field] = $field === 'reference' ? 'untrusted' : ($field === 'no_extra_objects' ? false : ['unexpected']);
            return $evidence;
        };
        Stage15ProtectedMigrationGuardTest::blocked(fn () => self::runWorld($world));
        self::assertSame([], $world->statements);
        self::assertNotContains('execute', $world->events);
    }

    public function testChangedExecutionTokenAndChangedIdentityBeforeStatementPreventIt(): void
    {
        foreach (['token', 'account', 'mode', 'grant'] as $case) {
            $world = new Stage15CWorld;
            $world->replacementToken = $case === 'token';
            $world->beforeMutation = static function (int $sequence, Stage15CWorld $state) use ($case): void {
                if ($case === 'account') { $state->adapter->identity['account'] = 'root@127.0.0.1'; }
                if ($case === 'mode') { $state->adapter->identity['sql_mode'] = ''; }
                if ($case === 'grant') { $state->adapter->grantRows[] = 'GRANT DROP ON `samassmarketdb`.`role` TO `samass_stage15_migrator`@`127.0.0.1`'; }
            };
            Stage15ProtectedMigrationGuardTest::blocked(fn () => self::runWorld($world));
            self::assertSame([], $world->statements);
            self::assertSame(0, $world->ledgerCompleted);
        }
    }

    public function testUnexpectedSchemaAfterDdlStopsBeforeLedgerAndRetainsPartialState(): void
    {
        $world = new Stage15CWorld;
        $world->inspectionMutation = static function (string $phase, array $evidence): array {
            if ($phase === 'ddl-complete') { $evidence['metadata']['role']['columns']['lib'] = ['string', [10], true]; }
            return $evidence;
        };
        Stage15ProtectedMigrationGuardTest::blocked(fn () => self::runWorld($world));
        self::assertSame(1, $world->tablesCompleted);
        self::assertSame(0, $world->ledgerCompleted);
        self::assertCount(1, $world->statements);
        self::assertNotEmpty($world->store->receipts);
        self::assertSame(1, $world->adapter->closeCount);
    }

    public function testDdlAndLedgerFailuresRetainEvidenceAndNeverRollbackRetryOrRunAnotherFile(): void
    {
        foreach ([0, 1] as $sequence) {
            $world = new Stage15CWorld;
            $world->statementFailure = $sequence;
            Stage15ProtectedMigrationGuardTest::blocked(fn () => self::runWorld($world));
            self::assertSame($sequence === 0 ? 0 : 1, $world->tablesCompleted);
            self::assertSame(0, $world->ledgerCompleted);
            self::assertSame($sequence, count($world->statements));
            self::assertSame(1, count(array_filter($world->events, static fn (string $event): bool => $event === 'execute')));
            self::assertNotEmpty($world->store->receipts);
            self::assertStringNotContainsString('SYNTHETIC_PRIVATE_FAILURE', json_encode($world->store->receipts, JSON_THROW_ON_ERROR));
        }
    }

    public function testDuplicateAttemptAndExistingUnledgeredDdlAreRejectedWithoutAutomaticRepair(): void
    {
        foreach (['applied', 'unledgered'] as $case) {
            $world = new Stage15CWorld;
            $world->tablesCompleted = 1;
            $world->ledgerCompleted = $case === 'applied' ? 1 : 0;
            Stage15ProtectedMigrationGuardTest::blocked(fn () => self::runWorld($world));
            self::assertSame([], $world->statements);
            self::assertNotContains('execute', $world->events);
            self::assertSame(1, $world->tablesCompleted);
        }
    }

    public function testFailureOfEvidenceStoreOrInspectorDoesNotProduceUnrecordedWrites(): void
    {
        foreach (['store', 'preflight'] as $phase) {
            $world = new Stage15CWorld;
            $world->store->fail = $phase === 'store';
            $world->inspectFailure = $phase === 'preflight' ? 'preflight' : null;
            Stage15ProtectedMigrationGuardTest::blocked(fn () => self::runWorld($world));
            self::assertSame([], $world->statements);
            self::assertNotContains('execute', $world->events);
        }
    }

    public function testSameCommandInstanceCannotExecuteTwice(): void
    {
        $world = new Stage15CWorld;
        $command = self::command($world);
        $path = Stage15CFixtures::ROOT.'/database/migrations/'.$world->guard->step()['filename'];
        $command->run('up', $path);
        $events = $world->events; $statements = $world->statements; $receipts = $world->store->receipts;
        Stage15ProtectedMigrationGuardTest::blocked(fn () => $command->run('up', $path));
        self::assertSame($events, $world->events);
        self::assertSame($statements, $world->statements);
        self::assertSame($receipts, $world->store->receipts);
    }

    public function testIncompleteOrMisorderedExecutorCannotClaimSuccessfulCompletion(): void
    {
        foreach (['omit-ledger', 'skip-ddl', 'repeat-ddl', 'ledger-without-observer'] as $case) {
            $world = new Stage15CWorld;
            $world->executeOverride = static function (callable $before, callable $beforeLedger) use ($world, $case): void {
                $sql = $world->guard->expectedStatements();
                if ($case === 'skip-ddl') { $beforeLedger(); return; }
                $before($sql[0], [], $world->adapter->token());
                if ($case === 'repeat-ddl') { $before($sql[0], [], $world->adapter->token()); }
                if ($case === 'ledger-without-observer') { $before($sql[1], $world->guard->ledgerBindings(), $world->adapter->token()); }
            };
            Stage15ProtectedMigrationGuardTest::blocked(fn () => self::runWorld($world));
            self::assertArrayNotHasKey('complete.json', $world->store->receipts);
            self::assertArrayHasKey('failure.json', $world->store->receipts);
            self::assertTrue($world->store->receipts['failure.json']['retain_partial_state']);
        }
    }

    public function testStateChangedByIndependentObserverIsRecheckedBeforeLedger(): void
    {
        $world = new Stage15CWorld;
        $world->inspectionMutation = static function (string $phase, array $evidence) use ($world): array {
            if ($phase === 'ddl-complete') { $world->adapter->identity['account'] = 'root@127.0.0.1'; }
            return $evidence;
        };
        Stage15ProtectedMigrationGuardTest::blocked(fn () => self::runWorld($world));
        self::assertCount(1, $world->statements);
        self::assertSame(1, $world->tablesCompleted);
        self::assertSame(0, $world->ledgerCompleted);
        self::assertArrayNotHasKey('ddl-verified.json', $world->store->receipts);
    }

    public function testUnexpectedPostLedgerPreservationDriftRetainsLedgerAndStops(): void
    {
        $world = new Stage15CWorld;
        $world->inspectionMutation = static function (string $phase, array $evidence): array {
            if ($phase === 'complete') { $evidence['original_six']['produit']['rows_sha256'] = str_repeat('b', 64); }
            return $evidence;
        };
        Stage15ProtectedMigrationGuardTest::blocked(fn () => self::runWorld($world));
        self::assertSame(1, $world->tablesCompleted);
        self::assertSame(1, $world->ledgerCompleted);
        self::assertArrayNotHasKey('complete.json', $world->store->receipts);
        self::assertSame('final-inspection', $world->store->receipts['failure.json']['phase']);
    }

    public function testEvidenceFailureImmediatelyBeforeWritePreventsThatWrite(): void
    {
        $world = new Stage15CWorld;
        $world->store->failName = 'statement-0-intent.json';
        Stage15ProtectedMigrationGuardTest::blocked(fn () => self::runWorld($world));
        self::assertSame([], $world->statements);
        self::assertSame(0, $world->tablesCompleted);
        self::assertArrayHasKey('intent.json', $world->store->receipts);
        self::assertArrayHasKey('failure.json', $world->store->receipts);
    }

    public function testEvidenceCallbacksChangingSessionOrPdoCannotAuthorizeThePendingWrite(): void
    {
        foreach (['mode', 'token'] as $case) {
            $world = new Stage15CWorld;
            $world->store->afterWrite = static function (string $name) use ($world, $case): void {
                if ($name !== 'statement-0-intent.json') { return; }
                if ($case === 'mode') { $world->adapter->identity['sql_mode'] = ''; }
                else { $world->adapter->rotateToken(); }
            };
            Stage15ProtectedMigrationGuardTest::blocked(fn () => self::runWorld($world));
            self::assertSame([], $world->statements);
            self::assertArrayHasKey('statement-0-intent.json', $world->store->receipts);
            self::assertArrayHasKey('failure.json', $world->store->receipts);
            self::assertArrayNotHasKey('complete.json', $world->store->receipts);
        }
    }

    public function testFailedDisconnectCannotLeaveSuccessfulReceipt(): void
    {
        $world = new Stage15CWorld;
        $world->adapter->closeFailure = true;
        Stage15ProtectedMigrationGuardTest::blocked(fn () => self::runWorld($world));
        self::assertSame(1, $world->ledgerCompleted, 'Already appended ledger is retained after a cleanup error.');
        self::assertArrayHasKey('failure.json', $world->store->receipts);
        self::assertArrayNotHasKey('complete.json', $world->store->receipts, 'A PASS receipt must follow successful final verification/disconnection.');
    }

    public function testPartialIndexFailureRetainsCreatedTableAndPreventsLedger(): void
    {
        $world = new Stage15CWorld(4);
        $world->statementFailure = 2;
        $world->beforeMutation = static function (int $sequence, Stage15CWorld $state): void {
            if ($sequence === 1) { $state->tablesCompleted = 5; }
        };
        Stage15ProtectedMigrationGuardTest::blocked(fn () => self::runWorld($world));
        self::assertSame(5, $world->tablesCompleted, 'CREATE and first index may persist although remaining index failed.');
        self::assertSame(4, $world->ledgerCompleted);
        self::assertCount(2, $world->statements);
        self::assertSame(3, $world->store->receipts['failure.json']['issued_statements']);
        self::assertArrayNotHasKey('ddl-verified.json', $world->store->receipts);
        self::assertArrayNotHasKey('complete.json', $world->store->receipts);
    }

    private function mockPinnedConnection(PDO $pdo, ?callable $verify = null, ?callable $before = null): Stage15ProtectedConnection
    {
        return new Stage15ProtectedConnection($pdo, Stage15CFixtures::guard(),
            $verify ?? static function (): void {},
            $before ?? static function (): void {},
        );
    }

    public function testLockedFrameworkUsesSameReadWriteDirectPdoAndVerifiesBeforePreparedDdl(): void
    {
        $events = [];
        $statement = $this->createMock(PDOStatement::class);
        $statement->expects(self::once())->method('execute')->willReturnCallback(static function () use (&$events): bool { $events[] = 'execute'; return true; });
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::once())->method('prepare')->willReturnCallback(static function (string $sql) use (&$events, $statement): PDOStatement { $events[] = 'prepare'; return $statement; });
        $pdo->expects(self::never())->method('query');
        $pdo->expects(self::never())->method('exec');
        $pdo->method('getAttribute')->willReturn('10.4.32-MariaDB');
        $connection = $this->mockPinnedConnection($pdo,
            static function () use (&$events): void { $events[] = 'verify'; },
            static function (string $sql, array $bindings, PDO $actual) use (&$events, $pdo): void { self::assertSame($pdo, $actual); $events[] = 'authorize'; },
        );
        self::assertSame($pdo, $connection->getRawPdo());
        self::assertSame($pdo, $connection->getRawReadPdo());
        self::assertNull($connection->getRawDirectPdo());
        self::assertSame($pdo, $connection->getPdo());
        self::assertSame($pdo, $connection->getReadPdo());
        Stage15ProtectedMigrationGuardTest::blocked(fn () => $connection->getDirectPdo());
        self::assertTrue($connection->statement(Stage15CFixtures::guard()->expectedStatements()[0]));
        self::assertLessThan(array_search('prepare', $events, true), array_search('authorize', $events, true));
        self::assertLessThan(array_search('prepare', $events, true), array_search('verify', $events, true));
        self::assertSame('execute', $events[array_key_last($events)]);
    }

    public static function forbiddenConnectionMutations(): iterable
    {
        yield 'write closure' => ['setPdo', [static fn () => throw new RuntimeException('SYNTHETIC_PRIVATE_FAILURE closure')]];
        yield 'read closure' => ['setReadPdo', [static fn () => throw new RuntimeException('SYNTHETIC_PRIVATE_FAILURE closure')]];
        yield 'direct closure' => ['setDirectPdo', [static fn () => throw new RuntimeException('SYNTHETIC_PRIVATE_FAILURE closure')]];
        yield 'missing write' => ['setPdo', [null]];
        yield 'reconnector' => ['setReconnector', [static fn () => null]];
        yield 'reconnect' => ['reconnect', []];
        yield 'replica config' => ['setReadPdoConfig', [['host' => 'elsewhere']]];
        yield 'database switch' => ['setDatabaseName', ['unrelated']];
        yield 'table prefix' => ['setTablePrefix', ['unrelated_']];
        yield 'pretend' => ['pretend', [static fn () => null]];
        yield 'logging' => ['enableQueryLog', []];
        yield 'transaction callback' => ['transaction', [static fn () => null]];
        yield 'begin transaction' => ['beginTransaction', []];
        yield 'commit' => ['commit', []];
        yield 'rollback' => ['rollBack', []];
        yield 'transaction callback registration' => ['beforeStartingTransaction', [static fn () => null]];
    }

    #[DataProvider('forbiddenConnectionMutations')]
    public function testLockedFrameworkRejectsConnectionSwitchesWithoutNativeCalls(string $method, array $arguments): void
    {
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::never())->method('beginTransaction');
        $pdo->expects(self::never())->method('commit');
        $pdo->expects(self::never())->method('rollBack');
        $pdo->expects(self::never())->method('query');
        $pdo->expects(self::never())->method('prepare');
        $pdo->expects(self::never())->method('exec');
        $connection = $this->mockPinnedConnection($pdo);
        Stage15ProtectedMigrationGuardTest::blocked(fn () => $connection->$method(...$arguments));
        self::assertSame($pdo, $connection->getRawPdo());
    }

    public static function poisonedRawPdos(): iterable
    {
        foreach (['pdo', 'readPdo', 'directPdo'] as $property) {
            foreach (['closure', 'missing', 'replacement'] as $kind) {
                if ($property === 'directPdo' && $kind === 'missing') { continue; }
                yield $property.' '.$kind => [$property, $kind];
            }
        }
    }

    #[DataProvider('poisonedRawPdos')]
    public function testRawPdoPoisoningFailsBeforeClosureResolutionVerificationOrStatement(string $property, string $kind): void
    {
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::never())->method('query');
        $pdo->expects(self::never())->method('prepare');
        $pdo->expects(self::never())->method('exec');
        $closureCalls = $beforeCalls = $verifyCalls = 0;
        $connection = $this->mockPinnedConnection($pdo,
            static function () use (&$verifyCalls): void { ++$verifyCalls; },
            static function () use (&$beforeCalls): void { ++$beforeCalls; },
        );
        $value = match ($kind) {
            'closure' => static function () use (&$closureCalls, $pdo): PDO { ++$closureCalls; return $pdo; },
            'missing' => null,
            default => $this->createStub(PDO::class),
        };
        (new \ReflectionProperty(\Illuminate\Database\Connection::class, $property))->setValue($connection, $value);
        Stage15ProtectedMigrationGuardTest::blocked(fn () => $connection->statement(Stage15CFixtures::guard()->expectedStatements()[0]));
        self::assertSame(0, $closureCalls);
        self::assertSame(0, $beforeCalls);
        self::assertSame(0, $verifyCalls);
    }

    public function testLostConnectionFailureCannotRetrySqlOrUseRegisteredReconnector(): void
    {
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::once())->method('prepare')->willThrowException(new \PDOException('server has gone away SYNTHETIC_PRIVATE_FAILURE'));
        $pdo->expects(self::never())->method('query');
        $pdo->expects(self::never())->method('exec');
        $connection = $this->mockPinnedConnection($pdo);
        Stage15ProtectedMigrationGuardTest::blocked(fn () => $connection->statement(Stage15CFixtures::guard()->expectedStatements()[0]));
    }

    public function testInjectedReconnectorCannotRunBeforeAnyStatement(): void
    {
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::never())->method('prepare');
        $connection = $this->mockPinnedConnection($pdo);
        $reconnects = 0;
        (new \ReflectionProperty(\Illuminate\Database\Connection::class, 'reconnector'))->setValue($connection,
            static function () use (&$reconnects): void { ++$reconnects; });
        Stage15ProtectedMigrationGuardTest::blocked(fn () => $connection->statement(Stage15CFixtures::guard()->expectedStatements()[0]));
        self::assertSame(0, $reconnects);
    }

    public function testResolverCannotSelectAliasesOrSwitchItsDefault(): void
    {
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::never())->method('query');
        $pdo->expects(self::never())->method('prepare');
        $pdo->expects(self::never())->method('exec');
        $connection = $this->mockPinnedConnection($pdo);
        $resolver = new Stage15ProtectedResolver($connection);
        self::assertSame(Guard::CONNECTION, $resolver->getDefaultConnection());
        self::assertSame($connection, $resolver->connection());
        self::assertSame($connection, $resolver->connection(Guard::CONNECTION));
        $resolver->setDefaultConnection(Guard::CONNECTION);
        foreach (['mysql', 'stage15_disposable', 'read', ''] as $name) {
            Stage15ProtectedMigrationGuardTest::blocked(fn () => $resolver->connection($name));
            Stage15ProtectedMigrationGuardTest::blocked(fn () => $resolver->setDefaultConnection($name));
        }
    }

    public function testProtectedRepositoryRequiresDdlObservationBeforeSamePdoPreparedLedgerInsert(): void
    {
        $events = [];
        $statement = $this->createMock(PDOStatement::class);
        $statement->expects(self::exactly(2))->method('bindValue')->willReturn(true);
        $statement->expects(self::once())->method('execute')->willReturn(true);
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::once())->method('prepare')->with('insert into `migrations` (`migration`, `batch`) values (?, ?)')
            ->willReturnCallback(static function () use (&$events, $statement): PDOStatement { $events[] = 'prepare'; return $statement; });
        $pdo->expects(self::once())->method('lastInsertId')->willReturn('7');
        $pdo->expects(self::never())->method('query');
        $pdo->expects(self::never())->method('exec');
        $connection = $this->mockPinnedConnection($pdo, static function () use (&$events): void { $events[] = 'verify'; },
            static function (string $sql, array $bindings, PDO $actual) use (&$events, $pdo): void {
                self::assertSame($pdo, $actual);
                Stage15CFixtures::guard()->assertStatement($sql, $bindings, 1);
                $events[] = 'authorize';
            });
        $repository = new Stage15ProtectedRepository(new Stage15ProtectedResolver($connection), Stage15CFixtures::guard(),
            static function () use (&$events): void { $events[] = 'independent-ddl-observer'; });
        $repository->log(...Stage15CFixtures::guard()->ledgerBindings());
        self::assertSame('independent-ddl-observer', $events[0]);
        self::assertLessThan(array_search('prepare', $events, true), array_search('authorize', $events, true));
        self::assertSame($pdo, $connection->getRawPdo());
    }

    public function testProtectedRepositoryRejectsResetDeletionAndIncorrectLogBeforeAnySql(): void
    {
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::never())->method('prepare');
        $pdo->expects(self::never())->method('query');
        $pdo->expects(self::never())->method('exec');
        $beforeCalls = 0;
        $repository = new Stage15ProtectedRepository(new Stage15ProtectedResolver($this->mockPinnedConnection($pdo)), Stage15CFixtures::guard(),
            static function () use (&$beforeCalls): void { ++$beforeCalls; });
        Stage15ProtectedMigrationGuardTest::blocked(fn () => $repository->createRepository());
        Stage15ProtectedMigrationGuardTest::blocked(fn () => $repository->deleteRepository());
        Stage15ProtectedMigrationGuardTest::blocked(fn () => $repository->delete((object) ['migration' => 'synthetic']));
        Stage15ProtectedMigrationGuardTest::blocked(fn () => $repository->log('wrong', 7));
        Stage15ProtectedMigrationGuardTest::blocked(fn () => $repository->log(Stage15CFixtures::guard()->ledgerBindings()[0], 8));
        self::assertSame(0, $beforeCalls);
    }

    public function testCliImportIsInertInDedicatedPureRunnerAndDoesNotLoadMigrationFiles(): void
    {
        $before = get_included_files();
        ob_start();
        try { require_once dirname(__DIR__, 2).'/tools/stage15c-migrate.php'; }
        finally { $output = ob_get_clean(); }
        self::assertSame('', $output);
        self::assertTrue(STAGE15_SOURCE_ONLY);
        self::assertFalse(class_exists(\Illuminate\Foundation\Application::class, false));
        foreach (array_diff(get_included_files(), $before) as $path) {
            self::assertStringNotContainsString('/database/migrations/', str_replace('\\', '/', $path));
        }
    }

    public function testPureModeHardDeniesNativeAdaptersEvenIfNativeFlagIsTrue(): void
    {
        self::assertTrue(STAGE15_SOURCE_ONLY);
        if (!defined('STAGE15C_NATIVE_ENABLED')) { define('STAGE15C_NATIVE_ENABLED', true); }
        self::assertTrue(STAGE15C_NATIVE_ENABLED);
        Stage15ProtectedMigrationGuardTest::blocked(fn () => Stage15ProtectedNativeAdapter::nativeGate());
        Stage15ProtectedMigrationGuardTest::blocked(fn () => new Stage15ProtectedNativeAdapter(Stage15CFixtures::guard(), [
            'STAGE15C_MODE' => 'approved-protected', 'STAGE15C_MIGRATOR_USERNAME' => 'samass_stage15_migrator',
            'STAGE15C_MIGRATOR_PASSWORD' => 'synthetic-source-only-never-used',
        ]));
        Stage15ProtectedMigrationGuardTest::blocked(fn () => new Stage15ProtectedNativeEvidenceStore(
            'C:/synthetic-source-only-must-not-be-read',
        ));
        self::assertFalse(class_exists(\Illuminate\Foundation\Application::class, false));
    }

    public function testReleasedFrameworkConnectionCannotBeReused(): void
    {
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::never())->method('query');
        $pdo->expects(self::never())->method('prepare');
        $pdo->expects(self::never())->method('exec');
        $connection = $this->mockPinnedConnection($pdo);
        $connection->release();
        self::assertNull($connection->getRawPdo());
        self::assertNull($connection->getRawReadPdo());
        Stage15ProtectedMigrationGuardTest::blocked(fn () => $connection->getPdo());
        Stage15ProtectedMigrationGuardTest::blocked(fn () => $connection->reconnectIfMissingConnection());
        Stage15ProtectedMigrationGuardTest::blocked(fn () => $connection->statement('DROP TABLE `role`'));
    }

    /** Child PHP receives only OS essentials and explicitly synthetic source inputs. */
    private function sourceProcess(array $arguments, array $inputs = []): array
    {
        $environment = [];
        foreach (['SystemRoot', 'WINDIR', 'SystemDrive', 'TEMP', 'TMP'] as $key) {
            $value = getenv($key);
            if ($value !== false) { $environment[$key] = $value; }
        }
        $environment = [...$environment, 'STAGE15C_MODE' => 'pure', ...$inputs];
        $process = proc_open([PHP_BINARY, '-d', 'zend.exception_ignore_args=1', '-d', 'display_errors=0', '-d', 'log_errors=0', ...$arguments],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, Stage15CFixtures::ROOT, $environment);
        self::assertIsResource($process);
        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]); $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]); fclose($pipes[2]);
        return [proc_close($process), $stdout, $stderr];
    }

    public function testCliSourceCheckHonorsHistoricalCheckpointWithoutConnections(): void
    {
        [$status, $stdout, $stderr] = $this->sourceProcess(['tools/stage15c-migrate.php', '--check']);
        $head = Guard::currentWorkspace()['head'];
        self::assertMatchesRegularExpression('/^[a-f0-9]{40}$/D', $head);
        if ($head === Guard::CHECKPOINT) {
            self::assertSame(0, $status);
            self::assertSame('', $stderr);
            $receipt = json_decode($stdout, true, 32, JSON_THROW_ON_ERROR);
            self::assertSame('SOURCE_ONLY_PASS', $receipt['status']);
            self::assertFalse($receipt['native_ready']);
            self::assertFalse($receipt['connection_attempted']);
        } else {
            // Publication does not silently approve this historical runner again.
            self::assertSame(2, $status);
            self::assertSame('', $stdout);
            self::assertSame('Stage 15C blocked: source/approval gate failed or native live inspection prerequisites unavailable; no connection attempted.'.PHP_EOL, $stderr);
        }
    }

    public function testCliPureUpCannotReportMigrationSuccessEvenWithValidSyntheticApproval(): void
    {
        [$status, $stdout, $stderr] = $this->sourceProcess(['tools/stage15c-migrate.php', 'up',
            Stage15CFixtures::ROOT.'/database/migrations/'.array_key_first(Stage15CFixtures::FILES)],
            ['STAGE15C_APPROVAL_JSON' => json_encode(Stage15CFixtures::approval(), JSON_THROW_ON_ERROR)]);
        self::assertSame(2, $status);
        self::assertSame('', $stdout);
        self::assertStringContainsString('no connection attempted', $stderr);
    }

    public function testCliApprovedModeIsClosedBeforeNativeConstruction(): void
    {
        [$status, $stdout, $stderr] = $this->sourceProcess(['tools/stage15c-migrate.php', 'up',
            Stage15CFixtures::ROOT.'/database/migrations/'.array_key_first(Stage15CFixtures::FILES)],
            ['STAGE15C_MODE' => 'approved-protected']);
        self::assertSame(2, $status);
        self::assertSame('', $stdout);
        self::assertStringContainsString('no connection attempted', $stderr);
    }

    public function testInspectorCliImportIsInertAndDirectInspectionOrSupervisionRequiresSeparateAuthority(): void
    {
        ob_start();
        try { require_once dirname(__DIR__, 2).'/tools/stage15c-inspect.php'; }
        finally { $output = ob_get_clean(); }
        self::assertSame('', $output);
        foreach (['--inspect-only', '--supervise'] as $action) {
            [$status, $stdout, $stderr] = $this->sourceProcess(['tools/stage15c-inspect.php', $action]);
            self::assertSame(2, $status); self::assertSame('', $stdout);
            self::assertStringContainsString('inspection blocked', $stderr);
            self::assertStringNotContainsString('password', $stderr);
        }
    }

    public function testSupervisedChildCannotActivateNativeExecutionFromAnOrdinaryPureProcess(): void
    {
        [$status, $stdout, $stderr] = $this->sourceProcess(['-r', "require 'tools/stage15c-migrate.php'; exit(stage15cSupervisedChildMain());"]);
        self::assertSame(2, $status); self::assertSame('', $stdout); self::assertSame('', $stderr);
    }

    public function testSyntheticDigestOverrideRequiresExplicitImmutableSourceOnlyTrue(): void
    {
        $code = <<<'PHP'
require 'vendor/autoload.php';
require 'tests/Support/Stage15ProtectedMigrationCommand.php';
$guard=(new ReflectionClass(\Tests\Support\Stage15ProtectedMigrationGuard::class))->newInstanceWithoutConstructor();
$reader=new class implements \Tests\Support\Stage15InspectionReader {
public function identity():array{throw new RuntimeException('SYNTHETIC_PRIVATE_FAILURE');}
public function grants():array{throw new RuntimeException('SYNTHETIC_PRIVATE_FAILURE');}
public function read(string $name,?string $table=null,?int $connectionId=null):array{throw new RuntimeException('SYNTHETIC_PRIVATE_FAILURE');}
public function close():void{}
};
try {new \Tests\Support\Stage15IndependentInspectionSupervisor($guard,$reader,'synthetic',null,static fn()=>[]);}
catch(RuntimeException $e){echo 'DENIED';exit(0);}
exit(3);
PHP;
        [$status, $stdout, $stderr] = $this->sourceProcess(['-r', $code]);
        self::assertSame(0, $status); self::assertSame('DENIED', $stdout); self::assertSame('', $stderr);
    }

    public function testNativeGateDefaultsToDenialWhenSourceOnlyConstantIsUndefined(): void
    {
        $code = <<<'PHP'
require 'vendor/autoload.php';
require 'tests/Support/Stage15ProtectedMigrationCommand.php';
define('STAGE15C_NATIVE_ENABLED', true);
if (defined('STAGE15_SOURCE_ONLY')) { exit(3); }
try { \Tests\Support\Stage15ProtectedNativeAdapter::nativeGate(); }
catch (\RuntimeException) { echo 'DENIED'; exit(0); }
exit(4);
PHP;
        [$status, $stdout, $stderr] = $this->sourceProcess(['-r', $code]);
        self::assertSame(0, $status);
        self::assertSame('DENIED', $stdout);
        self::assertSame('', $stderr);
    }

    public function testAdapterCloseRevokesItsOwnedWrapperWithoutNativeConstruction(): void
    {
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::never())->method('query');
        $pdo->expects(self::never())->method('prepare');
        $pdo->expects(self::never())->method('exec');
        $connection = $this->mockPinnedConnection($pdo);
        $reflection = new \ReflectionClass(Stage15ProtectedNativeAdapter::class);
        $adapter = $reflection->newInstanceWithoutConstructor();
        $reflection->getProperty('connection')->setValue($adapter, $connection);
        $reflection->getProperty('pdo')->setValue($adapter, $pdo);
        $adapter->close();
        self::assertTrue($reflection->getProperty('closed')->getValue($adapter));
        self::assertNull($reflection->getProperty('pdo')->getValue($adapter));
        self::assertNull($reflection->getProperty('connection')->getValue($adapter));
        self::assertNull($connection->getRawPdo());
        Stage15ProtectedMigrationGuardTest::blocked(fn () => $connection->getPdo());
    }
}

/** Every operation is a PHP array mutation, never PDO or an actual filesystem. */
final class Stage15CWorld
{
    public Guard $guard;
    public Stage15CFakeAdapter $adapter;
    public Stage15CFakeEvidence $store;
    public array $events = [];
    public array $statements = [];
    public int $tablesCompleted;
    public int $ledgerCompleted;
    public bool $connectFailure = false;
    public bool $replacementToken = false;
    public ?int $statementFailure = null;
    public ?string $inspectFailure = null;
    public mixed $inspectionMutation = null;
    public mixed $beforeMutation = null;
    public mixed $executeOverride = null;

    public function __construct(int $index = 0)
    {
        $this->guard = Stage15CFixtures::guard($index);
        $this->tablesCompleted = $this->ledgerCompleted = $index;
        $this->adapter = new Stage15CFakeAdapter($this);
        $this->store = new Stage15CFakeEvidence($this);
    }
}

final class Stage15CFakeAdapter implements Stage15ProtectedObservableAdapter
{
    public array $identity;
    public array $grantRows;
    public int $setCount = 0;
    public int $closeCount = 0;
    public bool $strictFailure = false;
    public bool $ineffectiveStrict = false;
    public bool $strictChangesTarget = false;
    public bool $closeFailure = false;
    public mixed $closeHook = null;
    public mixed $identityReadHook = null;
    public int $connectionId = 404;
    private object $pdoToken;

    public function __construct(private Stage15CWorld $world)
    {
        $this->identity = Stage15CFixtures::identity(false);
        $this->grantRows = Stage15CFixtures::grants();
        $this->pdoToken = new \stdClass;
    }
    public function identity(): array
    {
        $this->world->events[] = 'identity';
        if ($this->identityReadHook !== null) { ($this->identityReadHook)(); }
        return $this->identity;
    }
    public function grants(): array { $this->world->events[] = 'grants'; return $this->grantRows; }
    public function token(): object { return $this->pdoToken; }
    public function rotateToken(): void { $this->pdoToken = new \stdClass; }
    public function observe(int $tablesCompleted, int $ledgerCompleted): array
    {
        $this->world->events[] = 'observe:'.$tablesCompleted.','.$ledgerCompleted;
        $evidence = Stage15CFixtures::inspection($this->world->tablesCompleted, $this->world->ledgerCompleted);
        $visible = [...array_slice(array_column(Stage15CFixtures::FILES, 0), 0, $this->world->tablesCompleted), 'migrations']; sort($visible);
        return ['connection_id' => $this->connectionId, 'identity' => $this->identity(), 'ledger' => $evidence['ledger'],
            'ledger_metadata' => $evidence['ledger_metadata'], 'metadata' => $evidence['metadata'], 'visible_inventory' => $visible];
    }
    public function initializeStrict(): void
    {
        $this->world->events[] = 'strict'; ++$this->setCount;
        if ($this->strictFailure) { throw new RuntimeException('SYNTHETIC_PRIVATE_FAILURE setter'); }
        if (!$this->ineffectiveStrict) { $this->identity['sql_mode'] = Guard::SESSION_SQL_MODE; }
        if ($this->strictChangesTarget) { $this->identity['db'] = 'other'; }
    }
    public function close(): void
    {
        ++$this->closeCount; $this->world->events[] = 'close';
        if ($this->closeHook !== null) { ($this->closeHook)(); }
        if ($this->closeFailure) { throw new RuntimeException('SYNTHETIC_PRIVATE_FAILURE disconnect'); }
    }
}

final class Stage15CFakeEvidence implements Stage15ProtectedEvidenceStore
{
    public array $receipts = [];
    public bool $fail = false;
    public ?string $failName = null;
    public mixed $afterWrite = null;
    public function __construct(private Stage15CWorld $world) {}
    public function writeExclusive(string $name, array $receipt): void
    {
        $this->world->events[] = 'evidence:'.$name;
        if ($this->fail || $name === $this->failName || isset($this->receipts[$name])) { throw new RuntimeException('SYNTHETIC_PRIVATE_FAILURE store'); }
        $this->receipts[$name] = $receipt;
        if ($this->afterWrite !== null) { ($this->afterWrite)($name); }
    }
}
