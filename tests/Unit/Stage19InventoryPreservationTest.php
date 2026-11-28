<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\Stage19DatabaseManifest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Support\Stage19InventoryPreservation;

final class Stage19InventoryPreservationTest extends TestCase
{
    #[DataProvider('phases')]
    public function test_accepts_only_exact_permitted_full_state(int $moves, string $state, bool $reverse, bool $otherWinner): void
    {
        $base = self::baseline(); $current = self::current($base, $moves, $state, $reverse, $otherWinner);
        $result = Stage19InventoryPreservation::verify($base, $current, $moves, $state, self::windows($state));
        self::assertSame('STAGE19_INVENTORY_PRESERVATION_PASS', $result['status']);
        self::assertSame(53 + $moves, $result['records']);
        self::assertSame($moves + 1, $result['next_movement']);
        self::assertSame(range(1, $moves), $result['movement_ids']);
        self::assertFalse($result['native_provenance_asserted']);
    }

    public static function phases(): array
    {
        return [[3,'none',false,false],[5,'none',false,false],[5,'none',true,false],
            [6,'none',false,false],[7,'none',false,false],[7,'a',false,true],[8,'both',true,true]];
    }

    #[DataProvider('forbiddenChanges')]
    public function test_rejects_unapproved_fields_metadata_counters_and_history(string $change): void
    {
        $base = self::baseline(); $current = self::current($base, 8, 'both');
        match ($change) {
            'customer_status' => self::set($current, 'client', 7, 'auth_status', 'inactive'),
            'customer_verified' => self::set($current, 'client', 7, 'email_verified_at', null),
            'old_customer' => self::set($current, 'client', 0, 'nom', 'changed'),
            'approval_history' => self::set($current, 'seller_application', 0, 'reviewed_at', '2026-11-16 19:00:07'),
            'approval_reviewer' => self::set($current, 'seller_application', 1, 'reviewed_by', 38),
            'application_creation' => self::set($current, 'seller_application', 0, 'created_at', '2026-11-16 19:00:07'),
            'pending_status' => self::set($current, 'seller_application', 2, 'status', 'approved'),
            'rejection' => self::set($current, 'seller_application', 3, 'rejection_reason', null),
            'original_suspension_time' => self::set($current, 'seller_application', 4, 'suspended_at', '2026-11-16 19:00:07'),
            'new_suspender' => self::set($current, 'seller_application', 0, 'suspended_by', 38),
            'new_reason' => self::set($current, 'seller_application', 0, 'suspension_reason', 'other'),
            'new_time_outside' => self::set($current, 'seller_application', 0, 'suspended_at', '2026-11-16 19:00:10'),
            'profile' => self::set($current, 'seller_store_profile', 0, 'store_name', 'changed'),
            'publication' => self::set($current, 'produit', 0, 'etat_pub', 'Publié'),
            'legacy_owner' => self::set($current, 'produit', 2, 'client_id', 226),
            'owner' => self::set($current, 'seller_product', 0, 'seller_store_profile_id', 8),
            'sidecar_creation' => self::set($current, 'seller_product', 0, 'created_at', '2026-11-16 19:00:07'),
            'sidecar_timestamp' => self::set($current, 'seller_product', 0, 'updated_at', '2026-11-16 19:00:08'),
            'old_movement' => self::set($current, 'product_stock_movement', 0, 'reason', 'changed'),
            'movement_actor' => self::set($current, 'product_stock_movement', 3, 'actor_client_id', 226),
            'movement_chain' => self::set($current, 'product_stock_movement', 4, 'quantity_before', 999),
            'movement_reason' => self::set($current, 'product_stock_movement', 5, 'reason', 'changed'),
            'movement_key' => self::set($current, 'product_stock_movement', 6, 'idempotency_key', '51f8f0b7-0000-4000-8000-000000000081'),
            'ledger' => self::set($current, 'migrations', 0, 'batch', 9),
            'counter' => $current['tables']['client']['next_id'] = 231,
            'movement_counter' => $current['tables']['product_stock_movement']['next_id'] = 10,
            'column_metadata' => $current['tables']['client']['columns'][0]['COLUMN_TYPE'] = 'bigint(20)',
            'index_metadata' => $current['tables']['seller_product']['indexes'][] = ['INDEX_NAME'=>'extra'],
            'ddl' => $current['tables']['produit']['ddl'] .= ' extra',
            'movement_ddl' => $current['tables']['product_stock_movement']['ddl'] .= ' extra',
            'count' => $current['tables']['client']['count'] = 13,
            default => throw new RuntimeException('Unknown synthetic change.'),
        };
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Stage19 preservation rejected:');
        Stage19InventoryPreservation::verify($base, $current, 8, 'both', self::windows('both'));
    }

