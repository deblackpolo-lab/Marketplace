<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Support\Stage16DevelopmentProfile as Profile;
use App\Support\Stage19BackupPlan as BackupPlan;
use App\Support\Stage19DatabaseManifest as Manifest;
use DateTimeImmutable;
use DateTimeZone;
use PDO;
use RuntimeException;
use SensitiveParameter;
use Throwable;

/**
 * Declaration-only C1 adapter for a supplied, qualified S18ReadPdo observer.
 * No connector, credential/config reader, import action, file writer or migration.
 * Adapted from the accepted Stage19B typed capture without loading its consumed entry.
 * The returned archive contains PRIVATE encoded rows: never emit or publish it.
 * Point-in-time receipts do not establish a quiet source or confer execution authority.
 */
final class Stage19DevelopmentIntegration
{
    public const AUTHORIZATION = 'owner-attachment-f6ac09ce-aafd-4705-8f6d-902d355eaa55';
    public const OBSERVER_SHA256 = '0a44f8735cbc275f1efcdf43159dcd20e54a1c994d0daeb92d04c389078057b5';
    private const FLAGS = JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;
    private static array $cleanupErrors = [];

    /** Secondary cleanup evidence only; the primary Throwable is always preserved unchanged. */
    public static function cleanupErrors(): array {return self::$cleanupErrors;}

    public static function rethrowAfterCaptureFailure(PDO $pdo,Throwable $primary): never
    {
        try{$pending=$pdo->inTransaction();}
        catch(Throwable $secondary){
            self::$cleanupErrors[]=['phase'=>'readonly_capture_transaction_probe','type'=>get_class($secondary)];
            throw $primary;
        }
        if($pending){
            try{
                if(!$pdo->rollBack()){
                    self::$cleanupErrors[]=['phase'=>'readonly_capture_rollback','type'=>'false_result'];
                }
            }catch(Throwable $secondary){
                self::$cleanupErrors[]=['phase'=>'readonly_capture_rollback','type'=>get_class($secondary)];
            }
        }
        throw $primary;
    }

    /** The actual application gate decides; this wrapper cannot promote scoped visibility. */
    public static function assertProof(array $receipt,string $purpose,array $binding,int $now): void
    {
        Profile::assertProductProof($receipt,$purpose,$binding,$now);
    }

