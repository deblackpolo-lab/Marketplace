<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Support\Stage19LockObserver;
use Tests\Support\Stage19ObservedRace;
use Throwable;

/** Independent synthetic acceptance: no connector, native worker, file, clock sleep or application bootstrap. */
final class Stage19ObserverAcceptanceTest extends TestCase
{
    private const HOLDER = '18446744073709551610';
    private const WAITER = '18446744073709551611';

    private static function sample(): array
    {
        return [
            'transactions' => [
                ['trx_id' => self::HOLDER, 'trx_mysql_thread_id' => 71, 'trx_state' => 'RUNNING', 'trx_requested_lock_id' => null],
                ['trx_id' => self::WAITER, 'trx_mysql_thread_id' => 72, 'trx_state' => 'LOCK WAIT', 'trx_requested_lock_id' => self::WAITER.':7:3:5'],
            ],
            'waits' => [['requesting_trx_id' => self::WAITER, 'requested_lock_id' => self::WAITER.':7:3:5', 'blocking_trx_id' => self::HOLDER, 'blocking_lock_id' => self::HOLDER.':7:3:5']],
            'locks' => [
                ['lock_id' => self::HOLDER.':7:3:5', 'lock_trx_id' => self::HOLDER, 'lock_mode' => 'X', 'lock_type' => 'RECORD', 'lock_table' => '`samass_stage16_auth_test`.`client`', 'lock_index' => 'PRIMARY'],
                ['lock_id' => self::WAITER.':7:3:5', 'lock_trx_id' => self::WAITER, 'lock_mode' => 'X', 'lock_type' => 'RECORD', 'lock_table' => '`samass_stage16_auth_test`.`client`', 'lock_index' => 'PRIMARY'],
            ],
        ];
    }

    private function observer(): Stage19LockObserver
    {
        $observer = new Stage19LockObserver(71, 72, 73, true);
        $observer->holderAcquired(self::HOLDER);
        $observer->waiterStarted();
        return $observer;
    }

    private function thrown(callable $call): Throwable
    {
        try { $call(); }
        catch (RuntimeException $error) {
            self::assertNotSame('', $error->getMessage(), 'Rejected attempts require a diagnostic reason.');
            return $error;
        }
        self::fail('The adversarial operation was accepted.');
    }

    public function testRealWaitBindsLosslessTransactionsAndAllowsLegitimateResultPublicationOrder(): void
    {
        $observer = $this->observer();
        self::assertTrue($observer->observe(self::sample()));
        $observer->releaseHolder();
        $observer->waiterAcquired(self::WAITER);
        // The waiter may publish after both commits but before the preempted holder publishes.
        $observer->completed(1, self::WAITER);
        $observer->completed(0, self::HOLDER);
        $observer->transactionsDrained([]);
        self::assertStringContainsString(self::HOLDER, json_encode($observer->receipt(), JSON_THROW_ON_ERROR));
        self::assertStringContainsString(self::WAITER, json_encode($observer->receipt(), JSON_THROW_ON_ERROR));
    }

    public static function falseWitnesses(): iterable
    {
        $sample = self::sample();
        $sample['transactions'][1]['trx_mysql_thread_id'] = 74;
        yield 'wrong waiter session' => [$sample];
        $sample = self::sample();
        $sample['transactions'][0]['trx_id'] = '999';
        yield 'blocker transaction replaced despite same session' => [$sample];
        $sample = self::sample();
        $sample['transactions'][1]['trx_id'] = '998';
        yield 'waiter transaction does not match wait edge' => [$sample];
        $sample = self::sample();
        $sample['transactions'][1]['trx_requested_lock_id'] = 'other-lock';
        yield 'transaction requests a different lock' => [$sample];
        $sample = self::sample();
        $sample['locks'][0]['lock_trx_id'] = self::WAITER;
        yield 'held lock belongs to waiter' => [$sample];
        $sample = self::sample();
        $sample['locks'][1]['lock_trx_id'] = self::HOLDER;
        yield 'requested lock belongs to blocker' => [$sample];
        $sample = self::sample();
        $sample['locks'][0]['lock_table'] = '`samassmarketdb`.`client`';
        yield 'protected database lock cannot count' => [$sample];
        $sample = self::sample();
        $sample['locks'][1]['lock_index'] = 'unrelated_index';
        yield 'wrong index' => [$sample];
        $sample = self::sample();
        $sample['locks'][1]['lock_mode'] = 'S';
        yield 'shared lock cannot establish acquired update lock' => [$sample];
        $sample = self::sample();
        $sample['transactions'][1]['trx_state'] = 'RUNNING';
        yield 'waiter is not waiting' => [$sample];
        $sample = self::sample();
        $sample['waits'][] = $sample['waits'][0];
        yield 'ambiguous multiple edges remain fail closed' => [$sample];
        $sample = self::sample();
        $sample['locks'] = [];
        yield 'lock metadata unavailable' => [$sample];
    }

