<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Symfony\Component\Process\Process;
use Tests\Support\Stage19NativeLockQualification;
use Tests\Support\Stage19NativeLockAdapter;
use Throwable;

final class Stage19NativeLockQualificationTest extends TestCase
{
    #[DataProvider('invalidWorkerIdentityRows')]
    public function test_worker_identity_query_quotes_database_and_keeps_pretransaction_guards(array $row): void
    {
        // This independent contract catches the actual SQL emitted by worker().
        // The double neither parses SQL nor constructs a native PDO connection.
        $expectedSql = 'SELECT CONNECTION_ID() AS connection_id, CURRENT_USER() AS account, DATABASE() AS `database`';
        $pdo = new class($row, $expectedSql) {
            public array $queries = [];
            public int $beginCalls = 0;
            public function __construct(private array $row, private string $expectedSql) {}
            public function query(string $sql): object
            {
                $this->queries[] = $sql;
                if ($sql !== $this->expectedSql) {
                    throw new RuntimeException('qa_unquoted_identity_alias');
                }
                return new class($this->row) {
                    public function __construct(private array $row) {}
                    public function fetch(): array { return $this->row; }
                };
            }
            public function beginTransaction(): bool
            {
                $this->beginCalls++;
                throw new RuntimeException('qa_unexpected_begin');
            }
        };
        $caught = null;
        try {
            Stage19NativeLockQualification::worker($pdo, [
                'run'=>str_repeat('a', 32), 'role'=>'holder',
                'directory'=>sys_get_temp_dir(), 'options'=>[],
            ]);
        } catch (Throwable $error) {
            $caught = $error;
        }
        self::assertSame(0, $pdo->beginCalls);
        self::assertCount(1, $pdo->queries);
        self::assertInstanceOf(RuntimeException::class, $caught);
        self::assertSame($expectedSql, $pdo->queries[0]);
        self::assertSame('worker_connection_identity', $caught->getMessage());
    }

    public static function invalidWorkerIdentityRows(): array
    {
        $valid = ['connection_id'=>101, 'account'=>'samass_stage16_test@127.0.0.1',
            'database'=>'samass_stage16_auth_test'];
        return [
            'wrong account'=>[array_replace($valid, ['account'=>'other@localhost'])],
            'wrong database'=>[array_replace($valid, ['database'=>'samassmarketdb'])],
            'invalid connection'=>[array_replace($valid, ['connection_id'=>0])],
        ];
    }

    public function test_native_entry_refuses_before_autoload(): void
    {
        $environment=array_fill_keys(array_keys(getenv()+$_ENV+$_SERVER),false);
        foreach(['SystemRoot','WINDIR','ComSpec'] as $key){$value=getenv($key);if(is_string($value)){$environment[$key]=$value;}}
        $environment['TEMP']=$environment['TMP']=sys_get_temp_dir();
        $process = new Process([PHP_BINARY, '-n', dirname(__DIR__).'/Support/stage19-lock-worker.php', '--native'],null,$environment);
        $process->setTimeout(3);
        $process->run();
        self::assertSame(2, $process->getExitCode());
        self::assertSame("native_execution_not_authorized\n", $process->getErrorOutput());
    }

    public function test_real_workers_complete_holder_first_cancellation_drain_and_explicit_rollback(): void
    {
        $tool = $this->tool();
        $result = $tool->run();
        self::assertSame('PASS', $result['status']);
        self::assertSame(['holder_locked','holder_observer_pinned','waiter_started','witness_verified','owned_connection_cancelled',
            'waiter_drained_holder_continuous','holder_rollback_acknowledged','preservation_verified'], $result['events']);
        self::assertFalse($result['native_qualified']);
        self::assertTrue($result['processes_closed']);
        self::assertSame(2, count($result['workers']));
        self::assertSame(true,$result['holder_rollback_ack']['rollback_acknowledged']??null);
        self::assertSame(false,$result['holder_rollback_ack']['in_transaction']??null);
        self::assertSame('201',$result['holder_rollback_ack']['transaction']??null);
        self::assertSame(0,$result['workers']['holder']['exit_code']??null);
        self::assertSame(0,$result['workers']['waiter']['exit_code']??null);
    }

    public function test_native_entry_rejects_unsigned_context_before_loading_a_bootstrap():void
    {
        $directory=sys_get_temp_dir().'/stage19-native-guard-'.bin2hex(random_bytes(8));
        self::assertTrue(mkdir($directory,0700));
        file_put_contents($directory.'/context.json',json_encode(['authorization'=>'unapproved'],JSON_THROW_ON_ERROR));
        file_put_contents($directory.'/native-bootstrap.php','<?php file_put_contents(__DIR__."/unexpected-autoload", "bad");');
        $environment=array_fill_keys(array_keys(getenv()+$_ENV+$_SERVER),false);
        foreach(['SystemRoot','WINDIR','ComSpec'] as $key){$value=getenv($key);if(is_string($value)){$environment[$key]=$value;}}
        $environment['TEMP']=$environment['TMP']=sys_get_temp_dir();
        $process=new Process([PHP_BINARY,'-n',dirname(__DIR__).'/Support/stage19-lock-worker.php','--native',$directory.'/context.json'],null,$environment);
        $process->setTimeout(3);$process->run();
        self::assertSame(2,$process->getExitCode());
        self::assertSame("native_guard_rejected\n",$process->getErrorOutput());
        self::assertFileDoesNotExist($directory.'/unexpected-autoload');
    }

