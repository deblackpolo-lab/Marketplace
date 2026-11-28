<?php
declare(strict_types=1);
require __DIR__.'/guard.php';
$server=['REMOTE_ADDR'=>'127.0.0.1','HTTP_HOST'=>'127.0.0.1:8053','SERVER_PORT'=>'8053'];
$cases=[
 ['local CLI server',true,'cli-server',$server,'local',null,false],
 ['production process',false,'cli-server',$server,'local','production',false],
 ['staging process',false,'cli-server',$server,'local','staging',false],
 ['production file',false,'cli-server',$server,'production',null,false],
 ['missing environment',false,'cli-server',$server,'',null,false],
 ['cached config',false,'cli-server',$server,'local',null,true],
 ['production PHP-FPM',false,'fpm-fcgi',$server,'local',null,false],
 ['apache handler',false,'apache2handler',$server,'local',null,false],
 ['remote peer',false,'cli-server',array_replace($server,['REMOTE_ADDR'=>'192.0.2.1']),'local',null,false],
 ['DNS/host mismatch',false,'cli-server',array_replace($server,['HTTP_HOST'=>'example.invalid:8053']),'local',null,false],
 ['wrong port',false,'cli-server',array_replace($server,['SERVER_PORT'=>80]),'local',null,false],
 ['missing identity',false,'cli-server',[],'local',null,false],
];
foreach(['HTTP_FORWARDED','HTTP_X_FORWARDED_FOR','HTTP_X_FORWARDED_HOST','HTTP_X_FORWARDED_PROTO','HTTP_X_ORIGINAL_URL','HTTP_X_REWRITE_URL'] as $header)$cases[]=[$header,false,'cli-server',array_replace($server,[$header=>'127.0.0.1']),'local',null,false];
foreach($cases as [$name,$expected,$sapi,$metadata,$fileEnv,$processEnv,$cached]){
 $actual=samassPreviewAllowed($sapi,$metadata,$fileEnv,$processEnv,$cached);
 if($actual!==$expected){fwrite(STDERR,"Guard failure: ".$name.PHP_EOL);exit(1);}
}
echo json_encode(['guard_cases'=>count($cases),'passed'=>true,'database_connections'=>0],JSON_THROW_ON_ERROR).PHP_EOL;
