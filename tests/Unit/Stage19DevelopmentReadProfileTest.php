<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\Stage16DevelopmentProfile as Profile;
use App\Support\Stage19DatabaseManifest as Manifest;
use LogicException;
use PDO;
use PDOStatement;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Support\Stage19DevelopmentIntegration as Integration;

require_once dirname(__DIR__).'/Support/Stage19DevelopmentIntegration.php';
require_once __DIR__.'/Stage19BackupPlanTest.php';

/** Synthetic proof inputs exercise the actual profile gate. No SQL, credentials or private archives. */
final class Stage19DevelopmentReadProfileTest extends TestCase
{
    private const FLAGS = JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;

    public static function purposes(): iterable
    {
        yield 'setup nineteen' => ['pre19_setup'];
        yield 'read twenty one' => ['post21_read'];
    }

    #[DataProvider('purposes')]
    public function testExactQualifiedSyntheticProofPassesActualApplicationGate(string $purpose): void
    {
        [$receipt,$binding,$now]=self::fixture($purpose);
        Profile::assertProductProof($receipt,$purpose,$binding,$now);
        Integration::assertProof($receipt,$purpose,$binding,$now);
        self::assertSame($purpose==='pre19_setup'?42:44,array_sum($receipt['counts']));
        self::assertSame($purpose==='pre19_setup'?20:22,count($receipt['ledger']));
        self::assertFalse(function_exists('stream_socket_client'));
        self::assertFalse(function_exists('curl_exec'));
    }

    public static function proofDrift(): iterable
    {
        foreach([
            ['full_objects_verified',false],['tables',20],['columns',148],['foreign_keys',7],
            ['primary_indexes',20],['secondary_indexes',38],
            ['capture.authoritative',false],['capture.read_only',false],['capture.strict_mode_verified',false],
            ['capture.selected_database','samassmarket_dev_v2'],['capture.account_sha256',str_repeat('0',64)],
            ['capture.server.host','Other'],['capture.server.port',3307],['capture.server.version','10.5.0-MariaDB'],
            ['capture.server.transport','localhost via TCP/IP'],['capture.active_role','reader'],
            ['diagnostic_only',true],['capture.explicit_defaults_for_timestamp',true],
            ['capture.autocommit_at_identity_check',0],['capture.in_transaction_at_identity_check',true],
            ['capture.visibility_qualification.global_all_privileges_verified',false],
            ['capture.target_database','samass_stage16_auth_test'],['capture.purpose','pre19_setup'],
            ['capture.run_id',str_repeat('f',32)],['capture.authorization','historical-owner'],
            ['capture.source_bundle_sha256',str_repeat('f',64)],
            ['object_verification.source','scoped_readonly_reader'],['object_verification.connection_id',999],
            ['object_verification.captured_inside_readonly_snapshot',false],
            ['object_verification.target_database','samassmarketdb'],
            ['object_verification.source_bundle_sha256',str_repeat('a',64)],
            ['counts.seller_product',1],['counts.product_stock_movement',1],
            ['counts.client',5],['next_ids.client',8],
            ['visible_object_counts.triggers',1],['visible_object_counts.events',1],
            ['visible_object_counts.routines',1],['visible_object_counts.check_constraints',1],['visible_object_counts.partitions',1],
        ] as [$field,$value]){yield $field=>[$field,$value];}
    }

    #[DataProvider('proofDrift')]
    public function testProofDriftIsRejectedByActualGateBeforeApplicationOrConnector(string $field,mixed $value): void
    {
        [$receipt,$binding,$now]=self::fixture('post21_read');
        $reference=&$receipt;
        foreach(explode('.',$field) as $part){$reference=&$reference[$part];}
        $reference=$value;unset($reference);
        $this->expectException(LogicException::class);
        Profile::assertProductProof($receipt,'post21_read',$binding,$now);
    }

    public function testProofCannotBeStaleFutureOrReplayedAcrossPurpose(): void
    {
        [$receipt,$binding,$now]=self::fixture('post21_read');
        foreach([[$receipt,'post21_read',$binding,$now+61],[$receipt,'post21_read',$binding,$now-3],
            [$receipt,'pre19_setup',$binding,$now],[$receipt,'runtime',$binding,$now]] as $arguments){
            try{Profile::assertProductProof(...$arguments);self::fail('Stale, future or wrong-purpose proof accepted.');}
            catch(LogicException){self::assertTrue(true);}
        }
    }