    public function test_guarded_native_entry_and_coordinator_use_inert_pdos_without_claiming_native_evidence():void
    {
        [$tool,$state,$context]=$this->nativeTool();
        $result=$tool->run();
        self::assertSame('PASS',$result['status']);self::assertFalse($result['native_qualified']);
        self::assertSame(['KILL CONNECTION 102'],$state->kills);
        self::assertSame(['HY000',2013],[$result['worker_disconnects']['waiter']['sqlstate'],$result['worker_disconnects']['waiter']['driver_code']]);
        self::assertTrue($result['processes_closed']);
        self::assertFileExists($context['worker_directory'].'/worker-consumed-holder.json');
        self::assertFileExists($context['worker_directory'].'/worker-consumed-waiter.json');
        $process=$this->nativeEntry($context,'holder');$process->run();
        self::assertSame(2,$process->getExitCode());self::assertSame("native_guard_rejected\n",$process->getErrorOutput());
        self::assertSame('1',file_get_contents(dirname($context['native_context_path']).'/factory-holder'));
    }

    public function test_native_executor_rechecks_actual_transaction_start_before_issuing_kill():void
    {
        [$tool,$state]=$this->nativeTool('changed_start');$caught=null;
        try{$tool->run();}catch(Throwable $error){$caught=$error;}
        self::assertInstanceOf(RuntimeException::class,$caught);self::assertSame([],$state->kills);
        self::assertSame('FAIL',$tool->report['status']);self::assertTrue($tool->report['processes_closed']);
    }

    public function test_native_kill_failure_preserves_original_exception_and_cannot_be_retried():void
    {
        [$tool,$state,,$adapter]=$this->nativeTool('kill_failure');$caught=null;
        try{$tool->run();}catch(Throwable $error){$caught=$error;}
        self::assertSame($state->killError,$caught);self::assertCount(1,$state->kills);
        $again=null;try{$adapter->cancelExact([]);}catch(Throwable $error){$again=$error;}
        self::assertInstanceOf(RuntimeException::class,$again);self::assertCount(1,$state->kills);
        self::assertTrue($tool->report['processes_closed']);
    }

    public function test_native_observer_rejects_an_unknown_peer_without_cancelling_any_connection():void
    {
        [$tool,$state]=$this->nativeTool('unknown_peer');$caught=null;
        try{$tool->run();}catch(Throwable $error){$caught=$error;}
        self::assertInstanceOf(RuntimeException::class,$caught);self::assertSame([],$state->kills);
        self::assertSame('FAIL',$tool->report['status']);self::assertTrue($tool->report['processes_closed']);
    }

    public function test_native_observer_query_failure_retains_partial_evidence_and_original_exception():void
    {
        [$tool,$state]=$this->nativeTool('observer_failure');$caught=null;
        try{$tool->run();}catch(Throwable $error){$caught=$error;}
        self::assertSame($state->killError,$caught);self::assertSame([],$state->kills);
        $sample=$tool->report['native_evidence']['samples']['holder'][0];
        self::assertSame('FAILED',$sample['query_status']);self::assertCount(1,$sample['transactions']);
        self::assertTrue($tool->report['processes_closed']);
    }

    public function test_native_witness_waits_for_the_first_actual_wait_candidate_without_restarting_workers():void
    {
        [$tool,$state]=$this->nativeTool('delayed_waiter');$result=$tool->run();
        self::assertSame('PASS',$result['status']);self::assertGreaterThanOrEqual(2,$state->witnessReads);
        self::assertSame(['KILL CONNECTION 102'],$state->kills);self::assertCount(2,$result['workers']);
    }

    #[DataProvider('nativeGuardCorruption')]
    public function test_native_proof_corruption_rejects_before_the_factory(string $case):void
    {
        [,,$context]=$this->nativeTool();$directory=dirname($context['native_context_path']);
        $override=[];
        if($case==='owner'){unlink($directory.'/owner-approval.json.complete');}
        elseif($case==='assessment'){file_put_contents($directory.'/assessment.json','{}');}
        elseif($case==='archive'){file_put_contents($directory.'/backup56/archive.json','{} ');}
        elseif($case==='phase'){unlink($directory.'/intent-qualify.json.complete');}
        elseif($case==='job_run'){$override=['run'=>str_repeat('0',32)];}
        else{
            $changed=$context;
            if($case==='authority'){$changed['authorization']='unapproved';}
            elseif($case==='target'){$changed['database']='samassmarketdb';}
            else{$changed['source_pins'][$context['native_bootstrap']]=str_repeat('0',64);}
            file_put_contents($context['native_context_path'],json_encode($changed,JSON_THROW_ON_ERROR));
        }
        $process=$this->nativeEntry($context,'holder',$override);$process->run();
        self::assertSame(2,$process->getExitCode());self::assertSame("native_guard_rejected\n",$process->getErrorOutput());
        self::assertFileDoesNotExist($directory.'/factory-holder');
        self::assertFileDoesNotExist($context['worker_directory'].'/worker-consumed-holder.json');
    }
    public static function nativeGuardCorruption():array{return [['owner'],['assessment'],['archive'],['authority'],['target'],['source'],['phase'],['job_run']];}

    public function test_native_disconnect_codes_are_narrow_candidates_not_drain_proof():void
    {
        foreach([['HY000',2006,true],['HY000',2013,true],['70100',1317,true],['HY000',1205,false],['HY000',1094,false],['40001',1213,false]] as [$state,$code,$expected]){
            $error=new \PDOException('inert diagnostic');$error->errorInfo=[$state,$code,'not retained'];
            self::assertSame($expected,Stage19NativeLockAdapter::expectedDisconnect($error));
        }
    }

    private function nativeEntry(array $context,string $role,array $override=[]):Process
    {
        $environment=array_fill_keys(array_keys(getenv()+$_ENV+$_SERVER),false);
        foreach(['SystemRoot','WINDIR','ComSpec'] as $key){$value=getenv($key);if(is_string($value)){$environment[$key]=$value;}}
        $environment['TEMP']=$environment['TMP']=$context['worker_directory'];
        $command=[PHP_BINARY,'-d','disable_classes=PDO,mysqli,SQLite3','-d','allow_url_fopen=0',
            '-d','disable_functions='.Stage19NativeLockQualification::NETWORK.',proc_open,popen,exec,shell_exec,system,passthru',
            '-d','sys_temp_dir='.$context['worker_directory'],dirname(__DIR__).'/Support/stage19-lock-worker.php','--native',$context['native_context_path']];
        $job=array_replace(['run'=>$context['run_id'],'role'=>$role,'directory'=>$context['worker_directory'],'options'=>[],'password'=>str_repeat('b',64)],$override);
        return new Process($command,null,$environment,json_encode($job,JSON_THROW_ON_ERROR),4);
    }

