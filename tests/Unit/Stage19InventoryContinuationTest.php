<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Support\Stage19InventoryContinuation;
use Throwable;

final class Stage19InventoryContinuationTest extends TestCase
{
    private function support(): void
    {
        $path=dirname(__DIR__).'/Support/Stage19InventoryContinuation.php';
        self::assertFileExists($path,'The normal service-race coordinator must exist before it can be accepted.');
        require_once $path;
        require_once dirname(__DIR__).'/Support/Stage19NativeLockQualification.php';
        require_once dirname(__DIR__).'/Support/Stage19NativeLockAdapter.php';
        require_once dirname(__DIR__).'/Support/Stage19LockObserver.php';
    }

    public function test_packet_operations_are_exact_and_have_no_initialization_or_cleanup(): void
    {
        $this->support();
        self::assertSame([4,6],array_column(Stage19InventoryContinuation::operations('increments'),'delta'));
        self::assertSame(['000000000006','000000000006'],array_column(Stage19InventoryContinuation::operations('duplicate'),'suffix'));
        self::assertSame(['000000000071','000000000072'],array_column(Stage19InventoryContinuation::operations('overdraw'),'suffix'));
        self::assertSame(409,Stage19InventoryContinuation::operations('overdraw')[1]['expected_status']);
        self::assertSame(['action'=>'suspend','actor'=>39,'application'=>7],Stage19InventoryContinuation::operations('suspend-a')[0]);
        self::assertSame(403,Stage19InventoryContinuation::operations('suspend-a')[1]['expected_status']);
        self::assertSame(['action'=>'adjust','actor'=>226,'product'=>4,'delta'=>3,'suffix'=>'000000000008'],Stage19InventoryContinuation::operations('suspend-b')[0]);
        $caught=null;try{Stage19InventoryContinuation::operations('cleanup');}catch(Throwable $error){$caught=$error;}
        self::assertInstanceOf(RuntimeException::class,$caught);
    }

    #[DataProvider('normalLabels')]
    public function test_normal_services_finish_naturally_without_cancellation(string $label): void
    {
        $this->support();
        [$runner,$adapter,$base]=$this->fixture($label);
        try{$report=$runner->run();}catch(Throwable $error){
            $stderr=(new \ReflectionProperty($runner,'stderr'))->getValue($runner);
            self::assertSame('',implode('', $stderr),'Only the fixed database-disabled test worker stderr is inspected here.');
            throw $error;
        }
        self::assertSame('PASS',$report['status']);
        self::assertFalse($report['native_accepted']);
        self::assertTrue($report['processes_closed']);
        self::assertSame(0,$adapter->cancelCalls);
        self::assertFileDoesNotExist($adapter->directory().'/cancel.json');
        self::assertFileDoesNotExist($adapter->directory().'/abort_holder.json');
        self::assertFileExists($adapter->directory().'/holder_committed');
        foreach(['holder','waiter'] as $role){
            self::assertSame(0,$report['workers'][$role]['exit_code']);
            self::assertTrue($report['workers'][$role]['closed']);
        }
        self::assertContains('real_lock_wait_verified',$report['events']);
        self::assertContains('services_completed_naturally',$report['events']);
        self::assertSame([], $report['secondary']);
        self::assertSame('guarded-inert',$report['evidence_source']);
    }

    public static function normalLabels(): array
    {return array_map(static fn(string $label):array=>[$label],['increments','duplicate','overdraw','suspend-a','suspend-b']);}

    #[DataProvider('sessionCases')]
    public function test_worker_session_facts_are_checked_before_native_retention(string $case,bool $valid):void
    {
        $this->support();
        self::assertTrue(method_exists(Stage19InventoryContinuation::class,'workerSession'));
        $facts=['connection_id'=>101,'database'=>'samass_stage16_auth_test','account'=>'samass_stage16_test@127.0.0.1',
            'strict_mode'=>'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION',
            'read_only'=>false,'isolation'=>'REPEATABLE-READ','clock'=>['source'=>'inert']];
        if($case==='mode'){$facts['strict_mode']='';}
        if($case==='connection'){$facts['connection_id']=102;}
        if($case==='readonly'){$facts['read_only']=true;}
        if($case==='isolation'){$facts['isolation']='READ-COMMITTED';}
        $caught=null;$retained=null;
        try{$retained=(new \ReflectionMethod(Stage19InventoryContinuation::class,'workerSession'))->invoke(null,$facts,['connection_id'=>101]);}
        catch(Throwable $error){$caught=$error;}
        self::assertSame($valid,$caught===null);
        if($valid){self::assertSame($facts,$retained);}
        else{self::assertInstanceOf(RuntimeException::class,$caught);}
    }

    public static function sessionCases():array{return [['valid',true],['mode',false],['connection',false],['readonly',false],['isolation',false]];}