    public function testMissingCaptureQualificationAndContradictoryObjectEvidenceAreRejected(): void
    {
        [$receipt,$binding,$now]=self::fixture('post21_read');
        foreach(['explicit_defaults_for_timestamp','autocommit_at_identity_check','in_transaction_at_identity_check',
            'authoritative','read_only','strict_mode_verified','visibility_qualification','clock'] as $field){
            $different=$receipt;unset($different['capture'][$field]);
            try{Profile::assertProductProof($different,'post21_read',$binding,$now);self::fail('Incomplete capture accepted.');}
            catch(LogicException){self::assertTrue(true);}
        }
        $receipt['object_verification']['inventory']['foreign_keys']['columns'][0]['REFERENCED_TABLE_SCHEMA']='samassmarketdb';
        $receipt['object_verification']['inventory_sha256']=hash('sha256',self::json($receipt['object_verification']['inventory']));
        $this->expectException(LogicException::class);Profile::assertProductProof($receipt,'post21_read',$binding,$now);
    }

    public function testSemanticLedgerAndForeignKeyDriftIsDeniedEvenWhenReceiptHashesAreRecomputed(): void
    {
        [$receipt,$binding,$now]=self::fixture('post21_read');
        foreach(['ledger','foreign_key_definitions'] as $change){
            $different=$receipt;
            if($change==='ledger'){$different['ledger'][21]['batch']=6;}
            else{$different['foreign_key_definitions']['rules'][0]['DELETE_RULE']='CASCADE';}
            self::bindObjects($different);
            try{Profile::assertProductProof($different,'post21_read',$binding,$now);self::fail('Changed semantic contract accepted.');}
            catch(LogicException){self::assertTrue(true);}
        }
    }

    #[DataProvider('purposes')]
    public function testConstructorUsesActualPurposeProofAndOnlyApprovedMigrationOrReadSettings(string $purpose): void
    {
        [$receipt,$binding]=self::fixture($purpose);
        $profile=new Profile(self::settings($purpose,$receipt,$binding));
        $config=$profile->config();
        self::assertSame(0,$profile->connectionsVerified);
        self::assertFalse($config['seller_products.stock_adjustments_enabled']);
        self::assertSame([],$config['seller_products.stock_adjuster_client_ids']);
        self::assertNull($config['seller_products.stock_unit']);
        self::assertSame([],$config['seller.reviewer_ids']);
        if($purpose==='pre19_setup'){
            self::assertSame(['--database'=>'mysql','--path'=>[
                'database/migrations/2026_11_09_000021_create_seller_product_table.php',
                'database/migrations/2026_11_09_000022_create_product_stock_movement_table.php',
            ],'--no-interaction'=>true],$profile->migrationArguments());
            self::assertFalse($config['seller_products.enabled']);
        }else{
            self::assertTrue($config['seller_products.enabled']);
            self::assertFalse($config['auth.notifications_enabled']);
            $this->expectException(LogicException::class);$profile->migrationArguments();
        }
    }

    public function testMissingProofAndPurposePairCannotBeConfigured(): void
    {
        [$receipt,$binding]=self::fixture('post21_read');
        foreach(['product_phase','product_proof','product_binding'] as $field){
            $settings=self::settings('post21_read',$receipt,$binding);unset($settings[$field]);
            try{(new Profile($settings))->application();self::fail('Incomplete product configuration accepted.');}
            catch(LogicException){self::assertTrue(true);}
        }
    }

    public function testEveryActualReadConnectionIsMadeReadOnlyBeforeIdentityOrGrantQueries(): void
    {
        [$receipt,$binding]=self::fixture('post21_read');
        $profile=new Profile(self::settings('post21_read',$receipt,$binding));
        foreach([self::double(Stage19ReadProfilePdo::class,[self::grants()]),self::double(Stage19ReadProfilePdo::class,[self::grants()])] as $pdo){
            $profile->verifyConnection($pdo);
            self::assertSame('SET SESSION TRANSACTION READ ONLY',$pdo->queries[0]);
            self::assertSame('SELECT @@SESSION.tx_read_only',$pdo->queries[1]);
            self::assertStringStartsWith('SELECT DATABASE() AS db,',$pdo->queries[2]);
            self::assertSame('SHOW GRANTS',$pdo->queries[3]);
            self::assertCount(4,$pdo->queries);
        }
        self::assertSame(2,$profile->connectionsVerified);
    }

