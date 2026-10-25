<?php

declare(strict_types=1);

// Intentionally no execution action: future operational approval is separate.
ini_set('zend.exception_ignore_args', '1');
ini_set('display_errors', '0');
ini_set('log_errors', '0');
if (PHP_SAPI !== 'cli' || count($argv) !== 2 || $argv[1] !== '--check') {
    fwrite(STDERR, "SOURCE_ONLY: only --check is supported; no database operation is authorized.\n");
    exit(2);
}

try {
    require dirname(__DIR__).'/vendor/autoload.php';
    $paths = App\Support\Stage16DevelopmentProfile::migrationPaths();
    $hashes = [];
    foreach ($paths as $path) {
        $file = dirname(__DIR__).'/'.$path;
        if (!is_file($file)) {
            throw new LogicException('Required migration source is absent.');
        }
        $hashes[$path] = hash_file('sha256', $file);
    }
    echo json_encode([
        'status' => 'SOURCE_READINESS_CHECK',
        'database' => App\Support\Stage16DevelopmentProfile::DATABASE,
        'source_only' => true,
        'execution_authorized' => false,
        'connection_attempted' => false,
        'application_bootstrapped' => false,
        'migration_source_sha256' => $hashes,
    ], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL;
} catch (Throwable) {
    fwrite(STDERR, "SOURCE_CHECK_STOP: required source could not be verified.\n");
    exit(2);
}
