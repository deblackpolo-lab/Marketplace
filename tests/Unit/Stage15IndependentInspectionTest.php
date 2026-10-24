<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Support\Stage15DatabaseGuard;
use Tests\Support\Stage15IndependentInspectionChannel as Channel;
use Tests\Support\Stage15IndependentInspectionSupervisor as Supervisor;
use Tests\Support\Stage15IndependentSupervisorProcess as SupervisorProcess;
use Tests\Support\Stage15InspectionFrames as Frames;
use Tests\Support\Stage15InspectionReader;
use Tests\Support\Stage15InspectionSchema as Schema;
use Tests\Support\Stage15InspectionTransport;
use Tests\Support\Stage15NativeInspectionReader;
use Tests\Support\Stage15AnonymousInspectionTransport;
use Tests\Support\Stage15ProtectedMigrationGuard as Guard;
use Tests\Support\Stage15RehearsalCommand;

require_once __DIR__.'/Stage15ProtectedMigrationGuardTest.php';
require_once __DIR__.'/Stage15ProtectedMigrationCommandTest.php';
require_once dirname(__DIR__).'/Support/Stage15ProtectedMigrationCommand.php';

/** No customer records: synthetic query rows, mocked digests, clocks and channels. */
final class Stage15InspectionFixtures
{
    public const DBA = 'synthetic_dba@127.0.0.1';

    public static function hashes(): array
    { return Schema::hashes(Stage15CFixtures::workspace(...)); }

    public static function matrix(string $table): array
    {
        foreach (Stage15MigrationDefinitionTest::definitions() as [$name, $columns, $indexes]) {
            if ($name === $table) { return [$columns, $indexes]; }
        }
        throw new RuntimeException('Synthetic fixture table missing.');
    }

    public static function ddl(string $table, int $completed = 0): string
    {
        if ($table === 'migrations') { return Stage15RehearsalCommand::renderTable('migrations', (string) (7 + $completed)); }
        if (in_array($table, Guard::ORIGINAL_TABLES, true)) { return 'SYNTHETIC ORIGINAL DEFINITION '.$table; }
        [$columns, $indexes] = self::matrix($table); $parts = [];
        foreach ($columns as $name => [$type, $arguments, $nullable]) {
            $sqlType = match ($type) { 'integer' => 'int(11)', 'string' => 'varchar('.$arguments[0].')', 'decimal' => 'decimal(18,2)', 'datetime' => 'datetime', default => $type };
            $parts[] = '  `'.$name.'` '.$sqlType.($nullable ? ' DEFAULT NULL' : ' NOT NULL AUTO_INCREMENT');
        }
        $parts[] = '  PRIMARY KEY (`id`)';
        foreach ($indexes as $columns) { $parts[] = '  KEY `'.$table.'_'.implode('_', $columns).'_index` (`'.implode('`,`', $columns).'`)'; }
        return 'CREATE TABLE `'.$table."` (\n".implode(",\n", $parts)."\n) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    }

    public static function columns(string $table): array
    {
        if ($table === 'migrations') {
            $columns = ['id' => ['int(10) unsigned', 'NO', null, 'auto_increment', false], 'migration' => ['varchar(255)', 'NO', null, '', true], 'batch' => ['int(11)', 'NO', null, '', false]];
        } else {
            [$matrix] = self::matrix($table); $columns = [];
            foreach ($matrix as $name => [$type, $arguments, $nullable]) {
                $sqlType = match ($type) { 'integer' => 'int(11)', 'string' => 'varchar('.$arguments[0].')', 'decimal' => 'decimal(18,2)', default => $type };
                $columns[$name] = [$sqlType, $nullable ? 'YES' : 'NO', $nullable ? 'NULL' : null, $nullable ? '' : 'auto_increment', in_array($type, ['string', 'text'], true)];
            }
        }
        $rows = [];
        foreach ($columns as $name => [$type, $nullable, $default, $extra, $text]) {
            $rows[] = ['COLUMN_NAME' => $name, 'ORDINAL_POSITION' => count($rows) + 1, 'COLUMN_TYPE' => $type,
                'IS_NULLABLE' => $nullable, 'COLUMN_DEFAULT' => $default, 'EXTRA' => $extra,
                'CHARACTER_SET_NAME' => $text ? 'utf8mb4' : null, 'COLLATION_NAME' => $text ? 'utf8mb4_unicode_ci' : null,
                'GENERATION_EXPRESSION' => ''];
        }
        return $rows;
    }

    public static function indexes(string $table): array
    {
        $definitions = ['PRIMARY' => [['id'], 0]];
        if ($table !== 'migrations') {
            [, $indexes] = self::matrix($table);
            foreach ($indexes as $columns) { $definitions[$table.'_'.implode('_', $columns).'_index'] = [$columns, 1]; }
        }
        ksort($definitions); $rows = [];
        foreach ($definitions as $name => [$columns, $nonUnique]) {
            foreach ($columns as $i => $column) {
                $rows[] = ['INDEX_NAME' => $name, 'NON_UNIQUE' => $nonUnique, 'SEQ_IN_INDEX' => $i + 1,
                    'COLUMN_NAME' => $column, 'SUB_PART' => null, 'COLLATION' => 'A', 'INDEX_TYPE' => 'BTREE'];
            }
        }
        return $rows;
    }

    public static function execution(int $tables = 0, int $ledger = 0): array
    {
        $inspection = Stage15CFixtures::inspection($tables, $ledger);
        $visible = [...array_slice(array_column(Stage15CFixtures::FILES, 0), 0, $tables), 'migrations']; sort($visible);
        return ['connection_id' => 404, 'identity' => Stage15CFixtures::identity(), 'ledger' => Stage15CFixtures::ledger($ledger),
            'ledger_metadata' => $inspection['ledger_metadata'], 'metadata' => $inspection['metadata'], 'visible_inventory' => $visible];
    }
}

final class Stage15IndependentInspectionTest extends TestCase
{
    private static function blocked(callable $call): void { Stage15ProtectedMigrationGuardTest::blocked($call); }

    public function testDefaultActualWorkspaceRemainsCheckpointBoundBeforeTransportOrReaderAccess(): void
    {
        $head = Guard::currentWorkspace()['head'];
        self::assertMatchesRegularExpression('/^[a-f0-9]{40}$/D', $head);
        if ($head === Guard::CHECKPOINT) {
            self::assertSame(Stage15InspectionFixtures::hashes(), Schema::hashes());
            return;
        }
        self::blocked(static fn () => Schema::hashes());
        $clock = new Stage15InspectionClock; $transport = new Stage15InspectionFakeTransport($clock);
        $channel = new Channel(Stage15CFixtures::guard(), $transport, $clock(...));
        self::blocked(fn () => $channel('preflight', Stage15CFixtures::guard()->step()));
        self::assertSame([], $transport->requests);
        $reader = new Stage15InspectionSyntheticReader; $identityReads = 0;
        $reader->identityMutation = static function (int $call, array $identity) use (&$identityReads): array { ++$identityReads; return $identity; };
        $supervisor = new Supervisor(Stage15CFixtures::guard(), $reader, Stage15InspectionFixtures::DBA, $clock(...));
        self::blocked(fn () => $supervisor->respond(self::request()));
        self::assertSame(0, $identityReads); self::assertSame([], $reader->reads);
    }

