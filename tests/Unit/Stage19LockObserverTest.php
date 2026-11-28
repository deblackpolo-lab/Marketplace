<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Support\Stage19LockObserver as Observer;
use Tests\Support\Stage19ObservedRace as Race;
use Throwable;

/** Synthetic metadata/lifecycle evidence only; no connection, worker or native acceptance. */
final class Stage19LockObserverTest extends TestCase
{
    private function observer(): Observer
    {
        self::assertTrue(class_exists(Observer::class), 'The reviewed observer correction is required.');
        $observer = new Observer(701, 702, 703, true);
        $observer->holderAcquired('901');
        $observer->waiterStarted();

        return $observer;
    }

    private static function snapshot(): array
    {
        return [
            'transactions' => [
                ['trx_id' => '901', 'trx_mysql_thread_id' => 701, 'trx_state' => 'RUNNING', 'trx_requested_lock_id' => null],
                ['trx_id' => '902', 'trx_mysql_thread_id' => 702, 'trx_state' => 'LOCK WAIT', 'trx_requested_lock_id' => '902:7:3:5'],
            ],
            'waits' => [['requesting_trx_id' => '902', 'requested_lock_id' => '902:7:3:5',
                'blocking_trx_id' => '901', 'blocking_lock_id' => '901:7:3:5']],
            'locks' => [
                ['lock_id' => '901:7:3:5', 'lock_trx_id' => '901', 'lock_mode' => 'X', 'lock_type' => 'RECORD',
                    'lock_table' => '`samass_stage16_auth_test`.`client`', 'lock_index' => 'PRIMARY'],
                ['lock_id' => '902:7:3:5', 'lock_trx_id' => '902', 'lock_mode' => 'X', 'lock_type' => 'RECORD',
                    'lock_table' => '`samass_stage16_auth_test`.`client`', 'lock_index' => 'PRIMARY'],
            ],
        ];
    }

    private function refused(callable $call, string $reason): void
    {
        try { $call(); self::fail('Unsafe observer/lifecycle accepted.'); }
        catch (RuntimeException $error) { self::assertSame($reason, $error->getMessage()); }
    }

    public function testRealPairNeedsMatchingTransactionAndLockSnapshotsBeforeRelease(): void
    {
        $o = $this->observer();
        self::assertTrue($o->observe(self::snapshot()));
        self::assertSame('WITNESS_VERIFIED', $o->receipt()['status']);
        self::assertTrue($o->receipt()['blocking_verified']);
        $o->releaseHolder();
        $o->waiterAcquired('902');
        // Receipt arrival order does not prove commit order; this is legal scheduling.
        $o->completed(1, '902');
        $o->completed(0, '901');
        $o->transactionsDrained([]);
        self::assertSame('COMPLETE', $o->receipt()['status']);
        self::assertSame(['holder_acquired', 'waiter_started', 'wait_verified', 'holder_release',
            'waiter_acquired', 'worker_complete', 'worker_complete', 'transactions_drained'], array_column($o->receipt()['events'], 'event'));
        self::assertSame(range(1, 8), array_column($o->receipt()['events'], 'sequence'));
    }

    public static function corruptSnapshots(): iterable
    {
        $s = self::snapshot(); $s['transactions'][0]['trx_mysql_thread_id'] = 799;
        yield 'wrong blocker session' => [$s, 'transaction_identity'];
        $s = self::snapshot(); $s['transactions'][1]['trx_mysql_thread_id'] = 799;
        yield 'wrong waiter session' => [$s, 'transaction_identity'];
        $s = self::snapshot(); $s['transactions'][0]['trx_id'] = '903';
        yield 'changed blocker transaction' => [$s, 'transaction_identity'];
        $s = self::snapshot(); $s['waits'][0]['requesting_trx_id'] = '903';
        yield 'wrong wait transaction' => [$s, 'wait_identity'];
        $s = self::snapshot(); $s['locks'][1]['lock_trx_id'] = '903';
        yield 'wrong lock transaction' => [$s, 'lock_identity'];
        $s = self::snapshot(); $s['transactions'][1]['trx_requested_lock_id'] = '902:7:3:6';
        yield 'wrong requested lock' => [$s, 'wait_identity'];
        $s = self::snapshot(); $s['transactions'][1]['trx_state'] = 'RUNNING';
        yield 'no waiting transaction state' => [$s, 'wait_identity'];
        $s = self::snapshot(); $s['locks'][1]['lock_table'] = '`samassmarketdb`.`client`';
        yield 'protected lock target' => [$s, 'lock_identity'];
        $s = self::snapshot(); $s['locks'][1]['lock_index'] = 'unrelated';
        yield 'wrong index' => [$s, 'lock_identity'];
        $s = self::snapshot(); $s['locks'][1]['lock_mode'] = 'S';
        yield 'wrong lock mode' => [$s, 'lock_identity'];
        $s = self::snapshot(); $s['waits'][] = $s['waits'][0];
        yield 'ambiguous duplicate edge' => [$s, 'wait_identity'];
        $s = self::snapshot(); unset($s['locks']);
        yield 'metadata unavailable' => [$s, 'metadata_unavailable'];
    }

