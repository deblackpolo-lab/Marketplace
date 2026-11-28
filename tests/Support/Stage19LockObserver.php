<?php

declare(strict_types=1);

namespace Tests\Support;

use RuntimeException;
use Throwable;

/**
 * Declaration-only metadata contract for a future independently reviewed Stage19B adapter.
 * No connection/privilege qualification is performed here. The caller must qualify the
 * existing fenced READ ONLY observer and register actual owned sessions before use.
 * Supplied synthetic snapshots passing this class are not native concurrency evidence.
 */
final class Stage19LockObserver
{
    public const WAIT_SQL = 'SELECT w.requesting_trx_id,w.requested_lock_id,w.blocking_trx_id,w.blocking_lock_id FROM information_schema.INNODB_LOCK_WAITS w JOIN information_schema.INNODB_TRX r ON r.trx_id=w.requesting_trx_id JOIN information_schema.INNODB_TRX b ON b.trx_id=w.blocking_trx_id WHERE r.trx_mysql_thread_id=? AND b.trx_mysql_thread_id=?';
    public const TRANSACTION_SQL = 'SELECT trx_id,trx_mysql_thread_id,trx_state,trx_requested_lock_id FROM information_schema.INNODB_TRX WHERE trx_mysql_thread_id IN (?,?) ORDER BY trx_mysql_thread_id';
    public const LOCK_SQL = 'SELECT l.lock_id,l.lock_trx_id,l.lock_mode,l.lock_type,l.lock_table,l.lock_index FROM information_schema.INNODB_LOCKS l JOIN information_schema.INNODB_TRX t ON t.trx_id=l.lock_trx_id WHERE t.trx_mysql_thread_id IN (?,?) ORDER BY l.lock_id';
    private const TARGET = '`samass_stage16_auth_test`.`client`';

    private string $status = 'PENDING';
    private ?string $reason = null;
    private ?string $blockerTrx = null;
    private ?string $waiterTrx = null;
    private bool $started = false;
    private bool $verified = false;
    private bool $waiterAcquired = false;
    private array $completed = [];
    private array $samples = [];
    private array $events = [];
    private ?array $error = null;
    private int $sampleCount = 0;

    public function __construct(private int $blockerId, private int $waiterId, private int $observerId, bool $qualifiedReadOnly)
    {
        if (!$qualifiedReadOnly || min($blockerId, $waiterId, $observerId) < 1
            || count(array_unique([$blockerId, $waiterId, $observerId])) !== 3) {
            throw new RuntimeException('observer_qualification');
        }
    }

    /** All three fixed statements bind only the registered waiter and holder sessions. */
    public function bindings(): array { return [$this->waiterId, $this->blockerId]; }

    /** The future adapter supplies only its existing qualified READ ONLY SELECT callback. */
    public function collect(callable $select): array
    {
        $this->active();
        $snapshot = [];
        try {
            foreach (['transactions' => self::TRANSACTION_SQL, 'waits' => self::WAIT_SQL, 'locks' => self::LOCK_SQL] as $kind => $sql) {
                $snapshot[$kind] = $select($sql, $this->bindings());
            }

            return $snapshot;
        } catch (Throwable $error) {
            // Preserve even the successful first SELECT if a later metadata read fails.
            $this->remember($snapshot);
            $this->error = Stage19ObservedRace::error($error); $this->status = 'STOP'; $this->reason = 'observer_unavailable';
            throw $error;
        }
    }

    public function holderAcquired(string $transaction): void
    {
        $this->active();
        $this->need($this->blockerTrx === null && !$this->started && self::transaction($transaction) !== null, 'acquisition_order');
        $this->blockerTrx = $transaction;
        $this->event('holder_acquired', 0, $transaction);
    }

    public function waiterStarted(): void
    {
        $this->active(); $this->need($this->blockerTrx !== null && !$this->started, 'start_order');
        $this->started = true; $this->event('waiter_started', 1);
    }

