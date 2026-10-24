<?php

declare(strict_types=1);

/**
 * Trusted DBA supervisor, one migration step only. Default/direct invocation is
 * CLOSED. A later explicitly approved launcher must enable immutable native and
 * inspection flags, supply the exact private stdin envelope and hold maintenance.
 * Owner credentials remain in this process; child env contains scoped inputs only.
 * No snapshot transaction is held across child DDL. Pipe stalls halt progress;
 * ten-second freshness checks reject stale replies, not promise Windows IO abort.
 */
function stage15cInspectMain(array $arguments): int
{
    $reader = null;
    try {
        if (PHP_SAPI !== 'cli' || !in_array($arguments, [['--supervise'], ['--inspect-only']], true) || !defined('STAGE15C_NATIVE_ENABLED') || STAGE15C_NATIVE_ENABLED !== true
            || !defined('STAGE15_SOURCE_ONLY') || STAGE15_SOURCE_ONLY !== false || !defined('STAGE15C_INSPECTION_ENABLED') || STAGE15C_INSPECTION_ENABLED !== true) {
            throw new RuntimeException('Separate native inspection authority required.');
        }
        ini_set('zend.exception_ignore_args', '1');
        if (ini_get('zend.exception_ignore_args') !== '1') { throw new RuntimeException('Private traces required.'); }
        $root = 'C:/Users/Nana Kwadwo/Documents/Marketplace';
        require_once $root.'/tests/Support/Stage15ProtectedMigrationGuard.php';
        $policy = \Tests\Support\Stage15ProtectedMigrationGuard::class;
        $workspace = $policy::currentWorkspace();
        // No dependency/application bootstrap precedes private process input checks.
        $bytes = fgets(STDIN, 65537);
        if (!is_string($bytes) || strlen($bytes) > 65536 || !str_ends_with($bytes, "\n")) { throw new RuntimeException('Bounded private input required.'); }
        $inputs = json_decode($bytes, true, 32, JSON_THROW_ON_ERROR);
        if ($arguments === ['--inspect-only']) {
            if (!is_array($inputs) || array_keys($inputs) !== ['inspection_approval', 'inspector'] || !is_array($inputs['inspection_approval'])
                || array_keys($inputs['inspection_approval']) !== ['approval_id', 'account', 'operations']
                || !is_string($inputs['inspection_approval']['approval_id']) || trim($inputs['inspection_approval']['approval_id']) === ''
                || !is_string($inputs['inspection_approval']['account']) || trim($inputs['inspection_approval']['account']) === ''
                || $inputs['inspection_approval']['operations'] !== ['connect_inspector', 'fixed_read_inspection'] || !is_array($inputs['inspector'])) { throw new RuntimeException('Read-only authority only required.'); }
            $ambient = $policy::environment();
            foreach ($ambient as $value) { if ($value !== '' && $value !== null && $value !== false) { throw new RuntimeException('Unexpected ambient configuration.'); } }
            // Internal source policy supplies comparison pins, NOT migration authority.
            $comparison = ['approval_id' => 'inspection-only-comparison', 'checkpoint' => $policy::CHECKPOINT, 'root' => $policy::ROOT,
                'host' => '127.0.0.1', 'port' => 3306, 'hostname' => 'King', 'server_version' => '10.4.32-MariaDB', 'database' => $policy::DATABASE,
                'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci', 'migration' => array_key_first($policy::MIGRATIONS), 'operations' => $policy::operations(),
                'backup_manifest_sha256' => $policy::BACKUP_MANIFEST_SHA256, 'maintenance_reference' => 'read-only-no-migration-authority', 'inspection_reference' => $inputs['inspection_approval']['approval_id']];
            $guard = new $policy($comparison, ['STAGE15C_MODE' => 'pure'], $workspace);
            require_once $root.'/vendor/autoload.php';
            if (\Composer\InstalledVersions::getPrettyVersion('laravel/framework') !== 'v13.38.0') { throw new RuntimeException('Framework drift.'); }
            require_once $root.'/tests/Support/Stage15ProtectedMigrationCommand.php';
            $reader = new \Tests\Support\Stage15NativeInspectionReader($inputs['inspector']);
            $supervisor = new \Tests\Support\Stage15IndependentInspectionSupervisor($guard, $reader, $inputs['inspection_approval']['account']);
            unset($bytes, $inputs);
            fwrite(STDOUT, json_encode($supervisor->inspectOnly(), JSON_THROW_ON_ERROR).PHP_EOL);
            return 0;
        }
        if (!is_array($inputs) || array_keys($inputs) !== ['approval', 'inspection_approval', 'inspector', 'migrator', 'evidence_directory']
            || !is_array($inputs['approval']) || !is_array($inputs['inspection_approval'])
            || array_keys($inputs['inspection_approval']) !== ['approval_id', 'account', 'operations']
            || !is_string($inputs['inspection_approval']['approval_id']) || trim($inputs['inspection_approval']['approval_id']) === ''
            || !is_string($inputs['inspection_approval']['account']) || trim($inputs['inspection_approval']['account']) === ''
            || $inputs['inspection_approval']['operations'] !== ['connect_inspector', 'fixed_read_inspection', 'supervise_one_step']
            || !is_array($inputs['inspector']) || !is_array($inputs['migrator'])
            || array_keys($inputs['inspector']) !== ['username', 'password'] || array_keys($inputs['migrator']) !== ['username', 'password']
            || !is_string($inputs['inspector']['username']) || $inputs['inspector']['username'] === '' || $inputs['inspector']['username'] === 'samass_stage15_migrator'
            || !is_string($inputs['inspector']['password']) || $inputs['inspector']['password'] === ''
            || $inputs['migrator']['username'] !== 'samass_stage15_migrator' || !is_string($inputs['migrator']['password']) || $inputs['migrator']['password'] === ''
            || hash_equals($inputs['inspector']['password'], $inputs['migrator']['password'])) { throw new RuntimeException('Separate approved credential profiles required.'); }
        // Reject unsafe ambient configuration rather than silently copying or clearing it.
        $ambient = $policy::environment();
        foreach ($ambient as $name => $value) { if ($value !== '' && $value !== null && $value !== false) { throw new RuntimeException('Unexpected ambient database configuration.'); } }
        require_once $root.'/vendor/autoload.php';
        if (\Composer\InstalledVersions::getPrettyVersion('laravel/framework') !== 'v13.38.0') { throw new RuntimeException('Framework drift.'); }
        require_once $root.'/tests/Support/Stage15ProtectedMigrationCommand.php';
        $childEnvironment = \Tests\Support\Stage15IndependentSupervisorProcess::childEnvironment([
            'approval' => $inputs['approval'], 'migrator' => $inputs['migrator'], 'evidence_directory' => $inputs['evidence_directory']]);
        $guard = new $policy($inputs['approval'], $childEnvironment, $workspace);
        $reader = new \Tests\Support\Stage15NativeInspectionReader($inputs['inspector']);
        $supervisor = new \Tests\Support\Stage15IndependentInspectionSupervisor($guard, $reader, $inputs['inspection_approval']['account']);
        unset($bytes, $inputs);
        $result = (new \Tests\Support\Stage15IndependentSupervisorProcess($supervisor, $guard))->run($childEnvironment);
        fwrite(STDOUT, json_encode($result, JSON_THROW_ON_ERROR).PHP_EOL);
        return 0;
    } catch (Throwable) {
        fwrite(STDERR, 'Stage 15C inspection blocked; no approval inferred and all partial state must be retained.'.PHP_EOL);
        return 2;
    } finally { $reader?->close(); }
}

if (PHP_SAPI === 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    exit(stage15cInspectMain(array_slice($argv ?? [], 1)));
}