    #[DataProvider('corruptSnapshots')]
    public function testWrongEvidenceStopsPermanentlyAndRetainsSanitizedSample(array $snapshot, string $reason): void
    {
        $o = $this->observer();
        $this->refused(fn () => $o->observe($snapshot), $reason);
        self::assertSame('STOP', $o->receipt()['status']);
        self::assertSame($reason, $o->receipt()['reason']);
        self::assertFalse($o->receipt()['blocking_verified']);
        self::assertNotEmpty($o->receipt()['samples']);
        $this->refused(fn () => $o->observe(self::snapshot()), 'observer_stopped');
        self::assertSame($reason, $o->receipt()['reason']);
    }

    public function testNoWaitDoesNotBecomeProofFromElapsedTimeAndTimeoutKeepsLastSample(): void
    {
        $o = $this->observer(); $now = 0.0; $reads = 0;
        $empty = ['transactions' => [], 'waits' => [], 'locks' => []];
        $this->refused(function () use ($o, &$reads, &$now, $empty) {
            return $o->awaitWitness(function () use (&$reads, $empty) { $reads++; return $empty; },
                static function () use (&$now): float { return $now; }, static function () use (&$now): void { $now += 1; }, 3.0);
        }, 'observer_timeout');
        self::assertSame(3, $reads);
        self::assertFalse($o->receipt()['blocking_verified']);
        self::assertCount(3, $o->receipt()['samples']);
        $this->refused(fn () => $o->observe(self::snapshot()), 'observer_stopped');
    }

    public function testSamplesAreBoundedAndNeverRetainQueryTextLockDataOrArbitraryFields(): void
    {
        $o = $this->observer();
        $empty = ['transactions' => [], 'waits' => [], 'locks' => [], 'secret' => 'private-marker'];
        for ($i = 0; $i < 30; $i++) { self::assertFalse($o->observe($empty)); }
        self::assertCount(8, $o->receipt()['samples']);
        $s = self::snapshot(); $s['transactions'][0]['trx_query'] = 'private-marker';
        $s['locks'][0]['lock_data'] = 'private-marker'; $s['locks'][0]['lock_table'] = 'private-marker';
        $this->refused(fn () => $o->observe($s), 'lock_identity');
        self::assertStringNotContainsString('private-marker', json_encode($o->receipt(), JSON_THROW_ON_ERROR));
        self::assertCount(8, $o->receipt()['samples']);
    }

    public function testMissingQualificationAndMetadataFailureAreNotSilentlyAccepted(): void
    {
        $this->refused(fn () => new Observer(701, 702, 703, false), 'observer_qualification');
        $o = $this->observer(); $reads = 0;
        $error = new RuntimeException('private-credential-marker');
        try { $o->awaitWitness(function () use (&$reads, $error) { $reads++; throw $error; }, fn () => 0.0, fn () => null, 1.0); self::fail('Failure ignored.'); }
        catch (Throwable $actual) { self::assertSame($error, $actual); }
        self::assertSame(1, $reads);
        self::assertSame('STOP', $o->receipt()['status']);
        self::assertStringNotContainsString('private-credential-marker', json_encode($o->receipt(), JSON_THROW_ON_ERROR));
        self::assertSame(hash('sha256', $error->getMessage()), $o->receipt()['error']['fingerprint']);
    }

    public function testLateObservationAndPrematureCompletionFailClosed(): void
    {
        $o = $this->observer(); $o->observe(self::snapshot()); $o->releaseHolder();
        $this->refused(fn () => $o->observe(self::snapshot()), 'observation_order');
        self::assertSame('STOP', $o->receipt()['status']);
        $o = $this->observer();
        $this->refused(fn () => $o->completed(1, '902'), 'completion_order');
        $o = $this->observer();
        $this->refused(fn () => $o->releaseHolder(), 'release_without_witness');
    }