    private function nativeTool(string $case='valid', array $offline=[]):array
    {
        $directory=str_replace('\\','/',sys_get_temp_dir()).'/stage19-native-inert-'.bin2hex(random_bytes(8));
        self::assertTrue(mkdir($directory,0700));self::assertTrue(mkdir($directory.'/workers',0700));self::assertTrue(mkdir($directory.'/backup56',0700));
        $bootstrap=<<<'PHP'
<?php
function stage19NativeWorker(array $context, #[SensitiveParameter] string $secret):object {
    $job=$context['worker_job'];file_put_contents(dirname($context['native_context_path']).'/factory-'.$job['role'],'1');
    return new class(stage19SyntheticConnection($job)) {
        public function __construct(private object $inner){}
        public function beginTransaction():bool{return $this->inner->beginTransaction();}
        public function inTransaction():bool{return $this->inner->inTransaction();}
        public function rollBack():bool{return $this->inner->rollBack();}
        public function query(string $sql):object{return $this->inner->query($sql);}
        public function prepare(string $sql):object{return new class($this->inner->prepare($sql)) {
            public function __construct(private object $inner){}
            public function execute(array $values):bool{try{return $this->inner->execute($values);}catch(Tests\Support\Stage19SyntheticConnectionClosed){
                $error=new PDOException('inert correlated native disconnect');$error->errorInfo=['HY000',2013,'not retained'];throw $error;}}
            public function fetchColumn():mixed{return $this->inner->fetchColumn();}
        };}
    };
}
PHP;
        file_put_contents($directory.'/native-bootstrap.php',$bootstrap);
        $context=['authorization'=>Stage19NativeLockAdapter::AUTHORITY,'checkpoint'=>Stage19NativeLockAdapter::HEAD,
            'database'=>'samass_stage16_auth_test','run_id'=>$offline['run']??bin2hex(random_bytes(16)),'native_operations'=>true,
            'native_context_path'=>$directory.'/context.json','native_bootstrap'=>$directory.'/native-bootstrap.php','worker_directory'=>$directory.'/workers'];
        $pins=[];foreach([dirname(__DIR__).'/Support/Stage19NativeLockAdapter.php',dirname(__DIR__).'/Support/Stage19NativeLockQualification.php',dirname(__DIR__).'/Support/stage19-lock-worker.php',$context['native_bootstrap']] as $path){$pins[str_replace('\\','/',$path)]=hash_file('sha256',$path);}ksort($pins,SORT_STRING);
        $context['source_pins']=$pins;$context['source_bundle_sha256']=hash('sha256',json_encode($pins,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE));
        file_put_contents($context['native_context_path'],json_encode($context,JSON_THROW_ON_ERROR));
        $save=static function(string $name,array $value)use($directory):void{file_put_contents($directory.'/'.$name,json_encode($value,JSON_THROW_ON_ERROR));touch($directory.'/'.$name.'.complete');};
        $binding=array_intersect_key($context,array_flip(['authorization','checkpoint','database','run_id']));
        $save('owner-approval.json',$binding+['approved'=>true,'native_operations'=>true,'host'=>'127.0.0.1','port'=>3306,'lock_client_id'=>225,'cleanup_authorized'=>false,'source_bundle_sha256'=>$context['source_bundle_sha256']]);
        $save('source-review.json',['authorization'=>$context['authorization'],'run_id'=>$context['run_id'],'security'=>'GO','qa'=>'GO','source_bundle_sha256'=>$context['source_bundle_sha256']]);
        $assessment=$binding+['status'=>'STAGE19B_READ_ONLY_ASSESSMENT_PASS','database_writes'=>false,'protected_sections_preserved'=>true,'exclusive_test_window_verified'=>true,
            'databases'=>['test'=>['tables'=>21,'columns'=>149,'full_objects_verified'=>true,'counts'=>['fictional'=>56],'ledger'=>array_fill(0,22,[])]] ,'scoped_receipt'=>['full_objects_verified'=>false]];
        $save('assessment.json',$assessment);$save('result-preflight.json',$binding+['status'=>'N19_PASS','action'=>'preflight','details'=>$assessment]);
        $files=[];foreach(['archive.json','primary.json','independent.json'] as $name){$save('backup56/'.$name,['source'=>'inert','records'=>56]);$files[$name]=hash_file('sha256',$directory.'/backup56/'.$name);}
        $backup=$binding+['status'=>'VERIFIED_PRIVATE_BACKUP','records'=>56,'tables'=>21,'migrations'=>22,'files'=>$files,'source_assessment_sha256'=>hash_file('sha256',$directory.'/assessment.json')];
        $save('backup56/verification.json',$backup);$save('result-backup56.json',$binding+['status'=>'N19_PASS','action'=>'backup56','details'=>$backup]);
        $save('intent-qualify.json',$binding+['action'=>'qualify']);$save('parent-consumed.json',$binding+['status'=>'STARTED']);
        $state=(object)['adapter'=>null,'case'=>$case,'kills'=>[],'beforeReads'=>0,'witnessReads'=>0,'directory'=>$directory];
        $state->offline=$offline;$state->cacheLastRead=microtime(true);$state->cacheRows=[];$state->cacheReads=[];$state->refreshes=[];
        $state->prepares=0;$state->executions=0;$state->fetches=0;
        $state->queryError=new \PDOException('qa fresh observer query failed');$state->queryError->errorInfo=['HY000',1105,'not retained'];
        $state->killError=new \PDOException('inert unknown owned thread');$state->killError->errorInfo=['HY000',1094,'not retained'];
        $factory=static function(string $kind)use($state):object{return new class($kind,$state){
            public function __construct(private string $kind,private object $state){}
            public function getAttribute(int $attribute):string{return '127.0.0.1 via TCP/IP';}
            public function prepare(string $sql):object{++$this->state->prepares;return new class($this,$sql,$this->state){
                private array $values=[];public function __construct(private object $pdo,private string $sql,private object $state){}
                public function execute(array $values):bool{++$this->state->executions;$this->values=$values;return true;}
                public function fetchAll(int $mode):array{++$this->state->fetches;return $this->pdo->data($this->sql,$this->values);}
            };}
            public function exec(string $sql):int{$this->state->kills[]=$sql;if($this->state->case==='kill_failure'){throw $this->state->killError;}
                if($sql!=='KILL CONNECTION 102'){throw new RuntimeException('wrong inert cancellation');}
                Stage19NativeLockQualification::publish($this->state->adapter->directory(),'cancel',['run'=>$this->state->adapter->runId(),'connection_id'=>102]);return 0;}
            public function data(string $sql,array $values):array{
                if(str_starts_with($sql,'SELECT DATABASE()')){return [['db'=>$this->kind==='observer'?'samassmarketdb':'samass_stage16_auth_test',
                    'account'=>$this->kind==='observer'?'root@localhost':'samass_stage16_test@127.0.0.1','active_role'=>null,'host'=>'King','port'=>3306,'version'=>'10.4.32-MariaDB',
                    'connection_id'=>$this->kind==='observer'?90:91,'readonly'=>$this->kind==='observer'?1:0,'isolation'=>'REPEATABLE-READ',
                    'mode'=>'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION']];}
                $sessions=$this->state->adapter->audit['sessions'];$holder=$sessions['holder'];$waiter=$sessions['waiter']??null;
                if($sql==='SELECT ID,USER FROM information_schema.PROCESSLIST'){
                    $ids=[90,91,...array_column($sessions,'connection_id')];if($this->state->case==='unknown_peer'){$ids[]=999;}
                    return array_map(static fn(int $id):array=>['ID'=>$id,'USER'=>'samass_stage16_test'],$ids);}
                $phase=$this->state->adapter->audit['phase'];
                if(str_contains($sql,'trx_rows_locked')){
                    if(isset($this->state->offline['query_delay_us'])){usleep($this->state->offline['query_delay_us']);}
                    if($phase==='witness'){++$this->state->witnessReads;}
                    $rows=[['trx_id'=>'201','trx_mysql_thread_id'=>101,'trx_state'=>'RUNNING','trx_requested_lock_id'=>null,'trx_rows_locked'=>1,'trx_rows_modified'=>0,'trx_started'=>'2026-11-16 10:00:00']];
                    if(in_array($phase,['witness','before_cancel'],true)&&!($phase==='witness'&&$this->state->case==='delayed_waiter'&&$this->state->witnessReads===1)){$start='2026-11-16 10:00:00';if($phase==='before_cancel'&&++$this->state->beforeReads>=2&&$this->state->case==='changed_start'){$start='2026-11-15 10:00:00';}
                        $rows[]=['trx_id'=>'202','trx_mysql_thread_id'=>102,'trx_state'=>'LOCK WAIT','trx_requested_lock_id'=>'202:75:3:20','trx_rows_locked'=>1,'trx_rows_modified'=>0,'trx_started'=>$start];}
                    $rows=$phase==='final'?[]:$rows;
                    if($this->state->offline!==[]){
                        if($phase==='drain'){
                            if($this->state->case==='failed_query'){throw $this->state->queryError;}
                            if($this->state->case==='missing_rows'){$rows=[];}
                            if($this->state->case==='retained_transaction'){$rows[]=['trx_id'=>'202','trx_mysql_thread_id'=>102,'trx_state'=>'LOCK WAIT','trx_requested_lock_id'=>'202:75:3:20','trx_rows_locked'=>1,'trx_rows_modified'=>0,'trx_started'=>'2026-11-16 10:00:00'];}
                            if($this->state->case==='wrong_identity'){$rows[0]['trx_id']='999';}
                        }
                        // MariaDB 10.4 cache model: every cache-table read resets last_read,
                        // and its contents refresh only after a quiet interval >100ms.
                        $now=microtime(true);$gap=$now-$this->state->cacheLastRead;
                        $this->state->cacheReads[]=['phase'=>$phase,'kind'=>'trx','at'=>$now,'gap'=>$gap];
                        if($gap>.100&&!($phase==='drain'&&$this->state->case==='reused_snapshot')){$this->state->cacheRows=$rows;$this->state->refreshes[]=$phase;}
                        $this->state->cacheLastRead=$now;
                        return $this->state->cacheRows;
                    }
                    return $rows;
                }
                if(str_starts_with($sql,'SELECT ID,USER,HOST')){
                    if($this->state->case==='observer_failure'){throw $this->state->killError;}
                    $roles=$phase==='final'?[]:($phase==='drain'?['holder']:array_keys($sessions));
                    if($phase==='drain'&&$this->state->case==='contradictory_views'){$roles=['holder','waiter'];}
                    $rows=[];
                    foreach($roles as $role){$session=$sessions[$role];$query='/* samass-stage19:'.$session['run'].':'.$role.' */ SELECT id FROM client WHERE id=\'225\' FOR UPDATE';
                        if($role==='waiter'&&$phase==='witness'&&$this->state->case==='delayed_waiter'&&$this->state->witnessReads===1){$query=null;}
                        $rows[]=['ID'=>$session['connection_id'],'USER'=>'samass_stage16_test','HOST'=>'127.0.0.1:50000','DB'=>'samass_stage16_auth_test','COMMAND'=>'Query','INFO'=>$query];}return $rows;
                }
                if($this->state->offline!==[]&&(str_contains($sql,'INNODB_LOCK_WAITS')||str_contains($sql,'INNODB_LOCKS'))){
                    $now=microtime(true);$this->state->cacheReads[]=['phase'=>$phase,'kind'=>str_contains($sql,'INNODB_LOCK_WAITS')?'waits':'locks','at'=>$now,'gap'=>$now-$this->state->cacheLastRead];$this->state->cacheLastRead=$now;
                }
                if(str_contains($sql,'INNODB_LOCK_WAITS')){if($phase==='witness'&&$this->state->case==='delayed_waiter'&&$this->state->witnessReads===1){return [];}return [['requesting_trx_id'=>'202','requested_lock_id'=>'202:75:3:20','blocking_trx_id'=>'201','blocking_lock_id'=>'201:75:3:20']];}
                if(str_contains($sql,'INNODB_LOCKS')){if($phase==='witness'&&$this->state->case==='delayed_waiter'&&$this->state->witnessReads===1){return [];}return [['lock_id'=>'201:75:3:20','lock_trx_id'=>'201','lock_mode'=>'X','lock_type'=>'RECORD','lock_table'=>'`samass_stage16_auth_test`.`client`','lock_index'=>'PRIMARY'],
                    ['lock_id'=>'202:75:3:20','lock_trx_id'=>'202','lock_mode'=>'X','lock_type'=>'RECORD','lock_table'=>'`samass_stage16_auth_test`.`client`','lock_index'=>'PRIMARY']];}
                throw new RuntimeException('unexpected inert observer query');
            }
        };};
        $adapter=new Stage19NativeLockAdapter($context['native_context_path'],str_repeat('b',64),$factory('observer'),$factory('control'),static function():void{},static fn():bool=>true);
        $state->adapter=$adapter;
        // Collector-only tests never construct a native coordinator or worker.
        return [$offline===[]?Stage19NativeLockQualification::native($adapter):null,$state,$context,$adapter];
    }

