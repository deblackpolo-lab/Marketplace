<?php

declare(strict_types=1);

namespace Tests\Support;

use Closure;
use PDO;
use PDOException;
use RuntimeException;
use Throwable;

/** Fixed Stage19B integration, not a reusable connection/cancellation service. */
final class Stage19NativeLockAdapter
{
    public const AUTHORITY='owner-attachment-c8e4ffd6-c329-40e0-967e-88ef71fb6c58';
    public const ROOT='C:/Users/Nana Kwadwo/Documents/Marketplace';
    public const HEAD='d01559253c6fc4eca9799e8b5b69073d030491ea';
    public array $audit=[];
    private array $context;
    private ?Closure $authorize, $preserve;
    private bool $attempted=false;
    private bool $inert;
    private ?Closure $live=null;

    public function __construct(private string $contextPath, #[\SensitiveParameter] private string $secret,
        private ?object $observer, private ?object $control, callable $authorize, callable $preserve)
    {
        $this->context=self::guard($contextPath);
        $this->inert=self::databaseDisabled();
        if($this->inert){Stage19NativeLockQualification::assertOffline();}
        else{self::need($observer instanceof PDO && $control instanceof PDO && $observer instanceof \S18ReadPdo
            &&!($control instanceof \S18ReadPdo),'native_pdo_required');}
        $this->authorize=Closure::fromCallable($authorize);$this->preserve=Closure::fromCallable($preserve);
        ($this->authorize)();
        $this->identity($observer,true);$this->identity($control,false);
    }