    public static function forbiddenChanges(): array
    {
        return array_map(static fn(string $value): array => [$value], ['customer_status','customer_verified','old_customer',
            'approval_history','approval_reviewer','application_creation','pending_status','rejection',
            'original_suspension_time','new_suspender','new_reason','new_time_outside','profile','publication',
            'legacy_owner','owner','sidecar_creation','sidecar_timestamp','old_movement','movement_actor',
            'movement_chain','movement_reason','movement_key','ledger','counter','movement_counter',
            'column_metadata','index_metadata','ddl','movement_ddl','count']);
    }

    public function test_later_phase_pins_the_previously_accepted_application_row(): void
    {
        $base = self::baseline(); $a = self::current($base, 7, 'a');
        $accepted = Stage19InventoryPreservation::verify($base, $a, 7, 'a', self::windows('a'));
        $both = self::current($base, 8, 'both');
        $hashes = [7=>$accepted['application_sha256'][7]];
        self::assertSame(61, Stage19InventoryPreservation::verify($base, $both, 8, 'both', self::windows('both'), $hashes)['records']);
        // Still inside A's window, but a different already-accepted timestamp must fail.
        self::set($both, 'seller_application', 0, 'updated_at', '2026-11-16 19:00:08');
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('accepted_application_changed');
        Stage19InventoryPreservation::verify($base, $both, 8, 'both', self::windows('both'), $hashes);
    }

    public function test_timestamp_zero_precision_uses_intersecting_utc_seconds(): void
    {
        $base = self::baseline(); $current = self::current($base, 7, 'a');
        $windows = ['suspend-a'=>['started_at'=>'2026-11-16T19:00:07.900000Z','completed_at'=>'2026-11-16T19:00:09.100000Z']];
        self::assertSame(60, Stage19InventoryPreservation::verify($base, $current, 7, 'a', $windows)['records']);
    }

    public function test_rejects_missing_windows_and_unapproved_phase(): void
    {
        $base = self::baseline();
        $this->expectException(RuntimeException::class);
        Stage19InventoryPreservation::verify($base, self::current($base, 7, 'a'), 7, 'a');
    }

    public function test_rejects_extra_auto_id_allocation_even_without_a_row(): void
    {
        $base = self::baseline(); $current = $base;
        $current['tables']['product_stock_movement']['next_id'] = 5;
        $current['tables']['product_stock_movement']['ddl'] = str_replace('AUTO_INCREMENT=4', 'AUTO_INCREMENT=5', $current['tables']['product_stock_movement']['ddl']);
        $this->expectException(RuntimeException::class);
        Stage19InventoryPreservation::verify($base, $current, 3);
    }

    private static function baseline(): array
    {
        $time = '2026-11-10 00:42:40'; $rows = [];
        foreach (Stage19DatabaseManifest::tables('post21') as $table) { $rows[$table] = []; }
        foreach (range(218,229) as $id) {
            $rows['client'][] = ['id'=>$id,'nom'=>'Fictional '.$id,'auth_status'=>'active','email_verified_at'=>$time];
        }
        $rows['user'] = [['id'=>38,'auth_enabled'=>0],['id'=>39,'auth_enabled'=>1]];
        foreach (Stage19DatabaseManifest::migrations('post21') as $i=>$name) {
            $rows['migrations'][] = ['id'=>$i+1,'migration'=>$name,'batch'=>$i<18?1:($i<20?2:3)];
        }
        $rows['role'] = [['id'=>1],['id'=>2]];
        foreach (range(7,11) as $id) {
            $rows['seller_application'][] = ['id'=>$id,'client_id'=>$id+218,
                'status'=>match($id){7,8=>'approved',9=>'pending',10=>'rejected',11=>'suspended'},
                'reviewed_by'=>$id===9?null:39,'reviewed_at'=>$id===9?null:$time,
                'rejection_reason'=>$id===10?'Stage19B synthetic rejection':null,
                'suspended_by'=>$id===11?39:null,'suspended_at'=>$id===11?$time:null,
                'suspension_reason'=>$id===11?'Stage19B synthetic suspension':null,'created_at'=>$time,'updated_at'=>$time];
            $rows['seller_store_profile'][] = ['id'=>$id,'seller_application_id'=>$id,'store_name'=>'Stage19B Store '.$id,
                'description'=>null,'created_at'=>$time,'updated_at'=>$time];
        }
        foreach (range(3,5) as $id) {
            $rows['produit'][] = ['id'=>$id,'etat_pub'=>'Non publié','client_id'=>$id===5?225:null,'fou_id'=>$id===5?225:null];
        }
        $rows['seller_product'] = [['produit_id'=>3,'seller_store_profile_id'=>7,'stock_quantity'=>7,'created_at'=>$time,'updated_at'=>$time],
            ['produit_id'=>4,'seller_store_profile_id'=>8,'stock_quantity'=>20,'created_at'=>$time,'updated_at'=>$time]];
        $rows['product_stock_movement'] = [self::movement(1,3,0,10,'000000000001',$time),
            self::movement(2,4,0,20,'000000000002',$time),self::movement(3,3,10,-3,'000000000003',$time)];
        $counters = ['client'=>230,'user'=>40,'produit'=>6,'seller_application'=>12,'seller_store_profile'=>12,
            'migrations'=>23,'product_stock_movement'=>4,'client_password_reset_tokens'=>null,'seller_product'=>null];
        $tables = [];
        foreach ($rows as $table=>$entries) {
            $names = $entries === [] ? ['id'] : array_keys($entries[0]); $counter = $counters[$table] ?? 1;
            if (in_array($table, ['client_password_reset_tokens','seller_product'], true)) { $counter = null; }
            $tables[$table] = ['ddl'=>'CREATE TABLE `'.$table.'` (...) ENGINE=InnoDB'.($counter===null?'':' AUTO_INCREMENT='.$counter),
                'columns'=>array_map(static fn(string $name):array=>['COLUMN_NAME'=>$name,'COLUMN_TYPE'=>'synthetic'], $names),
                'indexes'=>[['INDEX_NAME'=>'PRIMARY']],'count'=>count($entries),'next_id'=>$counter,
                'rows'=>array_map(self::typedRow(...), $entries)];
        }
        return ['format'=>'samass-stage19-inventory-baseline-v1','database'=>'samass_stage16_auth_test','tables'=>$tables];
    }

