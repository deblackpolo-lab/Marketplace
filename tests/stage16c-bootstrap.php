<?php

declare(strict_types=1);

// No dotenv, application bootstrap, database setup or execution opt-in here.
ini_set('zend.exception_ignore_args', '1');
ini_set('display_errors', '0');
ini_set('log_errors', '0');
if (ini_get('zend.exception_ignore_args') !== '1') {
    throw new RuntimeException('Private exception traces are required.');
}
define('STAGE16C_SOURCE_ONLY', true);
require_once dirname(__DIR__).'/vendor/autoload.php';