    public function testReadOnlySessionFailureStopsBeforeIdentityGrantsOrApplicationReads(): void
    {
        [$receipt,$binding]=self::fixture('post21_read');
        $profile=new Profile(self::settings('post21_read',$receipt,$binding));
        $pdo=self::double(Stage19ReadProfilePdo::class,[self::grants(),0]);
        try{$profile->verifyConnection($pdo);self::fail('Writable session accepted.');}
        catch(LogicException){
            self::assertSame(['SET SESSION TRANSACTION READ ONLY','SELECT @@SESSION.tx_read_only'],$pdo->queries);
            self::assertSame(0,$profile->connectionsVerified);
        }
    }

    #[DataProvider('purposes')]
    public function testDevelopmentCaptureMetadataRetainsIndexCollationAndVerifiesAgainstTypedArchive(string $purpose): void
    {
        // Reuse the existing inert archive fixture, not any private record/archive or database.
        $builder=new Stage19BackupPlanTest('testCompleteSyntheticArchiveMatchesIndependentReceiptWithoutClaimingNativeProvenance');
        $archiveMethod=new \ReflectionMethod(Stage19BackupPlanTest::class,'archive');
        [$archive,$independent]=$archiveMethod->invoke($builder,Manifest::DEVELOPMENT_DATABASE,Integration::stage($purpose));
        $columns=$indexes=[];
        foreach($archive['tables'] as $table){
            $columns=[...$columns,...$table['columns']];$indexes=[...$indexes,...$table['indexes']];
        }
        $digestMethod=new \ReflectionMethod(Integration::class,'metadataDigest');
        $actual=$digestMethod->invoke(null,$columns,$indexes);
        self::assertSame($independent['metadata_sha256'],$actual);
        $independent['metadata_sha256']=$actual;
        $verified=Integration::verifyArchive($archive,$independent,$purpose);
        self::assertSame('ARCHIVE_RECEIPT_MATCH',$verified['status']);
        self::assertFalse($verified['native_provenance_asserted']);
        $stripped=$indexes;
        foreach($stripped as &$index){unset($index['COLLATION']);}unset($index);
        $incorrect=$digestMethod->invoke(null,$columns,$stripped);
        self::assertNotSame($actual,$incorrect);
        $independent['metadata_sha256']=$incorrect;
        $this->expectException(\RuntimeException::class);
        Integration::verifyArchive($archive,$independent,$purpose);
    }

    public function testExplicitNonWebSetupRequiresWritableSessionAndExactScopedSetupGrants(): void
    {
        [$receipt,$binding]=self::fixture('pre19_setup');
        $profile=new Profile(self::settings('pre19_setup',$receipt,$binding));
        $grants=['GRANT USAGE ON *.* TO `samass_dev_v2_setup`@`127.0.0.1`',
            'GRANT SELECT, INSERT, CREATE, ALTER ON `samassmarket\\_dev\\_v2`.* TO `samass_dev_v2_setup`@`127.0.0.1`'];
        $pdo=self::double(Stage19ReadProfilePdo::class,[$grants,0,Profile::SETUP_USER]);
        $profile->verifyConnection($pdo);
        self::assertSame('SELECT @@SESSION.tx_read_only',$pdo->queries[0]);
        self::assertStringStartsWith('SELECT DATABASE() AS db,',$pdo->queries[1]);
        self::assertSame('SHOW GRANTS',$pdo->queries[2]);self::assertCount(3,$pdo->queries);
        self::assertSame(1,$profile->connectionsVerified);
        $readOnly=self::double(Stage19ReadProfilePdo::class,[$grants,1,Profile::SETUP_USER]);
        try{$profile->verifyConnection($readOnly);self::fail('Read-only migration session accepted.');}
        catch(LogicException){self::assertSame(['SELECT @@SESSION.tx_read_only'],$readOnly->queries);}
        self::assertSame(1,$profile->connectionsVerified);
    }