    #[DataProvider('falseWitnesses')]
    public function testFalseWitnessCannotReleaseTheBlockerOrRecoverAsPass(array $sample): void
    {
        $observer = $this->observer();
        $this->thrown(fn () => $observer->observe($sample));
        $this->thrown(fn () => $observer->releaseHolder());
        $this->thrown(fn () => $observer->observe(self::sample()));
        self::assertNotEmpty($observer->receipt());
    }

    public function testElapsedTimeWithNoWaitDoesNotAuthorizeRelease(): void
    {
        $observer = $this->observer();
        $sample = self::sample(); $sample['waits'] = [];
        $clock = 0.0; $collects = 0;
        $this->thrown(function () use ($observer, $sample, &$collects, &$clock): array { return $observer->awaitWitness(
            function () use ($sample, &$collects): array { $collects++; return $sample; },
            function () use (&$clock): float { return $clock += 0.5; },
            static function (): void {},
            3.0,
        ); });
        self::assertGreaterThan(0, $collects);
        $this->thrown(fn () => $observer->releaseHolder());
        $this->thrown(fn () => $observer->observe(self::sample()));
    }

    public function testObservationAfterReleaseAndCompletionBeforeAcquisitionAreRejected(): void
    {
        $observer = $this->observer();
        self::assertTrue($observer->observe(self::sample()));
        $observer->releaseHolder();
        $this->thrown(fn () => $observer->observe(self::sample()));

        $observer = $this->observer();
        self::assertTrue($observer->observe(self::sample()));
        $observer->releaseHolder();
        $this->thrown(fn () => $observer->completed(1, self::WAITER));
    }

    public function testUnqualifiedObserverAndAliasedSessionsAreRejectedBeforeCollection(): void
    {
        $this->thrown(fn () => new Stage19LockObserver(71, 72, 73, false));
        $this->thrown(fn () => new Stage19LockObserver(71, 71, 73, true));
        $this->thrown(fn () => new Stage19LockObserver(71, 72, 71, true));
    }

    public function testCollectorFailureIsSingleAttemptAndRetainsOnlySanitizedFailureInformation(): void
    {
        $observer = $this->observer(); $collects = 0;
        $sentinel = new RuntimeException('PRIVATE_SENTINEL_not_for_evidence');
        $error = $this->thrown(function () use ($observer, &$collects, $sentinel): array { return $observer->awaitWitness(
            function () use (&$collects, $sentinel): array { $collects++; throw $sentinel; },
            static fn (): float => 0.0,
            static function (): void {},
            1.0,
        ); });
        self::assertSame(1, $collects);
        self::assertSame($sentinel, $error);
        $encoded = json_encode($observer->receipt(), JSON_THROW_ON_ERROR);
        self::assertStringNotContainsString('PRIVATE_SENTINEL', $encoded);
        $this->thrown(fn () => $observer->observe(self::sample()));
    }

    public function testPrimaryFailureSurvivesCaptureAndTeardownFailuresWithoutHolderRelease(): void
    {
        $calls = [];
        $primary = new RuntimeException('primary');
        $error = $this->thrown(function () use (&$calls, $primary): mixed { return Stage19ObservedRace::run(
            static function () use ($primary): never { throw $primary; },
            function () use (&$calls): array { $calls[] = 'capture'; throw new RuntimeException('capture failed'); },
            function () use (&$calls): void { $calls[] = 'cancel'; },
            function () use (&$calls): bool { $calls[] = 'stop_waiter'; return true; },
            function () use (&$calls): bool { $calls[] = 'waiter_drained'; return false; },
            function () use (&$calls): void { $calls[] = 'stop_holder'; },
            function (array $receipt) use (&$calls): void { $calls[] = 'persist'; throw new RuntimeException('persist failed'); },
        ); });
        self::assertSame($primary, $error);
        self::assertSame(['capture', 'cancel', 'stop_waiter', 'waiter_drained', 'persist'], $calls);
    }

