<?php
declare(strict_types=1);
// CLI-only fictional shell rendering; actual application controllers never load this.
ini_set('zend.exception_ignore_args','1');ini_set('display_errors','0');ini_set('log_errors','0');
if(PHP_SAPI!=='cli'){http_response_code(404);exit(1);}
define('STAGE16C_SOURCE_ONLY',true);
define('SAMASS_SELLER_REFERENCE_RENDERER',true);
$root=dirname(__DIR__,2);$packet=$root.'/storage/app/private/seller-references-20261127';
try{
    if(!is_dir($packet))mkdir($packet,0700,true);
    require $root.'/vendor/autoload.php';
    $runtime=sys_get_temp_dir().'/samass-seller-ui-'.bin2hex(random_bytes(12));mkdir($runtime,0700);
    $runtime=str_replace('\\','/',(string)realpath($runtime));
    foreach(['sessions','cache','views','bootstrap','storage/framework','storage/logs']as$child)mkdir($runtime.'/'.$child,0700,true);
    $profile=new App\Support\Stage16DevelopmentProfile(['runtime_directory'=>$runtime,'password'=>str_repeat('synthetic-no-database-',2),'application_key'=>'base64:'.base64_encode(random_bytes(32)),'database_access'=>false]);
    $app=$profile->application('/seller/products');$app->make(Illuminate\Contracts\Http\Kernel::class)->bootstrap();
    $app['config']->set('session.driver','array');$app['session']->forgetDrivers();$app['session']->driver()->start();
    $app['view']->share('errors',new Illuminate\Support\ViewErrorBag);
    $actor=(new App\Models\Client)->forceFill(['id'=>900001,'prenom'=>'Ama','nom'=>'Sample','email'=>'seller.sample@example.invalid']);
    $app['auth']->guard('client')->setUser($actor);
    $site=$root.'/storage/app/private/dashboard-samples-20261127/site';
    $content=json_decode(file_get_contents($site.'/seller-content.json'),true,512,JSON_THROW_ON_ERROR);
    $output=[];$checks=[];
    foreach($content as$name=>$entry){
        if(!preg_match('/^seller-(dashboard|products|orders|sales|promotions|reviews|store|reports|payouts|settings)-(en|fr)$/D',$name,$m))throw new RuntimeException('Unknown seller view');
        $sellerPage=$m[1];$lang=$m[2];$app->setLocale($lang);Mcamara\LaravelLocalization\Facades\LaravelLocalization::setLocale($lang);
        $request=Illuminate\Http\Request::create('http://127.0.0.1:8046/seller/products?view='.$sellerPage);
        $request->setRouteResolver(fn()=>$app['router']->getRoutes()->getByName('seller.products.index'));$app->instance('request',$request);
        $factory=$app['view'];
        $reference=isset($entry['model']);
        if($reference){$sellerPreview=$entry['model'];$entry['content']=$factory->make('seller.stage19.partials.page',compact('sellerPage','sellerPreview'))->render();}
        $factory->startSection('dashboard-title',$entry['title']??__('sellerpages.'.$sellerPage));$factory->startSection('dashboard-intro',__($reference?'sellerreference.intro_'.$sellerPage:'sellerpages.sample_notice'));$factory->startSection('dashboard-content',new Illuminate\Support\HtmlString($entry['content']));
        $html=$factory->make('seller.stage19.layout',compact('sellerPage'))->render();
        $dom=new DOMDocument;@$dom->loadHTML('<?xml encoding="utf-8" ?>'.$html,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);
        $xp=new DOMXPath($dom);
        foreach(iterator_to_array($xp->query('//form'))as$form){
            $button=$dom->createElement('button');$button->setAttribute('type','button');$button->setAttribute('disabled','');$button->setAttribute('class','ds-logout');$button->setAttribute('aria-label',__('authstage16.sign_out').' — SAMPLE');
            $button->setAttribute('title',__('storefront.feature_unavailable'));
            foreach(iterator_to_array($form->childNodes)as$child)if($child instanceof DOMElement&&$child->tagName==='button')foreach(iterator_to_array($child->childNodes)as$node)$button->appendChild($node->cloneNode(true));
            $form->parentNode->replaceChild($button,$form);
        }
        foreach($xp->query('//*[@src or @href]')as$element){
            $attr=$element->hasAttribute('src')?'src':'href';$uri=$element->getAttribute($attr);
            if($attr==='href'&&str_starts_with($uri,'#'))continue;
            $url=parse_url($uri);$path=$url['path']??'';$targetLang=$lang;
            if(preg_match('~^/(en|fr)(/|$)~',$path,$lm)){$targetLang=$lm[1];$path=substr($path,strlen($lm[0])-($lm[2]==='/'?1:0));}
            if($element->tagName==='a'){
                parse_str($url['query']??'',$query);
                if(rtrim($path,'/')==='/seller/products'){$target=$query['view']??'products';if(!in_array($target,['dashboard','products','orders','sales','promotions','reviews','store','reports','payouts','settings'],true))throw new RuntimeException('Unknown nav target');$element->setAttribute('href','/seller-'.$target.'-'.$targetLang.'.html'.(isset($url['fragment'])?'#'.$url['fragment']:''));}
                elseif($path===''||$path==='/')$element->setAttribute('href','http://127.0.0.1:8052/'.$targetLang);
                elseif($path==='/contact-us')$element->setAttribute('href','/customer-support-'.$lang.'.html');
                else throw new RuntimeException('Unapproved fixture link');
            }elseif(str_starts_with($uri,'http://127.0.0.1:8046/'))$element->setAttribute($attr,$url['path']);
        }
        $body=$dom->getElementsByTagName('body')->item(0);$body->setAttribute('class',$body->getAttribute('class').' pv');
        $head=$dom->getElementsByTagName('head')->item(0);
        $css=$dom->createElement('link');$css->setAttribute('rel','stylesheet');$css->setAttribute('href','/preview.css');
        $sellerCss=$xp->query('//link[contains(@href,"seller-pages.css")]')->item(0);$head->insertBefore($css,$sellerCss);
        $script=$dom->createElement('script');$script->setAttribute('src','/preview.js');$script->setAttribute('defer','');$head->appendChild($script);
        $bar=$dom->createElement('aside');$bar->setAttribute('class','pv-preview-bar');$strong=$dom->createElement('strong','SAMPLE DATA — VISUAL PREVIEW ONLY');$bar->appendChild($strong);
        $nav=$dom->createElement('nav');$a=$dom->createElement('a',$lang==='fr'?'EN':'FR');$a->setAttribute('href','/seller-'.$sellerPage.'-'.($lang==='fr'?'en':'fr').'.html');$nav->appendChild($a);$bar->appendChild($nav);$body->appendChild($bar);
        $live=$dom->createElement('div');$live->setAttribute('id','preview-announcement');$live->setAttribute('class','ds-sr');$live->setAttribute('aria-live','polite');$body->appendChild($live);
        $html=$dom->saveHTML();$html=preg_replace('/<\?xml.*?\?>/','',$html);
        if(str_contains($html,'name="_token"')||$xp->query('//form')->length)throw new RuntimeException('Fixture must not expose a form or token');
        $links=$xp->query('//a[@data-seller-destination]');$active=$xp->query('//a[@data-seller-destination and @aria-current="page"]');
        if($links->length!==10||$active->length!==1)throw new RuntimeException('Seller sidebar contract');
        $output[$name]=$html;$checks[]=['page'=>$sellerPage,'lang'=>$lang,'links'=>10,'active'=>1,'database_connections'=>0];
    }
    if($profile->connectionsVerified!==0||$app['db']->getConnections()!==[])throw new RuntimeException('No native connection allowed');
    file_put_contents($site.'/seller-pages.json',json_encode($output,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
    file_put_contents($packet.'/shell-render-results.json',json_encode(['checks'=>$checks,'runtime'=>$runtime,'database_connections'=>0],JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));
    echo json_encode(['seller_pages'=>count($checks),'shared_blade_layout'=>true,'database_connections'=>0]).PHP_EOL;
}catch(Throwable$error){file_put_contents($packet.'/render-stop.json',json_encode(['class'=>get_class($error),'message'=>$error->getMessage(),'file'=>basename($error->getFile()),'line'=>$error->getLine()]));fwrite(STDERR,'Seller renderer STOP: '.get_class($error).' at '.basename($error->getFile()).':'.$error->getLine().PHP_EOL);exit(1);}
finally{if(isset($profile))$profile->restoreEnvironment();}
