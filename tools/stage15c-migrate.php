<?php

declare(strict_types=1);

/**
 * Source-only direct entry point. Importing this file performs no work.
 *
 * --check [absolute-path] validates source/workspace/runtime pins without PDO.
 * up <absolute-path> additionally validates process-only approval inputs in pure
 * mode. Native execution is intentionally unavailable: the scoped migrator cannot
 * independently prove hidden-object absence or new-table row counts. The separate
 * DBA supervisor now supplies live inspection over its private child pipes. Its
 * fully wired native path still requires separate operation/native acceptance
 * authority; direct up never activates it. Native declarations remain unexecuted.
 * Approval JSON or an old snapshot cannot substitute for that live observer.
 */
function stage15cMain(array $arguments): int
{
    try {
        if (PHP_SAPI !== 'cli') { throw new RuntimeException('CLI only.'); }
        // Before dependency autoloading, credential access, PDO or any SQL.
        if (getenv('STAGE15C_MODE') !== false && getenv('STAGE15C_MODE') !== 'pure') {
            throw new RuntimeException('Native execution unavailable: reviewed live independent inspector and private native evidence adapter required; no connection attempted.');
        }
        if (ini_set('zend.exception_ignore_args', '1') === false || ini_get('zend.exception_ignore_args') !== '1') {
            throw new RuntimeException('Private exception traces required.');
        }
        $root = 'C:/Users/Nana Kwadwo/Documents/Marketplace';
        $actual = realpath(dirname(__DIR__));
        if ($actual === false || str_replace('\\', '/', $actual) !== $root || str_replace('\\', '/', (string) realpath(getcwd())) !== $root) {
            throw new RuntimeException('Canonical workspace required.');
        }
        require_once $root.'/tests/Support/Stage15ProtectedMigrationGuard.php';
        $policy = \Tests\Support\Stage15ProtectedMigrationGuard::class;
        $reference = trim((string) file_get_contents($root.'/.git/HEAD'));
        if ($reference !== 'ref: refs/heads/main') { throw new RuntimeException('Exact main branch required.'); }
        $headFile = $root.'/.git/refs/heads/main';
        $head = is_file($headFile) ? trim((string) file_get_contents($headFile)) : null;
        if ($head === null && is_file($root.'/.git/packed-refs')) {
            foreach (file($root.'/.git/packed-refs', FILE_IGNORE_NEW_LINES) as $line) {
                if (preg_match('/^([a-f0-9]{40}) refs\/heads\/main$/D', $line, $match)) { $head = $match[1]; }
            }
        }
        $lock = json_decode((string) file_get_contents($root.'/composer.lock'), true, 512, JSON_THROW_ON_ERROR);
        $versions = [];
        foreach ($lock['packages'] ?? [] as $package) { if (($package['name'] ?? null) === 'laravel/framework') { $versions[] = ltrim($package['version'], 'v'); } }
        if (count($versions) !== 1) { throw new RuntimeException('Pinned dependency source required.'); }
        $hashes = $paths = [];
        foreach ($policy::MIGRATIONS as $filename => $definition) {
            $path = $root.'/database/migrations/'.$filename;
            if (str_replace('\\', '/', (string) realpath($path)) !== $path || is_link($path)) { throw new RuntimeException('Canonical migration source required.'); }
            $hashes[$filename] = hash_file('sha256', $path); $paths[$filename] = $path;
        }
        $workspace = ['root' => $root, 'head' => $head, 'branch' => 'main', 'php_version' => PHP_VERSION,
            'laravel_version' => $versions[0], 'cached_config' => is_file($root.'/bootstrap/cache/config.php'), 'hashes' => $hashes, 'paths' => $paths];
        $action = $arguments[1] ?? '--check';
        if (!in_array($action, ['--check', 'up'], true) || count($arguments) > 3 || ($action === 'up' && !isset($arguments[2]))) {
            throw new RuntimeException('Only --check or one exact up path is accepted.');
        }
        $path = isset($arguments[2]) ? str_replace('\\', '/', $arguments[2]) : reset($paths);
        if (!in_array($path, $paths, true)) { throw new RuntimeException('One exact migration file required.'); }
        $environment = [];
        // Inspect only relevant process names. Never open .env or a credential vault.
        foreach (getenv() as $key => $value) {
            if (preg_match('/^(DB_|DATABASE_|MYSQL_|STAGE15C_)/', $key) || $key === 'APP_CONFIG_CACHE') { $environment[$key] = $value; }
        }
        $environment['STAGE15C_MODE'] ??= 'pure';
        if ($action === 'up') {
            $json = $environment['STAGE15C_APPROVAL_JSON'] ?? null;
            if (!is_string($json) || $json === '') { throw new RuntimeException('Process-only reviewed approval input required; no connection attempted.'); }
            $approval = json_decode($json, true, 32, JSON_THROW_ON_ERROR);
            if (!is_array($approval)) { throw new RuntimeException('Invalid approval input.'); }
        } else {
            // A source-inspection fixture is explicitly not human operation authority.
            $approval = ['approval_id' => 'source-check-only', 'checkpoint' => $policy::CHECKPOINT, 'root' => $root,
                'host' => '127.0.0.1', 'port' => 3306, 'hostname' => 'King', 'server_version' => '10.4.32-MariaDB',
                'database' => $policy::DATABASE, 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci',
                'migration' => basename($path), 'operations' => $policy::operations(), 'backup_manifest_sha256' => $policy::BACKUP_MANIFEST_SHA256,
                'maintenance_reference' => 'source-check-only', 'inspection_reference' => 'source-check-only'];
        }
        $guard = new $policy($approval, $environment, $workspace); $guard->assertPath($path);
        require_once $root.'/vendor/autoload.php';
        if (\Composer\InstalledVersions::getPrettyVersion('laravel/framework') !== 'v13.38.0') { throw new RuntimeException('Installed framework version drift.'); }
        $statements = $guard->expectedStatements();
        if ($action === 'up') { throw new RuntimeException('Direct up cannot activate trusted supervised native execution.'); }
        fwrite(STDOUT, json_encode(['status' => 'SOURCE_ONLY_PASS', 'native_ready' => false, 'migration' => $guard->step()['filename'],
            'batch' => $guard->step()['batch'], 'expected_statement_count' => count($statements), 'connection_attempted' => false,
            'remaining_prerequisite' => 'Separate inspection/provisioning/native acceptance and execution approval; trusted supervisor only.'], JSON_THROW_ON_ERROR).PHP_EOL);
        return 0;
    } catch (Throwable) {
        // Never echo inputs, exception chains, raw grants, bindings or credentials.
        fwrite(STDERR, 'Stage 15C blocked: source/approval gate failed or native live inspection prerequisites unavailable; no connection attempted.'.PHP_EOL);
        return 2;
    }
}

