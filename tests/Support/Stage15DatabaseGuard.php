<?php

declare(strict_types=1);

namespace Tests\Support;

use PDO;
use RuntimeException;
use Throwable;

/** Standalone, fail-closed test utility. It never loads application configuration. */
final class Stage15DatabaseGuard
{
    public const CONNECTION = 'stage15_disposable';

    public const MIGRATIONS = [
        '2026_10_23_000001_create_information_table.php' => 'information',
        '2026_10_23_000002_create_categorie_table.php' => 'categorie',
        '2026_10_23_000003_create_client_table.php' => 'client',
        '2026_10_23_000004_create_produit_table.php' => 'produit',
        '2026_10_23_000005_create_seller_table.php' => 'seller',
        '2026_10_23_000006_create_similaire_table.php' => 'similaire',
        '2026_10_23_000007_create_role_table.php' => 'role',
        '2026_10_23_000008_create_vue_table.php' => 'vue',
        '2026_10_23_000009_create_type_permission_table.php' => 'type_permission',
        '2026_10_23_000010_create_user_table.php' => 'user',
        '2026_10_23_000011_create_commande_table.php' => 'commande',
        '2026_10_23_000012_create_ligne_commande_table.php' => 'ligne_commande',
        '2026_10_23_000013_create_transaction_table.php' => 'transaction',
        '2026_10_23_000014_create_permission_table.php' => 'permission',
        '2026_10_23_000015_create_ligne_permission_table.php' => 'ligne_permission',
    ];

    private string $fingerprint;

    public function __construct(
        #[\SensitiveParameter] private readonly array $approval,
        #[\SensitiveParameter] private readonly array $config,
        #[\SensitiveParameter] array $environment,
        bool $cachedConfigExists = false,
    ) {
        $this->validate($config, $environment, $cachedConfigExists);
        $this->fingerprint = hash('sha256', serialize($config));
    }

    /** Read process variables only; never Dotenv or an application's cached file. */
    public static function environment(): array
    {
        $result = [];
        foreach ([getenv(), $_ENV, $_SERVER] as $source) {
            foreach ($source as $key => $value) {
                if (!is_string($key) || !preg_match('/^(DB_|DATABASE_|STAGE15_|APP_ENV$|APP_CONFIG_CACHE$)/', $key)) {
                    continue;
                }
                if (isset($result[$key]) && $result[$key] !== $value) {
                    $result['__conflict'] = true;
                }
                $result[$key] = $value;
            }
        }

        return $result;
    }

    public static function fromEnvironment(string $root): self
    {
        $environment = self::environment();
        try {
            $approval = json_decode($environment['STAGE15_APPROVAL_JSON'] ?? '', true, 32, JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            self::deny('explicit approval input required');
        }
        if (!is_array($approval)) {
            self::deny('explicit approval input required');
        }
        $config = [
            'name' => self::CONNECTION,
            'driver' => 'mysql',
            'host' => $environment['STAGE15_DB_HOST'] ?? '',
            'port' => $environment['STAGE15_DB_PORT'] ?? '',
            'database' => $environment['STAGE15_DB_DATABASE'] ?? '',
            'username' => $environment['STAGE15_DB_USERNAME'] ?? '',
            'password' => $environment['STAGE15_DB_PASSWORD'] ?? '',
            'charset' => $approval['charset'] ?? '',
            'collation' => $approval['collation'] ?? '',
            'prefix' => '',
            'strict' => true,
        ];

        return new self($approval, $config, $environment, is_file($root.'/bootstrap/cache/config.php'));
    }

    /** Used by both the executable gate and pure tests with side-effect spies. */
    public static function afterPreflight(
        #[\SensitiveParameter] array $approval,
        #[\SensitiveParameter] array $config,
        #[\SensitiveParameter] array $environment,
        bool $cachedConfigExists,
        callable $operation,
    ): mixed {
        return $operation(new self($approval, $config, $environment, $cachedConfigExists));
    }

    public function connectionConfig(): array
    {
        return $this->config;
    }

    public function assertConfiguration(
        #[\SensitiveParameter] array $resolved,
        #[\SensitiveParameter] array $environment,
        bool $cachedConfigExists = false,
        ?string $migrationConnection = null,
    ): void {
        $this->validate($resolved, $environment, $cachedConfigExists);
        if ($migrationConnection !== null || hash('sha256', serialize($resolved)) !== $this->fingerprint) {
            self::deny('connection changed or overridden');
        }
    }

    /** The only native connector in this harness, called only after preflight. */
    public function openPdo(string $root): PDO
    {
        if (!defined('STAGE15_SOURCE_ONLY') || STAGE15_SOURCE_ONLY) {
            self::deny('source-only runner cannot open connections');
        }
        $this->assertConfiguration($this->config, self::environment(), is_file($root.'/bootstrap/cache/config.php'));
        $this->assertOperation('connect');
        try {
            $pdo = new PDO(
                'mysql:host='.$this->config['host'].';port='.$this->config['port'].';dbname='.$this->config['database'].';charset=utf8mb4',
                $this->config['username'],
                $this->config['password'],
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false],
            );
            $this->assertPdoIdentity($pdo);

            return $pdo;
        } catch (Throwable) {
            // Deliberately omit driver messages, SQL, parameters and exception chains.
            self::deny('connection or identity verification failed');
        }
    }

