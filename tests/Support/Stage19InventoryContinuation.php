<?php

declare(strict_types=1);

namespace Tests\Support;

use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Five fixed service races. The private entry owns authorization, PDO factories
 * and preservation; this runner never opens a connection or grants authority.
 */
final class Stage19InventoryContinuation
{
    public const DATABASE='samass_stage16_auth_test';
    public const ACCOUNT='samass_stage16_test@127.0.0.1';
    public array $report=['status'=>'FAIL','native_accepted'=>false,'events'=>[],'secondary'=>[],'workers'=>[],'processes_closed'=>false];
    private array $processes=[], $sessions=[], $frames=[], $buffers=[], $sizes=[], $identities=[], $stderr=[];
    private string $directory, $run;
    private bool $attempted=false, $inert;
    private ?array $lastWitness=null;

    public function __construct(private object $adapter,private string $workerPath,private string $label)
    {
        self::operations($label);
        foreach(['observe','cancelExact','rememberSessions','setLiveCheck','workerInput','runId','contextPath','directory','evidenceSource'] as $method){
            self::need(is_callable([$adapter,$method]),'service_adapter_contract');
        }
        $this->inert=in_array('pdo',array_map('strtolower',explode(',',(string)ini_get('disable_classes'))),true);
        if($this->inert){Stage19NativeLockQualification::assertOffline();}
        $this->run=$adapter->runId();$this->directory=$adapter->directory();
        self::need(preg_match('/\A[a-f0-9]{32}\z/D',$this->run)===1,'service_run');
        self::need(is_dir($this->directory)&&!is_link($this->directory)&&count(scandir($this->directory))===2,'service_empty_directory');
        $root=strtolower(str_replace('\\','/',dirname(__DIR__,2)));
        self::need(!str_starts_with(strtolower(str_replace('\\','/',(string)realpath($this->directory))).'/',$root.'/'),'service_external_directory');
        for($p=$this->directory;dirname($p)!==$p;$p=dirname($p)){self::need(!is_link($p),'service_reparse');}
        $contextPath=$adapter->contextPath();
        self::need(is_file($contextPath)&&!is_link($contextPath)&&is_file($workerPath)&&!is_link($workerPath)
            &&realpath(dirname($workerPath))===realpath(dirname($contextPath)),'service_worker_path');
        $context=json_decode((string)file_get_contents($contextPath),true,128,JSON_THROW_ON_ERROR);
        $key=str_replace('\\','/',$workerPath);
        self::need(($context['run_id']??null)===$this->run&&($context['source_pins'][$key]??null)===hash_file('sha256',$workerPath),'service_worker_source_pin');
        self::need(function_exists('proc_open')&&(PHP_OS_FAMILY!=='Windows'||function_exists('exec')),'service_cleanup_unavailable');
        self::need($adapter->evidenceSource()===($this->inert?'guarded-inert':'native'),'service_evidence_source');
        $adapter->setLiveCheck(function():bool{
            foreach($this->processes as $role=>$process){
                if(!$process->isRunning()||!isset($this->sessions[$role])
                    ||$process->getPid()!==$this->sessions[$role]['process_pid']
                    ||$process->getStartTime()!==$this->sessions[$role]['process_started']){return false;}
            }
            return count($this->processes)===2;
        });
        $this->report['label']=$label;$this->report['evidence_source']=$adapter->evidenceSource();
    }

    public static function operations(string $label):array
    {
        $a=static fn(int $delta,string $suffix,array $extra=[]):array=>['action'=>'adjust','actor'=>225,'product'=>3,'delta'=>$delta,'suffix'=>$suffix]+$extra;
        return match($label){
            'increments'=>[$a(4,'000000000004'),$a(6,'000000000005')],
            'duplicate'=>[$a(2,'000000000006'),$a(2,'000000000006')],
            'overdraw'=>[$a(-15,'000000000071'),$a(-15,'000000000072',['expected_status'=>409])],
            'suspend-a'=>[['action'=>'suspend','actor'=>39,'application'=>7],$a(1,'000000000091',['expected_status'=>403])],
            'suspend-b'=>[['action'=>'adjust','actor'=>226,'product'=>4,'delta'=>3,'suffix'=>'000000000008'],['action'=>'suspend','actor'=>39,'application'=>8]],
            default=>throw new RuntimeException('service_race_label'),
        };
    }