/** Only the trusted supervisor starts this child, with owner-free process inputs. */
function stage15cSupervisedChildMain(): int
{
    try {
        if (PHP_SAPI !== 'cli' || !defined('STAGE15C_NATIVE_ENABLED') || STAGE15C_NATIVE_ENABLED !== true
            || !defined('STAGE15_SOURCE_ONLY') || STAGE15_SOURCE_ONLY !== false) { throw new RuntimeException('Native child denied.'); }
        ini_set('zend.exception_ignore_args', '1');
        if (ini_get('zend.exception_ignore_args') !== '1') { throw new RuntimeException('Private traces required.'); }
        $root = 'C:/Users/Nana Kwadwo/Documents/Marketplace';
        require_once $root.'/tests/Support/Stage15ProtectedMigrationGuard.php';
        $policy = \Tests\Support\Stage15ProtectedMigrationGuard::class;
        $environment = $policy::environment();
        $approval = json_decode($environment['STAGE15C_APPROVAL_JSON'] ?? '', true, 32, JSON_THROW_ON_ERROR);
        if (!is_array($approval) || ($environment['STAGE15C_MODE'] ?? null) !== 'approved-protected') { throw new RuntimeException('Protected authority required.'); }
        $guard = new $policy($approval, $environment, $policy::currentWorkspace());
        require_once $root.'/vendor/autoload.php';
        if (\Composer\InstalledVersions::getPrettyVersion('laravel/framework') !== 'v13.38.0') { throw new RuntimeException('Framework drift.'); }
        require_once $root.'/tests/Support/Stage15ProtectedMigrationCommand.php';
        $transport = new \Tests\Support\Stage15AnonymousInspectionTransport(STDIN, STDOUT);
        $channel = new \Tests\Support\Stage15IndependentInspectionChannel($guard, $transport);
        $store = new \Tests\Support\Stage15ProtectedNativeEvidenceStore($environment['STAGE15C_EVIDENCE_DIRECTORY'] ?? '');
        $command = new \Tests\Support\Stage15ProtectedMigrationCommand($guard,
            static fn () => new \Tests\Support\Stage15ProtectedNativeAdapter($guard, $environment), $channel,
            new \Tests\Support\Stage15ProtectedFrameworkExecutor($guard), $store);
        $result = $command->run('up', $root.'/database/migrations/'.$guard->step()['filename']);
        \Tests\Support\Stage15InspectionFrames::write(STDOUT, ['status' => 'COMPLETE', 'result' => $result]);
        return 0;
    } catch (Throwable) {
        // No raw driver/SQL/credential diagnostic can enter the inspection pipe.
        if (class_exists(\Tests\Support\Stage15InspectionFrames::class, false)) {
            try { \Tests\Support\Stage15InspectionFrames::write(STDOUT, ['status' => 'STOP']); } catch (Throwable) {}
        }
        return 2;
    }
}

if (PHP_SAPI === 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    exit(stage15cMain(is_array($argv ?? null) ? $argv : []));
}