    public static function unsafeReadGrants(): iterable
    {
        yield 'missing single approved delta'=>['missing'];
        yield 'history read'=>['GRANT SELECT ON `samassmarket_dev_v2`.`product_stock_movement` TO `samass_dev_v2_app`@`127.0.0.1`'];
        yield 'sidecar update'=>['GRANT UPDATE ON `samassmarket_dev_v2`.`seller_product` TO `samass_dev_v2_app`@`127.0.0.1`'];
        yield 'protected read'=>['GRANT SELECT ON `samassmarketdb`.`client` TO `samass_dev_v2_app`@`127.0.0.1`'];
        yield 'schema privilege'=>['GRANT SELECT ON `samassmarket_dev_v2`.* TO `samass_dev_v2_app`@`127.0.0.1`'];
        yield 'grant option'=>['GRANT SELECT ON `samassmarket_dev_v2`.`seller_product` TO `samass_dev_v2_app`@`127.0.0.1` WITH GRANT OPTION'];
    }

    #[DataProvider('unsafeReadGrants')]
    public function testOnlySingleApprovedReadPrivilegeDeltaIsAccepted(string $extra): void
    {
        [$receipt,$binding]=self::fixture('post21_read');
        $profile=new Profile(self::settings('post21_read',$receipt,$binding));
        $grants=self::grants();
        if($extra==='missing'){array_pop($grants);}else{$grants[]=$extra;}
        try{$profile->verifyConnection(self::double(Stage19ReadProfilePdo::class,[$grants]));self::fail('Unexpected privilege accepted.');}
        catch(LogicException $error){self::assertSame(0,$profile->connectionsVerified);self::assertStringNotContainsString('GRANT ',$error->getMessage());}
    }

    public static function cleanupFailures(): iterable
    {
        yield 'transaction probe'=>[true,false,'readonly_capture_transaction_probe'];
        yield 'rollback throws'=>[false,true,'readonly_capture_rollback'];
    }

    #[DataProvider('cleanupFailures')]
    public function testSecondaryCleanupFailureNeverMasksTheIdenticalPrimaryThrowable(bool $probe,bool $rollback,string $phase): void
    {
        $pdo=self::double(Stage19CaptureCleanupPdo::class,[$probe,$rollback]);
        $primary=new \RuntimeException('synthetic-primary');$before=count(Integration::cleanupErrors());
        try{Integration::rethrowAfterCaptureFailure($pdo,$primary);self::fail('Primary was not rethrown.');}
        catch(\Throwable $caught){self::assertSame($primary,$caught);}
        self::assertSame([['phase'=>$phase,'type'=>\RuntimeException::class]],array_slice(Integration::cleanupErrors(),$before));
        self::assertSame($probe?0:1,$pdo->rollbackCalls);
    }

    private static function double(string $class,array $arguments): PDO
    {
        $disabled=array_map('strtolower',explode(',',(string)ini_get('disable_classes')));
        self::assertContains('pdo',$disabled);$warnings=0;
        // PHP warns even for a userland subclass whose constructor never calls disabled PDO.
        // Account for only that expected warning; every other warning remains a test failure.
        set_error_handler(static function(int $severity,string $message,string $file,int $line)use($class,&$warnings):bool{
            if($severity===E_WARNING&&$message===$class.'() has been disabled for security reasons'){
                ++$warnings;return true;
            }
            throw new \ErrorException($message,0,$severity,$file,$line);
        });
        try{$instance=new $class(...$arguments);}finally{restore_error_handler();}
        self::assertSame(1,$warnings);self::assertInstanceOf(PDO::class,$instance);
        return $instance;
    }