    /** Canonical resolved spelling; the private observer also allows ? and quoted integer bindings. */
    public static function lockSql(int $client):string
    {
        self::need(in_array($client,[225,226],true),'service_client');
        return 'select * from `client` where `client`.`id` = '.$client.' limit 1 for update';
    }

    public static function publish(string $directory,string $name,array $data):void
    {
        self::need(in_array($name,['pin_holder','pin_waiter','release','cancel','cancel_intent','abort_waiter','abort_holder'],true),'service_signal_name');
        $path=$directory.'/'.$name.'.json';self::need(!file_exists($path),'service_signal_replay');
        $temporary=tempnam($directory,'.stage19-');self::need(is_string($temporary),'service_signal_file');
        $bytes=json_encode($data,JSON_THROW_ON_ERROR);
        self::need(strlen($bytes)<=4096&&file_put_contents($temporary,$bytes,LOCK_EX)===strlen($bytes)
            &&rename($temporary,$path),'service_signal_publication');
    }

    public function run():array
    {
        self::need(!$this->attempted,'service_no_retry');$this->attempted=true;
        $primary=null;$phase='holder';
        try{
            $this->start('holder');$locked=$this->await('holder','locked');
            self::need(($locked['in_transaction']??null)===true,'service_holder_not_locked');
            $first=$this->observation('holder');$row=$first['transactions'][0]??null;
            self::need(count($first['transactions'])===1&&is_array($row)
                &&$row['trx_mysql_thread_id']===$this->sessions['holder']['connection_id']
                &&$row['trx_state']==='RUNNING'&&$row['trx_rows_locked']>0&&$row['trx_rows_modified']===0,'service_holder_metadata');
            $this->pin('holder',$row);$this->report['events'][]='holder_observer_pinned';
            $phase='waiter';$this->start('waiter');$this->await('waiter','started');
            $phase='witness';$evidence=$this->observation('witness');
            $observer=new Stage19LockObserver($this->sessions['holder']['connection_id'],$this->sessions['waiter']['connection_id'],$evidence['observer']['connection_id'],true);
            $observer->holderAcquired($this->sessions['holder']['transaction']);$observer->waiterStarted();
            self::need($observer->observe($evidence),'service_real_witness');
            $proof=$observer->receipt();$this->lastWitness=$evidence;
            $waiterRows=array_values(array_filter($evidence['transactions'],fn(array $r):bool=>$r['trx_mysql_thread_id']===$this->sessions['waiter']['connection_id']));
            self::need(count($waiterRows)===1&&$waiterRows[0]['trx_id']===$proof['waiter_transaction'],'service_waiter_transaction');
            $this->pin('waiter',$waiterRows[0]);
            $holderRows=array_values(array_filter($evidence['transactions'],fn(array $r):bool=>$r['trx_mysql_thread_id']===$this->sessions['holder']['connection_id']));
            self::need(count($holderRows)===1&&$holderRows[0]['trx_id']===$this->sessions['holder']['transaction']
                &&$holderRows[0]['trx_started']===$this->sessions['holder']['trx_started'],'service_holder_replaced');
            foreach($this->processes as $process){self::need($process->isRunning(),'service_worker_not_live');}
            $this->report['witness']=$proof;$this->report['events'][]='real_lock_wait_verified';
            $phase='release';
            self::publish($this->directory,'release',['run'=>$this->run,'transaction'=>$this->sessions['holder']['transaction']]);
            $this->report['events'][]='holder_service_released';
            $phase='complete';$results=[];
            foreach(['holder','waiter'] as $role){
                $frame=$this->await($role,'complete');
                self::need(($frame['in_transaction']??null)===false&&($frame['transaction']??null)===$this->sessions[$role]['transaction'],'service_transaction_not_ended');
                $results[$role]=$frame['result']??null;$this->finish($role);
            }
            $this->validateResults($results);$this->report['results']=$results;
            $this->report['events'][]='services_completed_naturally';
            $phase='final';$final=$this->observation('final');
            self::need($final['transactions']===[]&&$final['current_session_ids']===[],'service_owned_transactions_remain');
            $this->report['status']='PASS';$this->report['native_accepted']=!$this->inert;
        }catch(Throwable $error){$primary=$error;$this->report['failed_phase']=$phase;$this->report['primary']=self::error($error);}
        finally{
            if($primary!==null){
                try{
                    if(!is_file($this->directory.'/cancel.json')){self::publish($this->directory,'cancel',['run'=>$this->run]);}
                    if(isset($this->sessions['waiter']['transaction'])&&$this->processes['waiter']->isRunning()){
                        $request=['operation'=>'KILL CONNECTION','server'=>$this->lastWitness['server'],
                            'control_connection_id'=>$this->lastWitness['control']['connection_id']]+$this->sessions['waiter'];
                        self::publish($this->directory,'cancel_intent',$request);
                        $this->adapter->rememberSessions($this->sessions);
                        $this->report['failure_cancellation']=$this->adapter->cancelExact($request);
                    }
                }catch(Throwable $secondary){$this->report['secondary'][]=['stage'=>'failure_cancel']+self::error($secondary);}
            }
            foreach(['waiter','holder'] as $role){
                if(!isset($this->processes[$role])){continue;}
                if($primary!==null&&$role==='holder'){
                    try{
                        if($this->processes['holder']->isRunning()&&!isset($this->frames['holder']['complete'])){
                            $drain=$this->observation('drain');
                            self::need(!in_array($this->sessions['waiter']['connection_id']??null,$drain['current_session_ids'],true)
                                &&array_filter($drain['transactions'],fn(array $r):bool=>$r['trx_mysql_thread_id']===($this->sessions['waiter']['connection_id']??null))===[],'service_failure_waiter_drain');
                            $this->report['failure_waiter_drained']=true;
                        }
                    }catch(Throwable $secondary){$this->report['secondary'][]=['stage'=>'failure_drain']+self::error($secondary);}
                }
                $this->closeRole($role,$primary);
            }
            $this->report['processes_closed']=count($this->report['workers'])===count($this->processes)
                &&array_filter($this->report['workers'],static fn(array $w):bool=>!$w['closed'])===[];
            $this->report['native_evidence']=$this->adapter->audit??[];
            if($primary!==null||$this->report['secondary']!==[]||!$this->report['processes_closed']){
                $this->report['status']='FAIL';$this->report['native_accepted']=false;
            }
        }
        if($primary!==null){throw $primary;}
        self::need($this->report['status']==='PASS','service_teardown_failed');
        return $this->report;
    }

