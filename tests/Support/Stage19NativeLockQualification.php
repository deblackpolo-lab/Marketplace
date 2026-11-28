<?php

declare(strict_types=1);

namespace Tests\Support;

use Closure;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;

final class Stage19SyntheticConnectionClosed extends RuntimeException {}

/** Fixed offline/native Stage19B qualification; native authority comes from the guarded adapter. */
final class Stage19NativeLockQualification
{
    public const DATABASE = 'samass_stage16_auth_test';
    public const ACCOUNT = 'samass_stage16_test@127.0.0.1';
    public const NETWORK = 'mysqli_connect,mysqli_real_connect,pg_connect,pg_pconnect,oci_connect,oci_pconnect,odbc_connect,odbc_pconnect,sqlite_open,sqlite_popen,sqlsrv_connect,fsockopen,pfsockopen,stream_socket_client,stream_socket_server,socket_create,socket_connect,curl_init,curl_exec,curl_multi_init,curl_multi_exec';
    public array $report = ['status'=>'FAIL','native_qualified'=>false,'events'=>[],'secondary'=>[],'workers'=>[],'processes_closed'=>false];
    private array $processes = [], $sessions = [], $buffers = [], $frames = [], $sizes = [], $workerIdentities = [], $stderrBuffers=[];
    private string $run;
    private Closure $observe, $cancel, $preserved;
    private bool $attempted=false;

    public function __construct(private string $directory, callable $observe, callable $cancel,
        callable $preserved, private array $syntheticOptions = [], private ?Stage19NativeLockAdapter $native=null)
    {
        if($native===null){self::assertOffline();}else{Stage19NativeLockAdapter::guard($native->contextPath());}
        self::need(is_dir($directory) && realpath($directory) !== false && !is_link($directory), 'private_directory');
        for($path=$directory;dirname($path)!==$path;$path=dirname($path)){self::need(!is_link($path),'reparse_directory');}
        $root = strtolower(str_replace('\\','/',dirname(__DIR__,2)));
        self::need(!str_starts_with(strtolower(str_replace('\\','/',(string)realpath($directory))).'/', $root.'/')
            && count(scandir($directory)) === 2, 'empty_external_directory');
        self::need(function_exists('proc_open') && (PHP_OS_FAMILY !== 'Windows' || function_exists('exec')), 'process_cleanup_unavailable');
        $this->run = $native?->runId()??bin2hex(random_bytes(16));
        $this->observe = Closure::fromCallable($observe); $this->cancel = Closure::fromCallable($cancel);
        $this->preserved = Closure::fromCallable($preserved);
        if($native!==null){$native->setLiveCheck(function():bool{
            foreach($this->processes as $role=>$process){
                if(!$process->isRunning()||$process->getPid()!==$this->sessions[$role]['process_pid']
                    ||$process->getStartTime()!==$this->sessions[$role]['process_started']){return false;}
            }return count($this->processes)===2;
        });}
    }

    public static function native(Stage19NativeLockAdapter $adapter):self
    {return new self($adapter->directory(),$adapter->observe(...),$adapter->cancelExact(...),$adapter->preserved(...),[],$adapter);}

    public static function assertOffline(): void
    {
        self::need(PHP_SAPI === 'cli' && PHP_VERSION_ID >= 80400 && PHP_VERSION_ID < 80500, 'php84_cli_required');
        $classes = array_map('strtolower',explode(',',(string)ini_get('disable_classes')));
        foreach (['pdo','mysqli','sqlite3'] as $class) { self::need(in_array($class,$classes,true), 'database_classes_not_disabled'); }
        $disabled=explode(',',(string)ini_get('disable_functions'));
        foreach (explode(',',self::NETWORK) as $function) { self::need(in_array($function,$disabled,true) && !function_exists($function), 'network_not_disabled'); }
        self::need(!filter_var(ini_get('allow_url_fopen'),FILTER_VALIDATE_BOOLEAN), 'remote_streams_enabled');
    }

    public static function lockSql(string $run, string $role): string
    {
        self::need(preg_match('/\A[a-f0-9]{32}\z/D',$run) === 1 && in_array($role,['holder','waiter'],true), 'query_identity');
        return '/* samass-stage19:'.$run.':'.$role.' */ SELECT id FROM client WHERE id=? FOR UPDATE';
    }