    /** Pure file/authority checks run before Composer, bootstrap or a connector. */
    public static function guard(string $path):array
    {
        self::need(PHP_SAPI==='cli' && PHP_VERSION_ID>=80400 && PHP_VERSION_ID<80500,'native_php84');
        $real=realpath($path);self::need(is_string($real)&&is_file($real)&&!is_link($real),'native_context_file');
        $directory=str_replace('\\','/',dirname($real));
        self::need(!str_starts_with(strtolower($directory).'/',strtolower(self::ROOT).'/'),'native_private_directory');
        for($cursor=dirname($real);dirname($cursor)!==$cursor;$cursor=dirname($cursor)){self::need(!is_link($cursor),'native_reparse');}
        $context=json_decode((string)file_get_contents($real),true,128,JSON_THROW_ON_ERROR);
        self::need(is_array($context)&&($context['authorization']??null)===self::AUTHORITY
            &&($context['checkpoint']??null)===self::HEAD&&($context['database']??null)==='samass_stage16_auth_test'
            &&($context['native_operations']??null)===true
            &&is_string($context['run_id']??null)&&preg_match('/\A[a-f0-9]{32}\z/D',$context['run_id'])===1
            &&($context['native_context_path']??null)===$directory.'/context.json'
            &&($context['native_bootstrap']??null)===$directory.'/native-bootstrap.php'
            &&($context['worker_directory']??null)===$directory.'/workers','native_context_authority');
        self::need(str_replace('\\','/',(string)realpath($context['worker_directory']))===$context['worker_directory']
            &&!is_link($context['worker_directory']),'native_worker_directory');
        self::need(trim((string)file_get_contents(self::ROOT.'/.git/HEAD'))==='ref: refs/heads/main'
            &&trim((string)file_get_contents(self::ROOT.'/.git/refs/heads/main'))===self::HEAD,'native_checkpoint');
        $pins=$context['source_pins']??null;self::need(is_array($pins)&&$pins!==[],'native_source_pins');
        foreach($pins as $file=>$hash){self::need(is_string($file)&&is_string($hash)&&is_file($file)&&!is_link($file)
            &&hash_file('sha256',$file)===$hash,'native_source_pin');}
        foreach([__FILE__,__DIR__.'/Stage19NativeLockQualification.php',__DIR__.'/stage19-lock-worker.php',$context['native_bootstrap']] as $file){
            self::need(isset($pins[str_replace('\\','/',$file)]),'native_required_pin');
        }
        ksort($pins,SORT_STRING);
        self::need(hash('sha256',json_encode($pins,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE))
            ===($context['source_bundle_sha256']??null),'native_source_bundle');
        $read=static function(string $name)use($directory):array{
            $file=$directory.'/'.$name;self::need(is_file($file)&&!is_link($file)&&is_file($file.'.complete')&&!is_link($file.'.complete'),'native_receipt_incomplete');
            $data=json_decode((string)file_get_contents($file),true,128,JSON_THROW_ON_ERROR);
            self::need(is_array($data),'native_receipt');return $data;
        };
        $bound=static function(array $data)use($context):void{
            foreach(['authorization','checkpoint','database','run_id'] as $key){self::need(($data[$key]??null)===$context[$key],'native_receipt_binding');}
        };
        $approval=$read('owner-approval.json');$bound($approval);
        self::need(($approval['approved']??null)===true&&($approval['native_operations']??null)===true
            &&($approval['host']??null)==='127.0.0.1'&&($approval['port']??null)===3306
            &&($approval['lock_client_id']??null)===225&&($approval['cleanup_authorized']??null)===false
            &&($approval['source_bundle_sha256']??null)===$context['source_bundle_sha256'],'native_owner_approval');
        $review=$read('source-review.json');
        self::need(($review['authorization']??null)===self::AUTHORITY&&($review['run_id']??null)===$context['run_id']
            &&($review['security']??null)==='GO'&&($review['qa']??null)==='GO'
            &&($review['source_bundle_sha256']??null)===$context['source_bundle_sha256'],'native_source_review');
        foreach(['preflight','backup56'] as $phase){$receipt=$read('result-'.$phase.'.json');$bound($receipt);
            self::need(($receipt['status']??null)==='N19_PASS'&&($receipt['action']??null)===$phase,'native_prior_phase');}
        $assessment=$read('assessment.json');$bound($assessment);
        self::need(($assessment['status']??null)==='STAGE19B_READ_ONLY_ASSESSMENT_PASS'
            &&($assessment['database_writes']??null)===false&&($assessment['protected_sections_preserved']??null)===true
            &&($assessment['exclusive_test_window_verified']??null)===true
            &&($read('result-preflight.json')['details']??null)===$assessment,'native_assessment_binding');
        $test=$assessment['databases']['test']??null;
        self::need(is_array($test)&&($test['tables']??null)===21&&($test['columns']??null)===149
            &&($test['full_objects_verified']??null)===true&&is_array($test['counts']??null)&&array_sum($test['counts'])===56
            &&is_array($test['ledger']??null)&&count($test['ledger'])===22
            &&($assessment['scoped_receipt']['full_objects_verified']??null)===false,'native_assessment_records_objects');
        $backup=$read('backup56/verification.json');$bound($backup);
        self::need(($backup['status']??null)==='VERIFIED_PRIVATE_BACKUP'&&($backup['records']??null)===56
            &&($backup['tables']??null)===21&&($backup['migrations']??null)===22
            &&($backup['source_assessment_sha256']??null)===hash_file('sha256',$directory.'/assessment.json')
            &&($read('result-backup56.json')['details']??null)===$backup,'native_backup_identity');
        foreach(['archive.json','primary.json','independent.json'] as $name){$read('backup56/'.$name);
            self::need(($backup['files'][$name]??null)===hash_file('sha256',$directory.'/backup56/'.$name),'native_backup_hash');}
        $intent=$read('intent-qualify.json');$bound($intent);
        self::need(($intent['action']??null)==='qualify'&&glob($directory.'/stop-*.json*')===[]
            &&glob($directory.'/inspection*-stop.json*')===[]&&!file_exists($directory.'/result-qualify.json')
            &&!file_exists($directory.'/result-qualify.json.complete'),'native_once_only_phase');
        return $context;
    }

