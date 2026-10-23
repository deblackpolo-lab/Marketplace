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

    public const SCENARIOS = [
        'rehearsal' => [
            'database' => 'samass_stage15_rehearsal',
            'operations' => ['connect', 'migrate', 'fixtures', 'drop_tables', 'set_session_sql_mode'],
        ],
        'verify-restored-backup' => [
            'database' => 'samass_stage15_restore',
            'operations' => ['connect', 'restore', 'set_session_sql_mode'],
        ],
    ];

    public const SESSION_SQL_MODE = 'STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';
    public const SESSION_MODE_STATEMENT = "SET SESSION sql_mode = '".self::SESSION_SQL_MODE."'";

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
                if (!is_string($key) || !preg_match('/^(DB_|DATABASE_|MYSQL_|STAGE15_|APP_ENV$|APP_CONFIG_CACHE$)/', $key)) {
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
        $this->assertOperation('set_session_sql_mode');
        if ($this->config['username'] !== 'samass_stage15_test' || $this->config['password'] === '') {
            self::deny('private scoped writer credentials required');
        }
        try {
            $pdo = new PDO(
                'mysql:host='.$this->config['host'].';port='.$this->config['port'].';dbname='.$this->config['database'].';charset=utf8mb4',
                $this->config['username'],
                $this->config['password'],
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false, PDO::ATTR_STRINGIFY_FETCHES => false, PDO::MYSQL_ATTR_MULTI_STATEMENTS => false],
            );
            // The only SET in this harness; exact target is SELECT-verified first.
            $this->initializeSessionUsing(
                fn (): array => $this->readPdoIdentity($pdo),
                static fn (string $statement): int|false => $pdo->exec($statement),
                STAGE15_SOURCE_ONLY,
            );

            return $pdo;
        } catch (Throwable) {
            // Deliberately omit driver messages, SQL, parameters and exception chains.
            self::deny('connection or identity verification failed');
        }
    }

    public function assertPdoIdentity(PDO $pdo): void
    {
        try {
            $this->assertIdentity($this->readPdoIdentity($pdo));
        } catch (Throwable) {
            self::deny('runtime identity verification failed');
        }
    }

    /**
     * Injectable policy for pure mocks. This method cannot open a connection.
     * The native connector separately enforces immutable STAGE15_SOURCE_ONLY.
     * Only openPdo supplies native callbacks, after the source-only gate passes.
     */
    public function initializeSessionUsing(callable $readIdentity, callable $setFixedMode, bool $sourceOnly = true): void
    {
        if ($sourceOnly) {
            self::deny('source-only runner cannot initialize sessions');
        }
        $this->assertOperation('set_session_sql_mode');
        $this->assertTargetIdentity($readIdentity());
        if ($setFixedMode(self::SESSION_MODE_STATEMENT) === false) {
            self::deny('session initialization failed');
        }
        $this->assertIdentity($readIdentity());
    }

    private function readPdoIdentity(PDO $pdo): array
    {
        if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'mysql') {
            self::deny('unexpected driver');
        }
        $identity = $pdo->query('SELECT DATABASE() AS db, @@port AS port, VERSION() AS version, @@character_set_database AS charset, @@collation_database AS collation, @@sql_mode AS sql_mode, CURRENT_USER() AS account, CURRENT_ROLE() AS active_role')->fetch(PDO::FETCH_ASSOC);
        if (!is_array($identity)) {
            self::deny('runtime identity unavailable');
        }
        if (!array_key_exists('active_role', $identity) || $identity['active_role'] !== null) {
            self::deny('active roles prohibited');
        }
        self::assertScopedGrants(
            array_map(static fn (array $row): string => (string) array_values($row)[0], $pdo->query('SHOW GRANTS')->fetchAll(PDO::FETCH_ASSOC)),
            'writer',
            $identity['account'] ?? '',
        );

        return $identity;
    }

    private function assertTargetIdentity(array $identity): void
    {
        foreach (['db' => 'database', 'port' => 'port', 'version' => 'server_version', 'charset' => 'charset', 'collation' => 'collation'] as $actual => $approved) {
            if (!isset($identity[$actual]) || (string) $identity[$actual] !== (string) $this->approval[$approved]) {
                self::deny('runtime identity mismatch');
            }
        }
        if (!str_contains($identity['version'], 'MariaDB')) {
            self::deny('MariaDB identity required');
        }
    }

    public function assertIdentity(array $identity): void
    {
        $this->assertTargetIdentity($identity);
        $expected = explode(',', self::SESSION_SQL_MODE);
        $actual = is_string($identity['sql_mode'] ?? null) ? explode(',', $identity['sql_mode']) : [];
        sort($expected);
        sort($actual);
        if ($actual !== $expected) {
            self::deny('exact approved strict session mode required');
        }
    }

    /**
     * Shared codec for independently captured backup/restore evidence. Caller must
     * supply SELECT * rows ordered by id, associative columns in schema order,
     * PDO::ATTR_STRINGIFY_FETCHES=false; DECIMAL values remain strings. JSON uses
     * literal Unicode and DEFAULT escaped slashes, with no formatting/newline.
     */
    public static function snapshotDigest(string $showCreateTable, array $orderedRows): array
    {
        return [
            'schema_sha256' => hash('sha256', $showCreateTable),
            'rows_sha256' => hash('sha256', json_encode($orderedRows, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)),
            'count' => count($orderedRows),
        ];
    }

    public function assertOperation(string $operation): void
    {
        if (!in_array($operation, $this->approval['operations'], true)) {
            self::deny('operation lacks explicit approval');
        }
    }

    /**
     * Deliberately small SHOW GRANTS grammar, not an SQL interpreter. Backticks
     * do NOT make database-pattern underscores literal: exact schema grants must
     * escape them. Roles, PROXY, global privileges, grant option and unknown
     * clauses fail closed. Never include a grant/account/hash in diagnostics.
     */
    public static function assertScopedGrants(#[\SensitiveParameter] array $grants, string $profile, #[\SensitiveParameter] ?string $currentAccount = null): void
    {
        $tables = ['categorie', 'client', 'information', 'migrations', 'produit', 'seller', 'similaire'];
        $expectedUser = match ($profile) {
            'backup' => 'samass_stage15_backup',
            'writer' => 'samass_stage15_test',
            default => self::deny('unknown privilege profile'),
        };
        $expectedPrivileges = $profile === 'backup' ? ['SELECT'] : ['ALTER', 'CREATE', 'DROP', 'INSERT', 'SELECT'];
        $expectedScopes = $profile === 'backup' ? $tables : ['samass_stage15_rehearsal', 'samass_stage15_restore'];
        $seen = [];
        $subject = null;
        if ($grants === [] || !array_is_list($grants)) {
            self::deny('scoped privilege evidence required');
        }
        foreach ($grants as $grant) {
            if (!is_string($grant) || !preg_match('/\AGRANT ([A-Z ,]+) ON (\*|`(?:[^`]|``)+`)\.(\*|`(?:[^`]|``)+`) TO `([^`]+)`@`([^`]+)`(?: IDENTIFIED BY PASSWORD \'[^\'\r\n]*\')?\z/D', $grant, $match)) {
                self::deny('unsupported privilege statement');
            }
            if ($match[4] !== $expectedUser || $match[5] !== '127.0.0.1') {
                self::deny('unexpected scoped account');
            }
            $thisSubject = $match[4].'@'.$match[5];
            if (($subject !== null && $subject !== $thisSubject) || ($currentAccount !== null && $currentAccount !== $thisSubject)) {
                self::deny('scoped account identity mismatch');
            }
            $subject = $thisSubject;
            $privileges = explode(', ', $match[1]);
            sort($privileges);
            if ($match[2] === '*' || $match[3] === '*' && $profile === 'backup') {
                if ($match[2] === '*' && $match[3] === '*' && $privileges === ['USAGE']) {
                    continue;
                }
                self::deny('global or broad privileges prohibited');
            }
            $rawSchema = substr($match[2], 1, -1);
            // Only escaped pattern metacharacters are literal in schema grants.
            if (preg_match('/(?<!\\\\)[_%]/', $rawSchema) || preg_match('/\\\\(?![_%])/', $rawSchema)) {
                self::deny('wildcard privilege schema prohibited');
            }
            $schema = str_replace(['\\_', '\\%'], ['_', '%'], $rawSchema);
            if ($profile === 'backup') {
                $scope = substr($match[3], 1, -1);
                if ($schema !== 'samassmarketdb' || !in_array($scope, $tables, true) || $privileges !== $expectedPrivileges) {
                    self::deny('backup privileges must be seven exact SELECT grants');
                }
            } else {
                $scope = $schema;
                if ($match[3] !== '*' || !in_array($scope, $expectedScopes, true) || $privileges !== $expectedPrivileges) {
                    self::deny('writer privileges must match both exact schemas');
                }
            }
            if (isset($seen[$scope])) {
                self::deny('duplicate privilege scope');
            }
            $seen[$scope] = true;
        }
        $actual = array_keys($seen);
        sort($actual);
        sort($expectedScopes);
        if ($actual !== $expectedScopes) {
            self::deny('incomplete scoped privileges');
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
        $approvalKeys = ['approval_id', 'scenario', 'host', 'port', 'database', 'server_version', 'charset', 'collation', 'operations'];
        if (array_diff($approvalKeys, array_keys($this->approval)) || array_diff(array_keys($this->approval), $approvalKeys)) {
            self::deny('incomplete approval');
        }
        if (!is_array($this->approval['operations']) || array_filter($this->approval['operations'], static fn ($operation): bool => !is_string($operation))) {
            self::deny('invalid operation approval');
        }
        if (!is_string($this->approval['scenario']) || !isset(self::SCENARIOS[$this->approval['scenario']])) {
            self::deny('unapproved scenario');
        }
        $scenario = self::SCENARIOS[$this->approval['scenario']];
        $approvedOperations = $this->approval['operations'];
        $expectedOperations = $scenario['operations'];
        sort($approvedOperations);
        sort($expectedOperations);
        if (!array_is_list($this->approval['operations']) || $approvedOperations !== $expectedOperations) {
            self::deny('scenario operation approval mismatch');
        }
        if (!is_string($this->approval['approval_id']) || trim($this->approval['approval_id']) === ''
            || $this->approval['host'] !== '127.0.0.1'
            || !(is_string($this->approval['port']) || is_int($this->approval['port']))
            || (string) $this->approval['port'] !== '3306'
            || !is_string($this->approval['database'])
            || strcasecmp($this->approval['database'], 'samassmarketdb') === 0
            || $this->approval['database'] !== $scenario['database']
            || $this->approval['server_version'] !== '10.4.32-MariaDB'
            || $this->approval['charset'] !== 'utf8mb4'
            || $this->approval['collation'] !== 'utf8mb4_unicode_ci'
            || !is_array($this->approval['operations'])) {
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
            || ($environment['STAGE15_MODE'] ?? '') !== 'approved-disposable'
            || ($environment['STAGE15_SCENARIO'] ?? '') !== $this->approval['scenario']) {
            self::deny('cached configuration or execution mode');
        }
        $aliases = ['DB_CONNECTION' => 'name', 'DB_HOST' => 'host', 'DB_PORT' => 'port', 'DB_DATABASE' => 'database', 'DB_USERNAME' => 'username', 'DB_PASSWORD' => 'password'];
        foreach ($environment as $key => $value) {
            if (preg_match('/^(DB_|DATABASE_|MYSQL_)/', (string) $key) && $value !== '' && $value !== null && $value !== false) {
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