    public function assertPdoIdentity(PDO $pdo): void
    {
        try {
            if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'mysql') {
                self::deny('unexpected driver');
            }
            $identity = $pdo->query('SELECT DATABASE() AS db, @@port AS port, VERSION() AS version, @@character_set_database AS charset, @@collation_database AS collation, @@sql_mode AS sql_mode')->fetch(PDO::FETCH_ASSOC);
            $this->assertIdentity($identity);
        } catch (Throwable) {
            self::deny('runtime identity verification failed');
        }
    }

    public function assertIdentity(array $identity): void
    {
        foreach (['db' => 'database', 'port' => 'port', 'version' => 'server_version', 'charset' => 'charset', 'collation' => 'collation'] as $actual => $approved) {
            if (!isset($identity[$actual]) || (string) $identity[$actual] !== (string) $this->approval[$approved]) {
                self::deny('runtime identity mismatch');
            }
        }
        if (!str_contains($identity['version'], 'MariaDB') || !preg_match('/(?:^|,)STRICT_(?:TRANS_TABLES|ALL_TABLES)(?:,|$)/', $identity['sql_mode'] ?? '')) {
            self::deny('MariaDB strict mode required');
        }
    }

    public function assertOperation(string $operation): void
    {
        if (!in_array($operation, $this->approval['operations'], true)) {
            self::deny('operation lacks explicit approval');
        }
    }

    /** Validate evidence only; no file access, database connection or restoration. */
    public static function validateRestoreManifest(#[\SensitiveParameter] mixed $manifest): array
    {
        if (!is_array($manifest)) {
            self::deny('invalid restore manifest');
        }
        $manifestKeys = array_keys($manifest);
        sort($manifestKeys);
        if ($manifestKeys !== ['backup_reference', 'restoration_reference', 'snapshot', 'tables']) {
            self::deny('invalid restore manifest shape');
        }
        foreach (['backup_reference', 'restoration_reference'] as $reference) {
            if (!is_string($manifest[$reference]) || trim($manifest[$reference]) === '') {
                self::deny('restore references required');
            }
        }
        $baseline = [...array_slice(array_values(self::MIGRATIONS), 0, 6), 'migrations'];
        $complete = [...array_values(self::MIGRATIONS), 'migrations'];
        sort($baseline);
        sort($complete);
        $tables = $manifest['tables'];
        if (!is_array($tables) || !array_is_list($tables) || !in_array($tables, [$baseline, $complete], true)) {
            self::deny('restore inventory must match approved baseline or complete schema');
        }
        if (!is_array($manifest['snapshot'])) {
            self::deny('restore snapshot required');
        }
        $snapshotKeys = array_keys($manifest['snapshot']);
        sort($snapshotKeys);
        if ($snapshotKeys !== $tables) {
            self::deny('restore snapshot inventory mismatch');
        }
        foreach ($tables as $table) {
            $entry = $manifest['snapshot'][$table];
            if (!is_array($entry)) {
                self::deny('invalid restore digest entry');
            }
            $entryKeys = array_keys($entry);
            sort($entryKeys);
            if ($entryKeys !== ['count', 'rows_sha256', 'schema_sha256']
                || !is_int($entry['count']) || $entry['count'] < 0
                || !is_string($entry['schema_sha256']) || !preg_match('/^[a-f0-9]{64}$/D', $entry['schema_sha256'])
                || !is_string($entry['rows_sha256']) || !preg_match('/^[a-f0-9]{64}$/D', $entry['rows_sha256'])) {
                self::deny('invalid restore digest entry');
            }
            $manifest['snapshot'][$table] = ['schema_sha256' => $entry['schema_sha256'], 'rows_sha256' => $entry['rows_sha256'], 'count' => $entry['count']];
        }
        // Match snapshot()'s deterministic table ordering without changing evidence.
        ksort($manifest['snapshot']);

        return $manifest;
    }

    public static function assertMigrationPaths(string $root, array $paths): void
    {
        foreach ($paths as $path) {
            $name = basename($path);
            if (!isset(self::MIGRATIONS[$name]) || realpath($path) !== realpath($root.'/database/migrations/'.$name) || !is_file($path)) {
                self::deny('migration path outside allowlist');
            }
            $source = file_get_contents($path);
            // Parse only; never include/resolve/execute migration objects in preflight.
            token_get_all($source, TOKEN_PARSE);
            if (preg_match('/\$connection\b|Schema\s*::\s*connection\s*\(|DB\s*::|\b(?:env|config)\s*\(/i', $source)) {
                self::deny('migration connection override');
            }
        }
        if (count($paths) !== count(array_unique($paths))) {
            self::deny('duplicate migration path');
        }
    }

    private function validate(
        #[\SensitiveParameter] array $config,
        #[\SensitiveParameter] array $environment,
        bool $cachedConfigExists,
    ): void {
        $approvalKeys = ['approval_id', 'host', 'port', 'database', 'server_version', 'charset', 'collation', 'operations'];
        if (array_diff($approvalKeys, array_keys($this->approval)) || array_diff(array_keys($this->approval), $approvalKeys)) {
            self::deny('incomplete approval');
        }
        if (!is_array($this->approval['operations']) || array_filter($this->approval['operations'], static fn ($operation): bool => !is_string($operation))) {
            self::deny('invalid operation approval');
        }
        if (!is_string($this->approval['approval_id']) || trim($this->approval['approval_id']) === ''
            || $this->approval['host'] !== '127.0.0.1'
            || !(is_string($this->approval['port']) || is_int($this->approval['port']))
            || !preg_match('/^[1-9][0-9]{0,4}$/', (string) $this->approval['port'])
            || (int) $this->approval['port'] > 65535
            || !is_string($this->approval['database'])
            || strcasecmp($this->approval['database'], 'samassmarketdb') === 0
            || !preg_match('/^samass_stage15_test_[a-z0-9_]{1,44}$/D', $this->approval['database'])
            || !is_string($this->approval['server_version']) || !str_contains($this->approval['server_version'], 'MariaDB')
            || $this->approval['charset'] !== 'utf8mb4'
            || !is_string($this->approval['collation']) || !preg_match('/^utf8mb4_[a-z0-9_]+$/D', $this->approval['collation'])
            || !is_array($this->approval['operations'])
            || array_diff(['connect'], $this->approval['operations'])
            || array_diff($this->approval['operations'], ['connect', 'migrate', 'fixtures', 'restore', 'drop_tables'])) {
            self::deny('unapproved disposable target');
        }
        $keys = ['name', 'driver', 'host', 'port', 'database', 'username', 'password', 'charset', 'collation', 'prefix', 'strict'];
        if (array_diff($keys, array_keys($config)) || array_diff(array_keys($config), $keys)
            || $config['name'] !== self::CONNECTION || $config['driver'] !== 'mysql'
            || $config['prefix'] !== '' || $config['strict'] !== true
            || !is_string($config['username']) || $config['username'] === '' || !is_string($config['password'])) {
            self::deny('unsupported connection configuration');
        }
        foreach (['host', 'port', 'database', 'charset', 'collation'] as $key) {
            if (!is_scalar($config[$key]) || (string) $config[$key] !== (string) $this->approval[$key]) {
                self::deny('approved target mismatch');
            }
        }
        if ($cachedConfigExists || !empty($environment['APP_CONFIG_CACHE']) || !empty($environment['__conflict'])
            || ($environment['STAGE15_MODE'] ?? '') !== 'approved-disposable') {
            self::deny('cached configuration or execution mode');
        }
        $aliases = ['DB_CONNECTION' => 'name', 'DB_HOST' => 'host', 'DB_PORT' => 'port', 'DB_DATABASE' => 'database', 'DB_USERNAME' => 'username', 'DB_PASSWORD' => 'password'];
        foreach ($environment as $key => $value) {
            if (preg_match('/^(DB_|DATABASE_)/', (string) $key) && $value !== '' && $value !== null && $value !== false) {
                if (!is_scalar($value) || !isset($aliases[$key]) || (string) $value !== (string) $config[$aliases[$key]]) {
                    self::deny('ambient connection override or disagreement');
                }
            }
        }
        foreach (['HOST' => 'host', 'PORT' => 'port', 'DATABASE' => 'database', 'USERNAME' => 'username', 'PASSWORD' => 'password'] as $envKey => $configKey) {
            if (isset($environment['STAGE15_DB_'.$envKey]) && (!is_scalar($environment['STAGE15_DB_'.$envKey]) || (string) $environment['STAGE15_DB_'.$envKey] !== (string) $config[$configKey])) {
                self::deny('explicit environment/config disagreement');
            }
        }
    }

    private static function deny(string $reason): never
    {
        throw new RuntimeException('Stage 15 blocked: '.$reason.'.');
    }
}