    public function test_freshness_cache_requires_quiet_before_first_and_crossphase_collection():void
    {
        [, $state, $context, $adapter]=$this->nativeTool('valid',['collector_only'=>true]);
        $session=static fn(int $id,string $role):array=>['connection_id'=>$id,'role'=>$role,'run'=>$context['run_id'],
            'worker_started'=>microtime(true),'process_started'=>microtime(true)];
        $holder=$session(101,'holder');
        $caught=null;$first=null;
        try{$first=$adapter->observe('holder',['holder'=>$holder]);}catch(Throwable $error){$caught=$error;}
        self::assertNull($caught,'A fresh first collection must not starve MariaDB\'s last-read cache refresh.');
        self::assertSame('guarded-inert',$first['source']);
        self::assertGreaterThan(.100,$state->cacheReads[0]['gap']);
        $second=$adapter->observe('witness',['holder'=>$holder,'waiter'=>$session(102,'waiter')]);
        self::assertCount(2,$second['transactions']);
        $firstWitness=array_values(array_filter($state->cacheReads,static fn(array $r):bool=>$r['phase']==='witness'));
        self::assertSame(['trx','waits','locks'],array_column($firstWitness,'kind'));
        self::assertGreaterThan(.100,$firstWitness[0]['gap']);
        self::assertLessThan(.100,$firstWitness[1]['gap']);
        self::assertLessThan(.100,$firstWitness[2]['gap']);
        self::assertSame([], $state->kills);
        $adapter->close();
    }