    public static function databaseDisabled():bool
    {return in_array('pdo',array_map('strtolower',explode(',',(string)ini_get('disable_classes'))),true);}
    public function directory():string{return $this->context['worker_directory'];}
    public function runId():string{return $this->context['run_id'];}
    public function contextPath():string{return $this->contextPath;}
    public function evidenceSource():string{return $this->inert?'guarded-inert':'native';}
    public function workerInput(array $job):array{return $job+['password'=>$this->secret];}
    public function setLiveCheck(callable $live):void{$this->live=Closure::fromCallable($live);}

    public static function claimWorker(array $context,array $job):void
    {
        self::need(($job['run']??null)===$context['run_id']&&in_array($job['role']??null,['holder','waiter'],true)
            &&($job['directory']??null)===$context['worker_directory']&&($job['options']??null)===[],'native_worker_job');
        $parentPath=dirname($context['native_context_path']).'/parent-consumed.json';
        self::need(is_file($parentPath)&&is_file($parentPath.'.complete')&&!is_link($parentPath),'native_parent_claim');
        $parent=json_decode((string)file_get_contents($parentPath),true,16,JSON_THROW_ON_ERROR);
        foreach(['authorization','checkpoint','run_id'] as $key){self::need(($parent[$key]??null)===$context[$key],'native_parent_identity');}
        $claim=fopen($context['worker_directory'].'/worker-consumed-'.$job['role'].'.json','x');
        self::need(is_resource($claim),'native_worker_replay');
        try{self::need(fwrite($claim,json_encode(['run'=>$job['run'],'role'=>$job['role'],'pid'=>getmypid()],JSON_THROW_ON_ERROR))>0
            &&fflush($claim),'native_worker_claim_write');}finally{fclose($claim);}
    }

    public static function verifyWorker(array $context,array $job,object $pdo):void
    {
        $fresh=self::guard($context['native_context_path']);
        self::need($fresh['run_id']===$job['run'],'native_worker_run');
        $claim=json_decode((string)file_get_contents($fresh['worker_directory'].'/worker-consumed-'.$job['role'].'.json'),true,8,JSON_THROW_ON_ERROR);
        self::need(($claim['pid']??null)===getmypid()&&($claim['run']??null)===$job['run'],'native_worker_claim_owner');
        if(self::databaseDisabled()){Stage19NativeLockQualification::assertOffline();}
        else{self::need($pdo instanceof PDO,'native_worker_pdo');}
    }

    public function observe(string $phase,array $sessions):array
    {
        $this->audit['phase']=$phase;
        $this->rememberSessions($sessions);
        $deadline=microtime(true)+2;
        foreach($sessions as $session){$deadline=min($deadline,$session['worker_started']+3,$session['process_started']+4);}
        do{
            // MariaDB 10.4 monitoring-cache refresh needs more than 100ms without a monitoring read.
            if($deadline-microtime(true)<=0.11){break;}
            usleep(110000);
            if(microtime(true)>=$deadline){break;}
            $evidence=$this->collect($phase,$sessions);
            if(microtime(true)>=$deadline){break;}
            $rows=$evidence['transactions'];$ids=array_column($rows,'trx_mysql_thread_id');
            $ready=match($phase){
                'holder'=>count($rows)===1&&($rows[0]['trx_rows_locked']??0)>0,
                'witness','before_cancel'=>count($rows)===2&&count($evidence['waits'])===1&&count($evidence['ownership'])===1,
                'drain'=>count($rows)===1&&!in_array($sessions['waiter']['connection_id'],$evidence['current_session_ids'],true),
                'final'=>$rows===[]&&$evidence['current_session_ids']===[],
                default=>false,
            };
            $this->audit['observations'][$phase]=['source'=>$evidence['source'],'at'=>$evidence['observed_at'],
                'transactions'=>$rows,'current_session_ids'=>$evidence['current_session_ids'],'ready'=>$ready];
            if($ready){return $evidence;}
        }while(microtime(true)<$deadline);
        throw new RuntimeException('native_observation_deadline_'.$phase);
    }

