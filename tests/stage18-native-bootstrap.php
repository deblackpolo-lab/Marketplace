<?php

declare(strict_types=1);

// Separately approved native entry; never included by the source-only bootstrap.
ini_set('zend.exception_ignore_args', '1');
ini_set('display_errors', '0');
ini_set('log_errors', '0');
if (PHP_SAPI !== 'cli' || PHP_VERSION !== '8.4.27'
    || str_replace('\\', '/', (string) getcwd()) !== 'C:/Users/Nana Kwadwo/Documents/Marketplace'
    || defined('STAGE18_SOURCE_ONLY') || defined('STAGE17_SOURCE_ONLY') || defined('STAGE16C_SOURCE_ONLY')) {
    throw new LogicException('Explicit canonical Stage18 native execution required.');
}
$bytes = stream_get_contents(STDIN, 32769);
if (!is_string($bytes) || strlen($bytes) > 32768) {
    throw new LogicException('Bounded private native input required.');
}
$input = json_decode($bytes, true, 64, JSON_THROW_ON_ERROR);
unset($bytes);
if (!is_array($input) || array_keys($input) !== ['settings', 'password', 'password_hash', 'plan']) {
    throw new LogicException('Exact private native input required.');
}
require_once dirname(__DIR__).'/vendor/autoload.php';
require_once __DIR__.'/Support/Stage18NativeFixtures.php';
$profile = new App\Support\Stage18NativeProfile($input['settings']);
$profile->assertDatabaseAccess();
$evidence = $input['settings']['evidence_directory'];
$schema = json_decode((string) file_get_contents($evidence.'/schema.json'), true, 128, JSON_THROW_ON_ERROR);
foreach (['status' => 'SCHEMA_PASS', 'authorization' => App\Support\Stage18NativeProfile::AUTHORIZATION,
    'checkpoint' => App\Support\Stage18NativeProfile::CHECKPOINT, 'database' => App\Support\Stage18NativeProfile::DATABASE] as $key => $expected) {
    if (($schema[$key] ?? null) !== $expected) {
        throw new LogicException('Fresh verified seller schema required before native fixtures.');
    }
}
if (($input['plan']['baseline_record_sha256'] ?? null) !== ($schema['test']['record_sha256'] ?? null)
    || ($input['plan']['next_ids'] ?? null) !== ($schema['test']['next_ids'] ?? null)) {
    throw new LogicException('Native fixture plan must match the installed private baseline.');
}
$GLOBALS['stage18_native'] = ['profile' => $profile, 'plan' => $input['plan'],
    'password' => $input['password'], 'password_hash' => $input['password_hash']];
unset($input, $schema);
register_shutdown_function(static function () use ($evidence): void {
    $acceptance = $GLOBALS['stage18_native_acceptance'] ?? null;
    $rollback = $GLOBALS['stage18_native_rollback'] ?? null;
    $value = ['status' => is_array($acceptance) && ($rollback['status'] ?? null) === 'ROLLBACK_VERIFIED' ? 'NATIVE_PASS' : 'NATIVE_INCOMPLETE',
        'authorization' => App\Support\Stage18NativeProfile::AUTHORIZATION,
        'checkpoint' => App\Support\Stage18NativeProfile::CHECKPOINT,
        'database' => App\Support\Stage18NativeProfile::DATABASE,
        'acceptance' => $acceptance, 'rollback' => $rollback, 'utc' => gmdate('c')];
    $stream = fopen($evidence.'/native-execution.json', 'xb');
    if (is_resource($stream)) {
        fwrite($stream, json_encode($value, JSON_THROW_ON_ERROR));
        fflush($stream); fsync($stream); fclose($stream);
    }
});
