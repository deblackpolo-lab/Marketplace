<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Support\Stage19DatabaseManifest;
use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;

/** Pure comparison only. The caller must independently qualify the actual captures. */
final class Stage19InventoryPreservation
{
    public static function verify(
        #[\SensitiveParameter] array $baselineArchive,
        #[\SensitiveParameter] array $currentArchive,
        int $movements,
        string $suspended = 'none',
        array $suspensionWindows = [],
        array $acceptedApplicationHashes = [],
    ): array {
        self::need(in_array([$movements, $suspended], [[3,'none'],[5,'none'],[6,'none'],
            [7,'none'],[7,'a'],[8,'both']], true), 'phase');
        $tables = Stage19DatabaseManifest::tables('post21');
        foreach ([$baselineArchive, $currentArchive] as $archive) {
            self::need(array_keys($archive) === ['format','database','tables']
                && $archive['format'] === 'samass-stage19-inventory-baseline-v1'
                && $archive['database'] === 'samass_stage16_auth_test'
                && is_array($archive['tables']) && array_keys($archive['tables']) === $tables, 'archive');
        }
        $before = $after = []; $totalBefore = $totalAfter = 0;
        foreach ($tables as $table) {
            $base = $baselineArchive['tables'][$table]; $current = $currentArchive['tables'][$table];
            foreach ([$base, $current] as $entry) {
                self::need(is_array($entry) && array_keys($entry) === ['ddl','columns','indexes','count','next_id','rows']
                    && is_string($entry['ddl']) && is_array($entry['columns']) && is_array($entry['indexes'])
                    && is_int($entry['count']) && $entry['count'] >= 0 && is_array($entry['rows'])
                    && array_is_list($entry['rows']) && count($entry['rows']) === $entry['count'], 'table');
            }
            self::need($base['columns'] === $current['columns'] && $base['indexes'] === $current['indexes'], 'metadata');
            if ($table === 'product_stock_movement') {
                self::need($base['count'] === 3 && $base['next_id'] === 4
                    && $current['count'] === $movements && $current['next_id'] === $movements + 1, 'movement_counter');
                self::need(self::counterDdl($base['ddl'], 4) === self::counterDdl($current['ddl'], $movements + 1), 'movement_ddl');
            } else {
                self::need($base['ddl'] === $current['ddl'] && $base['next_id'] === $current['next_id']
                    && $base['count'] === $current['count'], 'unchanged_schema_counter_count');
            }
            $before[$table] = self::rows($base); $after[$table] = self::rows($current);
            $totalBefore += $base['count']; $totalAfter += $current['count'];
            if (!in_array($table, ['seller_application','seller_product','product_stock_movement'], true)) {
                self::need($before[$table] === $after[$table], 'immutable_rows');
            }
        }
        self::need($totalBefore === 56 && $totalAfter === 53 + $movements, 'record_count');
        $history = $after['product_stock_movement'];
        self::need(array_slice($history, 0, 3) === $before['product_stock_movement'], 'original_movements');
        $balances = [3=>0,4=>0]; $latest = []; $increments = [];
        foreach ($history as $offset => $row) {
            $id = $offset + 1;
            self::need(array_keys($row) === ['id','produit_id','actor_client_id','quantity_before','delta',
                'quantity_after','reason','idempotency_key','created_at'] && $row['id'] === $id, 'movement_fields');
            if (in_array($id, [4,5], true)) {
                self::need(in_array($row['delta'], [4,6], true) && !isset($increments[$row['delta']]), 'increment_order');
                $increments[$row['delta']] = true;
                $suffix = $row['delta'] === 4 ? '000000000004' : '000000000005';
                $product = 3; $delta = $row['delta'];
            } else {
                [$product, $delta, $suffix] = match ($id) {
                    1 => [3,10,'000000000001'], 2 => [4,20,'000000000002'],
                    3 => [3,-3,'000000000003'], 6 => [3,2,'000000000006'],
                    7 => [3,-15,substr((string) $row['idempotency_key'], -12)],
                    8 => [4,3,'000000000008'], default => throw new RuntimeException('Stage19 preservation rejected: movement_id.'),
                };
                self::need($id !== 7 || in_array($suffix, ['000000000071','000000000072'], true), 'overdraw_key');
            }
            self::timestamp($row['created_at']);
            self::need($row['produit_id'] === $product && $row['actor_client_id'] === $product + 222
                && $row['delta'] === $delta && $row['quantity_before'] === $balances[$product]
                && $row['quantity_after'] === $balances[$product] + $delta
                && $row['reason'] === 'Stage19B synthetic '.$suffix
                && $row['idempotency_key'] === '51f8f0b7-0000-4000-8000-'.$suffix, 'movement_payload_chain');
            $balances[$product] = $row['quantity_after']; $latest[$product] = $row['created_at'];
        }
        self::need($balances === match ($movements) {
            3=>[3=>7,4=>20], 5=>[3=>17,4=>20], 6=>[3=>19,4=>20],
            7=>[3=>4,4=>20], 8=>[3=>4,4=>23],
        }, 'balances');
        self::need(count($before['seller_product']) === 2 && count($after['seller_product']) === 2, 'sidecars');
        foreach ($before['seller_product'] as $offset => $base) {
            $id = $base['produit_id'];
            self::need(in_array($id, [3,4], true), 'sidecar_identity');
            $expected = array_replace($base, ['stock_quantity'=>$balances[$id], 'updated_at'=>$latest[$id]]);
            self::need($after['seller_product'][$offset] === $expected, 'sidecar_fields_timestamp');
        }
        $labels = match ($suspended) { 'none'=>[], 'a'=>['suspend-a'], 'both'=>['suspend-a','suspend-b'] };
        self::need(array_keys($suspensionWindows) === $labels, 'suspension_windows');
        self::need(count($before['seller_application']) === 5 && count($after['seller_application']) === 5, 'applications');
        $applicationHashes = $states = [];
        foreach ($before['seller_application'] as $offset => $base) {
            $id = $offset + 7; $row = $after['seller_application'][$offset];
            self::need($base['id'] === $id && $row['id'] === $id, 'application_identity');
            $expected = $base; $label = $id === 7 ? 'suspend-a' : ($id === 8 ? 'suspend-b' : null);
            if ($label !== null && isset($suspensionWindows[$label])) {
                $window = $suspensionWindows[$label];
                self::need(is_array($window) && array_keys($window) === ['started_at','completed_at']
                    && $base['status'] === 'approved' && $base['suspended_by'] === null
                    && $base['suspended_at'] === null && $base['suspension_reason'] === null, 'suspension_baseline');
                $start = self::timestamp($window['started_at'], true); $end = self::timestamp($window['completed_at'], true);
                $suspendedAt = self::timestamp($row['suspended_at']); $updatedAt = self::timestamp($row['updated_at']);
                // Stored TIMESTAMP(0) values identify UTC seconds intersecting the verified operation window.
                self::need($start <= $end && floor($start) <= $suspendedAt && $suspendedAt <= $updatedAt
                    && $updatedAt <= floor($end) && $suspendedAt >= self::timestamp($base['created_at']), 'suspension_time');
                $expected = array_replace($base, ['status'=>'suspended','suspended_by'=>39,
                    'suspended_at'=>$row['suspended_at'],'suspension_reason'=>'Stage19B synthetic suspension',
                    'updated_at'=>$row['updated_at']]);
            }
            self::need($row === $expected, 'application_fields');
            $states[$id] = $row['status']; $applicationHashes[$id] = self::digest($row);
        }
        foreach ($acceptedApplicationHashes as $id => $hash) {
            self::need(in_array($id, [7,8], true) && isset($applicationHashes[$id]) && $states[$id] === 'suspended'
                && is_string($hash) && preg_match('/\A[a-f0-9]{64}\z/D', $hash) === 1
                && hash_equals($hash, $applicationHashes[$id]), 'accepted_application_changed');
        }
        $hashes = []; foreach ($after as $table => $rows) { $hashes[$table] = self::digest($rows); }
        return ['status'=>'STAGE19_INVENTORY_PRESERVATION_PASS','tables'=>count($tables),'records'=>$totalAfter,
            'movements'=>$movements,'movement_ids'=>range(1, $movements),'balances'=>$balances,
            'next_movement'=>$movements + 1,'application_states'=>$states,'application_sha256'=>$applicationHashes,
            'record_sha256'=>$hashes,'native_provenance_asserted'=>false];
    }