    public function testExplicitHistoricalWorkspaceCannotChangePinnedSourceOrHideMalformedMetadata(): void
    {
        $expected = [];
        foreach (Stage15CFixtures::FILES as $file => [, $hash]) {
            $expected[$file] = $hash;
            self::assertSame($hash, hash_file('sha256', Guard::ROOT.'/database/migrations/'.$file));
        }
        self::assertSame($expected, Stage15InspectionFixtures::hashes());
        foreach (['root' => 'C:/synthetic-other', 'head' => str_repeat('f', 40), 'branch' => 'other',
            'php_version' => '8.3.0', 'laravel_version' => '13.39.0', 'cached_config' => true, 'hashes' => [], 'paths' => []] as $field => $value) {
            $workspace = Stage15CFixtures::workspace(); $workspace[$field] = $value;
            self::blocked(static fn () => Schema::hashes(static fn (): array => $workspace));
        }
        self::blocked(static fn () => Schema::hashes(static fn () => null));
        self::blocked(static fn () => Schema::hashes(static function (): never { throw new RuntimeException('SYNTHETIC_PRIVATE_FAILURE workspace'); }));
    }

    public function testInjectedWorkspaceIsRecheckedAfterReplyAndWhenFreshnessIsClaimed(): void
    {
        foreach (['reply', 'freshness'] as $case) {
            $workspace = Stage15CFixtures::workspace(); $clock = new Stage15InspectionClock;
            $readWorkspace = static function () use (&$workspace): array { return $workspace; };
            $transport = new Stage15InspectionFakeTransport($clock);
            $channel = new Channel(Stage15CFixtures::guard(), $transport, $clock(...), null, $readWorkspace);
            if ($case === 'reply') {
                $transport->mutation = static function (array $reply) use (&$workspace): array { $workspace['head'] = str_repeat('f', 40); return $reply; };
                self::blocked(fn () => $channel('preflight', Stage15CFixtures::guard()->step()));
            } else {
                $channel('preflight', Stage15CFixtures::guard()->step());
                $workspace['hashes'][array_key_first($workspace['hashes'])] = str_repeat('0', 64);
                self::blocked(fn () => $channel->assertFresh());
            }
            self::assertCount(1, $transport->requests);
        }
    }

    public function testSupervisorRechecksInjectedWorkspaceBeforeAndAfterSyntheticCaptures(): void
    {
        foreach (['identity', 'capture'] as $case) {
            $workspace = Stage15CFixtures::workspace(); $reader = new Stage15InspectionSyntheticReader; $clock = new Stage15InspectionClock;
            $readWorkspace = static function () use (&$workspace): array { return $workspace; };
            $supervisor = $this->supervisor($reader, $clock, workspaceReader: $readWorkspace);
            if ($case === 'identity') {
                $reader->identityMutation = static function (int $call, array $identity) use (&$workspace): array { $workspace['cached_config'] = true; return $identity; };
            } else {
                $captures = 0;
                $reader->mutation = static function (string $name, ?string $table, array $rows) use (&$workspace, &$captures): array {
                    if ($name === 'inventory' && ++$captures === 2) { $workspace['head'] = str_repeat('f', 40); }
                    return $rows;
                };
            }
            self::blocked(fn () => $supervisor->respond(self::request()));
            self::assertSame($case === 'identity' ? 0 : 2, count(array_filter($reader->reads, static fn (array $read): bool => $read[0] === 'inventory')));
        }
    }

    public static function nonPureWorkspaceModes(): iterable
    { yield 'undefined' => [null]; yield 'false' => [false]; yield 'nonboolean truthy' => [1]; }

