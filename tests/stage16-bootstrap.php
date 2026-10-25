<?php

declare(strict_types=1);

// Source-only suite: do not load .env, bootstrap/app.php, providers or Artisan.
// No execution mode can opt this suite into a database or notification transport.
ini_set('zend.exception_ignore_args', '1');
if (ini_get('zend.exception_ignore_args') !== '1') {
    throw new RuntimeException('Private exception traces are required.');
}
define('STAGE16_SOURCE_ONLY', true);
require_once dirname(__DIR__).'/vendor/autoload.php';
require_once __DIR__.'/Support/Stage16AuthFixtures.php';