    #[DataProvider('failureCases')]
    public function test_original_observer_error_survives_failure_only_teardown(string $case): void
    {
        $this->support();
        [$runner,$adapter]=$this->fixture('increments',$case);
        $caught=null;try{$runner->run();}catch(Throwable $error){$caught=$error;}
        self::assertSame($adapter->primary,$caught);
        self::assertSame('FAIL',$runner->report['status']);
        self::assertTrue($runner->report['processes_closed']);
        self::assertSame(0,$adapter->cancelCalls,'No waiter transaction was independently pinned at this failure.');
        self::assertFileExists($adapter->directory().'/cancel.json');
        self::assertFileDoesNotExist($adapter->directory().'/release.json');
        self::assertNotContains('services_completed_naturally',$runner->report['events']);
        self::assertTrue($runner->report['failure_holder_rollback_acknowledged']??false);
        if($case==='late_failed_holder'){
            self::assertSame(hash('sha256','inert late holder failure'),$runner->report['worker_errors']['holder']['error_sha256']);
            self::assertNotEmpty($runner->report['secondary']);
        }
    }

    public static function failureCases():array{return [['witness_failure'],['late_failed_holder']];}

    private function fixture(string $label,string $case='valid'): array
    {
        $base=str_replace('\\','/',(string)realpath(sys_get_temp_dir())).'/stage19-service-inert-'.bin2hex(random_bytes(8));
        self::assertTrue(mkdir($base,0700));self::assertTrue(mkdir($base.'/workers',0700));
        self::assertTrue(mkdir($base.'/workers/'.$label,0700));
        $worker=$base.'/worker.php';
        $support=var_export(dirname(__DIR__).'/Support/Stage19InventoryContinuation.php',true);
        $code=<<<'PHP'
<?php
if(!in_array('pdo',array_map('strtolower',explode(',',(string)ini_get('disable_classes'))),true)){exit(98);}
require SUPPORT_PATH;
use Tests\Support\Stage19InventoryContinuation as Race;
$job=json_decode(stream_get_contents(STDIN,8193),true,16,JSON_THROW_ON_ERROR);
$fixtureCase=FIXTURE_CASE;
$role=$job['role'];$dir=$job['directory'];$op=$job['operation'];$client=$job['label']==='suspend-b'?226:225;
$identity=['run'=>$job['run'],'role'=>$role,'worker_pid'=>getmypid(),'worker_started'=>microtime(true),
 'connection_id'=>$role==='holder'?101:102,'account'=>Race::ACCOUNT,'database'=>Race::DATABASE,
 'query_sha256'=>hash('sha256',Race::lockSql($client)),'client_id'=>$client];
$emit=static function(string $event,array $extra=[])use($identity):void{echo json_encode($identity+['event'=>$event]+$extra,JSON_THROW_ON_ERROR)."\n";flush();};
$pin=null;
$wait=static function(string $name)use($dir,$role,$job,&$pin,$emit,$fixtureCase):array{
 $end=microtime(true)+2;
 do{
  if(is_file($dir.'/cancel.json')||is_file($dir.'/abort_'.$role.'.json')){
   $extra=['mode'=>'failure','transaction'=>$pin['transaction']??null,'rollback_acknowledged'=>true,'in_transaction'=>false];
   if($fixtureCase==='late_failed_holder'&&$role==='holder'){$emit('failed',$extra+['error_sha256'=>hash('sha256','inert late holder failure'),'secondary'=>[]]);}
   else{$emit('aborted',$extra);}exit(2);
  }
  if(is_file($dir.'/'.$name)){return json_decode(file_get_contents($dir.'/'.$name),true,16,JSON_THROW_ON_ERROR);}
  usleep(1000);
 }while(microtime(true)<$end);
 throw new RuntimeException('inert_service_barrier');
};
$emit('ready');$emit('started');
if($role==='holder'){$emit('locked',['in_transaction'=>true]);$pin=$wait('pin_holder.json');$wait('release.json');}
else{$pin=$wait('pin_waiter.json');$wait('holder_committed');$emit('locked',['in_transaction'=>true]);}
if(isset($op['expected_status'])){
 $result=['name'=>'worker_adjust_denial','status'=>'PASS','expected_status'=>$op['expected_status'],'exception_type'=>'Symfony\Component\HttpKernel\Exception\HttpException'];
}elseif($op['action']==='suspend'){$result=['status'=>'PASS','result'=>['application'=>$op['application'],'status'=>'suspended']];}
else{
 [$id,$before]=match($job['label']){'increments'=>$role==='holder'?[4,7]:[5,11],'duplicate'=>[6,17],'overdraw'=>[7,19],'suspend-b'=>[8,20]};
 $movement=['id'=>$id,'produit_id'=>$op['product'],'actor_client_id'=>$op['actor'],'quantity_before'=>$before,
  'delta'=>$op['delta'],'quantity_after'=>$before+$op['delta'],'idempotency_key'=>'51f8f0b7-0000-4000-8000-'.$op['suffix'],'reason'=>'Stage19B synthetic '.$op['suffix']];
 $result=['status'=>'PASS','result'=>$movement];
}
$result+=['action'=>$op['action'],'actor'=>$op['actor'],'client_lock_callback'=>true];
if($role==='holder'){file_put_contents($dir.'/holder_committed','{}');}
$emit('complete',['result'=>$result,'in_transaction'=>false,'transaction'=>$pin['transaction']]);exit(0);
PHP;
        file_put_contents($worker,str_replace(['SUPPORT_PATH','FIXTURE_CASE'],[$support,var_export($case,true)],$code));
        $context=['run_id'=>bin2hex(random_bytes(16)),'source_pins'=>[$worker=>hash_file('sha256',$worker)]];
        file_put_contents($base.'/context.json',json_encode($context,JSON_THROW_ON_ERROR));
        $adapter=new class($base,$label,$case,$context['run_id']){
            public array $audit=[];public int $cancelCalls=0;public RuntimeException $primary;
            private mixed $live=null;
            public function __construct(private string $base,private string $label,private string $case,private string $run){$this->primary=new RuntimeException('inert observer primary');}
            public function directory():string{return $this->base.'/workers/'.$this->label;}
            public function contextPath():string{return $this->base.'/context.json';}
            public function runId():string{return $this->run;}
            public function evidenceSource():string{return 'guarded-inert';}
            public function workerInput(array $job):array{return $job+['password'=>str_repeat('a',64)];}
            public function setLiveCheck(callable $live):void{$this->live=$live;}
            public function rememberSessions(array $sessions):void{$this->audit['sessions']=$sessions;}
            public function cancelExact(array $request):array{++$this->cancelCalls;return ['operation'=>'KILL CONNECTION','connection_id'=>102,'issued'=>true];}
            public function observe(string $phase,array $sessions):array{
                if($phase==='witness'&&in_array($this->case,['witness_failure','late_failed_holder'],true)){throw $this->primary;}
                $holder=['trx_id'=>'201','trx_mysql_thread_id'=>101,'trx_state'=>'RUNNING','trx_requested_lock_id'=>null,
                    'trx_rows_locked'=>1,'trx_rows_modified'=>0,'trx_started'=>'2026-11-16 00:00:00'];
                $waiter=['trx_id'=>'202','trx_mysql_thread_id'=>102,'trx_state'=>'LOCK WAIT','trx_requested_lock_id'=>'202:1:3:4',
                    'trx_rows_locked'=>1,'trx_rows_modified'=>0,'trx_started'=>'2026-11-16 00:00:00'];
                $two=$phase==='witness'||$phase==='before_cancel';$rows=$phase==='final'?[]:($two?[$holder,$waiter]:[$holder]);
                return ['source'=>'guarded-inert','phase'=>$phase,'observed_at'=>microtime(true),'exclusive_window'=>true,
                    'server'=>['host'=>'King','version'=>'10.4.32-MariaDB','address'=>'127.0.0.1','port'=>3306],
                    'database'=>Stage19InventoryContinuation::DATABASE,'account'=>Stage19InventoryContinuation::ACCOUNT,
                    'observer'=>['connection_id'=>90,'read_only'=>true,'qualified_source'=>'native-read-only-observer'],
                    'control'=>['connection_id'=>91,'account'=>Stage19InventoryContinuation::ACCOUNT],
                    'transactions'=>$rows,'current_session_ids'=>$phase==='final'?[]:($two?[101,102]:[101]),
                    'waits'=>$two?[['requesting_trx_id'=>'202','requested_lock_id'=>'202:1:3:4','blocking_trx_id'=>'201','blocking_lock_id'=>'201:1:3:4']]:[],
                    'locks'=>$two?[
                        ['lock_id'=>'201:1:3:4','lock_trx_id'=>'201','lock_mode'=>'X','lock_type'=>'RECORD','lock_table'=>'`samass_stage16_auth_test`.`client`','lock_index'=>'PRIMARY'],
                        ['lock_id'=>'202:1:3:4','lock_trx_id'=>'202','lock_mode'=>'X','lock_type'=>'RECORD','lock_table'=>'`samass_stage16_auth_test`.`client`','lock_index'=>'PRIMARY'],
                    ]:[], 'ownership'=>$two?[array_replace($sessions['waiter'],['transaction'=>'202','trx_started'=>$waiter['trx_started']])]:[]];
            }
        };
        return [new Stage19InventoryContinuation($adapter,$worker,$label),$adapter,$base];
    }
}