    #[DataProvider('nonPureWorkspaceModes')]
    public function testWorkspaceInjectionRequiresExplicitImmutablePureConstant(mixed $mode): void
    {
        $definition = $mode === null ? '' : "define('STAGE15_SOURCE_ONLY', ".var_export($mode, true).");\n";
        $code = $definition.<<<'PHP'
require 'tests/Support/Stage15IndependentInspection.php';
$guard=(new ReflectionClass(\Tests\Support\Stage15ProtectedMigrationGuard::class))->newInstanceWithoutConstructor();
$workspaceCalls=0;
$workspace=static function()use(&$workspaceCalls):array{++$workspaceCalls;return [];};
$transport=new class implements \Tests\Support\Stage15InspectionTransport {
public function exchange(array $request):array{throw new RuntimeException('SYNTHETIC_PRIVATE_FAILURE');}
public function close():void{}
};
$reader=new class implements \Tests\Support\Stage15InspectionReader {
public function identity():array{throw new RuntimeException('SYNTHETIC_PRIVATE_FAILURE');}
public function grants():array{throw new RuntimeException('SYNTHETIC_PRIVATE_FAILURE');}
public function read(string $name,?string $table=null,?int $connectionId=null):array{throw new RuntimeException('SYNTHETIC_PRIVATE_FAILURE');}
public function close():void{}
};
$calls=[static fn()=>\Tests\Support\Stage15InspectionSchema::hashes($workspace),
static fn()=>new \Tests\Support\Stage15IndependentInspectionChannel($guard,$transport,null,null,$workspace),
static fn()=>new \Tests\Support\Stage15IndependentInspectionSupervisor($guard,$reader,'synthetic',null,null,$workspace)];
$denials=0;
foreach($calls as $call){try{$call();exit(3);}catch(RuntimeException $error){
if($error->getPrevious()!==null||str_contains($error->getMessage(),'SYNTHETIC_PRIVATE_FAILURE')){exit(4);}++$denials;}}
echo json_encode([$denials,$workspaceCalls]);
PHP;
        $environment = [];
        foreach (['SystemRoot', 'WINDIR', 'SystemDrive', 'TEMP', 'TMP'] as $key) { $value = getenv($key); if ($value !== false) { $environment[$key] = $value; } }
        $process = proc_open([PHP_BINARY, '-d', 'zend.exception_ignore_args=1', '-d', 'display_errors=0', '-d', 'log_errors=0', '-r', $code],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, Guard::ROOT, $environment);
        self::assertIsResource($process); fclose($pipes[0]);
        $out = stream_get_contents($pipes[1]); $error = stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]);
        self::assertSame(0, proc_close($process)); self::assertSame('', $error);
        self::assertSame([3, 0], json_decode($out, true, 32, JSON_THROW_ON_ERROR));
    }

    public function testShowCreateAndPhysicalMetadataAcceptExactIndependentNineTableFixturesAndLedger(): void
    {
        foreach (array_column(Stage15CFixtures::FILES, 0) as $table) {
            self::assertSame(['engine' => 'InnoDB', 'collation' => 'utf8mb4_unicode_ci', ...Guard::definitions()[$table]], Schema::metadata($table, Stage15InspectionFixtures::ddl($table), 0));
            Schema::physical($table, Stage15InspectionFixtures::columns($table), Stage15InspectionFixtures::indexes($table));
        }
        foreach (range(0, 9) as $completed) {
            self::assertSame(Guard::expectedLedgerMetadata($completed), Schema::metadata('migrations', Stage15InspectionFixtures::ddl('migrations', $completed), $completed));
        }
        Schema::physical('migrations', Stage15InspectionFixtures::columns('migrations'), Stage15InspectionFixtures::indexes('migrations'));
        self::assertCount(9, Stage15InspectionFixtures::hashes());
    }

    public static function badPhysicalMetadata(): iterable
    {
        $columns = Stage15InspectionFixtures::columns('transaction'); $indexes = Stage15InspectionFixtures::indexes('transaction');
        foreach (['COLUMN_TYPE' => 'int(11) unsigned', 'IS_NULLABLE' => 'YES', 'COLUMN_DEFAULT' => 0,
            'EXTRA' => '', 'GENERATION_EXPRESSION' => '1+1', 'ORDINAL_POSITION' => 2, 'COLUMN_NAME' => 'other'] as $key => $value) {
            $changed = $columns; $changed[0][$key] = $value; yield 'column '.$key => [$changed, $indexes];
        }
        $changed = $columns; unset($changed[0]['COLUMN_DEFAULT']); yield 'missing explicit SQL NULL metadata' => [$changed, $indexes];
        $changed = $columns; $changed[6]['COLLATION_NAME'] = 'utf8mb4_general_ci'; yield 'text collation' => [$changed, $indexes];
        $changed = $columns; $changed[3]['COLUMN_TYPE'] = 'decimal(10,2)'; yield 'money precision' => [$changed, $indexes];
        yield 'missing column' => [array_slice($columns, 1), $indexes];
        foreach (['NON_UNIQUE' => 1, 'COLUMN_NAME' => 'other', 'SEQ_IN_INDEX' => 2, 'SUB_PART' => 4, 'COLLATION' => 'D', 'INDEX_TYPE' => 'HASH'] as $key => $value) {
            $changed = $indexes; $changed[0][$key] = $value; yield 'index '.$key => [$columns, $changed];
        }
        yield 'missing index' => [$columns, array_slice($indexes, 1)];
    }

    #[DataProvider('badPhysicalMetadata')]
    public function testPhysicalMetadataRejectsDrift(array $columns, array $indexes): void { self::blocked(fn () => Schema::physical('transaction', $columns, $indexes)); }

    public function testShowCreateRejectsTypeDefaultsConstraintsCounterAndExecutableSuffixes(): void
    {
        $ddl = Stage15InspectionFixtures::ddl('commande');
        foreach ([str_replace('int(11)', 'int(11) unsigned', $ddl), str_replace('decimal(18,2)', 'decimal(10,2)', $ddl),
            str_replace('DEFAULT NULL', 'DEFAULT 1', $ddl), str_replace('ENGINE=InnoDB', 'ENGINE=MyISAM', $ddl),
            str_replace('AUTO_INCREMENT=1', 'AUTO_INCREMENT=2', $ddl), str_replace('`client_id`,`etat`', '`etat`,`client_id`', $ddl),
            $ddl.'; DROP TABLE `client`', $ddl.' /* unapproved */', str_replace('PRIMARY KEY (`id`)', 'PRIMARY KEY (`id`), FOREIGN KEY (`client_id`) REFERENCES `client` (`id`)', $ddl)] as $changed) {
            self::blocked(fn () => Schema::metadata('commande', $changed, 0));
        }
    }

    public function testDefaultDigestCodecPreservesUnicodeEscapedSlashesDecimalStringsNullAndScalarTypes(): void
    {
        $rows = [['id' => 7, 'message' => 'École / 你好', 'montant' => '12.30', 'optional' => null]];
        $expectedJson = '[{"id":7,"message":"École \\/ 你好","montant":"12.30","optional":null}]';
        $digest = Stage15DatabaseGuard::snapshotDigest('SYNTHETIC SCHEMA', $rows);
        self::assertSame(hash('sha256', $expectedJson), $digest['rows_sha256']);
        self::assertSame(hash('sha256', 'SYNTHETIC SCHEMA'), $digest['schema_sha256']);
        self::assertSame(1, $digest['count']);
        self::assertNotSame($digest, Stage15DatabaseGuard::snapshotDigest('SYNTHETIC SCHEMA', [['id' => '7', 'message' => 'École / 你好', 'montant' => 12.3, 'optional' => null]]));
    }

    private function channel(Stage15InspectionFakeTransport $transport, Stage15InspectionClock $clock): Channel
    {
        $counter = 0;
        return new Channel(Stage15CFixtures::guard(), $transport, $clock(...), static function () use (&$counter): string { return str_pad(dechex(++$counter), 32, '0', STR_PAD_LEFT); }, Stage15CFixtures::workspace(...));
    }

    public function testFourPhaseChannelBindsFreshExactRequestsAndIndependentlyReobservesSameScopedState(): void
    {
        $clock = new Stage15InspectionClock; $transport = new Stage15InspectionFakeTransport($clock);
        $channel = $this->channel($transport, $clock); $step = Stage15CFixtures::guard()->step();
        self::assertSame(Stage15CFixtures::inspection(), $channel('preflight', $step));
        $observations = [];
        $channel->bindExecution(static function (int $tables, int $ledger) use (&$observations): array { $observations[] = [$tables, $ledger]; return Stage15InspectionFixtures::execution($tables, $ledger); });
        foreach (['ready', 'ddl-complete', 'complete'] as $phase) {
            [$tables, $ledger] = Schema::prefix($phase, $step);
            self::assertSame(Stage15CFixtures::inspection($tables, $ledger), $channel($phase, $step));
            $channel->assertFresh();
        }
        self::assertSame([[0, 0], [0, 0], [1, 0], [1, 0], [1, 1], [1, 1]], $observations);
        self::assertSame(Channel::PHASES, array_column($transport->requests, 'phase'));
        self::assertCount(4, array_unique(array_column($transport->requests, 'nonce')));
        self::assertCount(1, array_unique(array_column($transport->requests, 'run_id')));
        foreach ($transport->requests as $request) { self::assertSame(Stage15InspectionFixtures::hashes(), $request['hashes']); }
        self::blocked(fn () => $channel('complete', $step));
        $channel->close(); self::assertSame(1, $transport->closeCount);
    }

    public static function alteredReplies(): iterable
    {
        foreach (['nonce', 'run_id', 'phase', 'checkpoint', 'hashes', 'sequence', 'issued_at', 'step', 'execution'] as $field) { yield 'echo '.$field => ['request:'.$field]; }
        foreach (['reference', 'checkpoint', 'database', 'inventory', 'ledger', 'ledger_metadata', 'original_six', 'metadata', 'empty_tables', 'no_extra_objects'] as $field) { yield 'evidence '.$field => ['inspection:'.$field]; }
        yield 'missing reply' => ['missing']; yield 'extra reply field' => ['extra'];
        yield 'stale response' => ['stale']; yield 'future response' => ['future']; yield 'TTL exceeded' => ['expired']; yield 'clock reversal' => ['reversed'];
    }

    #[DataProvider('alteredReplies')]
    public function testMissingAlteredStaleFutureOrContradictoryReplyBlocks(string $case): void
    {
        $clock = new Stage15InspectionClock; $transport = new Stage15InspectionFakeTransport($clock);
        $transport->mutation = static function (array $reply) use ($case, $clock): array {
            if (str_starts_with($case, 'request:')) { $reply['request'][substr($case, 8)] = 'altered'; }
            elseif (str_starts_with($case, 'inspection:')) { unset($reply['inspection'][substr($case, 11)]); }
            elseif ($case === 'missing') { return []; }
            elseif ($case === 'extra') { $reply['unexpected'] = true; }
            elseif ($case === 'stale') { $reply['observed_at'] = $clock->now - 1; }
            elseif ($case === 'future') { $reply['observed_at'] = $clock->now + 1; }
            elseif ($case === 'expired') { $clock->now += Channel::MAX_SECONDS + 1; }
            elseif ($case === 'reversed') { --$clock->now; }
            return $reply;
        };
        self::blocked(fn () => ($this->channel($transport, $clock))('preflight', Stage15CFixtures::guard()->step()));
    }

    public function testFreshnessUsesInjectedClockAndNeverClaimsABlockingIoDeadline(): void
    {
        $clock = new Stage15InspectionClock; $transport = new Stage15InspectionFakeTransport($clock); $channel = $this->channel($transport, $clock);
        self::blocked(fn () => $channel->assertFresh());
        $channel('preflight', Stage15CFixtures::guard()->step());
        $clock->now += Channel::MAX_SECONDS; $channel->assertFresh();
        ++$clock->now; self::blocked(fn () => $channel->assertFresh());
        $clock->now = 999; self::blocked(fn () => $channel->assertFresh());
    }

    public function testBindingOrderAndMissingOrReplacedExecutionStateAreRejected(): void
    {
        $clock = new Stage15InspectionClock; $transport = new Stage15InspectionFakeTransport($clock); $channel = $this->channel($transport, $clock);
        self::blocked(fn () => $channel->bindExecution(static fn (): array => []));
        self::blocked(fn () => $channel('ready', Stage15CFixtures::guard()->step()));
        $channel('preflight', Stage15CFixtures::guard()->step());
        self::blocked(fn () => $channel('ready', Stage15CFixtures::guard()->step()));
        $calls = 0; $channel->bindExecution(static function () use (&$calls): array { $state = Stage15InspectionFixtures::execution(); $state['connection_id'] += $calls++; return $state; });
        self::blocked(fn () => $channel->bindExecution(static fn (): array => []));
        self::blocked(fn () => $channel('ready', Stage15CFixtures::guard()->step()));
    }

    private function supervisor(Stage15InspectionSyntheticReader $reader, Stage15InspectionClock $clock, ?array &$digested = null, ?callable $workspaceReader = null): Supervisor
    {
        return new Supervisor(Stage15CFixtures::guard(), $reader, Stage15InspectionFixtures::DBA, $clock(...),
            static function (string $table, string $ddl, array $rows) use (&$digested): array {
                self::assertSame('SYNTHETIC ORIGINAL DEFINITION '.$table, $ddl);
                self::assertCount(Guard::ORIGINAL_BASELINE[$table]['count'], $rows);
                $digested[] = $table;
                // Pure-only seam: synthetic rows cannot preimage protected record hashes.
                return Guard::ORIGINAL_BASELINE[$table];
            }, $workspaceReader ?? Stage15CFixtures::workspace(...));
    }

    public function testActualSupervisorChannelAndNormalizerCompleteFourPhasesWithSyntheticQueriesAndMockedDigests(): void
    {
        $clock = new Stage15InspectionClock; $reader = new Stage15InspectionSyntheticReader; $digested = [];
        $supervisor = $this->supervisor($reader, $clock, $digested);
        $transport = new Stage15InspectionFakeTransport($clock); $transport->responder = $supervisor->respond(...);
        $channel = $this->channel($transport, $clock); $step = Stage15CFixtures::guard()->step();
        self::assertEvidence(Stage15CFixtures::inspection(), $channel('preflight', $step));
        $channel->bindExecution(static fn (int $tables, int $ledger): array => Stage15InspectionFixtures::execution($tables, $ledger));
        foreach (['ready', 'ddl-complete', 'complete'] as $phase) {
            [$reader->tables, $reader->ledger] = Schema::prefix($phase, $step);
            self::assertEvidence(Stage15CFixtures::inspection($reader->tables, $reader->ledger), $channel($phase, $step));
        }
        self::assertCount(48, $digested, 'Six synthetic original-table digests in two captures per phase.');
        self::assertSame(8, count(array_filter($reader->reads, static fn (array $read): bool => $read[0] === 'inventory')));
        self::assertSame([404, 404, 404], array_column(array_values(array_filter($reader->reads, static fn (array $read): bool => $read[0] === 'peer')), 2));
        self::assertStringNotContainsString('synthetic_dba', json_encode($transport->requests, JSON_THROW_ON_ERROR));
        self::assertStringNotContainsString('value', json_encode($transport->requests, JSON_THROW_ON_ERROR));
        $supervisor->close(); self::assertSame(1, $reader->closed);
    }

    private function commandChannel(Stage15CWorld $world, Stage15InspectionClock $clock, Stage15InspectionSyntheticReader $reader): array
    {
        $supervisor = $this->supervisor($reader, $clock);
        $transport = new Stage15InspectionFakeTransport($clock);
        $transport->responder = static function (array $request) use ($world, $reader, $supervisor): array {
            $reader->tables = $world->tablesCompleted; $reader->ledger = $world->ledgerCompleted;
            return $supervisor->respond($request);
        };
        return [$this->channel($transport, $clock), $transport];
    }

    public function testActualCommandAndLiveSupervisorChannelVerifyReadyDdlAndLedgerWithoutMigrationInclusion(): void
    {
        $clock = new Stage15InspectionClock; $world = new Stage15CWorld; $reader = new Stage15InspectionSyntheticReader;
        [$channel, $transport] = $this->commandChannel($world, $clock, $reader);
        $command = Stage15ProtectedMigrationCommandTest::withInspector($world, $channel);
        $before = get_included_files();
        $result = $command->run('up', Stage15CFixtures::ROOT.'/database/migrations/'.$world->guard->step()['filename']);
        self::assertSame('PASS', $result['status']);
        self::assertSame(Channel::PHASES, array_column($transport->requests, 'phase'));
        self::assertSame(2, count($world->statements));
        self::assertSame(1, $world->tablesCompleted); self::assertSame(1, $world->ledgerCompleted);
        self::assertSame(1, $world->adapter->setCount); self::assertSame(1, $world->adapter->closeCount);
        self::assertArrayHasKey('ddl-verified.json', $world->store->receipts); self::assertArrayHasKey('complete.json', $world->store->receipts);
        foreach (array_diff(get_included_files(), $before) as $file) { self::assertStringNotContainsString('/database/migrations/', str_replace('\\', '/', $file)); }
    }

    public function testFreshnessExpiresDuringEvidenceIoOrFinalIdentityVerificationBeforeAnyActualStatement(): void
    {
        foreach (['evidence', 'identity'] as $case) {
            $clock = new Stage15InspectionClock; $world = new Stage15CWorld; $reader = new Stage15InspectionSyntheticReader;
            [$channel] = $this->commandChannel($world, $clock, $reader);
            if ($case === 'evidence') {
                $world->store->afterWrite = static function (string $name) use ($clock): void { if ($name === 'statement-0-intent.json') { $clock->now += Channel::MAX_SECONDS + 1; } };
            } else {
                $advanced = false;
                $world->adapter->identityReadHook = static function () use ($world, $clock, &$advanced): void {
                    if (!$advanced && isset($world->store->receipts['statement-0-intent.json'])) { $clock->now += Channel::MAX_SECONDS + 1; $advanced = true; }
                };
            }
            $command = Stage15ProtectedMigrationCommandTest::withInspector($world, $channel);
            self::blocked(fn () => $command->run('up', Stage15CFixtures::ROOT.'/database/migrations/'.$world->guard->step()['filename']));
            self::assertSame([], $world->statements); self::assertSame(0, $world->ledgerCompleted);
            self::assertArrayHasKey('statement-0-intent.json', $world->store->receipts);
            self::assertArrayHasKey('failure.json', $world->store->receipts); self::assertArrayNotHasKey('complete.json', $world->store->receipts);
        }
    }

    public function testFailedLiveInspectionRetainsPartialDdlAndPreventsLedgerWithoutRepair(): void
    {
        $clock = new Stage15InspectionClock; $world = new Stage15CWorld; $reader = new Stage15InspectionSyntheticReader;
        [$channel, $transport] = $this->commandChannel($world, $clock, $reader);
        $transport->mutation = static function (array $reply): array {
            if ($reply['request']['phase'] === 'ddl-complete') { $reply['inspection']['no_extra_objects'] = false; }
            return $reply;
        };
        $command = Stage15ProtectedMigrationCommandTest::withInspector($world, $channel);
        self::blocked(fn () => $command->run('up', Stage15CFixtures::ROOT.'/database/migrations/'.$world->guard->step()['filename']));
        self::assertSame(1, $world->tablesCompleted); self::assertSame(0, $world->ledgerCompleted); self::assertCount(1, $world->statements);
        self::assertArrayHasKey('failure.json', $world->store->receipts); self::assertArrayNotHasKey('complete.json', $world->store->receipts);
    }

    public function testFreshnessExpiryDuringAdapterClosePreventsSuccessfulReceiptAndRetainsAppliedLedger(): void
    {
        $clock = new Stage15InspectionClock; $world = new Stage15CWorld; $reader = new Stage15InspectionSyntheticReader;
        [$channel] = $this->commandChannel($world, $clock, $reader);
        $world->adapter->closeHook = static function () use ($clock): void { $clock->now += Channel::MAX_SECONDS + 1; };
        $command = Stage15ProtectedMigrationCommandTest::withInspector($world, $channel);
        self::blocked(fn () => $command->run('up', Stage15CFixtures::ROOT.'/database/migrations/'.$world->guard->step()['filename']));
        self::assertSame(1, $world->tablesCompleted); self::assertSame(1, $world->ledgerCompleted);
        self::assertArrayHasKey('failure.json', $world->store->receipts); self::assertArrayNotHasKey('complete.json', $world->store->receipts);
    }

    public function testInspectOnlyUsesExactlyTwoFullCapturesWithoutExecutionBindingPeerChildOrWrites(): void
    {
        $reader = new Stage15InspectionSyntheticReader; $clock = new Stage15InspectionClock; $digested = [];
        $supervisor = $this->supervisor($reader, $clock, $digested); $result = $supervisor->inspectOnly();
        self::assertSame('INSPECTION_PASS', $result['status']); self::assertFalse($result['migration_attempted']);
        self::assertEvidence(Stage15CFixtures::inspection(), $result['inspection']);
        self::assertCount(12, $digested); self::assertNotContains('peer', array_column($reader->reads, 0));
        self::assertSame(2, count(array_filter($reader->reads, static fn (array $read): bool => $read[0] === 'inventory')));
        self::blocked(fn () => $supervisor->inspectOnly());
    }

    public function testNativeReaderAndAnonymousTransportAreDeniedInPureModeBeforeAnyQueryOrStreamRead(): void
    {
        self::blocked(fn () => new Stage15NativeInspectionReader(['username' => 'synthetic_dba', 'password' => 'synthetic-only-never-used']));
        $input = fopen('php://memory', 'w+b'); $output = fopen('php://memory', 'w+b');
        try {
            fwrite($input, "SYNTHETIC_PRIVATE_FAILURE\n"); rewind($input);
            self::blocked(fn () => new Stage15AnonymousInspectionTransport($input, $output));
            self::assertSame(0, ftell($input)); self::assertSame(0, ftell($output));
        } finally { fclose($input); fclose($output); }
    }

    private static function assertEvidence(array $expected, array $actual): void
    {
        // Outer object field order is irrelevant; ordered columns/indexes/ledger stay exact.
        ksort($expected); ksort($actual); self::assertSame($expected, $actual);
    }

    private static function request(string $phase = 'preflight', int $sequence = 0): array
    {
        return ['protocol' => 'stage15c-live-1', 'run_id' => str_repeat('a', 32), 'nonce' => str_repeat('b', 32),
            'sequence' => $sequence, 'phase' => $phase, 'issued_at' => 1000, 'checkpoint' => Guard::CHECKPOINT,
            'hashes' => Stage15InspectionFixtures::hashes(), 'step' => Stage15CFixtures::guard()->step(),
            'execution' => $phase === 'preflight' ? null : Stage15InspectionFixtures::execution()];
    }

    public static function malformedRequests(): iterable
    {
        foreach (['protocol' => 'other', 'run_id' => 'bad', 'nonce' => 'bad', 'sequence' => 1, 'phase' => 'ready', 'issued_at' => 989,
            'future' => 1001, 'checkpoint' => str_repeat('b', 40), 'hashes' => [], 'step' => [], 'execution' => ['unexpected']] as $key => $value) {
            $request = self::request(); $request[$key === 'future' ? 'issued_at' : $key] = $value; yield $key => [$request];
        }
        foreach (array_keys(self::request()) as $key) { $request = self::request(); unset($request[$key]); yield 'missing '.$key => [$request]; }
        yield 'extra' => [self::request() + ['credentials' => 'SYNTHETIC_PRIVATE_FAILURE']];
    }

    #[DataProvider('malformedRequests')]
    public function testMalformedMissingStaleFutureReorderedOrAlteredRequestCannotReadProtectedRecords(array $request): void
    {
        $reader = new Stage15InspectionSyntheticReader; $clock = new Stage15InspectionClock;
        self::blocked(fn () => $this->supervisor($reader, $clock)->respond($request));
        self::assertSame([], $reader->reads);
    }

    public static function falseOwnerAuthority(): iterable
    {
        foreach (['hostname' => 'other', 'port' => 3307, 'version' => '10.4.31-MariaDB', 'db' => 'unrelated',
            'account' => Guard::ACCOUNT, 'active_role' => 'admin', 'charset' => 'latin1', 'collation' => 'utf8mb4_general_ci',
            'server_id' => 2, 'datadir' => 'C:\\other\\', 'quote_show_create' => 0, 'autocommit' => 0,
            'connection_id' => 0, 'sql_mode' => Guard::SESSION_SQL_MODE, 'global_sql_mode' => ''] as $key => $value) {
            yield $key => [$key, $value];
        }
        yield 'no full visibility' => ['grants', ['GRANT SELECT ON `samassmarketdb`.* TO `synthetic_dba`@`127.0.0.1`']];
        yield 'reader seven-table scope is insufficient' => ['grants', ['GRANT SELECT ON `samassmarketdb`.`client` TO `synthetic_dba`@`127.0.0.1`']];
    }

    #[DataProvider('falseOwnerAuthority')]
    public function testFalseOwnerIdentityConfigurationOrInsufficientVisibilityBlocksBeforeCapture(string $key, mixed $value): void
    {
        $reader = new Stage15InspectionSyntheticReader; $clock = new Stage15InspectionClock;
        if ($key === 'grants') { $reader->ownerGrants = $value; } else { $reader->ownerIdentity[$key] = $value; }
        self::blocked(fn () => $this->supervisor($reader, $clock)->respond(self::request()));
        self::assertSame([], $reader->reads);
    }

    public static function hiddenOrChangedState(): iterable
    {
        foreach (['inventory', 'triggers', 'routines', 'events', 'checks', 'foreign_keys', 'ledger', 'ledger-create', 'new-count', 'physical-columns', 'physical-indexes'] as $name) { yield $name => [$name]; }
    }

    #[DataProvider('hiddenOrChangedState')]
    public function testHiddenObjectsSchemaLedgerAndExactEmptyContradictionsBlockActualSupervisor(string $case): void
    {
        $reader = new Stage15InspectionSyntheticReader; $clock = new Stage15InspectionClock; $supervisor = $this->supervisor($reader, $clock);
        $supervisor->respond(self::request());
        $reader->mutation = static function (string $name, ?string $table, array $rows) use ($case): array {
            if ($case === 'inventory' && $name === 'inventory') { array_pop($rows); }
            if (in_array($case, ['triggers', 'routines', 'events', 'checks', 'foreign_keys'], true) && $name === $case) { $rows[] = ['name' => 'hidden-object']; }
            if ($case === 'ledger' && $name === 'ledger') { $rows[0]['batch'] = 99; }
            if ($case === 'ledger-create' && $name === 'create' && $table === 'migrations') { $rows[0]['Create Table'] = str_replace('AUTO_INCREMENT=7', 'AUTO_INCREMENT=9', $rows[0]['Create Table']); }
            if ($case === 'new-count' && $name === 'count' && $table === 'role') { $rows = [['aggregate' => 1]]; }
            if ($case === 'physical-columns' && $name === 'columns' && $table === 'role') { $rows[0]['COLUMN_TYPE'] = 'int(11) unsigned'; }
            if ($case === 'physical-indexes' && $name === 'indexes' && $table === 'role') { $rows[0]['COLUMN_NAME'] = 'lib'; }
            return $rows;
        };
        $request = self::request('ready', 1); $request['nonce'] = str_repeat('c', 32);
        if (in_array($case, ['new-count', 'physical-columns', 'physical-indexes'], true)) {
            $supervisor->respond($request); $reader->tables = 1;
            $request = self::request('ddl-complete', 2); $request['nonce'] = str_repeat('d', 32); $request['execution'] = Stage15InspectionFixtures::execution(1, 0);
        }
        self::blocked(fn () => $supervisor->respond($request));
    }

    public function testOwnerProfileChangeBetweenDoubleCapturesOrAcrossRequestsInvalidatesAttestation(): void
    {
        foreach (['global_sql_mode', 'connection_id', 'autocommit'] as $key) {
            $reader = new Stage15InspectionSyntheticReader; $clock = new Stage15InspectionClock;
            $reader->identityMutation = static function (int $call, array $identity) use ($key): array {
                if ($call > 1) { $identity[$key] = $key === 'global_sql_mode' ? Guard::SESSION_SQL_MODE : 99; }
                return $identity;
            };
            self::blocked(fn () => $this->supervisor($reader, $clock)->respond(self::request()));
        }
    }

    public function testReplayAndChangedRunOrExecutionConnectionIdCannotReuseParentAuthority(): void
    {
        foreach (['replay', 'run', 'connection', 'nonce'] as $case) {
            $reader = new Stage15InspectionSyntheticReader; $clock = new Stage15InspectionClock; $supervisor = $this->supervisor($reader, $clock);
            $first = self::request(); $supervisor->respond($first);
            if ($case === 'replay') { self::blocked(fn () => $supervisor->respond($first)); continue; }
            $ready = self::request('ready', 1); $ready['nonce'] = str_repeat('c', 32);
            if ($case === 'run') { $ready['run_id'] = str_repeat('d', 32); self::blocked(fn () => $supervisor->respond($ready)); continue; }
            if ($case === 'nonce') { $ready['nonce'] = $first['nonce']; self::blocked(fn () => $supervisor->respond($ready)); continue; }
            $supervisor->respond($ready); $reader->tables = 1;
            $ddl = self::request('ddl-complete', 2); $ddl['nonce'] = str_repeat('d', 32); $ddl['execution'] = Stage15InspectionFixtures::execution(1, 0); $ddl['execution']['connection_id'] = 405;
            self::blocked(fn () => $supervisor->respond($ddl));
        }
    }

    public function testScopedIdentityMetadataLedgerVisibleInventoryAndPeerContradictionsAreRejected(): void
    {
        foreach (['db', 'account', 'active_role', 'sql_mode', 'ledger', 'ledger_metadata', 'visible_inventory', 'peer'] as $case) {
            $reader = new Stage15InspectionSyntheticReader; $clock = new Stage15InspectionClock; $supervisor = $this->supervisor($reader, $clock);
            $supervisor->respond(self::request()); $ready = self::request('ready', 1); $ready['nonce'] = str_repeat('c', 32);
            if ($case === 'peer') { $reader->mutation = static fn (string $name, ?string $table, array $rows): array => $name === 'peer' ? [] : $rows; }
            elseif (isset($ready['execution']['identity'][$case]) || $case === 'active_role') { $ready['execution']['identity'][$case] = 'other'; }
            else { $ready['execution'][$case] = []; }
            self::blocked(fn () => $supervisor->respond($ready));
        }
    }

    public function testReadOnlyQueryPlansNeverGrantMetadataVisibilityOrAdmitArbitrarySql(): void
    {
        foreach (['inventory', 'triggers', 'routines', 'events', 'checks', 'foreign_keys', 'ledger'] as $name) {
            [$sql, $bindings] = Stage15NativeInspectionReader::queryPlan($name);
            self::assertMatchesRegularExpression('/^SELECT /', $sql); self::assertSame([], $bindings);
        }
        foreach (['create', 'columns', 'indexes', 'count', 'rows'] as $name) {
            [$sql, $bindings] = Stage15NativeInspectionReader::queryPlan($name, 'client');
            self::assertMatchesRegularExpression('/^(?:SELECT|SHOW CREATE TABLE) /', $sql);
            self::assertStringNotContainsString(';', $sql);
        }
        [$sql, $bindings] = Stage15NativeInspectionReader::queryPlan('peer', null, 404);
        self::assertSame([404], $bindings); self::assertStringContainsString('WHERE ID = ?', $sql);
        foreach ([['arbitrary'], ['rows', 'role'], ['create', 'offre'], ['count', 'client`; DROP TABLE `client'], ['peer', null, 0]] as $arguments) {
            self::blocked(fn () => Stage15NativeInspectionReader::queryPlan(...$arguments));
        }
    }

    private static function childEnvironment(): array
    {
        return SupervisorProcess::childEnvironment(['approval' => Stage15CFixtures::approval(),
            'migrator' => ['username' => 'samass_stage15_migrator', 'password' => 'synthetic-migrator-only'],
            'evidence_directory' => 'C:/synthetic-private-evidence-no-files-used']);
    }

    public function testChildEnvironmentIsRebuiltFromOnlyApprovedScopedInputsWithoutInspectorCredentials(): void
    {
        $environment = self::childEnvironment();
        self::assertSame('approved-protected', $environment['STAGE15C_MODE']);
        self::assertSame('samass_stage15_migrator', $environment['STAGE15C_MIGRATOR_USERNAME']);
        self::assertSame('synthetic-migrator-only', $environment['STAGE15C_MIGRATOR_PASSWORD']);
        self::assertSame(Stage15CFixtures::approval(), json_decode($environment['STAGE15C_APPROVAL_JSON'], true, 32, JSON_THROW_ON_ERROR));
        self::assertSame([], array_values(array_filter(array_keys($environment), static fn (string $name): bool => preg_match('/^(?:DB_|DATABASE_|MYSQL_|INSPECTOR_|OWNER_)/', $name) === 1)));
        self::blocked(fn () => SupervisorProcess::childEnvironment(['approval' => Stage15CFixtures::approval(),
            'migrator' => ['username' => 'samass_stage15_migrator', 'password' => 'synthetic-migrator-only'],
            'evidence_directory' => 'synthetic', 'inspector' => ['password' => 'SYNTHETIC_PRIVATE_FAILURE']]));
    }

    public static function processFailures(): iterable
    {
        foreach (['success', 'missing-phase', 'malformed-frame', 'failed-terminal', 'wrong-result', 'nonzero-exit', 'unexpected-environment', 'throwing-abort', 'throwing-close'] as $case) { yield $case => [$case]; }
    }

    #[DataProvider('processFailures')]
    public function testActualParentProcessLoopUsesFourSyntheticFramesAndStopsOrAbortsOnFailure(string $case): void
    {
        $reader = new Stage15InspectionSyntheticReader; $clock = new Stage15InspectionClock;
        $reader->identityMutation = static function (int $calls, array $identity) use ($reader): array {
            $phase = min(3, intdiv($calls - 1, 2));
            [$reader->tables, $reader->ledger] = [[0, 0], [0, 0], [1, 0], [1, 1]][$phase];
            return $identity;
        };
        $supervisor = $this->supervisor($reader, $clock); $launches = $finishes = $aborts = 0; $capturedEnvironment = null;
        $reader->closeFailure = $case === 'throwing-close';
        $process = new SupervisorProcess($supervisor, Stage15CFixtures::guard(),
            static function (array $environment) use (&$launches, &$finishes, &$aborts, &$capturedEnvironment, $case): array {
                ++$launches; $capturedEnvironment = $environment;
                $input = fopen('php://memory', 'w+b'); $output = fopen('php://memory', 'w+b');
                foreach (Channel::PHASES as $i => $phase) {
                    if ($case === 'missing-phase' && $phase === 'ready') { continue; }
                    $request = self::request($phase, $i); $request['nonce'] = str_pad(dechex($i + 1), 32, '0', STR_PAD_LEFT);
                    if ($phase !== 'preflight') { [$tables, $ledger] = Schema::prefix($phase, Stage15CFixtures::guard()->step()); $request['execution'] = Stage15InspectionFixtures::execution($tables, $ledger); }
                    Frames::write($output, $request);
                }
                if ($case === 'malformed-frame') { fwrite($output, "SYNTHETIC_PRIVATE_FAILURE invalid JSON\n"); }
                else {
                    $terminal = ['status' => in_array($case, ['failed-terminal', 'throwing-abort'], true) ? 'STOP' : 'COMPLETE', 'result' => ['status' => 'PASS', 'phase' => 'verified',
                        'migration' => Stage15CFixtures::guard()->step()['filename'], 'batch' => $case === 'wrong-result' ? 8 : 7, 'checkpoint' => Guard::CHECKPOINT]];
                    Frames::write($output, $terminal);
                }
                rewind($output);
                return ['input' => $input, 'output' => $output,
                    'finish' => static function () use (&$finishes, $case): int { ++$finishes; return $case === 'nonzero-exit' ? 2 : 0; },
                    'abort' => static function () use (&$aborts, $case): void { ++$aborts; if ($case === 'throwing-abort') { throw new RuntimeException('SYNTHETIC_PRIVATE_FAILURE abort'); } }];
            });
        $environment = self::childEnvironment();
        if ($case === 'unexpected-environment') { $environment['INSPECTOR_PASSWORD'] = 'SYNTHETIC_PRIVATE_FAILURE'; }
        if ($case === 'success') {
            self::assertSame('PASS', $process->run($environment)['status']);
            self::assertSame(1, $launches); self::assertSame(1, $finishes); self::assertSame(0, $aborts);
            self::assertSame($environment, $capturedEnvironment);
        } else {
            self::blocked(fn () => $process->run($environment));
            self::assertSame($case === 'unexpected-environment' ? 0 : 1, $launches);
            self::assertSame(in_array($case, ['unexpected-environment', 'throwing-close'], true) ? 0 : 1, $aborts);
        }
        self::assertSame(1, $reader->closed);
    }

    public function testJsonLineFramesAreBoundedAndCarryOnlyExactDataInMemory(): void
    {
        $stream = fopen('php://memory', 'w+b');
        try { Frames::write($stream, ['request' => ['run' => 'synthetic'], 'rows' => []]); rewind($stream); self::assertSame(['request' => ['run' => 'synthetic'], 'rows' => []], Frames::read($stream)); }
        finally { fclose($stream); }
        foreach (["{}", "true\n", str_repeat('a', Frames::MAX_BYTES + 1)."\n", "null\n", "SYNTHETIC_PRIVATE_FAILURE invalid JSON\n"] as $bytes) {
            $stream = fopen('php://memory', 'w+b'); fwrite($stream, $bytes); rewind($stream);
            try { self::blocked(fn () => Frames::read($stream)); } finally { fclose($stream); }
        }
        $stream = fopen('php://memory', 'w+b');
        try { self::blocked(fn () => Frames::write($stream, ['oversize' => str_repeat('a', Frames::MAX_BYTES)])); }
        finally { fclose($stream); }
    }
}

