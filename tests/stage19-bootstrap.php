<?php

declare(strict_types=1);

// Validate startup restrictions before loading project fixtures and source code.
// PHP applies the required -d restrictions before PHPUnit's own Composer autoload.
// This entry never loads dotenv, bootstrap/app.php, native input or a connector.
if (PHP_SAPI !== 'cli' || PHP_VERSION_ID < 80400 || PHP_VERSION_ID >= 80500) {
    throw new RuntimeException('PHP 8.4 CLI is required for Stage19 source tests.');
}
$disabledClasses = array_map('strtolower', array_filter(array_map('trim', explode(',', (string) ini_get('disable_classes')))));
foreach (['PDO', 'mysqli', 'SQLite3'] as $class) {
    if (!in_array(strtolower($class), $disabledClasses, true)) {
        throw new RuntimeException('Native database classes must be disabled before Stage19 autoload.');
    }
}
$disabledFunctions = array_filter(array_map('trim', explode(',', (string) ini_get('disable_functions'))));
$nativeFunctions = ['mysqli_connect', 'mysqli_real_connect', 'pg_connect', 'pg_pconnect',
    'oci_connect', 'oci_pconnect', 'odbc_connect', 'odbc_pconnect', 'sqlite_open', 'sqlite_popen',
    'sqlsrv_connect', 'fsockopen', 'pfsockopen', 'stream_socket_client', 'stream_socket_server',
    'socket_create', 'socket_connect', 'curl_init', 'curl_exec', 'curl_multi_init', 'curl_multi_exec'];
foreach ($nativeFunctions as $function) {
    if (!in_array($function, $disabledFunctions, true) || function_exists($function)) {
        throw new RuntimeException('Native connection and network functions must be disabled.');
    }
}
if (filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN)) {
    throw new RuntimeException('Remote file streams must be disabled for source tests.');
}
unset($disabledClasses, $disabledFunctions, $nativeFunctions, $class, $function);

require_once __DIR__.'/stage18-bootstrap.php';
define('STAGE19_SOURCE_ONLY', true);
require_once __DIR__.'/Support/Stage19ProductFixtures.php';