    public function testCompletionMustMatchKnownTransactionAndDrainExactOwnedTransactions(): void
    {
        $o = $this->observer(); $o->observe(self::snapshot()); $o->releaseHolder(); $o->waiterAcquired('902');
        $this->refused(fn () => $o->completed(1, '999'), 'completion_identity');
        $o = $this->observer(); $o->observe(self::snapshot()); $o->releaseHolder(); $o->waiterAcquired('902');
        $o->completed(0, '901'); $o->completed(1, '902');
        $this->refused(fn () => $o->transactionsDrained(['902']), 'owned_transactions_not_drained');
    }

    public function testFixedSqlUsesOnlyExistingMariaDbMetadataAndExactRegisteredIds(): void
    {
        $o = $this->observer(); self::assertSame([702, 701], $o->bindings());
        foreach ([Observer::WAIT_SQL, Observer::TRANSACTION_SQL, Observer::LOCK_SQL] as $sql) {
            self::assertStringStartsWith('SELECT ', $sql);
            self::assertStringContainsString('information_schema.INNODB_', $sql);
            self::assertStringNotContainsString('sys.', $sql);
            self::assertSame(2, substr_count($sql, '?'));
            self::assertStringNotContainsString('trx_query', $sql);
            self::assertStringNotContainsString('lock_data', $sql);
        }
    }

    public function testHistoricalFinallyMasksPrimaryAndCorrectionMustPreserveExactObject(): void
    {
        $primary = new RuntimeException('primary'); $teardown = new RuntimeException('teardown');
        try { try { throw $primary; } finally { throw $teardown; } }
        catch (Throwable $legacy) { self::assertSame($teardown, $legacy); self::assertSame($primary, $legacy->getPrevious()); }
        self::assertTrue(class_exists(Race::class), 'The reviewed lifecycle correction is required.');
        $events = []; $report = null;
        try {
            Race::run(fn () => throw $primary, function () use (&$events) { $events[] = 'capture'; },
                function () use (&$events) { $events[] = 'cancel'; },
                function () use (&$events) { $events[] = 'stop-waiter'; return true; },
                function () use (&$events) { $events[] = 'waiter-drained'; return true; },
                function () use (&$events, $teardown) { $events[] = 'stop-holder'; throw $teardown; },
                function (array $r) use (&$report) { $report = $r; });
            self::fail('Primary failure lost.');
        } catch (Throwable $actual) { self::assertSame($primary, $actual); }
        self::assertSame(['capture', 'cancel', 'stop-waiter', 'waiter-drained', 'stop-holder'], $events);
        self::assertSame('STOP', $report['status']);
        self::assertSame('stop_holder', $report['secondary'][0]['stage']);
        self::assertFalse($report['retry_authorized']);
    }

    public static function unsafeTeardown(): iterable
    {
        yield 'waiter still running' => [false, true, ['capture', 'cancel', 'stop-waiter']];
        yield 'waiter transaction still visible' => [true, false, ['capture', 'cancel', 'stop-waiter', 'waiter-drained']];
    }

    #[DataProvider('unsafeTeardown')]
    public function testUnprovedWaiterTerminationOrDrainNeverActsOnHolder(bool $terminal, bool $drained, array $expected): void
    {
        $events = []; $report = null; $workCalls = 0;
        $this->refused(function () use (&$events, &$report, &$workCalls, $terminal, $drained) {
            Race::run(function () use (&$workCalls) { $workCalls++; return 'result'; },
                function () use (&$events) { $events[] = 'capture'; }, function () use (&$events) { $events[] = 'cancel'; },
                function () use (&$events, $terminal) { $events[] = 'stop-waiter'; return $terminal; },
                function () use (&$events, $drained) { $events[] = 'waiter-drained'; return $drained; },
                function () use (&$events) { $events[] = 'stop-holder'; return true; },
                function (array $r) use (&$report) { $report = $r; });
        }, 'race_teardown_failed');
        self::assertSame($expected, $events); self::assertSame(1, $workCalls);
        self::assertSame('STOP', $report['status']); self::assertFalse($report['holder_closed']);
    }

    public function testFailureCaptureAndFenceErrorsCannotReplacePrimaryOrReleaseHolder(): void
    {
        $primary = new RuntimeException('primary'); $events = []; $report = null;
        try {
            Race::run(fn () => throw $primary,
                function () use (&$events) { $events[] = 'capture'; throw new RuntimeException('private-evidence-error'); },
                function () use (&$events) { $events[] = 'cancel'; throw new RuntimeException('private-fence-error'); },
                function () use (&$events) { $events[] = 'stop-waiter'; return true; }, fn () => true,
                function () use (&$events) { $events[] = 'stop-holder'; return true; },
                function (array $r) use (&$report) { $report = $r; });
            self::fail('Primary lost.');
        } catch (Throwable $actual) { self::assertSame($primary, $actual); }
        self::assertSame(['capture', 'cancel', 'stop-waiter'], $events);
        self::assertSame(['capture', 'cancel'], array_column($report['secondary'], 'stage'));
        self::assertStringNotContainsString('private-', json_encode($report, JSON_THROW_ON_ERROR));
    }