    public static function publish(string $directory, string $name, array $data): void
    {
        self::need(in_array($name,['pin_holder','cancel','cancel_intent','release','abort_waiter','abort_holder'],true), 'signal_name');
        $path = $directory.'/'.$name.'.json'; self::need(!file_exists($path), 'signal_replay');
        $temporary = tempnam($directory,'.stage19-'); self::need(is_string($temporary), 'signal_create');
        $bytes = json_encode($data,JSON_THROW_ON_ERROR);
        self::need(strlen($bytes) <= 4096 && file_put_contents($temporary,$bytes,LOCK_EX) === strlen($bytes)
            && rename($temporary,$path), 'signal_publication');
    }

    public function run(): array
    {
        self::need(!$this->attempted,'qualification_already_attempted'); $this->attempted=true;
        $phase = 'holder'; $primary = null;
        try {
            $this->start('holder'); $this->await('holder','locked');
            $this->report['events'][] = 'holder_locked';
            $holderEvidence=$this->observation('holder'); $row=$holderEvidence['transactions'][0]??null;
            self::need(count($holderEvidence['transactions'])===1 && is_array($row)
                && ($row['trx_mysql_thread_id']??null)===$this->sessions['holder']['connection_id']
                && is_string($row['trx_id']??null) && preg_match('/\A[1-9][0-9]{0,39}\z/D',$row['trx_id'])===1
                && is_string($row['trx_started']??null) && ($row['trx_state']??null)==='RUNNING'
                && ($row['trx_rows_locked']??0)>0 && ($row['trx_rows_modified']??null)===0
                && $this->processes['holder']->isRunning(),'holder_observer_metadata');
            $this->sessions['holder'] += ['transaction'=>$row['trx_id'],'trx_started'=>$row['trx_started']];
            self::publish($this->directory,'pin_holder',array_intersect_key($this->sessions['holder'],
                array_flip(['run','connection_id','worker_pid','query_sha256','transaction','trx_started'])));
            $this->report['events'][]='holder_observer_pinned';
            $phase = 'waiter'; $this->start('waiter'); $this->await('waiter','started');
            $this->report['events'][] = 'waiter_started';
            $phase = 'witness'; $witness = $this->observation('witness');
            $proof = $this->witness($witness);
            $this->sessions['waiter'] += ['transaction'=>$proof['waiter_transaction'],
                'trx_started'=>$witness['ownership'][0]['trx_started']];
            $this->report['events'][] = 'witness_verified';
            $phase = 'before_cancel'; $fresh = $this->observation('before_cancel');
            self::need($fresh['observed_at'] > $witness['observed_at'], 'stale_ownership');
            $freshProof = $this->witness($fresh);
            self::need($freshProof['waiter_transaction'] === $proof['waiter_transaction'], 'reused_transaction');
            self::need(count($fresh['ownership']) === 1, 'ambiguous_ownership');
            $owner = $fresh['ownership'][0];
            self::need($fresh['current_session_ids']===array_column($this->sessions,'connection_id'),'current_worker_sessions');
            foreach ($this->sessions['waiter'] as $key=>$value) { self::need(($owner[$key] ?? null) === $value, 'waiter_ownership_mismatch'); }
            foreach ($this->processes as $process) { self::need($process->isRunning(), 'worker_not_alive'); }
            $phase = 'cancel';
            $request = ['operation'=>'KILL CONNECTION','server'=>$fresh['server'],
                'control_connection_id'=>$fresh['control']['connection_id']] + $owner;
            self::publish($this->directory,'cancel_intent',$request);
            $reply = ($this->cancel)($request);
            self::need($reply === ['operation'=>'KILL CONNECTION','connection_id'=>$owner['connection_id'],'issued'=>true], 'connection_cancellation_required');
            $this->report['events'][] = 'owned_connection_cancelled';
            $phase = 'drain'; $this->await('waiter','cancelled'); $this->finish('waiter');
            $drain = $this->observation('drain'); $rows = $drain['transactions'];
            self::need($drain['current_session_ids'] === [$this->sessions['holder']['connection_id']]
                && count($rows) === 1 && $rows[0]['trx_mysql_thread_id'] === $this->sessions['holder']['connection_id']
                && $rows[0]['trx_id'] === $this->sessions['holder']['transaction'] && $rows[0]['trx_state'] === 'RUNNING'
                && $rows[0]['trx_requested_lock_id'] === null && $rows[0]['trx_rows_locked'] > 0
                && $rows[0]['trx_rows_modified'] === 0 && $this->processes['holder']->isRunning(), 'independent_drain_missing');
            // INNODB_LOCKS need not expose an uncontested holder after its waiter disappears.
            // The witness pins the target lock; the same live transaction must retain locks.
            $this->report['events'][] = 'waiter_drained_holder_continuous';
            $phase = 'holder_rollback'; self::publish($this->directory,'release',['run'=>$this->run]);
            $ack = $this->await('holder','rolled_back');
            $this->report['holder_rollback_ack']=self::safeAcknowledgement($ack);
            self::need(($ack['rollback_acknowledged'] ?? null) === true && ($ack['in_transaction'] ?? null) === false
                && ($ack['mode'] ?? null) === 'normal' && ($ack['transaction'] ?? null) === $this->sessions['holder']['transaction'], 'holder_rollback_missing');
            $this->finish('holder'); $this->report['events'][] = 'holder_rollback_acknowledged';
            $phase = 'preservation'; $final = $this->observation('final');
            self::need($final['transactions'] === [] && $final['current_session_ids'] === []
                && ($this->preserved)() === true, 'preservation_failed');
            $this->report['events'][] = 'preservation_verified';
            $this->report['native_qualified']=$this->native!==null&&$this->native->evidenceSource()==='native';
            $this->report['status'] = 'PASS';
        } catch (Throwable $error) {
            $primary = $error; $this->report['failed_phase'] = $phase;
            $this->report['primary'] = self::error($error);
        } finally {
            foreach (['waiter','holder'] as $role) {
                if (!isset($this->processes[$role])) { continue; }
                $process = $this->processes[$role];
                $closed=false; $exitCode=null;
                try {
                    if ($process->isRunning()) {
                        if (!file_exists($this->directory.'/abort_'.$role.'.json')) { self::publish($this->directory,'abort_'.$role,['run'=>$this->run]); }
                        $deadline = microtime(true)+1;
                        while ($process->isRunning() && microtime(true)<$deadline) { usleep(10000); }
                        if ($process->isRunning()) { $process->stop(0.2); }
                    }
                    $closed=!$process->isRunning();
                    self::need($closed,'owned_process_not_closed');
                    $exitCode=$process->getExitCode();
                    $this->read($role);
                    if ($primary !== null && $role === 'holder' && isset($this->frames[$role]['locked'])
                        && !in_array('holder_rollback_acknowledged',$this->report['events'],true)) {
                        $ack=$this->frames[$role]['aborted']??null;
                        if(is_array($ack)){$this->report['holder_rollback_ack']=self::safeAcknowledgement($ack);}
                        $this->report['failure_holder_rollback_acknowledged']=is_array($ack)
                            && ($ack['rollback_acknowledged']??null)===true && ($ack['in_transaction']??null)===false
                            && ($ack['transaction']??null)===($this->sessions[$role]['transaction']??null);
                        self::need($this->report['failure_holder_rollback_acknowledged'], 'failure_rollback_acknowledgement_missing');
                    }
                } catch (Throwable $secondary) { $this->report['secondary'][] = self::error($secondary); }
                $this->report['workers'][$role] = ['owned_process_pid'=>$this->sessions[$role]['process_pid'] ?? null,
                    'worker_pid'=>$this->sessions[$role]['worker_pid'] ?? null,'closed'=>$closed,'exit_code'=>$exitCode];
                $this->report['failure_events'][]=$role.($closed?'_closed':'_closure_unverified');
            }
            $this->report['processes_closed'] = array_filter($this->report['workers'],static fn(array $worker):bool=>!$worker['closed']) === [];
            if ($this->report['secondary'] !== [] || !$this->report['processes_closed']) { $this->report['status'] = 'FAIL';$this->report['native_qualified']=false; }
            if($this->native!==null){
                $this->report['native_evidence']=$this->native->audit;
                try{$this->native->close();}catch(Throwable $secondary){$this->report['secondary'][]=self::error($secondary);
                    $this->report['status']='FAIL';$this->report['native_qualified']=false;}
            }
        }
        if ($primary !== null) { throw $primary; }
        self::need($this->report['status'] === 'PASS', 'teardown_failed');
        return $this->report;
    }