    private function pin(string $role,array $row):void
    {
        self::need(is_string($row['trx_id']??null)&&preg_match('/\A[1-9][0-9]{0,39}\z/D',$row['trx_id'])===1
            &&is_string($row['trx_started']??null),'service_transaction_identity');
        $this->sessions[$role]+=['transaction'=>$row['trx_id'],'trx_started'=>$row['trx_started']];
        self::publish($this->directory,'pin_'.$role,array_intersect_key($this->sessions[$role],
            array_flip(['run','connection_id','worker_pid','query_sha256','transaction','trx_started'])));
    }

    private function start(string $role):void
    {
        $environment=array_fill_keys(array_keys(getenv()+$_ENV+$_SERVER),false);
        foreach(['SystemRoot','WINDIR','ComSpec'] as $key){$value=getenv($key);if(is_string($value)){$environment[$key]=$value;}}
        $environment['PATH']='C:\\Windows\\System32';$environment['TEMP']=$environment['TMP']=$this->directory;
        $command=[PHP_BINARY];if($this->inert){$command[]='-n';}
        array_push($command,'-d','display_errors=0','-d','log_errors=0','-d','zend.exception_ignore_args=1','-d','allow_url_fopen=0',
            '-d','disable_classes='.($this->inert?'PDO,mysqli,SQLite3':'mysqli,SQLite3'),
            '-d','disable_functions='.Stage19NativeLockQualification::NETWORK.',proc_open,popen,exec,shell_exec,system,passthru',
            '-d','sys_temp_dir='.$this->directory,$this->workerPath,'--native',$this->adapter->contextPath());
        $ops=self::operations($this->label);
        $job=['run'=>$this->run,'role'=>$role,'directory'=>$this->directory,'label'=>$this->label,
            'operation'=>$ops[$role==='holder'?0:1],'options'=>[]];
        $process=new Process($command,dirname(__DIR__,2),$environment,json_encode($this->adapter->workerInput($job),JSON_THROW_ON_ERROR),4);
        $this->processes[$role]=$process;$this->buffers[$role]='';$this->frames[$role]=[];$this->sizes[$role]=0;$this->stderr[$role]='';
        $process->start();$ready=$this->await($role,'ready');$client=$this->label==='suspend-b'?226:225;
        self::need(($ready['account']??null)===self::ACCOUNT&&($ready['database']??null)===self::DATABASE
            &&is_int($ready['connection_id']??null)&&$ready['connection_id']>0
            &&is_int($ready['worker_pid']??null)&&$ready['worker_pid']>0&&is_float($ready['worker_started']??null)
            &&$ready['worker_started']>=$process->getStartTime()&&($ready['client_id']??null)===$client
            &&($ready['query_sha256']??null)===hash('sha256',self::lockSql($client)),'service_worker_identity');
        if(!$this->inert){$this->report['worker_sessions'][$role]=self::workerSession($ready['strict_session']??[],$ready);}
        $this->sessions[$role]=array_intersect_key($ready,array_flip(['run','role','worker_pid','worker_started','connection_id','account','database','query_sha256','client_id']));
        $this->sessions[$role]+=['process_pid'=>$process->getPid(),'process_started'=>$process->getStartTime()];
        if($role==='waiter'){
            foreach(['connection_id','worker_pid','process_pid'] as $key){self::need($this->sessions[$role][$key]!==$this->sessions['holder'][$key],'service_duplicate_worker');}
        }
    }