    public function testTeardownPersistenceFailureIsNeverPassAndPrimaryIsStillPreserved(): void
    {
        $primary = new RuntimeException('primary');
        foreach ([null, $primary] as $failure) {
            try {
                Race::run(fn () => $failure === null ? 'ok' : throw $failure, fn () => null, fn () => null,
                    fn () => true, fn () => true, fn () => true, fn () => throw new RuntimeException('private-persist-error'));
                self::fail('Persistence failure accepted.');
            } catch (Throwable $actual) {
                if ($failure !== null) { self::assertSame($primary, $actual); }
                else { self::assertSame('race_teardown_failed', $actual->getMessage()); }
            }
        }
    }

    public function testCancellationIsRecheckedAfterAcquiredCallbackBeforeServiceCanWrite(): void
    {
        $events = []; $cancelled = false;
        $this->refused(function () use (&$events, &$cancelled) {
            Race::acquired(function () use (&$events, &$cancelled) { $events[] = 'acquired'; $cancelled = true; },
                static function () use (&$cancelled): bool { return $cancelled; },
                function () use (&$events) { $events[] = 'service'; });
        }, 'race_cancelled');
        self::assertSame(['acquired'], $events);
        self::assertSame('value', Race::acquired(fn () => null, fn () => false, fn () => 'value'));
    }

    public function testCollectionUsesFixedQueriesAndPreservesPartialMetadataWhenNextQueryFails(): void
    {
        $o = $this->observer(); $calls = [];
        $data = self::snapshot();
        self::assertSame($data, $o->collect(function (string $sql, array $bindings) use (&$calls, $data) {
            $calls[] = [$sql, $bindings];
            return match ($sql) { Observer::TRANSACTION_SQL => $data['transactions'], Observer::WAIT_SQL => $data['waits'], Observer::LOCK_SQL => $data['locks'] };
        }));
        self::assertSame([[Observer::TRANSACTION_SQL, [702, 701]], [Observer::WAIT_SQL, [702, 701]], [Observer::LOCK_SQL, [702, 701]]], $calls);
        $error = new RuntimeException('private-query-message'); $calls = [];
        try {
            $o->collect(function (string $sql) use (&$calls, $data, $error) {
                $calls[] = $sql;
                return $sql === Observer::TRANSACTION_SQL ? $data['transactions'] : throw $error;
            });
            self::fail('Partial collection error ignored.');
        } catch (Throwable $actual) { self::assertSame($error, $actual); }
        self::assertCount(2, $calls);
        self::assertNotEmpty($o->receipt()['samples']);
        self::assertSame('901', $o->receipt()['samples'][0]['transactions'][0]['trx_id']);
        self::assertFalse($o->receipt()['samples'][0]['available']);
        self::assertSame('STOP', $o->receipt()['status']);
        self::assertStringNotContainsString('private-query-message', json_encode($o->receipt(), JSON_THROW_ON_ERROR));
    }

    public static function failedAcknowledgements(): iterable
    {
        foreach (['capture', 'cancel', 'persist'] as $stage) {
            foreach ([false, 0, '', []] as $index => $value) { yield $stage.' unacknowledged '.$index => [$stage, $value]; }
        }
    }

    #[DataProvider('failedAcknowledgements')]
    public function testExplicitNegativeAcknowledgementsCannotBecomeSuccess(string $stage, mixed $value): void
    {
        $events = [];
        $ack = static function (string $name) use ($stage, &$events, $value): mixed { $events[] = $name; return $stage === $name ? $value : true; };
        $this->refused(fn () => Race::run(fn () => 'work-value', fn () => $ack('capture'), fn () => $ack('cancel'),
            fn () => $ack('waiter'), fn () => $ack('drain'), fn () => $ack('holder'), fn () => $ack('persist')), 'race_teardown_failed');
        self::assertContains('waiter', $events);
        self::assertContains('drain', $events);
        if ($stage === 'cancel') { self::assertNotContains('holder', $events); }
    }

    public function testNegativeAcquisitionAcknowledgementCannotContinueService(): void
    {
        $calls = 0;
        $this->refused(function () use (&$calls) {
            return Race::acquired(fn () => false, fn () => false, function () use (&$calls) { $calls++; });
        }, 'acquisition_evidence_failed');
        self::assertSame(0, $calls);
    }
}