    private static function grants(): array
    {
        $to=' TO `samass_dev_v2_app`@`127.0.0.1`';$grants=['GRANT USAGE ON *.*'.$to];
        foreach(['information','categorie','produit','similaire','seller'] as $table){$grants[]='GRANT SELECT ON `samassmarket_dev_v2`.`'.$table.'`'.$to;}
        return [...$grants,'GRANT INSERT, SELECT ON `samassmarket_dev_v2`.`client`'.$to,
            'GRANT UPDATE (`password`, `email_verified_at`, `auth_status`) ON `samassmarket_dev_v2`.`client`'.$to,
            'GRANT SELECT, UPDATE (`password`) ON `samassmarket_dev_v2`.`user`'.$to,
            'GRANT DELETE, SELECT, INSERT ON `samassmarket_dev_v2`.`client_password_reset_tokens`'.$to,
            'GRANT SELECT, INSERT (`client_id`, `created_at`, `rejection_reason`, `reviewed_at`, `reviewed_by`, `status`, `suspended_at`, `suspended_by`, `suspension_reason`, `updated_at`), UPDATE (`rejection_reason`, `reviewed_at`, `reviewed_by`, `status`, `suspended_at`, `suspended_by`, `suspension_reason`, `updated_at`) ON `samassmarket_dev_v2`.`seller_application`'.$to,
            'GRANT SELECT, INSERT (`created_at`, `description`, `seller_application_id`, `store_name`, `updated_at`), UPDATE (`description`, `store_name`, `updated_at`) ON `samassmarket_dev_v2`.`seller_store_profile`'.$to,
            'GRANT SELECT ON `samassmarket_dev_v2`.`seller_product`'.$to];
    }

    private static function settings(string $purpose,array $receipt,array $binding): array
    {
        // Existing OS temp root is inspected only; constructor/config tests create no runtime files.
        return ['runtime_directory'=>str_replace('\\','/',(string)realpath(sys_get_temp_dir())),
            'password'=>str_repeat('synthetic-only-',4),'application_key'=>'base64:'.base64_encode(str_repeat('s',32)),
            'purpose'=>$purpose==='pre19_setup'?'setup':'runtime','database_access'=>false,
            'seller_integration'=>true,'seller_activation_enabled'=>$purpose==='post21_read','seller_reviewer_ids'=>[],
            'product_phase'=>$purpose,'product_proof'=>$receipt,'product_binding'=>$binding];
    }