    public static function verifyArchive(#[SensitiveParameter] array $archive,array $independentReceipt,string $purpose): array
    {
        return BackupPlan::verifyArchive($archive,$independentReceipt,Manifest::DEVELOPMENT_DATABASE,self::stage($purpose));
    }

    public static function stage(string $purpose): string
    {
        return match($purpose){'pre19_setup'=>Manifest::PRE,'post21_read'=>Manifest::POST,
            default=>throw new RuntimeException('development_capture_purpose')};
    }

    private static function specification(string $stage): array
    {
        return ['columns'=>Manifest::columns($stage),'keys'=>Manifest::primaryKeys($stage),
            'totals'=>Manifest::totals($stage),'migrations'=>Manifest::migrations($stage)];
    }

    /** Development archives retain index COLLATION; only the historical test target omits it. */
    private static function metadataDigest(array $columns,array $indexes): string
    {
        return hash('sha256',json_encode([$columns,$indexes],JSON_THROW_ON_ERROR));
    }

    private static function binding(array $binding): void
    {
        self::need(array_keys($binding)===['authorization','run_id','source_pins','source_bundle_sha256']
            &&$binding['authorization']===self::AUTHORIZATION
            &&is_string($binding['run_id'])&&preg_match('/\A[a-f0-9]{32}\z/D',$binding['run_id'])===1
            &&is_array($binding['source_pins'])&&$binding['source_pins']!==[]
            &&is_string($binding['source_bundle_sha256'])
            &&hash('sha256',json_encode($binding['source_pins'],self::FLAGS))===$binding['source_bundle_sha256'],
            'development_capture_binding');
        foreach($binding['source_pins'] as $path=>$digest){
            self::need(is_string($path)&&preg_match('~\A[A-Za-z]:/~D',$path)===1&&!str_contains($path,'..')
                &&is_string($digest)&&preg_match('/\A[a-f0-9]{64}\z/D',$digest)===1
                &&is_file($path)&&!is_link($path)&&hash_file('sha256',$path)===$digest,'development_capture_source_pin');
        }
    }

    private static function identity(PDO $pdo): array
    {
        self::need($pdo instanceof \S18ReadPdo&&!$pdo->inTransaction(),'development_fenced_observer');
        $row=self::rows($pdo,'SELECT DATABASE() AS db,CURRENT_USER() AS account,CURRENT_ROLE() AS active_role,@@hostname AS host,@@port AS port,VERSION() AS version,@@SESSION.tx_read_only AS readonly,@@SESSION.autocommit AS `autocommit`,@@SESSION.tx_isolation AS isolation,@@SESSION.sql_mode AS mode,@@GLOBAL.sql_mode AS global_mode,@@GLOBAL.explicit_defaults_for_timestamp AS explicit_timestamp,CONNECTION_ID() AS connection_id')[0]??[];
        self::need(($row['host']??null)==='King'&&(int)($row['port']??0)===3306
            &&($row['version']??null)==='10.4.32-MariaDB'&&array_key_exists('active_role',$row)&&$row['active_role']===null
            &&(int)($row['readonly']??0)===1&&(int)($row['autocommit']??-1)===1&&(int)($row['explicit_timestamp']??-1)===0
            &&($row['isolation']??null)==='REPEATABLE-READ'&&($row['db']??null)==='samassmarketdb'
            &&hash('sha256',(string)($row['account']??''))===self::OBSERVER_SHA256
            &&$pdo->getAttribute(PDO::ATTR_CONNECTION_STATUS)==='127.0.0.1 via TCP/IP','development_observer_identity');
        $modes=static function(string $value):array{$parts=explode(',',$value);sort($parts);return $parts;};
        self::need($modes((string)$row['mode'])===$modes(implode(',',Profile::MODES))
            &&$modes((string)$row['global_mode'])===$modes('NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION'),
            'development_observer_strict');
        $full=false;
        foreach($pdo->query('SHOW GRANTS')->fetchAll(PDO::FETCH_COLUMN) as $grant){
            if(is_string($grant)&&str_starts_with($grant,'GRANT ALL PRIVILEGES ON *.* TO ')){$full=true;}
        }
        unset($grant);self::need($full,'development_observer_qualification');
        return ['connection_id'=>(int)$row['connection_id'],'authoritative'=>true,'read_only'=>true,'strict_mode_verified'=>true,
            'explicit_defaults_for_timestamp'=>false,'autocommit_at_identity_check'=>1,'in_transaction_at_identity_check'=>false,
            'selected_database'=>$row['db'],'account_sha256'=>self::OBSERVER_SHA256,
            'server'=>['host'=>$row['host'],'port'=>(int)$row['port'],'version'=>$row['version'],
                'transport'=>$pdo->getAttribute(PDO::ATTR_CONNECTION_STATUS)],
            'active_role'=>null,'isolation'=>$row['isolation'],'visibility_qualification'=>['method'=>'CURRENT_USER+SHOW_GRANTS',
                'account_sha256'=>self::OBSERVER_SHA256,'global_all_privileges_verified'=>true],'clock'=>self::clock($pdo)];
    }

    private static function stamp(): string
    {
        $time=DateTimeImmutable::createFromFormat('U.u',sprintf('%.6F',microtime(true)));
        self::need($time instanceof DateTimeImmutable,'development_clock_sample');
        return $time->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s.u\Z');
    }

    private static function clock(PDO $pdo): array
    {
        $start=hrtime(true);$before=self::stamp();$sql=self::scalar($pdo,'SELECT UTC_TIMESTAMP(6) AS utc_now');
        $after=self::stamp();$end=hrtime(true);self::need(is_string($sql),'development_clock_type');
        $parse=static function(string $value,bool $sql):int{
            $format=$sql?'Y-m-d H:i:s.u':'Y-m-d\TH:i:s.u\Z';
            $time=DateTimeImmutable::createFromFormat('!'.$format,$value,new DateTimeZone('UTC'));
            self::need($time instanceof DateTimeImmutable&&$time->format($format)===$value,'development_clock_format');
            return (int)$time->format('U')*1_000_000+(int)$time->format('u');
        };
        $first=$parse($before,false);$database=$parse($sql,true);$last=$parse($after,false);$elapsed=intdiv($end-$start,1000);
        self::need($first<=$last&&$end>=$start&&$last-$first<=1_000_000&&$elapsed<=1_000_000
            &&$database>=$first-1&&$database<=$last+1,'development_clock_alignment');
        return ['php_before_utc'=>$before,'database_utc'=>$sql,'php_after_utc'=>$after,'elapsed_us'=>$elapsed,
            'wall_span_us'=>$last-$first,'max_span_us'=>1_000_000,'precision_us'=>1,'aligned'=>true];
    }

    private static function need(bool $value,string $code): void {if(!$value){throw new RuntimeException($code);}}
    private static function rows(PDO $pdo,string $sql,array $parameters=[]): array
    {
        $statement=$pdo->prepare($sql);$statement->execute($parameters);return $statement->fetchAll(PDO::FETCH_ASSOC);
    }
    private static function scalar(PDO $pdo,string $sql,array $parameters=[]): mixed
    {
        $statement=$pdo->prepare($sql);$statement->execute($parameters);return $statement->fetchColumn();
    }
    private static function typed(#[SensitiveParameter] array $rows): array
    {
        return array_map(static fn(array $row):array=>array_map(static fn(mixed $value):array=>$value===null?['type'=>'null']:
            (is_int($value)?['type'=>'integer','value'=>(string)$value]:(is_string($value)?['type'=>'bytes','value'=>base64_encode($value)]:
                throw new RuntimeException('development_record_type'))),array_values($row)),$rows);
    }

    // Adapted capture declarations follow; no native execution occurs on file inclusion.
private static function foreignKeys(string $stage): array
{
    self::specification($stage);
    $specs = [
        ['seller_application','seller_application_client_id_foreign','client_id','client','id'],
        ['seller_application','seller_application_reviewed_by_foreign','reviewed_by','user','id'],
        ['seller_application','seller_application_suspended_by_foreign','suspended_by','user','id'],
        ['seller_store_profile','seller_store_profile_seller_application_id_foreign','seller_application_id','seller_application','id'],
    ];
    if ($stage !== 'pre19') {
        $specs[]=['seller_product','seller_product_produit_id_foreign','produit_id','produit','id'];
        $specs[]=['seller_product','seller_product_seller_store_profile_id_foreign','seller_store_profile_id','seller_store_profile','id'];
    }
    if ($stage === 'post21') {
        $specs[]=['product_stock_movement','product_stock_movement_produit_id_foreign','produit_id','seller_product','produit_id'];
        $specs[]=['product_stock_movement','product_stock_movement_actor_client_id_foreign','actor_client_id','client','id'];
    }
    usort($specs,static fn(array $a,array $b):int=>strcmp($a[0],$b[0])?:strcmp($a[1],$b[1]));
    $rules=$columns=[];
    foreach ($specs as [$table,$constraint,$column,$parent,$reference]) {
        $rules[]=['TABLE_NAME'=>$table,'CONSTRAINT_NAME'=>$constraint,'REFERENCED_TABLE_NAME'=>$parent,'UPDATE_RULE'=>'RESTRICT','DELETE_RULE'=>'RESTRICT'];
        $columns[]=['TABLE_NAME'=>$table,'CONSTRAINT_NAME'=>$constraint,'COLUMN_NAME'=>$column,'REFERENCED_TABLE_SCHEMA'=>Manifest::DEVELOPMENT_DATABASE,'REFERENCED_TABLE_NAME'=>$parent,'REFERENCED_COLUMN_NAME'=>$reference];
    }
    return ['rules'=>$rules,'columns'=>$columns];
}

private static function objects(PDO $pdo,string $stage): array
{
    $database=Manifest::DEVELOPMENT_DATABASE; $objects=[];
    foreach (['TRIGGERS'=>'TRIGGER_SCHEMA','EVENTS'=>'EVENT_SCHEMA','ROUTINES'=>'ROUTINE_SCHEMA','CHECK_CONSTRAINTS'=>'CONSTRAINT_SCHEMA'] as $view=>$field) {
        $objects[strtolower($view)]=(int)self::scalar($pdo,'SELECT COUNT(*) FROM information_schema.'.$view.' WHERE BINARY '.$field.'=?',[$database]);
        self::need($objects[strtolower($view)]===0,'snapshot_unexpected_object');
    }
    $objects['partitions']=(int)self::scalar($pdo,'SELECT COUNT(*) FROM information_schema.PARTITIONS WHERE BINARY TABLE_SCHEMA=? AND PARTITION_NAME IS NOT NULL',[$database]);
    self::need($objects['partitions']===0,'snapshot_unexpected_partition');
    $actual=['rules'=>self::rows($pdo,'SELECT TABLE_NAME,CONSTRAINT_NAME,REFERENCED_TABLE_NAME,UPDATE_RULE,DELETE_RULE FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE BINARY CONSTRAINT_SCHEMA=? ORDER BY TABLE_NAME,CONSTRAINT_NAME',[$database]),
        'columns'=>self::rows($pdo,'SELECT TABLE_NAME,CONSTRAINT_NAME,COLUMN_NAME,REFERENCED_TABLE_SCHEMA,REFERENCED_TABLE_NAME,REFERENCED_COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE BINARY CONSTRAINT_SCHEMA=? AND REFERENCED_TABLE_NAME IS NOT NULL ORDER BY TABLE_NAME,CONSTRAINT_NAME,ORDINAL_POSITION',[$database])];
    self::need($actual===self::foreignKeys($stage),'snapshot_exact_foreign_keys');
    return ['visible_object_counts'=>$objects,'foreign_keys'=>$actual];
}

/** Representation adapter only; retained raw metadata is separately hashed, never rewritten. */
private static function metadataStrings(array $rows): array
{
    foreach ($rows as &$row) { foreach ($row as &$value) {
        self::need($value===null||is_string($value)||is_int($value),'snapshot_metadata_type');
        if ($value!==null) { $value=(string)$value; }
    } unset($value); } unset($row);
    return $rows;
}

private static function newDefinitions(array $tables,string $stage): array
{
    self::specification($stage);
    $indexes = [
        'seller_product'=>['PRIMARY'=>['0',['produit_id']],
            'seller_product_seller_store_profile_id_produit_id_index'=>['1',['seller_store_profile_id','produit_id']]],
        'product_stock_movement'=>['PRIMARY'=>['0',['id']],
            'product_stock_movement_produit_id_idempotency_key_unique'=>['0',['produit_id','idempotency_key']],
            'product_stock_movement_produit_id_id_index'=>['1',['produit_id','id']],
            'product_stock_movement_actor_client_id_index'=>['1',['actor_client_id']]],
    ];
    $timestamp=[];
    foreach ($indexes as $table=>$expected) {
        if (!isset($tables[$table])) { continue; }
        $actual=[];
        foreach ($tables[$table]['indexes'] as $index) {
            self::need($index['INDEX_TYPE']==='BTREE' && $index['SUB_PART']===null && $index['COLLATION']==='A','snapshot_new_index_properties');
            $actual[$index['INDEX_NAME']]??=[$index['NON_UNIQUE'],[]];
            self::need($actual[$index['INDEX_NAME']][0]===$index['NON_UNIQUE']
                && (int)$index['SEQ_IN_INDEX']===count($actual[$index['INDEX_NAME']][1])+1,'snapshot_new_index_sequence');
            $actual[$index['INDEX_NAME']][1][]=$index['COLUMN_NAME'];
        }
        ksort($actual); ksort($expected); self::need($actual===$expected,'snapshot_new_index_definitions');
        foreach ($tables[$table]['columns'] as $column) {
            $name=$column['COLUMN_NAME']; $type=$column['COLUMN_TYPE'];
            $text=str_starts_with($type,'varchar')||str_starts_with($type,'char(');
            $ascii=$name==='idempotency_key';
            self::need($column['CHARACTER_SET_NAME']===($text?($ascii?'ascii':'utf8mb4'):null)
                && $column['COLLATION_NAME']===($text?($ascii?'ascii_bin':'utf8mb4_unicode_ci'):null),'snapshot_new_column_charset');
            if ($table==='product_stock_movement' && $name==='created_at') {
                // The retained MariaDB10.4 server has explicit_defaults_for_timestamp=OFF.
                // First non-null TIMESTAMP receives these implicit properties; preserve/report them.
                self::need(in_array(strtolower((string)$column['COLUMN_DEFAULT']),['current_timestamp','current_timestamp()'],true)
                    && in_array(strtolower($column['EXTRA']),['on update current_timestamp','on update current_timestamp()'],true),'snapshot_timestamp_server_semantics');
                $timestamp=['column_type'=>$column['COLUMN_TYPE'],'nullable'=>false,
                    'default'=>$column['COLUMN_DEFAULT'],'extra'=>$column['EXTRA'],
                    'sql_append_only_proven'=>false,'model_guards_separate'=>true];
                continue;
            }
            self::need($column['EXTRA']===($table==='product_stock_movement'&&$name==='id'?'auto_increment':''),'snapshot_new_column_extra');
            self::need($name==='stock_quantity'?in_array($column['COLUMN_DEFAULT'],['0',"'0'"],true)
                :in_array($column['COLUMN_DEFAULT'],[null,'NULL'],true),'snapshot_new_column_default');
        }
    }
    return $timestamp;
}

/** Preserve unsignedBIGINT through PHP's boundary without float conversion. */
private static function counter(mixed $value,bool $hasCounter): int|string|null
{
    if (!$hasCounter) { self::need($value===null,'snapshot_no_counter'); return null; }
    self::need(is_int($value)||is_string($value),'snapshot_counter_type');
    $digits=(string)$value;
    self::need(preg_match('/\A[1-9][0-9]*\z/D',$digits)===1,'snapshot_counter_canonical');
    $compare=static fn(string $a,string $b):int=>strlen($a)<=>strlen($b)?:strcmp($a,$b);
    self::need($compare($digits,'18446744073709551615')<=0,'snapshot_counter_range');
    return $compare($digits,(string)PHP_INT_MAX)<=0?(int)$digits:$digits;
}

/** Private archive includes rows; never emit or publish the returned archive. */
public static function capture(#[SensitiveParameter] PDO $pdo,string $purpose,array $binding,bool $independent=false): array
{
    self::$cleanupErrors=[];
    self::binding($binding);
    $stage=self::stage($purpose); $authoritative=true;
    $database=Manifest::DEVELOPMENT_DATABASE; $spec=self::specification($stage);
    $identity=self::identity($pdo); $names=array_keys($spec['columns']);
    $started=self::stamp();
    $json=static fn(mixed $value):string=>json_encode($value,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
    $pdo->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT, READ ONLY');
    try {
        $inventorySql='SELECT TABLE_NAME,TABLE_TYPE,ENGINE,TABLE_COLLATION,AUTO_INCREMENT FROM information_schema.TABLES WHERE BINARY TABLE_SCHEMA=? ORDER BY TABLE_NAME';
        $inventory=self::rows($pdo,$inventorySql,[$database]);
        self::need(array_column($inventory,'TABLE_NAME')===$names,'snapshot_inventory');
        foreach ($inventory as $table) { self::need($table['TABLE_TYPE']==='BASE TABLE'&&$table['ENGINE']==='InnoDB'
            && $table['TABLE_COLLATION']==='utf8mb4_unicode_ci','snapshot_table_properties'); }
        $objects=self::objects($pdo,$stage);
        $rawColumns=self::rows($pdo,'SELECT TABLE_NAME,COLUMN_NAME,ORDINAL_POSITION,COLUMN_TYPE,IS_NULLABLE,COLUMN_DEFAULT,EXTRA,CHARACTER_SET_NAME,COLLATION_NAME,GENERATION_EXPRESSION FROM information_schema.COLUMNS WHERE BINARY TABLE_SCHEMA=? ORDER BY TABLE_NAME,ORDINAL_POSITION',[$database]);
        $rawIndexes=self::rows($pdo,'SELECT TABLE_NAME,INDEX_NAME,NON_UNIQUE,SEQ_IN_INDEX,COLUMN_NAME,INDEX_TYPE,SUB_PART,COLLATION FROM information_schema.STATISTICS WHERE BINARY TABLE_SCHEMA=? ORDER BY TABLE_NAME,INDEX_NAME,SEQ_IN_INDEX',[$database]);
        $columns=self::rows($pdo,'SELECT TABLE_NAME,COLUMN_NAME,CAST(ORDINAL_POSITION AS CHAR) AS ORDINAL_POSITION,COLUMN_TYPE,IS_NULLABLE,COLUMN_DEFAULT,EXTRA,CHARACTER_SET_NAME,COLLATION_NAME,GENERATION_EXPRESSION FROM information_schema.COLUMNS WHERE BINARY TABLE_SCHEMA=? ORDER BY TABLE_NAME,ORDINAL_POSITION',[$database]);
        $indexes=self::rows($pdo,'SELECT TABLE_NAME,INDEX_NAME,CAST(NON_UNIQUE AS CHAR) AS NON_UNIQUE,CAST(SEQ_IN_INDEX AS CHAR) AS SEQ_IN_INDEX,COLUMN_NAME,INDEX_TYPE,CAST(SUB_PART AS CHAR) AS SUB_PART,COLLATION FROM information_schema.STATISTICS WHERE BINARY TABLE_SCHEMA=? ORDER BY TABLE_NAME,INDEX_NAME,SEQ_IN_INDEX',[$database]);
        // Native information_schema ORDER BY may collate PRIMARY case-insensitively.
        // Normalize comparator input to binary name order and numeric ordinal order;
        // preserve the untouched raw query order below for the historical digest.
        $columnOrder=static fn(array $a,array $b):int=>strcmp($a['TABLE_NAME'],$b['TABLE_NAME'])?:((int)$a['ORDINAL_POSITION']<=>(int)$b['ORDINAL_POSITION']);
        $indexOrder=static fn(array $a,array $b):int=>strcmp($a['TABLE_NAME'],$b['TABLE_NAME'])?:strcmp($a['INDEX_NAME'],$b['INDEX_NAME'])?:((int)$a['SEQ_IN_INDEX']<=>(int)$b['SEQ_IN_INDEX']);
        usort($columns,$columnOrder); usort($indexes,$indexOrder);
        $rawComparableColumns=self::metadataStrings($rawColumns);
        $rawComparableIndexes=self::metadataStrings($rawIndexes);
        usort($rawComparableColumns,$columnOrder); usort($rawComparableIndexes,$indexOrder);
        self::need($columns===$rawComparableColumns&&$indexes===$rawComparableIndexes,'snapshot_metadata_representation');
        self::need(count($columns)===$spec['totals']['columns'],'snapshot_column_total');
        $groups=[]; foreach ($indexes as $index) { $groups[$index['TABLE_NAME']][$index['INDEX_NAME']]=true; }
        $primary=$secondary=0;
        foreach ($groups as $group) { foreach ($group as $name=>$_) { $name==='PRIMARY'?++$primary:++$secondary; } }
        self::need(count($groups)===$spec['totals']['tables']&&$primary===$spec['totals']['primary_indexes']
            &&$secondary===$spec['totals']['secondary_indexes'],'snapshot_index_totals');
        $counts=$digests=$counters=$archive=$recordHashes=$schemaHashes=$normalizedHashes=[];
        foreach ($independent?array_reverse($names):$names as $table) {
            $cols=array_values(array_filter($columns,static fn(array $r):bool=>$r['TABLE_NAME']===$table));
            $ixs=array_values(array_filter($indexes,static fn(array $r):bool=>$r['TABLE_NAME']===$table));
            $definitions=$spec['columns'][$table];
            self::need(array_column($cols,'COLUMN_NAME')===array_keys($definitions),'snapshot_column_names');
            foreach ($cols as $i=>$column) {
                $declared=$definitions[$column['COLUMN_NAME']];
                self::need($column['ORDINAL_POSITION']===(string)($i+1)&&$column['COLUMN_TYPE']===$declared['type']
                    &&$column['IS_NULLABLE']===($declared['nullable']?'YES':'NO')
                    &&in_array($column['GENERATION_EXPRESSION'],['',null],true),'snapshot_column_contract');
            }
            $ddl=$pdo->query('SHOW CREATE TABLE `'.$database.'`.`'.$table.'`')->fetch(PDO::FETCH_NUM)[1]??null;
            self::need(is_string($ddl)&&strlen($ddl)<=65536,'snapshot_ddl');
            $projection=$independent?implode(',',array_map(static fn(string $name):string=>'`'.$name.'`',array_reverse(array_keys($definitions)))):'*';
            $records=self::rows($pdo,'SELECT '.$projection.' FROM `'.$database.'`.`'.$table.'` ORDER BY `'.$spec['keys'][$table].'` '.($independent?'DESC':'ASC'));
            if ($independent) { $records=array_map(static function(array $row)use($definitions):array {
                $ordered=[];foreach(array_keys($definitions) as $name){$ordered[$name]=$row[$name];}return $ordered;
            },array_reverse($records)); }
            $count=(int)self::scalar($pdo,'SELECT COUNT(*) FROM `'.$database.'`.`'.$table.'`');
            self::need($count===count($records)&&$count<=1000,'snapshot_record_count');
            $counter=self::counter(self::scalar($pdo,'SELECT AUTO_INCREMENT FROM information_schema.TABLES WHERE BINARY TABLE_SCHEMA=? AND TABLE_NAME=?',[$database,$table]),!in_array($table,['client_password_reset_tokens','seller_product'],true));
            $counts[$table]=$count; $counters[$table]=$counter;
            $digests[$table]=['schema_sha256'=>hash('sha256',$ddl),'rows_sha256'=>hash('sha256',json_encode($records,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)),'count'=>$count];
            $recordHashes[$table]=hash('sha256',$json($records)); $schemaHashes[$table]=hash('sha256',$ddl);
            $normalized=preg_replace('/(\) ENGINE=InnoDB) AUTO_INCREMENT=[1-9][0-9]*(?=\s|$)/','$1',$ddl);
            self::need(is_string($normalized),'snapshot_counter_ddl_normalization');
            $normalizedHashes[$table]=hash('sha256',$normalized);
            $archive[$table]=['ddl'=>$ddl,'columns'=>$cols,'indexes'=>$ixs,'count'=>$count,'next_id'=>$counter,'rows'=>self::typed($records)];
            unset($records);
            self::need(($pdo->query('SHOW CREATE TABLE `'.$database.'`.`'.$table.'`')->fetch(PDO::FETCH_NUM)[1]??null)===$ddl,'snapshot_ddl_drift');
        }
        foreach ([&$counts,&$digests,&$counters,&$archive,&$recordHashes,&$schemaHashes,&$normalizedHashes] as &$map) { ksort($map); } unset($map);
        $ledger=self::rows($pdo,'SELECT id,migration,batch FROM `'.$database.'`.`migrations` ORDER BY id');
        self::need(count($ledger)===$spec['totals']['migrations'],'snapshot_ledger_total');
        foreach ($ledger as $i=>$row) {
            self::need($row===['id'=>$i+1,'migration'=>$spec['migrations'][$i],'batch'=>$i<15?1:($i<18?2:($i===18?3:($i===19?4:5)))],'snapshot_ledger_contract');
        }
        $timestamp=self::newDefinitions($archive,$stage);
        self::need(self::rows($pdo,$inventorySql,[$database])===$inventory,'snapshot_inventory_drift');
        $receipt=['tables'=>count($names),'columns'=>count($columns),'primary_indexes'=>$primary,'secondary_indexes'=>$secondary,
            'ledger'=>$ledger,'counts'=>$counts,'digests'=>$digests,'record_sha256'=>$recordHashes,'schema_sha256'=>$schemaHashes,
            'schema_without_counters_sha256'=>$normalizedHashes,'next_ids'=>$counters,
            'metadata_sha256'=>self::metadataDigest($columns,$indexes),
            'full_objects_verified'=>$authoritative,'foreign_keys'=>$spec['totals']['foreign_keys'],
            'foreign_key_definitions'=>$objects['foreign_keys'],'visible_object_counts'=>$objects['visible_object_counts'],
            'raw_historical_metadata_sha256'=>self::metadataDigest($rawColumns,$rawIndexes),
            'capture'=>$identity+['independent_reverse_capture'=>$independent,
                'authorization'=>$binding['authorization'],'run_id'=>$binding['run_id'],
                'source_pins'=>$binding['source_pins'],'source_bundle_sha256'=>$binding['source_bundle_sha256'],
                'target_database'=>$database,'stage'=>$stage,'purpose'=>$purpose,
                'snapshot_started_utc'=>$started,'snapshot_finished_utc'=>self::stamp()],
            'diagnostic_only'=>$stage==='mid20','movement_created_at'=>$timestamp];
        // This proof is produced only after actual observer qualification and object queries.
        // Its hashes bind the trusted capture payload; they are not caller-issued authority.
        $receipt['object_verification']=$authoritative ? [
            'source'=>'qualified_readonly_observer','connection_id'=>$identity['connection_id'],
            'authorization'=>$binding['authorization'],'run_id'=>$binding['run_id'],
                'source_pins'=>$binding['source_pins'],'source_bundle_sha256'=>$binding['source_bundle_sha256'],
            'target_database'=>$database,'stage'=>$stage,'purpose'=>$purpose,
            'inventory'=>$objects,'inventory_sha256'=>hash('sha256',$json($objects)),
            'schema_sha256'=>hash('sha256',$json($schemaHashes)),
            'metadata_sha256'=>$receipt['metadata_sha256'],'ledger_sha256'=>hash('sha256',$json($ledger)),
            'captured_inside_readonly_snapshot'=>true,
        ] : null;
        self::need(array_sum($counts)===($stage===Manifest::PRE?42:44),'snapshot_exact_record_total');
        if ($stage===Manifest::POST) { self::need($counts['seller_product']===0&&$counts['product_stock_movement']===0,'snapshot_empty_managed_tables'); }
        self::need($pdo->commit(),'snapshot_readonly_commit');
        self::assertProof($receipt,$purpose,$binding,time());
        return ['receipt'=>$receipt,'archive'=>['format'=>match($stage){'pre19'=>'samass-stage18-auth-baseline-v1','post21'=>'samass-stage19-inventory-baseline-v1',default=>'samass-stage19-diagnostic-mid20-v1'},'database'=>$database,'tables'=>$archive]];
    } catch (Throwable $error) {
        self::rethrowAfterCaptureFailure($pdo,$error);
    }
}

}