    #[DataProvider('freshnessOutcomes')]
    public function test_freshness_actual_collector_to_synthetic_coordinator(string $case,bool $pass):void
    {
        [$tool,$capture]=$this->freshnessTool($case);
        $caught=null;try{$tool->run();}catch(Throwable $error){$caught=$error;}
        self::assertSame($pass?'PASS':'FAIL',$tool->report['status']);
        self::assertFalse($tool->report['native_qualified']);
        self::assertTrue($tool->report['processes_closed']);
        self::assertSame($pass,$caught===null);
        self::assertSame(['guarded-inert'],array_values(array_unique($capture->provenance)));
        self::assertSame([], $capture->state->kills,'No actual cancellation adapter is invoked.');
        self::assertSame($capture->state->prepares,$capture->state->executions);
        self::assertSame($capture->state->executions,$capture->state->fetches);
        if($pass){
            self::assertContains('waiter_drained_holder_continuous',$tool->report['events']);
            self::assertContains('holder_rollback_acknowledged',$tool->report['events']);
            self::assertSame('normal',$tool->report['holder_rollback_ack']['mode']);
            self::assertTrue($tool->report['holder_rollback_ack']['rollback_acknowledged']);
            self::assertSame('201',$tool->report['holder_rollback_ack']['transaction']);
            foreach(['holder','witness','before_cancel','drain','final'] as $phase){self::assertContains($phase,$capture->state->refreshes);}
            if($case==='same_content'){
                self::assertSame($capture->unchanged[0]['transactions'],$capture->unchanged[1]['transactions']);
                self::assertGreaterThan($capture->unchanged[0]['observed_at'],$capture->unchanged[1]['observed_at']);
            }
        }else{
            self::assertSame('drain',$tool->report['failed_phase']);
            self::assertNotContains('waiter_drained_holder_continuous',$tool->report['events']);
            self::assertNotContains('holder_rollback_acknowledged',$tool->report['events']);
            self::assertTrue($tool->report['failure_holder_rollback_acknowledged']);
            self::assertSame('failure',$tool->report['holder_rollback_ack']['mode']);
            self::assertTrue($tool->report['holder_rollback_ack']['rollback_acknowledged']);
            if($case==='failed_query'){
                self::assertSame($capture->state->queryError,$caught);
                $samples=$capture->adapter->audit['samples']['drain'];$last=$samples[array_key_last($samples)];
                self::assertSame('FAILED',$last['query_status']);
                self::assertSame(['type'=>'PDOException','fingerprint'=>hash('sha256',$caught->getMessage()),'sqlstate'=>'HY000','driver_code'=>1105],$last['error']);
            }
        }
        $capture->adapter->close();
    }

