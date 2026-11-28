<?php
declare(strict_types=1);
require __DIR__.'/guard.php';
$root=dirname(__DIR__,2);
header('X-Robots-Tag: noindex, nofollow');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'none'; style-src 'self'; script-src 'self'; img-src 'self'; font-src 'self'; connect-src 'none'; form-action 'none'; base-uri 'none'; frame-ancestors 'none'");
header('Permissions-Policy: payment=(),camera=(),microphone=(),geolocation=()');
$environment=getenv('APP_ENV');
$processEnvironment=$environment===false?null:$environment;
if (!samassPreviewAllowed(PHP_SAPI,$_SERVER,samassPreviewFileEnvironment($root),$processEnvironment,is_file($root.'/bootstrap/cache/config.php'))) {
    http_response_code(403); echo 'Local visual preview unavailable.'; return;
}
$method=$_SERVER['REQUEST_METHOD']??'';
if (!in_array($method,['GET','HEAD'],true)) { http_response_code(405);header('Allow: GET, HEAD');echo 'Read-only preview.';return; }
$uri=$_SERVER['REQUEST_URI']??'';
$path=(string)parse_url($uri,PHP_URL_PATH);
if ($path!==rawurldecode($path)||parse_url($uri,PHP_URL_QUERY)!==null) { http_response_code(404);return; }
$site=$root.'/storage/app/private/dashboard-samples-20261127/site';
$target=null;
if ($path==='/') {header('Location: /customer-account-en.html',true,302);return;}
if (preg_match('~^/(customer-(?:account|orders|wishlist|addresses|details|password|notifications|support|order|order-100439|order-100421|order-100403|orders-empty|addresses-empty)|seller-(?:dashboard|management|products|orders|sales|promotions|reviews|store|reports|payouts|settings)|admin-(?:dashboard|overview|sellers|customers|products|orders|reviews|reports|categories|promotions|banners|content|transactions|payouts|commissions|invoices|settings|roles|audit|backup))-(en|fr)\.html$~D',$path)) {
    $target=$site.$path;
} elseif ($path==='/preview.css'||$path==='/preview.js') {
    $target=__DIR__.$path;
} elseif ($path==='/favicon.ico') {
    $target=$root.'/public/assets/images/aa.ico';
} elseif (is_file($site.'/asset-map.json')) {
    $assets=json_decode(file_get_contents($site.'/asset-map.json'),true,512,JSON_THROW_ON_ERROR);
    if (isset($assets[$path])&&is_string($assets[$path])) {
        $candidate=realpath($root.'/'.$assets[$path]);
        $allowedRoots=[realpath($root.'/public/assets'),realpath($root.'/storage/app/public/Image_produit/samass-demo-v1'),realpath($root.'/storage/app/public/Image_logo/samass-demo-v1')];
        foreach($allowedRoots as $allowedRoot)if($allowedRoot!==false&&$candidate!==false&&str_starts_with($candidate,$allowedRoot.DIRECTORY_SEPARATOR)){$target=$candidate;break;}
    }
}
if ($target===null||!is_file($target)) {http_response_code(404);return;}
$type=['html'=>'text/html; charset=UTF-8','css'=>'text/css; charset=UTF-8','js'=>'application/javascript; charset=UTF-8','png'=>'image/png','jpg'=>'image/jpeg','woff2'=>'font/woff2','ico'=>'image/vnd.microsoft.icon'][strtolower(pathinfo($target,PATHINFO_EXTENSION))]??null;
if($type===null){http_response_code(404);return;}
header('Content-Type: '.$type);
header('Content-Length: '.filesize($target));
if($method!=='HEAD')readfile($target);