    /** Reusable synthetic input only: these fabricated hashes do not attest any live database. */
    public static function fixture(string $purpose): array
    {
        $stage=Integration::stage($purpose);$names=Manifest::tables($stage);$now=time();
        $pins=[];
        $files=[__FILE__,dirname(__DIR__).'/Support/Stage19DevelopmentIntegration.php',
            dirname(__DIR__,2).'/app/Support/Stage16DevelopmentProfile.php',
            dirname(__DIR__,2).'/app/Support/Stage19DatabaseManifest.php',
            dirname(__DIR__,2).'/app/Support/Stage19BackupPlan.php'];
        foreach(array_keys(Manifest::migrationHashes($stage)) as $file){$files[]=dirname(__DIR__,2).'/database/migrations/'.$file;}
        foreach($files as $path){
            $pins[str_replace('\\','/',(string)realpath($path))]=hash_file('sha256',$path);
        }
        ksort($pins,SORT_STRING);
        $binding=['authorization'=>Integration::AUTHORIZATION,'run_id'=>str_repeat('a',32),
            'source_pins'=>$pins,'source_bundle_sha256'=>hash('sha256',self::json($pins))];
        $counts=array_fill_keys($names,0);
        foreach(['categorie'=>3,'client'=>6,'information'=>1,'migrations'=>$stage===Manifest::PRE?20:22,
            'produit'=>3,'seller_application'=>4,'seller_store_profile'=>4,'user'=>1] as $table=>$count){$counts[$table]=$count;}
        $nextIds=array_fill_keys($names,1);
        foreach(['categorie'=>4,'client'=>7,'client_password_reset_tokens'=>null,'information'=>2,
            'migrations'=>$stage===Manifest::PRE?21:23,'produit'=>4,'seller_application'=>5,'seller_store_profile'=>5,'user'=>2] as $table=>$counter){$nextIds[$table]=$counter;}
        if($stage===Manifest::POST){$nextIds['seller_product']=null;}
        $ledger=[];
        foreach(Manifest::migrations($stage) as $i=>$migration){$ledger[]=['id'=>$i+1,'migration'=>$migration,
            'batch'=>$i<15?1:($i<18?2:($i===18?3:($i===19?4:5)))];}
        $schema=$records=$normalized=$digests=[];
        foreach($names as $table){$schema[$table]=hash('sha256','synthetic schema '.$table);
            $records[$table]=hash('sha256','synthetic records '.$table);$normalized[$table]=hash('sha256','synthetic normalized '.$table);
            $digests[$table]=['schema_sha256'=>$schema[$table],'rows_sha256'=>$records[$table],'count'=>$counts[$table]];}
        $totals=Manifest::totals($stage);$foreignKeys=self::foreignKeys($stage);
        $stamp=static fn(int $seconds):string=>gmdate('Y-m-d\TH:i:s',$seconds).'.000000Z';
        $receipt=['tables'=>$totals['tables'],'columns'=>$totals['columns'],'primary_indexes'=>$totals['primary_indexes'],
            'secondary_indexes'=>$totals['secondary_indexes'],'ledger'=>$ledger,'counts'=>$counts,'digests'=>$digests,
            'record_sha256'=>$records,'schema_sha256'=>$schema,'schema_without_counters_sha256'=>$normalized,'next_ids'=>$nextIds,
            'metadata_sha256'=>hash('sha256','synthetic metadata'),'full_objects_verified'=>true,'foreign_keys'=>$totals['foreign_keys'],
            'foreign_key_definitions'=>$foreignKeys,'visible_object_counts'=>['triggers'=>0,'events'=>0,'routines'=>0,'check_constraints'=>0,'partitions'=>0],
            'raw_historical_metadata_sha256'=>hash('sha256','synthetic historical metadata'),
            'capture'=>['connection_id'=>42,'authoritative'=>true,'read_only'=>true,'strict_mode_verified'=>true,
                'explicit_defaults_for_timestamp'=>false,'autocommit_at_identity_check'=>1,'in_transaction_at_identity_check'=>false,
                'selected_database'=>'samassmarketdb','account_sha256'=>Integration::OBSERVER_SHA256,
                'server'=>['host'=>'King','port'=>3306,'version'=>'10.4.32-MariaDB','transport'=>'127.0.0.1 via TCP/IP'],
                'active_role'=>null,'isolation'=>'REPEATABLE-READ','visibility_qualification'=>['method'=>'CURRENT_USER+SHOW_GRANTS',
                    'account_sha256'=>Integration::OBSERVER_SHA256,'global_all_privileges_verified'=>true],
                'clock'=>['php_before_utc'=>$stamp($now-1),'database_utc'=>gmdate('Y-m-d H:i:s',$now-1).'.000000',
                    'php_after_utc'=>$stamp($now-1),'elapsed_us'=>1,'wall_span_us'=>0,'max_span_us'=>1_000_000,'precision_us'=>1,'aligned'=>true],
                'independent_reverse_capture'=>false,'authorization'=>$binding['authorization'],'run_id'=>$binding['run_id'],
                'source_pins'=>$pins,'source_bundle_sha256'=>$binding['source_bundle_sha256'],
                'target_database'=>Manifest::DEVELOPMENT_DATABASE,'stage'=>$stage,'purpose'=>$purpose,
                'snapshot_started_utc'=>$stamp($now-1),'snapshot_finished_utc'=>$stamp($now)],
            'diagnostic_only'=>false,'movement_created_at'=>[]];
        self::bindObjects($receipt);
        return [$receipt,$binding,$now];
    }

    private static function foreignKeys(string $stage): array
    {
        $definitions=[['seller_application','client_id','client','id'],['seller_application','reviewed_by','user','id'],
            ['seller_application','suspended_by','user','id'],['seller_store_profile','seller_application_id','seller_application','id']];
        if($stage===Manifest::POST){$definitions=[...$definitions,['seller_product','produit_id','produit','id'],
            ['seller_product','seller_store_profile_id','seller_store_profile','id'],
            ['product_stock_movement','produit_id','seller_product','produit_id'],['product_stock_movement','actor_client_id','client','id']];}
        usort($definitions,static fn(array $a,array $b):int=>strcmp($a[0],$b[0])?:strcmp($a[1],$b[1]));$rules=$columns=[];
        foreach($definitions as [$table,$column,$parent,$reference]){
            $constraint=$table.'_'.$column.'_foreign';
            $rules[]=['TABLE_NAME'=>$table,'CONSTRAINT_NAME'=>$constraint,'REFERENCED_TABLE_NAME'=>$parent,'UPDATE_RULE'=>'RESTRICT','DELETE_RULE'=>'RESTRICT'];
            $columns[]=['TABLE_NAME'=>$table,'CONSTRAINT_NAME'=>$constraint,'COLUMN_NAME'=>$column,
                'REFERENCED_TABLE_SCHEMA'=>Manifest::DEVELOPMENT_DATABASE,'REFERENCED_TABLE_NAME'=>$parent,'REFERENCED_COLUMN_NAME'=>$reference];
        }
        return ['rules'=>$rules,'columns'=>$columns];
    }

