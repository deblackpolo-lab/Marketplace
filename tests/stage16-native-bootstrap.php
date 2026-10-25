<?php

declare(strict_types=1);

ini_set('zend.exception_ignore_args', '1');
ini_set('display_errors', '0');
ini_set('log_errors', '0');
require dirname(__DIR__).'/vendor/autoload.php';
$input = json_decode((string) stream_get_contents(STDIN, 8193), true, 8, JSON_THROW_ON_ERROR);
if (!is_array($input)) { throw new LogicException('Private native input required.'); }
Tests\Support\Stage16NativeEnvironment::initialize($input);
unset($input);
