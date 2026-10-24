<?php

declare(strict_types=1);

/** Pure checks for the separately approved fictional development fixture target. */
final class DevelopmentDatabaseGuard
{
    public const DATABASE = 'samassmarket_dev_v2';
    public const USERNAME = 'samass_dev_v2_setup';
    public const ACCOUNT = 'samass_dev_v2_setup@127.0.0.1';
    public const SQL_MODE = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';
    public const MIGRATIONS = [
        '2026_10_23_000001_create_information_table', '2026_10_23_000002_create_categorie_table',
        '2026_10_23_000003_create_client_table', '2026_10_23_000004_create_produit_table',
        '2026_10_23_000005_create_seller_table', '2026_10_23_000006_create_similaire_table',
        '2026_10_23_000007_create_role_table', '2026_10_23_000008_create_vue_table',
        '2026_10_23_000009_create_type_permission_table', '2026_10_23_000010_create_user_table',
        '2026_10_23_000011_create_commande_table', '2026_10_23_000012_create_ligne_commande_table',
        '2026_10_23_000013_create_transaction_table', '2026_10_23_000014_create_permission_table',
        '2026_10_23_000015_create_ligne_permission_table',
    ];
    public const TABLES = ['information', 'categorie', 'client', 'produit', 'seller', 'similaire', 'role', 'vue', 'type_permission', 'user', 'commande', 'ligne_commande', 'transaction', 'permission', 'ligne_permission'];

    /** Process inputs only; this helper never opens .env, config or a connection. */
    public static function environment(): array
    {
        $result = [];
        foreach ([getenv(), $_ENV, $_SERVER] as $source) {
            foreach ($source as $key => $value) {
                if (!is_string($key) || (!preg_match('/^(DB_|DATABASE_|MYSQL_)/', $key) && !in_array($key, ['APP_ENV', 'APP_CONFIG_CACHE'], true))) { continue; }
                if (array_key_exists($key, $result) && $result[$key] !== $value) { $result['__conflict'] = true; }
                $result[$key] = $value;
            }
        }
        return $result;
    }