    public static function freshnessOutcomes():array
    {
        return [
            'fresh independent same-holder drain'=>['valid',true],
            'unchanged rows from independent fresh captures'=>['same_content',true],
            'duplicated earlier phase receipt'=>['cached_receipt',false],
            'reused snapshot still contains waiter'=>['reused_snapshot',false],
            'connection gone but transaction remains'=>['retained_transaction',false],
            'wrong original holder transaction'=>['wrong_identity',false],
            'connection remains despite absent transaction'=>['contradictory_views',false],
            'failed observation query'=>['failed_query',false],
            'missing transaction rows'=>['missing_rows',false],
            'stale receipt timestamp'=>['stale_receipt',false],
        ];
    }

    #[DataProvider('freshnessDeadlines')]
    public function test_freshness_wait_neither_starts_without_budget_nor_accepts_a_late_group(float $budget,int $delay):void
    {
        [, $state, $context, $adapter]=$this->nativeTool('valid',['collector_only'=>true,'query_delay_us'=>$delay]);
        $now=microtime(true);$caught=null;
        try{$adapter->observe('holder',['holder'=>['connection_id'=>101,'role'=>'holder','run'=>$context['run_id'],
            'worker_started'=>$now-3+$budget,'process_started'=>$now]]);}catch(Throwable $error){$caught=$error;}
        self::assertInstanceOf(RuntimeException::class,$caught);
        self::assertSame('native_observation_deadline_holder',$caught->getMessage());
        self::assertLessThan(1,microtime(true)-$now);
        if($delay===0){self::assertSame([],$state->cacheReads);}
        else{self::assertCount(1,$state->cacheReads);self::assertSame('SUCCESS',$adapter->audit['samples']['holder'][0]['query_status']);}
        self::assertArrayNotHasKey('holder',$adapter->audit['observations']??[]);
        self::assertSame([], $state->kills);
        $adapter->close();
    }

    public static function freshnessDeadlines():array
    {return ['not enough time for quiet'=>[.05,0],'finished group exceeds original budget'=>[.20,140000]];}

    private function freshnessTool(string $case):array
    {
        $directory=sys_get_temp_dir().'/stage19-freshness-synthetic-'.bin2hex(random_bytes(8));
        self::assertTrue(mkdir($directory,0700));
        $capture=(object)['adapter'=>null,'state'=>null,'previous'=>null,'provenance'=>[],'unchanged'=>[]];
        $observe=function(string $phase,array $sessions)use($case,$capture):array{
            if($capture->adapter===null){
                [, $capture->state, ,$capture->adapter]=$this->nativeTool($case,['run'=>$sessions['holder']['run'],'collector_only'=>true]);
            }
            $evidence=$capture->adapter->observe($phase,$sessions);
            if($case==='same_content'&&$phase==='holder'){
                $capture->unchanged[]=$evidence;
                $evidence=$capture->adapter->observe($phase,$sessions);
                $capture->unchanged[]=$evidence;
            }
            // Only the test provenance labels change for the SYNTHETIC coordinator.
            // SQL, rows, timestamps, identities and all validation predicates are actual.
            $capture->provenance[]=$evidence['source'];
            self::assertSame('guarded-inert',$evidence['source']);
            self::assertSame('native-read-only-observer',$evidence['observer']['qualified_source']);
            $evidence['source']='synthetic';$evidence['observer']['qualified_source']='synthetic-read-only-observer';
            if($phase==='drain'&&$case==='cached_receipt'){return $capture->previous;}
            if($phase==='drain'&&$case==='stale_receipt'){$evidence['observed_at']-=10;}
            $capture->previous=$evidence;
            return $evidence;
        };
        $cancel=static function(array $request)use($directory):array{
            // This fixed inert signal disconnects only the synthetic child.
            Stage19NativeLockQualification::publish($directory,'cancel',['run'=>$request['run'],'connection_id'=>102]);
            return ['operation'=>'KILL CONNECTION','connection_id'=>102,'issued'=>true];
        };
        return [new Stage19NativeLockQualification($directory,$observe,$cancel,static fn():bool=>true),$capture];
    }

    public function test_drain_does_not_require_an_uncontested_holder_in_innodb_locks(): void
    {
        $tool = $this->tool('locks_not_exposed');
        self::assertSame('PASS', $tool->run()['status']);
        self::assertTrue($tool->report['processes_closed']);
    }

    #[DataProvider('rejectedEvidence')]
    public function test_unsafe_observations_cannot_release_holder(string $case, string $phase): void
    {
        $tool = $this->tool($case);
        $caught = null;
        try { $tool->run(); } catch (Throwable $error) { $caught = $error; }
        self::assertInstanceOf(RuntimeException::class, $caught);
        self::assertSame('FAIL', $tool->report['status']);
        self::assertTrue($tool->report['processes_closed']);
        self::assertNotContains('holder_rollback_acknowledged', $tool->report['events']);
        self::assertSame($phase, $tool->report['failed_phase']);
    }