final class Stage15InspectionClock
{
    public int $now = 1000;
    public function __invoke(): int { return $this->now; }
}

final class Stage15InspectionFakeTransport implements Stage15InspectionTransport
{
    public array $requests = [];
    public int $closeCount = 0;
    public mixed $mutation = null;
    public mixed $responder = null;
    public function __construct(private Stage15InspectionClock $clock) {}
    public function exchange(array $request): array
    {
        $this->requests[] = $request;
        [$tables, $ledger] = Schema::prefix($request['phase'], $request['step']);
        $reply = $this->responder !== null ? ($this->responder)($request) : ['request' => $request, 'observed_at' => $this->clock->now, 'inspection' => Stage15CFixtures::inspection($tables, $ledger)];
        return $this->mutation !== null ? ($this->mutation)($reply) : $reply;
    }
    public function close(): void { ++$this->closeCount; }
}

final class Stage15InspectionSyntheticReader implements Stage15InspectionReader
{
    public array $reads = [];
    public int $tables = 0;
    public int $ledger = 0;
    public int $closed = 0;
    public array $ownerIdentity;
    public array $ownerGrants;
    public mixed $mutation = null;
    public mixed $identityMutation = null;
    public bool $closeFailure = false;
    private int $identityCalls = 0;
    public function __construct()
    {
        $this->ownerIdentity = ['hostname' => 'King', 'port' => 3306, 'version' => '10.4.32-MariaDB', 'db' => 'samassmarketdb', 'account' => Stage15InspectionFixtures::DBA, 'active_role' => null,
            'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci', 'server_id' => 1, 'datadir' => 'C:\\xampp\\mysql\\data\\', 'quote_show_create' => 1, 'autocommit' => 1,
            'connection_id' => 707, 'sql_mode' => 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION', 'global_sql_mode' => 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION'];
        $this->ownerGrants = ['GRANT ALL PRIVILEGES ON *.* TO `synthetic_dba`@`127.0.0.1`'];
    }
    public function identity(): array { ++$this->identityCalls; return $this->identityMutation !== null ? ($this->identityMutation)($this->identityCalls, $this->ownerIdentity) : $this->ownerIdentity; }
    public function grants(): array { return $this->ownerGrants; }
    public function read(string $name, ?string $table = null, ?int $connectionId = null): array
    {
        $this->reads[] = [$name, $table, $connectionId];
        $result = match ($name) {
            'inventory' => array_map(static fn (string $name): array => ['TABLE_NAME' => $name, 'TABLE_TYPE' => 'BASE TABLE'], Guard::expectedInventory($this->tables)),
            'triggers', 'routines', 'events', 'checks', 'foreign_keys' => [],
            'count' => [['aggregate' => Guard::ORIGINAL_BASELINE[$table]['count'] ?? 0]],
            'create' => [['Table' => $table, 'Create Table' => Stage15InspectionFixtures::ddl($table, $this->ledger)]],
            'rows' => self::syntheticRows($table),
            'ledger' => Stage15CFixtures::ledger($this->ledger),
            'columns' => Stage15InspectionFixtures::columns($table), 'indexes' => Stage15InspectionFixtures::indexes($table),
            'peer' => [['USER' => 'samass_stage15_migrator', 'HOST' => '127.0.0.1:49152', 'DB' => 'samassmarketdb']],
            default => throw new RuntimeException('Unexpected synthetic query fixture.'),
        };
        return $this->mutation !== null ? ($this->mutation)($name, $table, $result, $connectionId) : $result;
    }
    public function close(): void { ++$this->closed; if ($this->closeFailure) { throw new RuntimeException('SYNTHETIC_PRIVATE_FAILURE reader close'); } }
    private static function syntheticRows(string $table): array
    {
        $rows = []; for ($i = 0; $i < Guard::ORIGINAL_BASELINE[$table]['count']; ++$i) { $rows[] = ['id' => $i + 1, 'value' => 'synthetic only / École']; }
        return $rows;
    }
}
