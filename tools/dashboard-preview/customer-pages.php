<?php
declare(strict_types=1);
// CLI-only render of actual Blade views with in-memory fiction. No credentials/PDO.
ini_set('zend.exception_ignore_args', '1');
ini_set('display_errors', '0');
ini_set('log_errors', '0');
if (PHP_SAPI !== 'cli') { http_response_code(404); exit(1); }
define('STAGE16C_SOURCE_ONLY', true);
$root=dirname(__DIR__,2);
try {
require $root.'/vendor/autoload.php';
$runtime=str_replace('\\','/',sys_get_temp_dir()).'/samass-customer-preview-'.bin2hex(random_bytes(12));
if(!mkdir($runtime,0700))throw new RuntimeException('Private runtime unavailable.');
$runtime=str_replace('\\','/',(string)realpath($runtime));
foreach(['sessions','cache','views','bootstrap','storage/framework','storage/logs'] as $child)mkdir($runtime.'/'.$child,0700,true);
$profile=new App\Support\Stage16DevelopmentProfile([
    'runtime_directory'=>$runtime,'password'=>str_repeat('synthetic-no-database-',2),
    'application_key'=>'base64:'.base64_encode(random_bytes(32)),'database_access'=>false,
]);
    $app=$profile->application('/account');
    $app->make(Illuminate\Contracts\Http\Kernel::class)->bootstrap();
    $app['config']->set('session.driver','array');
    $app['session']->forgetDrivers();$app['session']->driver()->start();
    $app['view']->share('errors',new Illuminate\Support\ViewErrorBag());
    $routes=[
        'account'=>['auth.account','auth.stage16.customer.dashboard'],
        'orders'=>['client_commande','auth.stage16.customer.orders'],
        'details'=>['detail_compte','auth.stage16.customer.profile'],
        'order'=>['detail_commande_client','auth.stage16.customer.order'],
    ];
    foreach(['wishlist','addresses','password','notifications','support'] as $key)$routes[$key]=['auth.customer.'.$key,'auth.stage16.customer.page'];
    foreach([100439,100421,100403] as $id)$routes['order-'.$id]=['detail_commande_client','auth.stage16.customer.order'];
    $routes['orders-empty']=$routes['orders'];
    $routes['addresses-empty']=$routes['addresses'];
    $fragments=[];$checks=[];
    foreach(['en','fr'] as $lang)foreach($routes as $key=>[$routeName,$view]){
        $app->setLocale($lang);
        Mcamara\LaravelLocalization\Facades\LaravelLocalization::setLocale($lang);
        $route=$app['router']->getRoutes()->getByName($routeName);
        if(!$route)throw new RuntimeException('Missing protected route.');
        $request=Illuminate\Http\Request::create('http://127.0.0.1:8053/'.$key);
        $request->setRouteResolver(static fn()=>$route);$app->instance('request',$request);
        $client=(new App\Models\Client)->forceFill(['id'=>900001,'prenom'=>'Ama','nom'=>'Sample','email'=>'ama.sample@example.invalid','tel'=>null,'adresse'=>"12 Example Lane\nDemo Quarter, Sample City"]);
        $orders=collect();
        foreach([[100458,'transit','22000.00','2026-11-26'],[100439,'delivered','19500.00','2026-11-21'],[100421,'delivered','12500.00','2026-11-15'],[100403,'cancelled','9000.00','2026-11-10']] as [$id,$status,$amount,$date]){
            $orders->push((new App\Models\Order)->forceFill(['id'=>$id,'reference'=>'SAMPLE-'.$id,'datecmde'=>$date,'etat'=>__('dashboardpages.'.($status==='transit'?'in_transit':$status)),'etat1'=>null,'montant'=>$amount]));
        }
        $order=$orders->first();
        if(str_starts_with($key,'order-'))$order=$orders->firstWhere('id',(int)substr($key,6));
        $names=[100458=>['Wireless Gaming Controller','Manette de jeu sans fil'],100439=>['Portable Bluetooth Speaker','Enceinte Bluetooth portable'],100421=>['Digital Multimeter','Multimètre numérique'],100403=>['Digital Alarm Clock','Réveil numérique']];
        $deta=collect([(object)['produit_id'=>900003,'qte'=>1,'somligne'=>$order->montant]]);
        $productsById=collect([900003=>(object)['designation'=>$names[$order->id][$lang==='fr'?1:0],'prix'=>null]]);
        if($key==='addresses-empty')$client->adresse=null;
        $html=$app['view']->make($view,compact('client','orders','order','deta','productsById')+['cmde'=>$key==='orders-empty'?collect():$orders,'page'=>$key==='addresses-empty'?'addresses':$key])->render();
        $dom=new DOMDocument;@$dom->loadHTML('<?xml encoding="utf-8" ?>'.$html,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);
        $xpath=new DOMXPath($dom);$content=$xpath->query('//div[@class="sm-account-content"]')->item(0);
        if(!$content)throw new RuntimeException('Account content missing.');
        if($key==='orders-empty'&&!str_contains($html,__('customerpages.orders_empty')))throw new RuntimeException('Missing empty order state.');
        if($key==='addresses-empty'&&!str_contains($html,__('customerpages.addresses_gap')))throw new RuntimeException('Missing empty address state.');
        $fragment='';foreach($content->childNodes as $node)$fragment.=$dom->saveHTML($node);
        if(preg_match('/<form\b|name=["\']_token|<script\b|style=/i',$fragment))throw new RuntimeException('Unsafe fragment.');
        $fragments['customer-'.$key.'-'.$lang]=$fragment;
        $checks[]=['page'=>$key,'lang'=>$lang,'sidebar_links'=>$xpath->query('//aside[@class="sm-account-sidebar"]/nav/a')->length,'active_links'=>$xpath->query('//aside[@class="sm-account-sidebar"]/nav/a[@aria-current="page"]')->length,'queries'=>0];
        if($checks[array_key_last($checks)]['sidebar_links']!==8||$checks[array_key_last($checks)]['active_links']!==1)throw new RuntimeException('Sidebar state invalid.');
    }
    if($profile->connectionsVerified!==0||$app['db']->getConnections()!==[])throw new RuntimeException('Database connection forbidden.');
    $dir=$root.'/storage/app/private/dashboard-samples-20261127/site';
    file_put_contents($dir.'/customer-fragments.json',json_encode($fragments,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
    file_put_contents($root.'/storage/app/private/customer-pages-20261127/blade-render-results.json',json_encode(['checks'=>$checks,'database_connections'=>0,'runtime'=>$runtime],JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));
    echo json_encode(['pages'=>count($checks),'database_connections'=>0,'sidebar_checks'=>'passed']).PHP_EOL;
}catch(Throwable $error){
    file_put_contents($root.'/storage/app/private/customer-pages-20261127/render-stop.json',json_encode(['class'=>get_class($error),'message'=>$error->getMessage(),'file'=>basename($error->getFile()),'line'=>$error->getLine()],JSON_THROW_ON_ERROR));
    fwrite(STDERR,'Customer preview STOP: '.get_class($error).' at '.basename($error->getFile()).':'.$error->getLine().PHP_EOL);exit(1);
}finally{
    if(isset($profile))$profile->restoreEnvironment();
    // Retain this owned private runtime as diagnostic evidence; no shared cleanup.
}