    public static function rejectedEvidence(): array
    {
        return [
            'wrong connection'=>['wrong_connection','before_cancel'],
            'reused transaction'=>['reused_transaction','before_cancel'],
            'stale observation'=>['stale','before_cancel'],
            'wrong process start'=>['wrong_start','before_cancel'],
            'wrong run nonce'=>['wrong_nonce','before_cancel'],
            'wrong query nonce'=>['wrong_query','before_cancel'],
            'wrong worker PID'=>['wrong_worker_pid','before_cancel'],
            'reused phase'=>['wrong_phase','before_cancel'],
            'duplicate mapping'=>['duplicate','before_cancel'],
            'wrong scoped account'=>['wrong_account','before_cancel'],
            'wrong database'=>['wrong_database','before_cancel'],
            'reused transaction start'=>['wrong_trx_started','before_cancel'],
            'control aliases observer'=>['control_alias','before_cancel'],
            'KILL QUERY is insufficient'=>['kill_query','cancel'],
            'process exit is insufficient'=>['exit_without_drain','drain'],
            'connection survives without transaction'=>['connection_remains','drain'],
            'missing paired rows'=>['missing_drain','drain'],
            'replaced holder'=>['replaced_holder','drain'],
            'zero held locks'=>['zero_locks','drain'],
            'invalid witness'=>['invalid_witness','witness'],
        ];
    }

    public function test_holder_rollback_failure_stays_fail_after_bounded_teardown(): void
    {
        $tool = $this->tool('valid', ['holder'=>['rollback_fails'=>true]]);
        $caught=null; try { $tool->run(); } catch (Throwable $error) {$caught=$error;}
        self::assertInstanceOf(RuntimeException::class,$caught);
        self::assertSame('FAIL', $tool->report['status']);
        self::assertTrue($tool->report['processes_closed']);
        self::assertNotContains('holder_rollback_acknowledged', $tool->report['events']);
    }

    public function test_unexpected_worker_termination_never_substitutes_for_drain(): void
    {
        $tool = $this->tool('valid', ['waiter'=>['exit_early'=>true]]);
        $caught=null; try { $tool->run(); } catch (Throwable $error) {$caught=$error;}
        self::assertInstanceOf(RuntimeException::class,$caught);
        self::assertSame('FAIL', $tool->report['status']);
        self::assertTrue($tool->report['processes_closed']);
        self::assertNotContains('owned_connection_cancelled', $tool->report['events']);
    }

    public function test_first_exception_survives_failed_recovery_rollback(): void
    {
        $primary = new RuntimeException('synthetic observer failure');
        $tool = $this->tool('valid', ['holder'=>['rollback_fails'=>true]], $primary);
        $caught=null; try { $tool->run(); } catch (Throwable $error) {$caught=$error;}
        self::assertSame($primary,$caught);
        self::assertSame('FAIL', $tool->report['status']);
        self::assertNotEmpty($tool->report['secondary']);
        self::assertTrue($tool->report['processes_closed']);
    }

    public function test_preservation_failure_cannot_be_reported_as_pass(): void
    {
        $tool = $this->tool('preservation_failed');
        $caught=null; try { $tool->run(); } catch (Throwable $error) {$caught=$error;}
        self::assertInstanceOf(RuntimeException::class,$caught);
        self::assertSame('FAIL', $tool->report['status']);
        self::assertTrue($tool->report['processes_closed']);
    }

    public function test_missing_holder_acknowledgement_is_reported_after_unexpected_holder_exit():void
    {
        $tool=$this->tool('valid',['holder'=>['exit_after_lock'=>true]]);
        $caught=null;try{$tool->run();}catch(Throwable $error){$caught=$error;}
        self::assertInstanceOf(RuntimeException::class,$caught);
        self::assertFalse($tool->report['failure_holder_rollback_acknowledged']);
        self::assertNotEmpty($tool->report['secondary']);
        self::assertTrue($tool->report['processes_closed']);
    }

    public function test_arbitrary_waiter_exception_after_cancel_is_not_an_expected_disconnect():void
    {
        $tool=$this->tool('valid',['waiter'=>['unexpected_disconnect'=>true]]);
        $caught=null;try{$tool->run();}catch(Throwable $error){$caught=$error;}
        self::assertInstanceOf(RuntimeException::class,$caught);
        self::assertSame('FAIL',$tool->report['status']);
        self::assertNotContains('waiter_drained_holder_continuous',$tool->report['events']);
        self::assertTrue($tool->report['processes_closed']);
    }

    public function test_worker_rejects_wrong_pdo_identity_before_beginning_a_transaction():void
    {
        $tool=$this->tool('valid',['holder'=>['wrong_identity'=>true]]);
        $caught=null;try{$tool->run();}catch(Throwable $error){$caught=$error;}
        self::assertInstanceOf(RuntimeException::class,$caught);
        self::assertSame('holder',$tool->report['failed_phase']);
        self::assertSame([],$tool->report['events']);
        self::assertTrue($tool->report['processes_closed']);
    }

    public function test_failed_attempt_cannot_be_replayed_on_the_same_coordinator():void
    {
        $tool=$this->tool('wrong_connection');
        try{$tool->run();}catch(Throwable){}
        $workers=$tool->report['workers'];$caught=null;
        try{$tool->run();}catch(Throwable $error){$caught=$error;}
        self::assertInstanceOf(RuntimeException::class,$caught);
        self::assertSame($workers,$tool->report['workers']);
        self::assertSame('FAIL',$tool->report['status']);
    }

    public function test_worker_primary_survives_a_secondary_transaction_state_probe_failure(): void
    {
        $tool=$this->tool('valid',['waiter'=>['unexpected_disconnect'=>true,'probe_fails'=>true]]);
        $caught=null;try{$tool->run();}catch(Throwable $error){$caught=$error;}
        self::assertInstanceOf(RuntimeException::class,$caught);
        self::assertSame('FAIL',$tool->report['status']);
        $failure=$tool->report['worker_errors']['waiter']??null;
        self::assertNotNull($failure,'The original child failure must survive its failed state probe.');
        self::assertSame(hash('sha256','unexpected_synthetic_error'),$failure['error_sha256']);
        self::assertSame([['stage'=>'transaction_cleanup','fingerprint'=>hash('sha256','synthetic_state_probe_failure')]],$failure['secondary']);
        self::assertTrue($tool->report['processes_closed']);
        self::assertNotContains('waiter_drained_holder_continuous',$tool->report['events']);
    }