    private function await(string $role,string $event):array
    {
        $deadline=min(microtime(true)+2,$this->processes[$role]->getStartTime()+4,($this->sessions[$role]['worker_started']??INF)+3);
        do{
            $running=$this->processes[$role]->isRunning();$this->read($role);
            if(isset($this->frames[$role][$event])){self::need(microtime(true)<$deadline,'service_late_worker_frame');return $this->frames[$role][$event];}
            self::need($running,'service_worker_terminated_before_'.$event);
            $this->processes[$role]->checkTimeout();usleep(10000);
        }while(microtime(true)<$deadline);
        throw new RuntimeException('service_worker_deadline_'.$event);
    }

    private function read(string $role):void
    {
        $p=$this->processes[$role];$error=$p->getIncrementalErrorOutput();
        if($error!==''){
            $this->stderr[$role].=$error;self::need(strlen($this->stderr[$role])<=8192,'service_stderr_limit');
            $envelope=json_decode($this->stderr[$role],true,8);
            if(is_array($envelope)&&($envelope['status']??null)==='NATIVE_WORKER_STOP'&&is_array($envelope['error']??null)){
                $safe=self::childError($envelope['error']);
                if($safe!==null){$this->report['worker_entry_errors'][$role]=$safe;}
            }
            throw new RuntimeException('service_worker_stderr');
        }
        $bytes=$p->getIncrementalOutput();$this->sizes[$role]+=strlen($bytes);self::need($this->sizes[$role]<=8192,'service_output_limit');
        $this->buffers[$role].=$bytes;
        while(($end=strpos($this->buffers[$role],"\n"))!==false){
            $line=substr($this->buffers[$role],0,$end);$this->buffers[$role]=substr($this->buffers[$role],$end+1);
            $frame=json_decode($line,true,16,JSON_THROW_ON_ERROR);
            self::need(is_array($frame)&&($frame['run']??null)===$this->run&&($frame['role']??null)===$role
                &&in_array($frame['event']??null,['ready','started','locked','complete','failed','aborted'],true)
                &&!isset($this->frames[$role][$frame['event']]),'service_worker_frame');
            $identity=array_intersect_key($frame,array_flip(['run','role','worker_pid','worker_started','connection_id','account','database','query_sha256','client_id']));
            if($frame['event']==='ready'){$this->identities[$role]=$identity;}
            self::need(isset($this->identities[$role])&&$identity===$this->identities[$role],'service_frame_identity');
            $this->frames[$role][$frame['event']]=$frame;
            if($frame['event']==='failed'){
                self::need(is_string($frame['error_sha256']??null)&&preg_match('/\A[a-f0-9]{64}\z/D',$frame['error_sha256'])===1,'service_failure_fingerprint');
                $secondary=$frame['secondary']??[];
                self::need(is_array($secondary)&&array_is_list($secondary)&&count($secondary)<=2,'service_secondary_frame');
                foreach($secondary as $failure){
                    self::need(is_array($failure)&&is_string($failure['stage']??null)&&preg_match('/\A[a-z_]{1,48}\z/D',$failure['stage'])===1
                        &&is_string($failure['fingerprint']??null)&&preg_match('/\A[a-f0-9]{64}\z/D',$failure['fingerprint'])===1
                        &&count($failure)===2,'service_secondary_frame');
                }
                $this->report['worker_errors'][$role]=array_intersect_key($frame,array_flip(['error_sha256','secondary','in_transaction','rollback_acknowledged','transaction','mode']));
                if(isset($frame['primary'])){self::need(($safe=self::childError($frame['primary']))!==null,'service_primary_frame');$this->report['worker_errors'][$role]['primary']=$safe;}
                throw new RuntimeException('service_worker_failed');
            }
        }
    }