    /** Cross-check the exact edge against separately collected transaction and lock metadata. */
    public function observe(array $snapshot): bool
    {
        $this->active();
        $this->need($this->started && $this->status === 'PENDING', 'observation_order');
        $sample = $this->remember($snapshot);
        $this->need($sample['available'], 'metadata_unavailable');
        $this->need(++$this->sampleCount <= 750, 'observer_timeout');
        $transactions = [];
        foreach ($snapshot['transactions'] as $row) {
            $id = self::session($row['trx_mysql_thread_id'] ?? null);
            $trx = self::transaction($row['trx_id'] ?? null);
            $this->need(in_array($id, [$this->blockerId, $this->waiterId], true) && $trx !== null && !isset($transactions[$id]), 'transaction_identity');
            $transactions[$id] = $row;
            $this->need($id !== $this->blockerId || $trx === $this->blockerTrx, 'transaction_identity');
        }
        if ($snapshot['waits'] === []) { return false; }
        $this->need(count($transactions) === 2 && isset($transactions[$this->blockerId], $transactions[$this->waiterId]), 'transaction_identity');
        $b = $transactions[$this->blockerId]; $r = $transactions[$this->waiterId];
        $this->need((string) $b['trx_id'] === $this->blockerTrx && (string) $r['trx_id'] !== $this->blockerTrx, 'transaction_identity');
        $this->need(count($snapshot['waits']) === 1, 'wait_identity');
        $w = $snapshot['waits'][0];
        $request = self::lock($w['requested_lock_id'] ?? null); $block = self::lock($w['blocking_lock_id'] ?? null);
        $this->need(($r['trx_state'] ?? null) === 'LOCK WAIT' && ($b['trx_state'] ?? null) === 'RUNNING'
            && self::transaction($w['requesting_trx_id'] ?? null) === (string) $r['trx_id']
            && self::transaction($w['blocking_trx_id'] ?? null) === $this->blockerTrx
            && $request !== null && $block !== null && $request !== $block
            && ($r['trx_requested_lock_id'] ?? null) === $request, 'wait_identity');
        $locks = [];
        foreach ($snapshot['locks'] as $row) {
            $id = self::lock($row['lock_id'] ?? null);
            $this->need($id !== null && !isset($locks[$id]), 'lock_identity'); $locks[$id] = $row;
        }
        foreach ([$block => $this->blockerTrx, $request => (string) $r['trx_id']] as $id => $trx) {
            $l = $locks[$id] ?? [];
            $this->need(self::transaction($l['lock_trx_id'] ?? null) === $trx
                && ($l['lock_mode'] ?? null) === 'X' && ($l['lock_type'] ?? null) === 'RECORD'
                && ($l['lock_table'] ?? null) === self::TARGET && ($l['lock_index'] ?? null) === 'PRIMARY', 'lock_identity');
        }
        $this->waiterTrx = (string) $r['trx_id']; $this->verified = true; $this->status = 'WITNESS_VERIFIED';
        $this->event('wait_verified', 1, $this->waiterTrx);

        return true;
    }

    /** Polling is observation only, bounded by both deadline and sample count; never retry work. */
    public function awaitWitness(callable $collect, callable $clock, callable $pause, float $deadline): array
    {
        $this->active();
        try {
            while ($clock() < $deadline) {
                if ($this->observe($collect())) { return $this->receipt(); }
                $pause();
            }
            $this->need(false, 'observer_timeout');
        } catch (Throwable $error) {
            $this->error = Stage19ObservedRace::error($error);
            if ($this->status !== 'STOP') { $this->status = 'STOP'; $this->reason = 'observer_unavailable'; }
            throw $error;
        }
    }

    public function releaseHolder(): void
    {
        $this->active(); $this->need($this->status === 'WITNESS_VERIFIED', 'release_without_witness');
        $this->status = 'RELEASED'; $this->event('holder_release', 0, $this->blockerTrx);
    }

    public function waiterAcquired(string $transaction): void
    {
        $this->active(); $this->need($this->status === 'RELEASED' && !$this->waiterAcquired && $transaction === $this->waiterTrx, 'acquisition_order');
        $this->waiterAcquired = true; $this->event('waiter_acquired', 1, $transaction);
    }

    /** Worker publication may be reordered after commit; do not infer commit order from files. */
    public function completed(int $slot, string $transaction): void
    {
        $this->active(); $this->need($this->status === 'RELEASED' && ($slot === 0 || $this->waiterAcquired), 'completion_order');
        $this->need(in_array($slot, [0, 1], true) && !isset($this->completed[$slot])
            && $transaction === ($slot === 0 ? $this->blockerTrx : $this->waiterTrx), 'completion_identity');
        $this->completed[$slot] = true; $this->event('worker_complete', $slot, $transaction);
    }

