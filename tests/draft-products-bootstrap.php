<?php

declare(strict_types=1);

// Test process loads ONLY the SQLite PDO driver (-n); no .env, native inputs or application bootstrap.
ini_set('zend.exception_ignore_args', '1');
if (PHP_SAPI !== 'cli' || PHP_VERSION_ID < 80400 || PHP_VERSION_ID >= 80500
    || PDO::getAvailableDrivers() !== ['sqlite'] || filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN)) {
    throw new RuntimeException('PHP 8.4, SQLite-only PDO and disabled remote streams required.');
}
foreach (['fsockopen', 'pfsockopen', 'stream_socket_client', 'stream_socket_server', 'socket_create',
    'socket_connect', 'curl_init', 'curl_exec', 'curl_multi_init', 'curl_multi_exec'] as $function) {
    if (function_exists($function)) { throw new RuntimeException('Networking must be disabled before test autoload.'); }
}
require_once dirname(__DIR__).'/vendor/autoload.php';
define('SAMASS_DRAFT_SQLITE_ONLY', true);
require_once __DIR__.'/Support/Stage16AuthFixtures.php';
require_once __DIR__.'/Support/Stage18SellerFixtures.php';
require_once __DIR__.'/Support/DraftProductFixture.php';