    private function collect(string $phase,array $sessions):array
    {
        $sample=['phase'=>$phase,'query_status'=>'STARTED','started_at'=>microtime(true),'transactions'=>[],
            'waits'=>[],'locks'=>[],'current_session_ids'=>[],'query_sha256'=>[],'exclusive_window'=>false];
        try{
        $observerIdentity=$this->identity($this->observer,true);$controlIdentity=$this->identity($this->control,false);
        $sample['observer']=$observerIdentity;$sample['control']=$controlIdentity;
        $ids=array_column($sessions,'connection_id');self::need($ids!==[]&&count($ids)<=2,'native_owned_sessions');
        foreach($ids as $id){self::need(is_int($id)&&$id>0,'native_positive_connection');}
        self::need(count(array_unique([$observerIdentity['connection_id'],$controlIdentity['connection_id'],...$ids]))===count($ids)+2,'native_distinct_sessions');
        $allowed=[$observerIdentity['connection_id'],$controlIdentity['connection_id'],...$ids];
        $peers=$this->rows($this->observer,'SELECT ID,USER FROM information_schema.PROCESSLIST',[]);
        $sample['peer_connection_ids']=array_slice(array_map(static fn(array $row):int=>(int)$row['ID'],$peers),0,64);
        foreach($peers as $peer){self::need(in_array($peer['USER'],['system user','event_scheduler'],true)
            ||in_array((int)$peer['ID'],$allowed,true),'native_unregistered_peer');}
        $sample['exclusive_window']=true;
        $placeholders=implode(',',array_fill(0,count($ids),'?'));
        $rows=$this->rows($this->observer,'SELECT trx_id,trx_mysql_thread_id,trx_state,trx_requested_lock_id,trx_rows_locked,trx_rows_modified,trx_started FROM information_schema.INNODB_TRX WHERE trx_mysql_thread_id IN ('.$placeholders.') ORDER BY trx_mysql_thread_id',$ids);
        foreach($rows as &$row){$row['trx_id']=(string)$row['trx_id'];foreach(['trx_mysql_thread_id','trx_rows_locked','trx_rows_modified'] as $key){$row[$key]=(int)$row[$key];}}unset($row);
        $sample['transactions']=array_slice($rows,0,4);$sample['transaction_rows_observed']=count($rows);
        $processes=$this->rows($this->observer,'SELECT ID,USER,HOST,DB,COMMAND,INFO FROM information_schema.PROCESSLIST WHERE ID IN ('.$placeholders.') ORDER BY ID',$ids);
        $current=[];$ownership=[];
        foreach($processes as $process){
            $id=(int)$process['ID'];$current[]=$id;
            $sample['current_session_ids']=$current;
            self::need(!in_array($phase,['holder','witness','before_cancel'],true)||($process['USER']==='samass_stage16_test'&&$process['DB']==='samass_stage16_auth_test'
                &&preg_match('/\A(?:127\.0\.0\.1|localhost):[0-9]+\z/D',(string)$process['HOST'])===1),'native_process_identity');
            if(in_array($phase,['witness','before_cancel'],true)&&isset($sessions['waiter'])&&$id===$sessions['waiter']['connection_id']){
                $matching=array_values(array_filter($rows,static fn(array $row):bool=>$row['trx_mysql_thread_id']===$id));
                if(count($matching)===1&&$matching[0]['trx_state']==='LOCK WAIT'){
                    $sql=Stage19NativeLockQualification::lockSql($this->runId(),'waiter');
                    self::need(in_array($process['INFO'],[$sql,str_replace('?','225',$sql),str_replace('?',"'225'",$sql)],true),'native_waiter_query_identity');
                    $sample['query_sha256'][$id]=hash('sha256',$process['INFO']);
                    $ownership[]=array_replace($sessions['waiter'],['transaction'=>$matching[0]['trx_id'],'trx_started'=>$matching[0]['trx_started']]);
                }
            }
        }
        $waits=$locks=[];
        if(count($ids)===2&&in_array($phase,['witness','before_cancel'],true)){
            $bindings=[$sessions['waiter']['connection_id'],$sessions['holder']['connection_id']];
            $waits=$this->rows($this->observer,Stage19LockObserver::WAIT_SQL,$bindings);
            $sample['waits']=array_slice($waits,0,4);
            $locks=$this->rows($this->observer,Stage19LockObserver::LOCK_SQL,$bindings);
            $sample['locks']=array_slice($locks,0,4);
        }
        $sample['query_status']='SUCCESS';$sample['finished_at']=microtime(true);
        $this->recordSample($phase,$sample);
        return ['source'=>$this->evidenceSource(),'phase'=>$phase,'observed_at'=>microtime(true),'exclusive_window'=>true,
            'server'=>['host'=>'King','version'=>'10.4.32-MariaDB','address'=>'127.0.0.1','port'=>3306],
            'database'=>'samass_stage16_auth_test','account'=>'samass_stage16_test@127.0.0.1',
            'observer'=>['connection_id'=>$observerIdentity['connection_id'],'read_only'=>true,'qualified_source'=>'native-read-only-observer'],
            'control'=>['connection_id'=>$controlIdentity['connection_id'],'account'=>$controlIdentity['account']],
            'ownership'=>$ownership,'transactions'=>$rows,'current_session_ids'=>$current,'waits'=>$waits,'locks'=>$locks];
        }catch(Throwable $error){$sample['query_status']='FAILED';$sample['error']=self::safeError($error);
            $sample['finished_at']=microtime(true);$this->recordSample($phase,$sample);throw $error;}
    }

