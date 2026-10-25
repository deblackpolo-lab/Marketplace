<?php

declare(strict_types=1);

// Explicit source/mock execution only. No dotenv, native credentials or SQL opt-in.
ini_set('zend.exception_ignore_args', '1');
ini_set('display_errors', '0');
ini_set('log_errors', '0');
if (ini_get('zend.exception_ignore_args') !== '1') {
    throw new RuntimeException('Private exception traces are required.');
}
define('STAGE17_SOURCE_ONLY', true);
define('STAGE16C_SOURCE_ONLY', true);
require_once dirname(__DIR__).'/vendor/autoload.php';
require_once __DIR__.'/Support/Stage16AuthFixtures.php';
require_once __DIR__.'/Support/Stage17AuthorizationFixtures.php';