    private function tool(string $case = 'valid', array $options = [], ?Throwable $primary = null): Stage19NativeLockQualification
    {
        $directory = sys_get_temp_dir().'/stage19-simple-'.bin2hex(random_bytes(8));
        self::assertTrue(mkdir($directory, 0700));
        $observe = function (string $phase, array $sessions) use ($case, $primary): array {
            if ($phase === 'before_cancel' && $primary !== null) { throw $primary; }
            $holder = $sessions['holder']; $waiter = $sessions['waiter']??['connection_id'=>102];
            $holderRow = ['trx_id'=>'201','trx_mysql_thread_id'=>$holder['connection_id'],'trx_state'=>'RUNNING',
                'trx_requested_lock_id'=>null,'trx_rows_locked'=>1,'trx_rows_modified'=>0,'trx_started'=>'2026-11-15 15:00:00'];
            $waiterRow = ['trx_id'=>'202','trx_mysql_thread_id'=>$waiter['connection_id'],'trx_state'=>'LOCK WAIT',
                'trx_requested_lock_id'=>'202:75:3:20','trx_rows_locked'=>1,'trx_rows_modified'=>0];
            $ownership = $waiter + ['transaction'=>'202','trx_started'=>'2026-11-15 15:00:00'];
            $evidence = ['source'=>'synthetic','phase'=>$phase,'observed_at'=>microtime(true),'exclusive_window'=>true,
                'server'=>['host'=>'King','version'=>'10.4.32-MariaDB','address'=>'127.0.0.1','port'=>3306],
                'database'=>'samass_stage16_auth_test','account'=>'samass_stage16_test@127.0.0.1',
                'observer'=>['connection_id'=>90,'read_only'=>true,'qualified_source'=>'synthetic-read-only-observer'],
                'control'=>['connection_id'=>91,'account'=>'samass_stage16_test@127.0.0.1'],
                'ownership'=>$phase==='holder'?[]:[$ownership], 'transactions'=>$phase === 'final' ? [] : [$holderRow],
                'current_session_ids'=>$phase === 'final' ? [] : (in_array($phase,['holder','drain'],true) ? [$holder['connection_id']] : [$holder['connection_id'],$waiter['connection_id']]),
                'waits'=>[], 'locks'=>$phase === 'final' ? [] : [['lock_id'=>'201:75:3:20','lock_trx_id'=>'201',
                    'lock_mode'=>'X','lock_type'=>'RECORD','lock_table'=>'`samass_stage16_auth_test`.`client`','lock_index'=>'PRIMARY']]];
            if ($phase === 'witness' || $phase === 'before_cancel') {
                $evidence['transactions'][] = $waiterRow;
                $evidence['waits'] = [['requesting_trx_id'=>'202','requested_lock_id'=>'202:75:3:20',
                    'blocking_trx_id'=>'201','blocking_lock_id'=>'201:75:3:20']];
                $evidence['locks'][] = ['lock_id'=>'202:75:3:20','lock_trx_id'=>'202','lock_mode'=>'X','lock_type'=>'RECORD',
                    'lock_table'=>'`samass_stage16_auth_test`.`client`','lock_index'=>'PRIMARY'];
            }
            if ($phase === 'before_cancel') {
                match ($case) {
                    'wrong_connection' => $evidence['ownership'][0]['connection_id'] = 999,
                    'reused_transaction' => $evidence['ownership'][0]['transaction'] = '999',
                    'stale' => $evidence['observed_at'] -= 10,
                    'wrong_start' => $evidence['ownership'][0]['process_started'] -= 1,
                    'wrong_nonce' => $evidence['ownership'][0]['run'] = str_repeat('0',32),
                    'wrong_query' => $evidence['ownership'][0]['query_sha256'] = str_repeat('0',64),
                    'wrong_worker_pid' => ++$evidence['ownership'][0]['worker_pid'],
                    'wrong_phase' => $evidence['phase'] = 'witness',
                    'duplicate' => $evidence['ownership'][] = $ownership,
                    'wrong_account' => $evidence['account'] = 'other@localhost',
                    'wrong_database' => $evidence['database'] = 'samassmarketdb',
                    'wrong_trx_started' => $evidence['ownership'][0]['trx_started'] = '2026-11-14 15:00:00',
                    'control_alias' => $evidence['control']['connection_id'] = 90,
                    default => null,
                };
            }
            if ($phase === 'witness' && $case === 'invalid_witness') { $evidence['locks'][1]['lock_index'] = 'other'; }
            if ($phase === 'drain') {
                if ($case === 'exit_without_drain') { $evidence['transactions'][] = $waiterRow; }
                if ($case === 'missing_drain') { $evidence['transactions'] = []; }
                if ($case === 'replaced_holder') { $evidence['transactions'][0]['trx_id'] = '999'; }
                if ($case === 'zero_locks') { $evidence['transactions'][0]['trx_rows_locked'] = 0; }
                if ($case === 'connection_remains') { $evidence['current_session_ids'][] = $waiter['connection_id']; }
                if ($case === 'locks_not_exposed') { $evidence['locks'] = []; }
            }
            return $evidence;
        };
        $cancel = function (array $request) use ($directory, $case): array {
            self::assertSame('KILL CONNECTION', $request['operation']);
            self::assertSame(102, $request['connection_id']);
            // Synthetic server-side connection loss, not PHP process termination.
            Stage19NativeLockQualification::publish($directory,'cancel',['run'=>$request['run'],'connection_id'=>102]);
            return ['operation'=>$case === 'kill_query' ? 'KILL QUERY' : 'KILL CONNECTION','connection_id'=>102,'issued'=>true];
        };
        return new Stage19NativeLockQualification($directory, $observe, $cancel,
            static fn (): bool => $case !== 'preservation_failed', $options);
    }
}