    private function start(string $role): void
    {
        $environment = array_fill_keys(array_keys(getenv()+$_ENV+$_SERVER),false);
        foreach (['SystemRoot','WINDIR','ComSpec'] as $key) { $value=getenv($key); if(is_string($value)){$environment[$key]=$value;} }
        $environment['PATH'] = 'C:\\Windows\\System32'; $environment['TEMP'] = $environment['TMP'] = $this->directory;
        $command = [PHP_BINARY];
        if($this->native===null){$command[]='-n';}
        array_push($command,'-d','disable_classes='.($this->native!==null&&!Stage19NativeLockAdapter::databaseDisabled()?'mysqli,SQLite3':'PDO,mysqli,SQLite3'),'-d','allow_url_fopen=0',
            '-d','disable_functions='.self::NETWORK.',proc_open,popen,exec,shell_exec,system,passthru',
            '-d','sys_temp_dir='.$this->directory,__DIR__.'/stage19-lock-worker.php',$this->native===null?'--synthetic':'--native');
        if($this->native!==null){$command[]=$this->native->contextPath();}
        $job = ['run'=>$this->run,'role'=>$role,'directory'=>$this->directory,
            'options'=>$this->syntheticOptions[$role] ?? []];
        if($this->native!==null){$job=$this->native->workerInput($job);}
        $process = new Process($command,dirname(__DIR__,2),$environment,json_encode($job,JSON_THROW_ON_ERROR),4);
        $this->processes[$role] = $process; $this->buffers[$role]=''; $this->frames[$role]=[]; $this->sizes[$role]=0;$this->stderrBuffers[$role]='';
        $process->start();
        $ready = $this->await($role,'ready');
        $this->sessions[$role] = ['run'=>$this->run,'role'=>$role,'connection_id'=>$ready['connection_id'],
            'worker_pid'=>$ready['worker_pid'],'worker_started'=>$ready['worker_started'],
            'process_pid'=>$process->getPid(),'process_started'=>$process->getStartTime(),
            'account'=>self::ACCOUNT,'database'=>self::DATABASE,'query_sha256'=>hash('sha256',self::lockSql($this->run,$role))];
        self::need($ready['account'] === self::ACCOUNT && $ready['database'] === self::DATABASE
            && $ready['query_sha256'] === $this->sessions[$role]['query_sha256'] && $ready['worker_pid'] > 0
            && $ready['worker_started'] >= $process->getStartTime(), 'worker_identity');
        if ($role === 'waiter') { self::need($ready['connection_id'] !== $this->sessions['holder']['connection_id']
            && $ready['worker_pid'] !== $this->sessions['holder']['worker_pid']
            && $process->getPid() !== $this->sessions['holder']['process_pid'], 'duplicate_worker_identity'); }
    }