    private function recordSample(string $phase,array $sample):void
    {$this->audit['samples'][$phase]=array_slice([...($this->audit['samples'][$phase]??[]),$sample],-32);}

    public function cancelExact(array $request):array
    {
        self::need(!$this->attempted,'native_cancellation_already_attempted');
        $this->context=self::guard($this->contextPath);($this->authorize)();
        self::need(($request['operation']??null)==='KILL CONNECTION'&&($request['role']??null)==='waiter'
            &&($request['run']??null)===$this->runId()&&is_int($request['connection_id']??null)&&$request['connection_id']>0,
            'native_cancellation_request');
        $sessions=$this->audit['sessions']??null;self::need(is_array($sessions),'native_cancellation_sessions');
        self::need($this->live!==null&&($this->live)()===true,'native_owned_workers_not_live');
        $fresh=$this->observe('before_cancel',$sessions);
        self::need(count($fresh['ownership'])===1,'native_cancellation_ownership');
        self::need(($request['control_connection_id']??null)===$fresh['control']['connection_id'],'native_control_changed_identity');
        foreach($sessions['waiter'] as $key=>$value){self::need(($request[$key]??null)===$value
            &&($fresh['ownership'][0][$key]??null)===$value,'native_cancellation_changed_identity');}
        $witness=new Stage19LockObserver($sessions['holder']['connection_id'],$sessions['waiter']['connection_id'],$fresh['observer']['connection_id'],true);
        $witness->holderAcquired($sessions['holder']['transaction']);$witness->waiterStarted();
        self::need($witness->observe($fresh)&&$witness->receipt()['waiter_transaction']===$sessions['waiter']['transaction'],'native_cancellation_witness');
        $this->identity($this->control,false);
        self::need(($this->live)()===true,'native_owned_workers_not_live');
        $this->attempted=true;$this->audit['cancellation']=['attempted'=>true,'connection_id'=>$request['connection_id'],'issued'=>false];
        try{
            self::need($this->control->exec('KILL CONNECTION '.$request['connection_id'])===0,'native_kill_outcome');
            $this->audit['cancellation']['issued']=true;
        }catch(Throwable $error){$this->audit['cancellation']['error']=self::safeError($error);throw $error;}
        return ['operation'=>'KILL CONNECTION','connection_id'=>$request['connection_id'],'issued'=>true];
    }