    private static function bindObjects(array &$receipt): void
    {
        $capture=$receipt['capture'];$inventory=['visible_object_counts'=>$receipt['visible_object_counts'],'foreign_keys'=>$receipt['foreign_key_definitions']];
        $receipt['object_verification']=['source'=>'qualified_readonly_observer','connection_id'=>$capture['connection_id'],
            'authorization'=>$capture['authorization'],'run_id'=>$capture['run_id'],'source_pins'=>$capture['source_pins'],
            'source_bundle_sha256'=>$capture['source_bundle_sha256'],'target_database'=>$capture['target_database'],
            'stage'=>$capture['stage'],'purpose'=>$capture['purpose'],'inventory'=>$inventory,'inventory_sha256'=>hash('sha256',self::json($inventory)),
            'schema_sha256'=>hash('sha256',self::json($receipt['schema_sha256'])),'metadata_sha256'=>$receipt['metadata_sha256'],
            'ledger_sha256'=>hash('sha256',self::json($receipt['ledger'])),'captured_inside_readonly_snapshot'=>true];
    }

    private static function json(mixed $value): string {return json_encode($value,self::FLAGS);}
}

/** Constructor-free recording double: no connector, credentials or native PDO construction. */
final class Stage19ReadProfilePdo extends PDO
{
    public array $queries=[];
    public function __construct(private readonly array $grants,private readonly int $readOnly=1,
        private readonly string $username=Profile::RUNTIME_USER){$this->queries=[];}
    public function exec(string $statement): int|false
    {
        $this->queries[]=$statement;
        if($statement!=='SET SESSION TRANSACTION READ ONLY'){throw new LogicException('Unexpected source-only statement.');}
        return 0;
    }
    public function query(string $query,?int $fetchMode=null,mixed ...$fetchModeArgs): PDOStatement|false
    {
        $this->queries[]=$query;
        return new Stage19ReadProfileStatement(match(true){
            $query==='SELECT @@SESSION.tx_read_only'=>$this->readOnly,
            $query==='SHOW GRANTS'=>$this->grants,
            str_starts_with($query,'SELECT DATABASE() AS db,')=>['db'=>Profile::DATABASE,
                'account'=>$this->username.'@127.0.0.1','active_role'=>null,'host'=>'King','port'=>3306,
                'version'=>'10.4.32-MariaDB','mode'=>implode(',',Profile::MODES),
                'global_mode'=>'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION'],
            default=>throw new LogicException('Unexpected source-only query.'),
        });
    }
    public function getAttribute(int $attribute): mixed{return $attribute===PDO::ATTR_CONNECTION_STATUS?'127.0.0.1 via TCP/IP':null;}
}

final class Stage19ReadProfileStatement extends PDOStatement
{
    public function __construct(private readonly mixed $result){}
    public function fetch(int $mode=PDO::FETCH_DEFAULT,int $cursorOrientation=PDO::FETCH_ORI_NEXT,int $cursorOffset=0): mixed{return $this->result;}
    public function fetchAll(int $mode=PDO::FETCH_DEFAULT,mixed ...$args): array{return $this->result;}
    public function fetchColumn(int $column=0): mixed{return $this->result;}
}

final class Stage19CaptureCleanupPdo extends PDO
{
    public int $rollbackCalls=0;
    public function __construct(private readonly bool $probeFailure,private readonly bool $rollbackFailure){$this->rollbackCalls=0;}
    public function inTransaction(): bool
    {
        if($this->probeFailure){throw new \RuntimeException('synthetic-secondary-probe');}
        return true;
    }
    public function rollBack(): bool
    {
        ++$this->rollbackCalls;
        if($this->rollbackFailure){throw new \RuntimeException('synthetic-secondary-rollback');}
        return true;
    }
}