    public static function assertConfiguration(#[\SensitiveParameter] array $settings, string $appEnvironment, bool $cachedConfig, #[\SensitiveParameter] array $environment = [], string $connectionName = 'mysql'): void
    {
        $allowed = ['name', 'driver', 'url', 'host', 'port', 'database', 'username', 'password', 'unix_socket', 'charset', 'collation', 'prefix', 'prefix_indexes', 'strict', 'engine', 'options'];
        if ($appEnvironment !== 'local' || $cachedConfig || !empty($environment['__conflict']) || $connectionName !== 'mysql'
            || array_diff(array_keys($settings), $allowed) !== [] || ($settings['name'] ?? 'mysql') !== 'mysql'
            || ($settings['driver'] ?? null) !== 'mysql' || ($settings['host'] ?? null) !== '127.0.0.1'
            || !in_array($settings['port'] ?? null, [3306, '3306'], true) || ($settings['database'] ?? null) !== self::DATABASE
            || ($settings['username'] ?? null) !== self::USERNAME || !is_string($settings['password'] ?? null) || $settings['password'] === ''
            || ($settings['charset'] ?? null) !== 'utf8mb4' || ($settings['collation'] ?? null) !== 'utf8mb4_unicode_ci'
            || ($settings['prefix'] ?? '') !== '' || ($settings['strict'] ?? null) !== true || !in_array($settings['engine'] ?? null, [null, 'InnoDB'], true)
            || ($settings['options'] ?? []) !== [] || !in_array($settings['url'] ?? null, [null, ''], true)
            || !in_array($settings['unix_socket'] ?? null, [null, ''], true)) { self::deny(); }
        $aliases = ['DB_CONNECTION' => 'name', 'DB_HOST' => 'host', 'DB_PORT' => 'port', 'DB_DATABASE' => 'database', 'DB_USERNAME' => 'username', 'DB_PASSWORD' => 'password'];
        foreach ($environment as $key => $value) {
            if ($value === '' || $value === null || $value === false || $key === '__conflict') { continue; }
            if ($key === 'APP_ENV') { if ($value !== 'local') { self::deny(); } continue; }
            if ($key === 'APP_CONFIG_CACHE' || !isset($aliases[$key]) || !is_scalar($value)
                || (string) $value !== (string) ($settings[$aliases[$key]] ?? ($key === 'DB_CONNECTION' ? 'mysql' : ''))) { self::deny(); }
        }
    }

    public static function fingerprint(#[\SensitiveParameter] array $settings): string
    { unset($settings['name']); return hash('sha256', serialize($settings)); }

    public static function assertRuntime(array $identity, #[\SensitiveParameter] array $grants, array $attributes): void
    {
        foreach (['db' => self::DATABASE, 'hostname' => 'King', 'version' => '10.4.32-MariaDB', 'account' => self::ACCOUNT, 'active_role' => null, 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'] as $key => $value) {
            if (!array_key_exists($key, $identity) || $identity[$key] !== $value) { self::deny(); }
        }
        if (!in_array($identity['port'] ?? null, [3306, '3306'], true) || !is_int($identity['connection_id'] ?? null) || $identity['connection_id'] < 1 || !is_string($identity['sql_mode'] ?? null)) { self::deny(); }
        $expected = explode(',', self::SQL_MODE); $actual = explode(',', $identity['sql_mode']); sort($expected); sort($actual);
        if ($actual !== $expected || $attributes !== ['driver' => 'mysql', 'tcp' => '127.0.0.1 via TCP/IP', 'emulated' => false, 'stringify' => false, 'persistent' => false, 'exceptions' => true]) { self::deny(); }
        self::assertGrants($grants);
    }

    public static function assertGrants(#[\SensitiveParameter] array $grants): void
    {
        if (!array_is_list($grants) || $grants === []) { self::deny(); }
        $scoped = false;
        foreach ($grants as $grant) {
            if (!is_string($grant) || !preg_match('/\AGRANT ([A-Z ,]+) ON (\*|`[^`]+`)\.\* TO `samass_dev_v2_setup`@`127\.0\.0\.1`(?: IDENTIFIED BY PASSWORD \'[^\'\r\n]*\')?\z/D', $grant, $match)) { self::deny(); }
            $privileges = explode(', ', $match[1]); sort($privileges);
            if ($match[2] === '*' && $privileges === ['USAGE']) { continue; }
            if ($scoped || $match[2] !== '`samassmarket\\_dev\\_v2`' || $privileges !== ['ALTER', 'CREATE', 'INSERT', 'SELECT']) { self::deny(); }
            $scoped = true;
        }
        if (!$scoped) { self::deny(); }
    }

    public static function assertSchema(array $tables, array $ledger): void
    {
        $expected = [...self::TABLES, 'migrations']; sort($expected);
        if (!array_is_list($tables) || array_column($tables, 'table_name') !== $expected) { self::deny(); }
        foreach ($tables as $table) { if (($table['table_type'] ?? null) !== 'BASE TABLE' || ($table['engine'] ?? null) !== 'InnoDB' || ($table['collation'] ?? null) !== 'utf8mb4_unicode_ci') { self::deny(); } }
        $expectedLedger = [];
        foreach (self::MIGRATIONS as $index => $migration) { $expectedLedger[] = ['id' => $index + 1, 'migration' => $migration, 'batch' => 1]; }
        if ($ledger !== $expectedLedger) { self::deny(); }
    }

    public static function assertCounts(array $counts, bool $seeded = false): void
    {
        if (array_keys($counts) !== self::TABLES) { self::deny(); }
        foreach ($counts as $table => $count) {
            $expected = $seeded ? match ($table) { 'information' => 1, 'categorie', 'produit' => 3, default => 0 } : 0;
            if ($count !== $expected) { self::deny(); }
        }
    }

    private static function deny(): never { throw new RuntimeException('Development fixtures blocked: exact empty local development target and scoped credentials required.'); }
}
