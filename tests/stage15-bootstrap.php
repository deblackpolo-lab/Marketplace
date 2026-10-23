<?php

declare(strict_types=1);

// Process-only: vendor stack traces must not retain credentials or query bindings.
ini_set('zend.exception_ignore_args', '1');
if (ini_get('zend.exception_ignore_args') !== '1') {
    throw new RuntimeException('Stage 15 blocked: private exception traces required.');
}

// Never load .env, bootstrap/app.php, application providers or Composer scripts.
require_once __DIR__.'/Support/Stage15DatabaseGuard.php';

use Tests\Support\Stage15DatabaseGuard;

$stage15Mode = getenv('STAGE15_MODE') ?: 'pure';
if (!in_array($stage15Mode, ['pure', 'approved-disposable'], true)) {
    throw new RuntimeException('Stage 15 blocked: invalid execution mode.');
}
define('STAGE15_SOURCE_ONLY', $stage15Mode === 'pure');

// Future DB runs must pass preflight BEFORE even the dependency autoloader.
// Approval inputs express an independently approved operation; they do not grant it.
if (!STAGE15_SOURCE_ONLY) {
    Stage15DatabaseGuard::fromEnvironment(dirname(__DIR__));
}

require_once dirname(__DIR__).'/vendor/autoload.php';