    public function rememberSessions(array $sessions):void{$this->audit['sessions']=$sessions;}
    public function preserved():bool{return ($this->preserve)()===true;}
    public function close():void{$this->observer=null;$this->control=null;$this->authorize=null;$this->preserve=null;$this->live=null;$this->secret='';}
    public static function error(Throwable $error):array{return self::safeError($error);}

    /** A code is only an expected-disconnect candidate; caller intent and independent drain are still required. */
    public static function expectedDisconnect(Throwable $error):bool
    {
        if(!$error instanceof PDOException){return false;}
        return in_array([$error->errorInfo[0]??null,$error->errorInfo[1]??null],
            [['HY000',2006],['HY000',2013],['70100',1317]],true);
    }

    private function identity(?object $pdo,bool $observer):array
    {
        self::need(is_object($pdo),'native_connection_closed');
        $row=$this->rows($pdo,'SELECT DATABASE() AS db,CURRENT_USER() AS account,CURRENT_ROLE() AS active_role,@@hostname AS host,@@port AS port,VERSION() AS version,CONNECTION_ID() AS connection_id,@@SESSION.tx_read_only AS readonly,@@SESSION.tx_isolation AS isolation,@@SESSION.sql_mode AS mode',[])[0]??[];
        self::need(($row['host']??null)==='King'&&(int)($row['port']??0)===3306&&($row['version']??null)==='10.4.32-MariaDB'
            &&array_key_exists('active_role',$row)&&$row['active_role']===null&&($row['isolation']??null)==='REPEATABLE-READ'
            &&(int)($row['readonly']??-1)===($observer?1:0)
            &&$pdo->getAttribute(PDO::ATTR_CONNECTION_STATUS)==='127.0.0.1 via TCP/IP','native_session_identity');
        $mode=explode(',',(string)($row['mode']??''));sort($mode);
        $required=explode(',','ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION');sort($required);
        self::need($mode===$required,'native_strict_session');
        self::need($observer?hash('sha256',(string)($row['account']??''))==='0a44f8735cbc275f1efcdf43159dcd20e54a1c994d0daeb92d04c389078057b5'
            :($row['account']??null)==='samass_stage16_test@127.0.0.1'&&($row['db']??null)==='samass_stage16_auth_test','native_account');
        return ['connection_id'=>(int)$row['connection_id'],'account'=>$row['account'],'database'=>$row['db'],
            'read_only'=>(int)$row['readonly']===1,'isolation'=>$row['isolation'],'strict_mode_sha256'=>hash('sha256',implode(',',$mode)),
            'host'=>$row['host'],'port'=>(int)$row['port'],'version'=>$row['version'],'transport'=>'127.0.0.1 via TCP/IP'];
    }
    private function rows(object $pdo,string $sql,array $bindings):array{$statement=$pdo->prepare($sql);$statement->execute($bindings);return $statement->fetchAll(2);}
    private static function safeError(Throwable $error):array{
        $state=$error instanceof PDOException?($error->errorInfo[0]??null):null;$driver=$error instanceof PDOException?($error->errorInfo[1]??null):null;
        return ['type'=>$error instanceof PDOException?'PDOException':'Throwable','fingerprint'=>hash('sha256',$error->getMessage()),
            'sqlstate'=>is_string($state)&&preg_match('/\A[A-Z0-9]{5}\z/D',$state)===1?$state:null,
            'driver_code'=>is_int($driver)&&$driver>=0?$driver:null];}
    private static function need(bool $condition,string $reason):void{if(!$condition){throw new RuntimeException($reason);}}
}