    public function testFailedWaiterTerminationNeverClosesTheHolderOrRetriesTheOperation(): void
    {
        $work = 0; $calls = []; $primary = new RuntimeException('unexpected worker failure');
        $error = $this->thrown(function () use (&$calls, &$work, $primary): mixed { return Stage19ObservedRace::run(
            static function () use (&$work, $primary): never { $work++; throw $primary; },
            function () use (&$calls): array { $calls[] = 'capture'; return []; },
            function () use (&$calls): void { $calls[] = 'cancel'; },
            function () use (&$calls): bool { $calls[] = 'stop_waiter'; return false; },
            function () use (&$calls): bool { $calls[] = 'waiter_drained'; return true; },
            function () use (&$calls): void { $calls[] = 'stop_holder'; },
            function (array $receipt) use (&$calls): void { $calls[] = 'persist'; },
        ); });
        self::assertSame($primary, $error); self::assertSame(1, $work);
        self::assertNotContains('stop_holder', $calls);
    }

    public function testCancellationIsCheckedAfterAcquisitionBeforeServiceCanWrite(): void
    {
        $calls = []; $cancelled = new RuntimeException('cancelled');
        $error = $this->thrown(function () use (&$calls, $cancelled): mixed { return Stage19ObservedRace::acquired(
            function () use (&$calls): void { $calls[] = 'acquired'; },
            function () use (&$calls, $cancelled): void { $calls[] = 'cancel_check'; throw $cancelled; },
            function () use (&$calls): void { $calls[] = 'service'; },
        ); });
        self::assertSame($cancelled, $error);
        self::assertSame(['acquired', 'cancel_check'], $calls);
    }

    public function testRawCaptureAndExceptionMessagesDoNotLeakThroughLifecycleReceipt(): void
    {
        $primary = new RuntimeException('PRIVATE_SENTINEL_primary'); $receipt = null; $calls = [];
        $error = $this->thrown(function () use ($primary, &$receipt, &$calls): mixed { return Stage19ObservedRace::run(
            static function () use ($primary): never { throw $primary; },
            function () use (&$calls): array { $calls[] = 'capture'; return ['raw' => 'PRIVATE_SENTINEL_capture']; },
            function () use (&$calls): void { $calls[] = 'cancel'; },
            function () use (&$calls): bool { $calls[] = 'stop_waiter'; return true; },
            function () use (&$calls): bool { $calls[] = 'waiter_drained'; return true; },
            function () use (&$calls): bool { $calls[] = 'stop_holder'; return true; },
            function (array $safe) use (&$receipt, &$calls): void { $calls[] = 'persist'; $receipt = $safe; },
        ); });
        self::assertSame($primary, $error);
        self::assertSame(['capture', 'cancel', 'stop_waiter', 'waiter_drained', 'stop_holder', 'persist'], $calls);
        self::assertIsArray($receipt);
        self::assertStringNotContainsString('PRIVATE_SENTINEL', json_encode($receipt, JSON_THROW_ON_ERROR));
    }

    public function testFailedCancellationFenceStillAttemptsToStopOwnedWaiter(): void
    {
        $calls = []; $primary = new RuntimeException('primary'); $receipt = null;
        $error = $this->thrown(function () use ($primary, &$calls, &$receipt): mixed { return Stage19ObservedRace::run(
            static function () use ($primary): never { throw $primary; },
            function () use (&$calls): void { $calls[] = 'capture'; },
            function () use (&$calls): never { $calls[] = 'cancel'; throw new RuntimeException('cannot publish cancellation'); },
            function () use (&$calls): bool { $calls[] = 'stop_waiter'; return true; },
            function () use (&$calls): bool { $calls[] = 'waiter_drained'; return true; },
            function () use (&$calls): bool { $calls[] = 'stop_holder'; return true; },
            function (array $safe) use (&$calls, &$receipt): void { $calls[] = 'persist'; $receipt = $safe; },
        ); });
        self::assertSame($primary, $error);
        self::assertSame(['capture', 'cancel', 'stop_waiter', 'waiter_drained', 'persist'], $calls);
        self::assertSame('STOP', $receipt['status']);
        self::assertFalse($receipt['holder_closed']);
    }

    public function testCollectionSeamExecutesOnlyTheThreeFixedReadOnlyMetadataStatements(): void
    {
        $observer = $this->observer(); $queries = []; $sample = self::sample();
        $snapshot = $observer->collect(function (string $sql, array $bindings) use (&$queries, $sample): array {
            $queries[] = [$sql, $bindings];
            return match ($sql) {
                Stage19LockObserver::TRANSACTION_SQL => $sample['transactions'],
                Stage19LockObserver::WAIT_SQL => $sample['waits'],
                Stage19LockObserver::LOCK_SQL => $sample['locks'],
                default => throw new RuntimeException('Undeclared statement.'),
            };
        });
        self::assertCount(3, $queries);
        foreach ($queries as [$sql, $bindings]) {
            self::assertStringStartsWith('SELECT ', $sql);
            self::assertSame([72, 71], $bindings);
        }
        self::assertTrue($observer->observe($snapshot));
    }