    private static function current(array $base, int $moves, string $state, bool $reverse=false, bool $otherWinner=false): array
    {
        $current = $base; $stock = 7;
        foreach ($moves>=5 ? ($reverse?[6,4]:[4,6]) : [] as $offset=>$delta) {
            $id = $offset + 4; $row = self::movement($id,3,$stock,$delta,$delta===4?'000000000004':'000000000005','2026-11-16 19:00:0'.$id);
            $current['tables']['product_stock_movement']['rows'][] = self::typedRow($row); $stock += $delta;
        }
        if ($moves>=6) { $current['tables']['product_stock_movement']['rows'][] = self::typedRow(self::movement(6,3,17,2,'000000000006','2026-11-16 19:00:06')); $stock=19; }
        if ($moves>=7) { $current['tables']['product_stock_movement']['rows'][] = self::typedRow(self::movement(7,3,19,-15,$otherWinner?'000000000072':'000000000071','2026-11-16 19:00:07')); $stock=4; }
        if ($moves===8) { $current['tables']['product_stock_movement']['rows'][] = self::typedRow(self::movement(8,4,20,3,'000000000008','2026-11-16 19:00:08')); }
        self::set($current,'seller_product',0,'stock_quantity',$stock);
        if ($moves>=5) { self::set($current,'seller_product',0,'updated_at','2026-11-16 19:00:0'.min($moves,7)); }
        if ($moves===8) { self::set($current,'seller_product',1,'stock_quantity',23); self::set($current,'seller_product',1,'updated_at','2026-11-16 19:00:08'); }
        foreach ($state==='none'?[]:($state==='a'?[7]:[7,8]) as $id) {
            foreach (['status'=>'suspended','suspended_by'=>39,'suspended_at'=>'2026-11-16 19:00:0'.$id,
                'suspension_reason'=>'Stage19B synthetic suspension','updated_at'=>'2026-11-16 19:00:0'.$id] as $field=>$value) {
                self::set($current,'seller_application',$id-7,$field,$value);
            }
        }
        $current['tables']['product_stock_movement']['count'] = $moves;
        $current['tables']['product_stock_movement']['next_id'] = $moves+1;
        $current['tables']['product_stock_movement']['ddl'] = str_replace('AUTO_INCREMENT=4','AUTO_INCREMENT='.($moves+1),$base['tables']['product_stock_movement']['ddl']);
        return $current;
    }

    private static function movement(int $id, int $product, int $before, int $delta, string $suffix, string $time): array
    {
        return ['id'=>$id,'produit_id'=>$product,'actor_client_id'=>$product+222,'quantity_before'=>$before,
            'delta'=>$delta,'quantity_after'=>$before+$delta,'reason'=>'Stage19B synthetic '.$suffix,
            'idempotency_key'=>'51f8f0b7-0000-4000-8000-'.$suffix,'created_at'=>$time];
    }

    private static function typedRow(array $row): array
    {
        return array_map(static fn(mixed $value):array=>$value===null?['type'=>'null']:
            (is_int($value)?['type'=>'integer','value'=>(string)$value]:['type'=>'bytes','value'=>base64_encode($value)]),array_values($row));
    }

    private static function set(array &$archive, string $table, int $row, string $column, mixed $value): void
    {
        $offset = array_search($column,array_column($archive['tables'][$table]['columns'],'COLUMN_NAME'),true);
        self::assertNotFalse($offset);
        $archive['tables'][$table]['rows'][$row][$offset] = self::typedRow([$value])[0];
    }

    private static function windows(string $state): array
    {
        $result = [];
        foreach ($state==='none'?[]:($state==='a'?['suspend-a']:['suspend-a','suspend-b']) as $label) {
            $second = $label==='suspend-a'?'07':'08';
            $result[$label] = ['started_at'=>'2026-11-16T19:00:'.$second.'.100000Z','completed_at'=>'2026-11-16T19:00:09.900000Z'];
        }
        return $result;
    }
}