    private function await(string $role, string $event): array
    {
        $deadline = microtime(true)+2;
        do {
            $running = $this->processes[$role]->isRunning(); $this->read($role);
            if (isset($this->frames[$role][$event])) { return $this->frames[$role][$event]; }
            self::need($running, 'worker_terminated_before_'.$event);
            $this->processes[$role]->checkTimeout(); usleep(10000);
        } while (microtime(true)<$deadline);
        throw new RuntimeException('worker_deadline_'.$event);
    }

    private function read(string $role): void
    {
        $process = $this->processes[$role];
        $stderr=$process->getIncrementalErrorOutput();
        if($stderr!==''&&$this->native!==null){
            $this->stderrBuffers[$role].=$stderr;
            self::need(strlen($this->stderrBuffers[$role])<=8192,'worker_stderr_limit');
            $failure=json_decode($this->stderrBuffers[$role],true,8);
            if(is_array($failure)&&($failure['status']??null)==='NATIVE_WORKER_STOP'&&is_array($failure['error']??null)){
                $safe=$failure['error'];
                if(in_array($safe['type']??null,['PDOException','Throwable'],true)&&is_string($safe['fingerprint']??null)
                    &&preg_match('/\A[a-f0-9]{64}\z/D',$safe['fingerprint'])===1
                    &&(($safe['sqlstate']??null)===null||(is_string($safe['sqlstate'])&&preg_match('/\A[A-Z0-9]{5}\z/D',$safe['sqlstate'])===1))
                    &&(($safe['driver_code']??null)===null||(is_int($safe['driver_code'])&&$safe['driver_code']>=0))){
                    $this->report['worker_entry_errors'][$role]=array_intersect_key($safe,array_flip(['type','fingerprint','sqlstate','driver_code']));
                }
            }
        }
        self::need($stderr === '', 'worker_stderr');
        $bytes = $process->getIncrementalOutput(); $this->sizes[$role] += strlen($bytes);
        self::need($this->sizes[$role] <= 8192, 'worker_output_limit');
        $this->buffers[$role] .= $bytes;
        while (($end = strpos($this->buffers[$role],"\n")) !== false) {
            $line = substr($this->buffers[$role],0,$end); $this->buffers[$role] = substr($this->buffers[$role],$end+1);
            $frame = json_decode($line,true,16,JSON_THROW_ON_ERROR);
            self::need(is_array($frame) && ($frame['run'] ?? null) === $this->run && ($frame['role'] ?? null) === $role
                && in_array($frame['event'] ?? null,['ready','started','locked','cancelled','rolled_back','aborted','failed'],true)
                && !isset($this->frames[$role][$frame['event']]), 'worker_frame');
            $identity=array_intersect_key($frame,array_flip(['run','role','worker_pid','worker_started','connection_id','account','database','query_sha256']));
            if($frame['event']==='ready'){$this->workerIdentities[$role]=$identity;}
            self::need(isset($this->workerIdentities[$role]) && $identity===$this->workerIdentities[$role], 'worker_frame_identity');
            if($frame['event']==='failed'){
                $fingerprint=$frame['error_sha256']??null; $secondary=$frame['secondary']??[];
                self::need(is_string($fingerprint) && preg_match('/\A[a-f0-9]{64}\z/D',$fingerprint)===1
                    && is_array($secondary) && array_is_list($secondary) && count($secondary)<=2,'worker_error_frame');
                foreach($secondary as $failure){
                    self::need(is_array($failure) && array_keys($failure)===['stage','fingerprint']
                        && in_array($failure['stage'],['cancel_validation','transaction_cleanup'],true)
                        && is_string($failure['fingerprint']) && preg_match('/\A[a-f0-9]{64}\z/D',$failure['fingerprint'])===1,
                        'worker_secondary_frame');
                }
                $this->report['worker_errors'][$role]=['error_sha256'=>$fingerprint,'secondary'=>$secondary];
            }
            $this->frames[$role][$frame['event']]=$frame;
            if($this->native!==null&&isset($frame['native_error'])){
                $safe=self::nativeError($frame['native_error']);self::need($safe!==null,'native_error_frame');
                if($frame['event']==='cancelled'){
                    self::need($safe['type']==='PDOException'&&in_array([$safe['sqlstate'],$safe['driver_code']],
                        [['HY000',2006],['HY000',2013],['70100',1317]],true),'native_disconnect_frame');
                    $this->report['worker_disconnects'][$role]=$safe;
                }else{$this->report['worker_errors'][$role]['native_error']=$safe;}
            }
            if($this->native!==null&&$frame['event']==='cancelled'){self::need(isset($this->report['worker_disconnects'][$role]),'native_disconnect_frame_missing');}
        }
    }

