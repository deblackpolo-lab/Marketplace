<?php

declare(strict_types=1);

// Only a separately reviewed private operator may provide this bounded input.
// No dotenv, ambient connection settings, migration or fixture setup occurs here.
ini_set('zend.exception_ignore_args', '1');
ini_set('display_errors', '0');
ini_set('log_errors', '0');

try {
    if (PHP_VERSION !== '8.4.27' || defined('STAGE16C_SOURCE_ONLY')) {
        throw new LogicException('Approved native test process required.');
    }
    $privateInput = stream_get_contents(STDIN, 16385);
    if (!is_string($privateInput) || strlen($privateInput) > 16384) {
        throw new LogicException('Bounded private native input required.');
    }
    $nativeInput = json_decode($privateInput, true, 16, JSON_THROW_ON_ERROR);
    unset($privateInput);
    $evidence = 'C:/Users/Nana Kwadwo/.codex/backups/samassmarket/stage16c-20261025T052232Z-5aa9365b';
    $checkpoint = 'dcd6d006b8d1b8c507dae1044c10496730e465f8';
    $authorization = '14c8512f-452e-4164-be8b-a81bd50a60d8';
    if (!is_array($nativeInput) || array_keys($nativeInput) !== ['evidence', 'profile', 'acceptance']
        || $nativeInput['evidence'] !== $evidence || !is_array($nativeInput['profile']) || !is_array($nativeInput['acceptance'])
        || str_replace('\\', '/', getcwd()) !== str_replace('\\', '/', dirname(__DIR__))
        || !is_file($evidence.'/native-intent.json') || is_file($evidence.'/failure.json')
        || trim((string) file_get_contents(dirname(__DIR__).'/.git/HEAD')) !== 'ref: refs/heads/main'
        || trim((string) file_get_contents(dirname(__DIR__).'/.git/refs/heads/main')) !== $checkpoint) {
        throw new LogicException('Approved private native acceptance context required.');
    }
    foreach (['preflight.json' => 'PREFLIGHT_PASS', 'backup-verification.json' => 'BACKUP_VERIFIED',
        'migrate.json' => 'MIGRATION_PASS', 'after-schema.json' => 'SCHEMA_PASS',
        'provision.json' => 'PROVISION_PASS', 'administrator.json' => 'ADMINISTRATOR_PASS'] as $name => $status) {
        $gate = json_decode((string) file_get_contents($evidence.'/'.$name), true, 128, JSON_THROW_ON_ERROR);
        if (($gate['status'] ?? null) !== $status || ($gate['database'] ?? null) !== 'samassmarket_dev_v2'
            || ($gate['authorization'] ?? null) !== $authorization || ($gate['checkpoint'] ?? null) !== $checkpoint) {
            throw new LogicException('Native operation acceptance gates incomplete.');
        }
    }
    require_once dirname(__DIR__).'/vendor/autoload.php';
    if (($nativeInput['profile']['purpose'] ?? null) !== 'runtime'
        || ($nativeInput['profile']['database_access'] ?? null) !== true) {
        throw new LogicException('Scoped runtime profile required.');
    }
    $GLOBALS['stage16c_native'] = [
        'profile' => new App\Support\Stage16DevelopmentProfile($nativeInput['profile']),
        'settings' => $nativeInput['acceptance'],
    ];
    unset($nativeInput);
} catch (Throwable) {
    unset($nativeInput, $privateInput);
    throw new LogicException('Stage16C native bootstrap stopped; preserve private evidence.');
}