    public function testMetadataQueryFailureRetainsPriorSuccessfulSanitizedMetadataWithoutRetry(): void
    {
        $observer = $this->observer(); $queries = 0; $primary = new RuntimeException('PRIVATE_SENTINEL_metadata_error');
        $error = $this->thrown(function () use ($observer, &$queries, $primary): array { return $observer->collect(
            function (string $sql, array $bindings) use (&$queries, $primary): array {
                $queries++;
                if ($queries > 1) { throw $primary; }
                return self::sample()['transactions'];
            },
        ); });
        self::assertSame($primary, $error);
        self::assertSame(2, $queries);
        $receipt = $observer->receipt();
        self::assertSame('STOP', $receipt['status']);
        self::assertNotEmpty($receipt['samples'], 'Successful metadata collected before an error must not be discarded.');
        $encoded = json_encode($receipt, JSON_THROW_ON_ERROR);
        self::assertStringContainsString(self::HOLDER, $encoded);
        self::assertStringNotContainsString('PRIVATE_SENTINEL', $encoded);
        $this->thrown(fn () => $observer->observe(self::sample()));
    }

    public static function failedAcknowledgements(): iterable
    {
        yield 'explicit false' => [false];
        yield 'zero' => [0];
        yield 'empty string' => [''];
        yield 'empty array' => [[]];
        yield 'untyped success text' => ['ok'];
    }

    #[DataProvider('failedAcknowledgements')]
    public function testFailedCancellationAcknowledgementCannotReleaseHolderOrReturnPass(mixed $acknowledgement): void
    {
        $holder = 0; $waiter = 0; $receipt = null;
        $this->thrown(function () use ($acknowledgement, &$holder, &$waiter, &$receipt): mixed { return Stage19ObservedRace::run(
            static fn (): string => 'work value',
            static function (): void {},
            static fn (): mixed => $acknowledgement,
            static function () use (&$waiter): bool { $waiter++; return true; },
            static fn (): bool => true,
            static function () use (&$holder): bool { $holder++; return true; },
            static function (array $safe) use (&$receipt): void { $receipt = $safe; },
        ); });
        self::assertSame(1, $waiter);
        self::assertSame(0, $holder);
        self::assertSame('STOP', $receipt['status']);
        self::assertFalse($receipt['cancelled']);
    }

    #[DataProvider('failedAcknowledgements')]
    public function testFailedAcquisitionRecordingBlocksService(mixed $acknowledgement): void
    {
        $writes = 0;
        $this->thrown(function () use ($acknowledgement, &$writes): mixed { return Stage19ObservedRace::acquired(
            static fn (): mixed => $acknowledgement,
            static fn (): bool => false,
            static function () use (&$writes): void { $writes++; },
        ); });
        self::assertSame(0, $writes);
    }

    public static function metadataFailures(): iterable
    {
        yield 'insufficient observer privilege' => ['42000', 1227, '42000', 1227];
        yield 'metadata table unavailable' => ['42S02', 1109, '42S02', 1109];
        yield 'malformed private metadata' => ['PRIVATE_SENTINEL', 'PRIVATE_SENTINEL', null, null];
    }

    #[DataProvider('metadataFailures')]
    public function testPdoMetadataErrorsAreSanitizedAndStopWithoutAnotherSelect(mixed $state, mixed $driver, ?string $safeState, ?int $safeDriver): void
    {
        // PDOException construction is a value fixture; PDO and every connector remain disabled.
        $observer = $this->observer(); $selects = 0;
        $primary = new \PDOException('PRIVATE_SENTINEL_metadata');
        $primary->errorInfo = [$state, $driver, 'PRIVATE_SENTINEL_query'];
        try {
            $observer->collect(function () use (&$selects, $primary): never { $selects++; throw $primary; });
            self::fail('Metadata error was accepted.');
        } catch (\PDOException $actual) { self::assertSame($primary, $actual); }
        self::assertSame(1, $selects);
        $receipt = $observer->receipt();
        self::assertSame('STOP', $receipt['status']);
        self::assertSame($safeState, $receipt['error']['sqlstate']);
        self::assertSame($safeDriver, $receipt['error']['driver_code']);
        self::assertStringNotContainsString('PRIVATE_SENTINEL', json_encode($receipt, JSON_THROW_ON_ERROR));
        $this->thrown(fn () => $observer->observe(self::sample()));
    }
}