    private function finish(string $role): void
    {
        $process = $this->processes[$role]; $process->wait(); $this->read($role);
        self::need($process->getExitCode() === 0 && $this->buffers[$role] === '', 'worker_exit');
    }

    private function observation(string $phase): array
    {
        $evidence = ($this->observe)($phase,$this->sessions);
        self::need(($evidence['source'] ?? null) === ($this->native?->evidenceSource()??'synthetic') && ($evidence['phase']??null)===$phase
            && ($evidence['exclusive_window'] ?? null) === true
            && ($evidence['database'] ?? null) === self::DATABASE && ($evidence['account'] ?? null) === self::ACCOUNT
            && ($evidence['server'] ?? null) === ['host'=>'King','version'=>'10.4.32-MariaDB','address'=>'127.0.0.1','port'=>3306]
            && is_float($evidence['observed_at'] ?? null) && microtime(true)-$evidence['observed_at'] >= 0
            && microtime(true)-$evidence['observed_at'] < 1, 'observation_identity_or_freshness');
        $observer=$evidence['observer']??[]; $control=$evidence['control']??[];
        self::need(($observer['read_only'] ?? null) === true && ($observer['qualified_source'] ?? null) === ($this->native===null?'synthetic-read-only-observer':'native-read-only-observer')
            && ($control['account'] ?? null) === self::ACCOUNT && is_int($observer['connection_id']??null)
            && is_int($control['connection_id']??null) && min($observer['connection_id'],$control['connection_id']) > 0
            && count(array_unique([$observer['connection_id'],$control['connection_id'],
                ...array_column($this->sessions,'connection_id')])) === count($this->sessions)+2,
            'observer_control_identity');
        return $evidence;
    }