    private function finish(string $role):void
    {
        $p=$this->processes[$role];$p->wait();$this->read($role);
        self::need($p->getExitCode()===0&&$this->buffers[$role]==='','service_worker_exit');
    }

    private function observation(string $phase):array
    {
        $this->adapter->rememberSessions($this->sessions);
        $e=$this->adapter->observe($phase,$this->sessions);
        self::need(($e['source']??null)===$this->adapter->evidenceSource()&&($e['phase']??null)===$phase
            &&($e['exclusive_window']??null)===true&&($e['database']??null)===self::DATABASE&&($e['account']??null)===self::ACCOUNT
            &&($e['server']??null)===['host'=>'King','version'=>'10.4.32-MariaDB','address'=>'127.0.0.1','port'=>3306]
            &&is_float($e['observed_at']??null)&&microtime(true)-$e['observed_at']>=0&&microtime(true)-$e['observed_at']<1,'service_observation_binding');
        $o=$e['observer']??[];$c=$e['control']??[];
        self::need(($o['read_only']??null)===true&&($o['qualified_source']??null)==='native-read-only-observer'
            &&($c['account']??null)===self::ACCOUNT&&is_int($o['connection_id']??null)&&is_int($c['connection_id']??null)
            &&min($o['connection_id'],$c['connection_id'])>0
            &&count(array_unique([$o['connection_id'],$c['connection_id'],...array_column($this->sessions,'connection_id')]))===count($this->sessions)+2,'service_observer_identity');
        return $e;
    }

    private function closeRole(string $role,?Throwable &$primary):void
    {
        $closed=false;$exit=null;$p=$this->processes[$role];
        try{
            if($p->isRunning()){
                if($primary!==null&&!is_file($this->directory.'/abort_'.$role.'.json')){self::publish($this->directory,'abort_'.$role,['run'=>$this->run]);}
                $end=microtime(true)+1;while($p->isRunning()&&microtime(true)<$end){usleep(10000);}
                if($p->isRunning()){$p->stop(0.2);}
            }
            $closed=!$p->isRunning();$exit=$p->getExitCode();self::need($closed,'service_owned_process_not_closed');$this->read($role);
        }catch(Throwable $error){
            if($primary===null){$primary=$error;$this->report['failed_phase']='closure';$this->report['primary']=self::error($error);}
            else{$this->report['secondary'][]=['stage'=>'close_'.$role]+self::error($error);}
        }
        // read() stores a late failed frame before throwing; its rollback ACK must still be examined.
        if($primary!==null&&$role==='holder'&&isset($this->frames[$role]['locked'])&&!isset($this->frames[$role]['complete'])){
            try{
                $ack=$this->frames[$role]['aborted']??$this->frames[$role]['failed']??null;
                $this->report['failure_holder_rollback_acknowledged']=is_array($ack)&&($ack['rollback_acknowledged']??null)===true
                    &&($ack['in_transaction']??null)===false&&($ack['mode']??null)==='failure'
                    &&($ack['transaction']??null)===($this->sessions[$role]['transaction']??null);
                if(is_array($ack)){$this->report['failure_holder_rollback_ack']=array_intersect_key($ack,array_flip(['transaction','mode','rollback_acknowledged','in_transaction']));}
                self::need($this->report['failure_holder_rollback_acknowledged'],'service_failure_holder_ack_missing');
            }catch(Throwable $error){$this->report['secondary'][]=['stage'=>'holder_ack']+self::error($error);}
        }
        $this->report['workers'][$role]=['owned_process_pid'=>$this->sessions[$role]['process_pid']??null,
            'worker_pid'=>$this->sessions[$role]['worker_pid']??null,'closed'=>$closed,'exit_code'=>$exit];
    }

