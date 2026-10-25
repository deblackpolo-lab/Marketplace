<?php

declare(strict_types=1);

// Explicit private native profile. The source-only bootstrap never includes this.
ini_set('zend.exception_ignore_args', '1');
ini_set('display_errors', '0');
ini_set('log_errors', '0');
if (PHP_SAPI !== 'cli' || PHP_VERSION !== '8.4.27'
    || str_replace('\\', '/', (string) getcwd()) !== 'C:/Users/Nana Kwadwo/Documents/Marketplace'
    || defined('STAGE17_SOURCE_ONLY') || defined('STAGE16C_SOURCE_ONLY')) {
    throw new LogicException('Explicit canonical native execution required.');
}
$bytes = stream_get_contents(STDIN, 32769);
$input = json_decode($bytes, true, 64, JSON_THROW_ON_ERROR);
unset($bytes);
if (!is_array($input) || array_keys($input) !== ['settings', 'password', 'password_hash', 'plan']) {
    throw new LogicException('Private native input required.');
}
require_once dirname(__DIR__).'/vendor/autoload.php';
require_once __DIR__.'/Support/Stage17NativeFixtures.php';
$profile = new App\Support\Stage17NativeProfile($input['settings']);
$profile->assertDatabaseAccess();
$GLOBALS['stage17_native'] = ['profile' => $profile, 'plan' => $input['plan'],
    'password' => $input['password'], 'password_hash' => $input['password_hash']];
$evidence = $input['settings']['evidence_directory'];
unset($input);
register_shutdown_function(static function () use ($evidence): void {
    $acceptance = $GLOBALS['stage17_native_acceptance'] ?? null;
    $rollback = $GLOBALS['stage17_native_rollback'] ?? null;
    $value = ['status' => is_array($acceptance) && ($rollback['status'] ?? null) === 'ROLLBACK_VERIFIED' ? 'NATIVE_PASS' : 'NATIVE_INCOMPLETE',
        'authorization' => App\Support\Stage17NativeProfile::AUTHORIZATION,
        'checkpoint' => App\Support\Stage17NativeProfile::CHECKPOINT,
        'database' => App\Support\Stage17NativeProfile::DATABASE,
        'acceptance' => $acceptance, 'rollback' => $rollback, 'utc' => gmdate('c')];
    $stream = fopen($evidence.'/native-execution.json', 'xb');
    if (is_resource($stream)) { fwrite($stream, json_encode($value, JSON_THROW_ON_ERROR)); fflush($stream); fsync($stream); fclose($stream); }
});