    private function witness(array $evidence): array
    {
        $observer = new Stage19LockObserver($this->sessions['holder']['connection_id'],$this->sessions['waiter']['connection_id'],
            $evidence['observer']['connection_id'],true);
        $observer->holderAcquired($this->sessions['holder']['transaction']); $observer->waiterStarted();
        self::need($observer->observe($evidence), 'missing_witness');
        return $observer->receipt();
    }

    public static function worker(object $pdo, array $job, ?array $nativeContext=null): void
    {
        if($nativeContext===null){self::assertOffline();}else{Stage19NativeLockAdapter::verifyWorker($nativeContext,$job,$pdo);}
        $role=$job['role']; $run=$job['run']; $directory=$job['directory'];
        $connection=$pdo->query('SELECT CONNECTION_ID() AS connection_id, CURRENT_USER() AS account, DATABASE() AS `database`')->fetch();
        self::need(is_array($connection) && (is_int($connection['connection_id']??null)||is_string($connection['connection_id']??null))
            && preg_match('/\A[1-9][0-9]{0,9}\z/D',(string)$connection['connection_id'])===1
            && ($connection['account']??null)===self::ACCOUNT && ($connection['database']??null)===self::DATABASE,'worker_connection_identity');
        $identity=['run'=>$run,'role'=>$role,'worker_pid'=>getmypid(),'worker_started'=>microtime(true),
            'connection_id'=>(int)$connection['connection_id'],'account'=>$connection['account'],'database'=>$connection['database'],
            'query_sha256'=>hash('sha256',self::lockSql($run,$role))];
        $emit=static function(string $event,array $data=[])use($identity):void{echo json_encode($identity+['event'=>$event]+$data,JSON_THROW_ON_ERROR)."\n";flush();};
        $signal=static function(string $name)use($directory,$run,$identity):bool{
            $path=$directory.'/'.$name.'.json'; if(!is_file($path)){return false;}
            $value=json_decode((string)file_get_contents($path),true,8,JSON_THROW_ON_ERROR);
            return ($value['run']??null)===$run && ($name!=='cancel'||($value['connection_id']??null)===$identity['connection_id']);
        };
        $emit('ready');
        if(($job['options']['exit_early']??false)===true){exit(255);}
        $rollbackAttempted=false; $transaction=null;
        try {
            self::need($pdo->beginTransaction(), 'worker_begin'); $emit('started');
            $statement=$pdo->prepare(self::lockSql($run,$role)); $statement->execute([225]);
            self::need((int)$statement->fetchColumn()===225,'wrong_lock_row');
            self::need($role==='holder','waiter_unexpected_acquisition');
            // MariaDB10.4 requires PROCESS for INNODB_TRX. Only the qualified observer reads it.
            $emit('locked');
            if(($job['options']['exit_after_lock']??false)===true){exit(255);}
            $deadline=microtime(true)+3;
            while(!$signal('release') && !$signal('abort_holder') && microtime(true)<$deadline){usleep(10000);}
            self::need($signal('release')||$signal('abort_holder'),'holder_deadline');
            $mode=$signal('abort_holder')?'failure':'normal';
            $pinPath=$directory.'/pin_holder.json';
            if(is_file($pinPath)){
                $pin=json_decode((string)file_get_contents($pinPath),true,8,JSON_THROW_ON_ERROR);
                foreach(['run','connection_id','worker_pid','query_sha256'] as $key){self::need(($pin[$key]??null)===$identity[$key],'holder_pin_identity');}
                self::need(is_string($pin['transaction']??null)&&preg_match('/\A[1-9][0-9]{0,39}\z/D',$pin['transaction'])===1,'holder_pin_transaction');
                $transaction=$pin['transaction'];
            }
            self::need($mode==='failure'||$transaction!==null,'holder_pin_missing');
            $rollbackAttempted=true; $ack=$pdo->rollBack(); $active=$pdo->inTransaction();
            $emit($mode==='failure'?'aborted':'rolled_back',['mode'=>$mode,'transaction'=>$transaction,
                'rollback_acknowledged'=>$ack,'in_transaction'=>$active]);
            self::need($ack && !$active,'worker_rollback_failed');
        } catch(Throwable $error) {
            $secondary=[];
            $expectedClosed=$nativeContext===null?$error instanceof Stage19SyntheticConnectionClosed:Stage19NativeLockAdapter::expectedDisconnect($error);
            if($expectedClosed && $role==='waiter'){
                try{
                    if($nativeContext===null){self::need($signal('cancel'),'cancel_signal_missing');}
                    self::need(is_file($directory.'/cancel_intent.json'),'cancel_intent_missing');
                    $intent=json_decode((string)file_get_contents($directory.'/cancel_intent.json'),true,16,JSON_THROW_ON_ERROR);
                    foreach(['run','role','worker_pid','worker_started','connection_id','account','database','query_sha256'] as $key){
                        self::need(($intent[$key]??null)===$identity[$key],'cancel_intent_identity');
                    }
                    self::need(($intent['operation']??null)==='KILL CONNECTION','cancel_intent_operation');
                    // Disconnected PDO state is not rollback proof. Only the observer proves drain.
                    $details=['connection_closed'=>true,'rollback_acknowledged'=>null];
                    if($nativeContext!==null){$details['native_error']=Stage19NativeLockAdapter::error($error);}
                    $emit('cancelled',$details); return;
                }catch(Throwable $failure){
                    $secondary[]=['stage'=>'cancel_validation','fingerprint'=>hash('sha256',$failure->getMessage())];
                }
            }
            if(!$rollbackAttempted && !$expectedClosed){
                try{
                    if($pdo->inTransaction()){
                        $ack=$pdo->rollBack(); $active=$pdo->inTransaction();
                        $emit('aborted',['mode'=>'failure','transaction'=>$transaction,
                            'rollback_acknowledged'=>$ack,'in_transaction'=>$active]);
                        self::need($ack && !$active,'worker_rollback_failed');
                    }
                }catch(Throwable $failure){
                    $secondary[]=['stage'=>'transaction_cleanup','fingerprint'=>hash('sha256',$failure->getMessage())];
                }
            }
            $details=['error_sha256'=>hash('sha256',$error->getMessage()),'secondary'=>$secondary];
            if($nativeContext!==null){$details['native_error']=Stage19NativeLockAdapter::error($error);}
            $emit('failed',$details); exit(2);
        }
    }

