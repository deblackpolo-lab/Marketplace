<?php

declare(strict_types=1);

// Declaration-only import; no vendor, application, configuration or credentials.
require_once __DIR__.'/../tests/Support/Stage15DevelopmentPlan.php';

if (PHP_SAPI === 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    try {
        if (count($argv ?? []) > 2 || !in_array($argv[1] ?? '--check', ['--check', '--plan'], true)) {
            throw new RuntimeException('Source-only arguments required.');
        }
        fwrite(STDOUT, json_encode(Tests\Support\Stage15DevelopmentPlan::plan(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES).PHP_EOL);
        exit(0);
    } catch (Throwable) {
        fwrite(STDERR, 'Stage 15 development plan blocked; no database connection or execution is available.'.PHP_EOL);
        exit(2);
    }
}