    private function validateResults(array $results):void
    {
        $ops=self::operations($this->label);$movements=[];
        foreach(['holder','waiter'] as $slot=>$role){
            $op=$ops[$slot];$r=$results[$role]??null;
            self::need(is_array($r)&&($r['status']??null)==='PASS'&&($r['action']??null)===$op['action']
                &&($r['actor']??null)===$op['actor']&&($r['client_lock_callback']??null)===true,'service_result_binding');
            if(isset($op['expected_status'])){self::need(($r['expected_status']??null)===$op['expected_status']&&!isset($r['result']),'service_exact_denial');continue;}
            $value=$r['result']??null;
            if($op['action']==='suspend'){self::need($value===['application'=>$op['application'],'status'=>'suspended'],'service_exact_suspension');continue;}
            self::need(is_array($value)&&array_keys($value)===['id','produit_id','actor_client_id','quantity_before','delta','quantity_after','idempotency_key','reason']
                &&$value['produit_id']===$op['product']&&$value['actor_client_id']===$op['actor']&&$value['delta']===$op['delta']
                &&$value['idempotency_key']==='51f8f0b7-0000-4000-8000-'.$op['suffix']
                &&$value['reason']==='Stage19B synthetic '.$op['suffix']
                &&is_int($value['quantity_before'])&&is_int($value['quantity_after'])
                &&$value['quantity_before']+$value['delta']===$value['quantity_after'],'service_exact_movement');
            $movements[]=$value;
        }
        if($this->label==='increments'){
            usort($movements,static fn(array $a,array $b):int=>$a['id']<=>$b['id']);
            self::need(array_column($movements,'id')===[4,5]&&$movements[0]['quantity_before']===7
                &&$movements[1]['quantity_before']===$movements[0]['quantity_after']&&$movements[1]['quantity_after']===17,'service_increment_chain');
        }elseif($this->label==='duplicate'){
            self::need($movements[0]===$movements[1]&&$movements[0]['id']===6&&$movements[0]['quantity_before']===17&&$movements[0]['quantity_after']===19,'service_same_key_replay');
        }elseif($this->label==='overdraw'){
            self::need(count($movements)===1&&$movements[0]['id']===7&&$movements[0]['quantity_before']===19&&$movements[0]['quantity_after']===4,'service_underflow_chain');
        }elseif($this->label==='suspend-b'){
            self::need(count($movements)===1&&$movements[0]['id']===8&&$movements[0]['quantity_before']===20&&$movements[0]['quantity_after']===23,'service_b_chain');
        }else{self::need($movements===[],'service_suspension_no_movement');}
    }

    private static function workerSession(array $facts,array $ready):array
    {
        $mode=explode(',',is_string($facts['strict_mode']??null)?$facts['strict_mode']:'');sort($mode);
        $required=explode(',','ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION');sort($required);
        self::need(($facts['connection_id']??null)===($ready['connection_id']??false)
            &&($facts['database']??null)===self::DATABASE&&($facts['account']??null)===self::ACCOUNT
            &&($facts['read_only']??null)===false&&($facts['isolation']??null)==='REPEATABLE-READ'
            &&$mode===$required&&is_array($facts['clock']??null),'service_worker_session');
        return array_intersect_key($facts,array_flip(['connection_id','database','account','strict_mode','read_only','isolation','clock']));
    }

    private static function error(Throwable $error):array
    {return ['type'=>get_debug_type($error),'fingerprint'=>hash('sha256',$error->getMessage())];}
    private static function childError(mixed $error):?array
    {
        if(!is_array($error)||!in_array($error['type']??null,['Throwable','PDOException'],true)
            ||!is_string($error['fingerprint']??null)||preg_match('/\A[a-f0-9]{64}\z/D',$error['fingerprint'])!==1
            ||!(($error['sqlstate']??null)===null||(is_string($error['sqlstate'])&&preg_match('/\A[A-Z0-9]{5}\z/D',$error['sqlstate'])===1))
            ||!(($error['driver_code']??null)===null||(is_int($error['driver_code'])&&$error['driver_code']>=0))){return null;}
        return array_intersect_key($error,array_flip(['type','fingerprint','sqlstate','driver_code']));
    }
    private static function need(bool $ok,string $code):void{if(!$ok){throw new RuntimeException($code);}}
}