    private static function safeAcknowledgement(array $ack):array
    {
        return array_intersect_key($ack,array_flip(['run','role','worker_pid','worker_started','connection_id',
            'account','database','query_sha256','event','mode','transaction','rollback_acknowledged','in_transaction']))
            +['recorded_at'=>microtime(true)];
    }
    private static function error(Throwable $error): array { return ['type'=>get_debug_type($error),'fingerprint'=>hash('sha256',$error->getMessage())]; }
    private static function nativeError(mixed $error):?array
    {
        if(!is_array($error)||!in_array($error['type']??null,['PDOException','Throwable'],true)
            ||!is_string($error['fingerprint']??null)||preg_match('/\A[a-f0-9]{64}\z/D',$error['fingerprint'])!==1
            ||!(($error['sqlstate']??null)===null||(is_string($error['sqlstate'])&&preg_match('/\A[A-Z0-9]{5}\z/D',$error['sqlstate'])===1))
            ||!(($error['driver_code']??null)===null||(is_int($error['driver_code'])&&$error['driver_code']>=0))){return null;}
        return array_intersect_key($error,array_flip(['type','fingerprint','sqlstate','driver_code']));
    }
    private static function need(bool $condition,string $reason): void { if(!$condition){throw new RuntimeException($reason);} }
}
