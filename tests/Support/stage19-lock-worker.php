<?php

declare(strict_types=1);

ini_set('display_errors','0');ini_set('log_errors','0');ini_set('zend.exception_ignore_args','1');

if(($argv[1]??null)==='--native'&&isset($argv[2])){
    try{
        require_once __DIR__.'/Stage19NativeLockAdapter.php';
        $context=Tests\Support\Stage19NativeLockAdapter::guard($argv[2]);
        $job=json_decode((string)stream_get_contents(STDIN,8193),true,16,JSON_THROW_ON_ERROR);
        if(!is_array($job)||array_keys($job)!==['run','role','directory','options','password']
            ||!is_string($job['password'])||preg_match('/\A[a-f0-9]{64}\z/D',$job['password'])!==1){throw new RuntimeException('native_worker_input');}
        Tests\Support\Stage19NativeLockAdapter::claimWorker($context,$job);
    }catch(Throwable){fwrite(STDERR,"native_guard_rejected\n");exit(2);}
    try{
        require dirname(__DIR__,2).'/vendor/autoload.php';
        require_once __DIR__.'/Stage19NativeLockQualification.php';
        require_once $context['native_bootstrap'];
        $secret=$job['password'];unset($job['password']);$context['worker_job']=$job;
        $pdo=stage19NativeWorker($context,$secret);unset($secret);
        Tests\Support\Stage19NativeLockQualification::worker($pdo,$job,$context);
        exit(0);
    }catch(Throwable $error){
        fwrite(STDERR,json_encode(['status'=>'NATIVE_WORKER_STOP','error'=>Tests\Support\Stage19NativeLockAdapter::error($error)],JSON_THROW_ON_ERROR)."\n");exit(2);
    }
}

// Missing authority still denies before Composer, bootstrap, credentials or a connector.
if (($argv[1] ?? null) !== '--synthetic') {
    fwrite(STDERR, "native_execution_not_authorized\n");
    exit(2);
}

$classes = array_map('strtolower',explode(',',(string)ini_get('disable_classes')));
$network = 'mysqli_connect,mysqli_real_connect,pg_connect,pg_pconnect,oci_connect,oci_pconnect,odbc_connect,odbc_pconnect,sqlite_open,sqlite_popen,sqlsrv_connect,fsockopen,pfsockopen,stream_socket_client,stream_socket_server,socket_create,socket_connect,curl_init,curl_exec,curl_multi_init,curl_multi_exec';
if (PHP_SAPI !== 'cli' || PHP_VERSION_ID < 80400 || PHP_VERSION_ID >= 80500
    || array_diff(['pdo','mysqli','sqlite3'],$classes) !== []
    || array_diff(explode(',',$network),explode(',',(string)ini_get('disable_functions'))) !== []
    || array_filter(explode(',',$network.',proc_open,popen,exec,shell_exec,system,passthru'),'function_exists') !== []
    || filter_var(ini_get('allow_url_fopen'),FILTER_VALIDATE_BOOLEAN)) {
    fwrite(STDERR,"offline_startup_guards_required\n"); exit(2);
}

require dirname(__DIR__,2).'/vendor/autoload.php';
require_once __DIR__.'/Stage19NativeLockQualification.php';

use Tests\Support\Stage19NativeLockQualification as Qualification;

try {
    $job=json_decode((string)stream_get_contents(STDIN,4097),true,8,JSON_THROW_ON_ERROR);
    if(!is_array($job)||array_keys($job)!==['run','role','directory','options']
        ||!is_string($job['run'])||preg_match('/\A[a-f0-9]{32}\z/D',$job['run'])!==1
        ||!in_array($job['role'],['holder','waiter'],true)||!is_array($job['options'])
        ||realpath($job['directory'])!==realpath(sys_get_temp_dir())
        ||array_diff(array_keys($job['options']),['rollback_fails','exit_early','exit_after_lock','unexpected_disconnect','wrong_identity','probe_fails'])!==[]
        ||array_filter($job['options'],static fn(mixed $value):bool=>!is_bool($value))!==[]){throw new RuntimeException('invalid_synthetic_job');}
    $pdo=stage19SyntheticConnection($job);
    Qualification::worker($pdo,$job);
}catch(Throwable $error){fwrite(STDERR,"synthetic_worker_rejected\n");exit(2);}

function stage19SyntheticConnection(array $job):object
{
    // An inert PDO-shaped transaction exercises the same begin/SELECT/rollback lifecycle.
    // No PDO constructor, native query, credential reader or cancellation SQL exists here.
    return new class($job) {
        public bool $active=false, $probeFailureArmed=false;
        public function __construct(public array $job){}
        public function beginTransaction():bool{$this->active=true;return true;}
        public function inTransaction():bool{
            if($this->probeFailureArmed && ($this->job['options']['probe_fails']??false)){throw new RuntimeException('synthetic_state_probe_failure');}
            return $this->active;
        }
        public function rollBack():bool{if($this->job['options']['rollback_fails']??false){return false;}$this->active=false;return true;}
        public function prepare(string $sql):object {
            if($sql!=='/* samass-stage19:'.$this->job['run'].':'.$this->job['role'].' */ SELECT id FROM client WHERE id=? FOR UPDATE'){throw new RuntimeException('unexpected_synthetic_query');}
            return new class($this) {
                public function __construct(private object $pdo){}
                public function execute(array $parameters):bool {
                    if($parameters!==[225]){throw new RuntimeException('wrong_synthetic_row');}
                    if($this->pdo->job['role']==='holder'){return true;}
                    $deadline=microtime(true)+3;
                    do {
                        $path=$this->pdo->job['directory'].'/cancel.json';
                        if(is_file($path)){
                            $cancel=json_decode((string)file_get_contents($path),true,8,JSON_THROW_ON_ERROR);
                            if(($cancel['run']??null)===$this->pdo->job['run']&&($cancel['connection_id']??null)===102){
                                $this->pdo->active=false;
                                if($this->pdo->job['options']['unexpected_disconnect']??false){
                                    $this->pdo->probeFailureArmed=true;throw new RuntimeException('unexpected_synthetic_error');
                                }
                                throw new Tests\Support\Stage19SyntheticConnectionClosed('synthetic_server_connection_closed');
                            }
                        }
                        if(is_file($this->pdo->job['directory'].'/abort_waiter.json')){throw new RuntimeException('synthetic_abort');}
                        usleep(10000);
                    }while(microtime(true)<$deadline);
                    throw new RuntimeException('synthetic_waiter_deadline');
                }
                public function fetchColumn():int{return 225;}
            };
        }
        public function query(string $sql):object {
            if($sql==='SELECT CONNECTION_ID() AS connection_id, CURRENT_USER() AS account, DATABASE() AS `database`'){
                $row=['connection_id'=>$this->job['role']==='holder'?101:102,
                    'account'=>($this->job['options']['wrong_identity']??false)?'other@localhost':'samass_stage16_test@127.0.0.1',
                    'database'=>'samass_stage16_auth_test'];
            }else{throw new RuntimeException('unexpected_synthetic_metadata');}
            return new class($row) {public function __construct(private array $row){}public function fetch():array{return $this->row;}};
        }
    };
}