    private static function rows(#[\SensitiveParameter] array $entry): array
    {
        $names = array_column($entry['columns'], 'COLUMN_NAME');
        self::need($names !== [] && count($names) === count($entry['columns'])
            && count(array_unique($names)) === count($names), 'column_names');
        $rows = [];
        foreach ($entry['rows'] as $typed) {
            self::need(is_array($typed) && array_is_list($typed) && count($typed) === count($names), 'typed_row');
            $values = [];
            foreach ($typed as $cell) {
                self::need(is_array($cell), 'typed_cell');
                if ($cell === ['type'=>'null']) { $values[] = null; continue; }
                self::need(array_keys($cell) === ['type','value'] && is_string($cell['value']), 'typed_cell');
                if ($cell['type'] === 'integer') {
                    self::need(preg_match('/\A(?:0|-?[1-9][0-9]*)\z/D', $cell['value']) === 1
                        && (string) (int) $cell['value'] === $cell['value'], 'typed_integer');
                    $values[] = (int) $cell['value'];
                } else {
                    self::need($cell['type'] === 'bytes', 'typed_kind');
                    $bytes = base64_decode($cell['value'], true);
                    self::need($bytes !== false && base64_encode($bytes) === $cell['value'], 'typed_bytes');
                    $values[] = $bytes;
                }
            }
            $rows[] = array_combine($names, $values);
        }
        return $rows;
    }

    private static function counterDdl(string $ddl, int $counter): string
    {
        self::need(preg_match_all('/\bAUTO_INCREMENT=([0-9]+)\b/', $ddl, $matches) === 1
            && $matches[1][0] === (string) $counter, 'ddl_counter');
        return (string) preg_replace('/\bAUTO_INCREMENT=[0-9]+\b/', 'AUTO_INCREMENT=<approved>', $ddl, 1);
    }

    private static function timestamp(mixed $value, bool $window = false): float
    {
        self::need(is_string($value) && preg_match($window
            ? '/\A[0-9]{4}-[0-9]{2}-[0-9]{2}[T ][0-9]{2}:[0-9]{2}:[0-9]{2}(?:\.[0-9]{1,6})?(?:Z|\+00:00)?\z/D'
            : '/\A[0-9]{4}-[0-9]{2}-[0-9]{2} [0-9]{2}:[0-9]{2}:[0-9]{2}\z/D', $value) === 1, 'timestamp');
        $time = new DateTimeImmutable($value, new DateTimeZone('UTC'));
        self::need($time->format('Y-m-d H:i:s') === str_replace('T', ' ', substr($value, 0, 19)), 'timestamp');
        return (float) $time->format('U.u');
    }

    private static function digest(#[\SensitiveParameter] array $value): string
    {
        return hash('sha256', json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    private static function need(bool $condition, string $gate): void
    {
        if (!$condition) { throw new RuntimeException('Stage19 preservation rejected: '.$gate.'.'); }
    }
}
