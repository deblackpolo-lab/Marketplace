<?php

declare(strict_types=1);

namespace Tests\Support;

use RuntimeException;
use Throwable;

/**
 * Pure failure lifecycle, not a launcher or native approval boundary. Future reviewed
 * adapters own registered process handles, verify observer COMPLETE separately, persist
 * private evidence, and fence BOTH worker acquisition callbacks before service resumes.
 * No existing consumed driver is wired to this helper and no STOP is cleared by it.
 */
final class Stage19ObservedRace
{
    /** Called immediately after an actual acquisition callback, before service can proceed. */
    public static function acquired(callable $record, callable $cancelled, callable $service): mixed
    {
        $recorded = $record();
        if ($recorded !== null && $recorded !== true) { throw new RuntimeException('acquisition_evidence_failed'); }
        if ($cancelled() !== false) { throw new RuntimeException('race_cancelled'); }

        return $service();
    }

    /**
     * capture must retain bounded observer metadata BEFORE cancellation or closing.
     * stopWaiter/stopHolder act only on registered owned resources, returning literal
     * true after terminal confirmation. waiterDrained independently observes its exact
     * registered transaction has ended. No SQL KILL/recovery/retry is performed here.
     * stopHolder must never publish a successful release when work failed.
     * Returning a work value supplies no race/native PASS; work must check its observer.
     */
    public static function run(callable $work, callable $capture, callable $cancel,
        callable $stopWaiter, callable $waiterDrained, callable $stopHolder, callable $persist): mixed
    {
        $primary = null; $value = null; $secondary = [];
        try { $value = $work(); } catch (Throwable $error) { $primary = $error; }
        $report = ['status' => 'STOP', 'timestamp_utc' => gmdate('Y-m-d\TH:i:s\Z'), 'evidence_captured' => false, 'cancelled' => false,
            'waiter_terminal' => false, 'waiter_drained' => false, 'holder_closed' => false,
            'primary' => $primary === null ? null : self::error($primary), 'secondary' => [], 'retry_authorized' => false];
        $attempt = static function (string $stage, callable $callback) use (&$secondary): bool {
            try {
                if ($callback() === true) { return true; }
                $secondary[] = ['stage' => $stage, 'reason' => 'acknowledgement_missing'];
                return false;
            }
            catch (Throwable $error) { $secondary[] = ['stage' => $stage] + self::error($error); return false; }
        };
        // Evidence/fence/writer callbacks acknowledge with void or true; explicit failure
        // and arbitrary returned payloads cannot masquerade as successful persistence.
        $ack = static function (callable $callback): bool { $result = $callback(); return $result === null || $result === true; };
        $report['evidence_captured'] = $attempt('capture', static fn (): bool => $ack($capture));
        $report['cancelled'] = $attempt('cancel', static fn (): bool => $ack($cancel));
        // A failed fence must not leave the waiter free to advance on a later holder timeout.
        $report['waiter_terminal'] = $attempt('stop_waiter', $stopWaiter);
        if ($report['waiter_terminal']) {
            $report['waiter_drained'] = $attempt('waiter_drained', $waiterDrained);
            if ($report['cancelled'] && $report['waiter_drained']) { $report['holder_closed'] = $attempt('stop_holder', $stopHolder); }
        }
        $safe = $report['evidence_captured'] && $report['cancelled'] && $report['waiter_terminal']
            && $report['waiter_drained'] && $report['holder_closed'] && $secondary === [];
        // This status describes resource teardown only, never native acceptance.
        $report['status'] = $primary === null && $safe ? 'TEARDOWN_COMPLETE' : 'STOP';
        $report['secondary'] = $secondary;
        $persisted = $attempt('persist', static fn (): bool => $ack(static fn () => $persist($report)));
        if ($primary !== null) { throw $primary; }
        if (!$safe || !$persisted) { throw new RuntimeException('race_teardown_failed'); }

        return $value;
    }

    /** Raw exception messages/SQL/parameters/child output never enter diagnostic receipts. */
    public static function error(Throwable $error): array
    {
        $type = $error instanceof \PDOException ? 'PDOException' : ($error instanceof RuntimeException ? 'RuntimeException' : 'Throwable');
        $safe = ['type' => $type, 'timestamp_utc' => gmdate('Y-m-d\TH:i:s\Z'), 'fingerprint' => hash('sha256', $error->getMessage())];
        if ($error instanceof \PDOException) {
            $state = $error->errorInfo[0] ?? null; $driver = $error->errorInfo[1] ?? null;
            $safe['sqlstate'] = is_string($state) && preg_match('/\A[A-Z0-9]{5}\z/D', $state) === 1 ? $state : null;
            $safe['driver_code'] = is_int($driver) && $driver >= 0 ? $driver : null;
        }

        return $safe;
    }
}