    public function transactionsDrained(array $remaining): void
    {
        $this->active(); $this->need(count($this->completed) === 2 && $remaining === [], 'owned_transactions_not_drained');
        $this->status = 'COMPLETE'; $this->event('transactions_drained');
    }

    public function receipt(): array
    {
        return ['status' => $this->status, 'reason' => $this->reason, 'blocking_verified' => $this->verified,
            'observer_session' => $this->observerId, 'blocker_session' => $this->blockerId, 'waiter_session' => $this->waiterId,
            'blocker_transaction' => $this->blockerTrx, 'waiter_transaction' => $this->waiterTrx,
            'samples' => $this->samples, 'events' => $this->events, 'error' => $this->error];
    }

    private function active(): void { if ($this->status === 'STOP') { throw new RuntimeException('observer_stopped'); } }
    private function need(bool $condition, string $reason): void
    {
        if (!$condition) { $this->status = 'STOP'; $this->reason = $reason; throw new RuntimeException($reason); }
    }
    private function event(string $name, ?int $slot = null, ?string $transaction = null): void
    {
        $this->need(count($this->events) < 32, 'event_limit');
        $this->events[] = ['sequence' => count($this->events) + 1, 'timestamp_utc' => gmdate('Y-m-d\TH:i:s\Z'),
            'event' => $name, 'slot' => $slot, 'transaction' => $transaction];
    }
    private static function transaction(mixed $value): ?string
    {
        return (is_string($value) || is_int($value)) && preg_match('/\A[1-9][0-9]{0,39}\z/D', (string) $value) === 1 ? (string) $value : null;
    }
    private static function session(mixed $value): ?int
    {
        $v = self::transaction($value);
        return $v !== null && filter_var($v, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false ? (int) $v : null;
    }
    private static function lock(mixed $value): ?string
    {
        return is_string($value) && preg_match('/\A[0-9]+(?::[0-9]+){1,7}\z/D', $value) === 1 && strlen($value) <= 160 ? $value : null;
    }
    private function remember(array $snapshot): array
    {
        $sample = $this->sanitize($snapshot); $this->samples[] = $sample; $this->samples = array_slice($this->samples, -8);

        return $sample;
    }
    private function sanitize(array $snapshot): array
    {
        $result = ['available' => true, 'timestamp_utc' => gmdate('Y-m-d\TH:i:s\Z'), 'transactions' => [], 'waits' => [], 'locks' => []];
        foreach (['transactions', 'waits', 'locks'] as $kind) {
            if (!isset($snapshot[$kind]) || !is_array($snapshot[$kind]) || !array_is_list($snapshot[$kind]) || count($snapshot[$kind]) > 16) {
                $result['available'] = false; continue;
            }
            foreach ($snapshot[$kind] as $row) {
                if (!is_array($row)) { $result['available'] = false; continue; }
                $safe = [];
                $fields = match ($kind) {
                    'transactions' => ['trx_id', 'trx_mysql_thread_id', 'trx_state', 'trx_requested_lock_id'],
                    'waits' => ['requesting_trx_id', 'requested_lock_id', 'blocking_trx_id', 'blocking_lock_id'],
                    'locks' => ['lock_id', 'lock_trx_id', 'lock_mode', 'lock_type', 'lock_table', 'lock_index'],
                };
                foreach ($fields as $field) {
                    $value = $row[$field] ?? null;
                    $safe[$field] = match ($field) {
                        'trx_id', 'requesting_trx_id', 'blocking_trx_id', 'lock_trx_id' => self::transaction($value),
                        'trx_mysql_thread_id' => self::session($value),
                        'requested_lock_id', 'blocking_lock_id', 'lock_id', 'trx_requested_lock_id' => self::lock($value),
                        'trx_state' => in_array($value, ['RUNNING', 'LOCK WAIT', 'ROLLING BACK', 'COMMITTING'], true) ? $value : null,
                        'lock_mode' => in_array($value, ['X', 'S'], true) ? $value : null,
                        'lock_type' => in_array($value, ['RECORD', 'TABLE'], true) ? $value : null,
                        'lock_table' => $value === self::TARGET ? $value : '[other_target]',
                        'lock_index' => $value === 'PRIMARY' ? $value : '[other_index]',
                    };
                }
                $result[$kind][] = $safe;
            }
        }

        return $result;
    }
}
