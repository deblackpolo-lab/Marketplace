<?php

declare(strict_types=1);

namespace Tests\Support;

use RuntimeException;
use Throwable;

require_once __DIR__.'/Stage15RehearsalCommand.php';
require_once __DIR__.'/Stage15ProtectedMigrationGuard.php';
require_once __DIR__.'/../../database/seeds/DevelopmentDatabaseGuard.php';

/** Offline source preparation only: no connection, application or execution API. */
final class Stage15DevelopmentPlan
{
    public const ROOT = 'C:/Users/Nana Kwadwo/Documents/Marketplace';
    public const CHECKPOINT = 'c4c1ee59413e10fdd96614b6418668af0324610a';
    public const DATABASE = 'samassmarket_dev_v2';
    public const FIRST_SIX_HASHES = [
        '56dad80efeda98cc6ed7ef128da80f04cc045fcd9df00849d14540c96302e1c4',
        '92bc2a2ae5efa1174ac292811f818c9ceaa71f6aa6b77c84b9713253ac1facea',
        'fd4948a550e860247660ca750860871d57190ced710bc384121b4a1ee69efcae',
        'd7fd78a0fb71327626f8897e733253bb69f548cef9bfd66efe8a30f5e5b51350',
        'f784a6a78c8fd4a43365dfdddbbd9edd5dd78126bf94114a084fb34c7de33178',
        '1fc3781b73582399a047894c6b5ecb8bc7d7426fc69cfab28ec324da09dbc057',
    ];

    /** Reads only fixed project source/metadata paths; never .env or a supplied path. */
    public static function sourceState(): array
    {
        $root = self::ROOT;
        if (str_replace('\\', '/', (string) realpath(getcwd())) !== $root
            || trim((string) @file_get_contents($root.'/.git/HEAD')) !== 'ref: refs/heads/main') { self::deny(); }
        $head = @file_get_contents($root.'/.git/refs/heads/main');
        if ($head === false) {
            foreach (@file($root.'/.git/packed-refs', FILE_IGNORE_NEW_LINES) ?: [] as $line) {
                if (preg_match('/^([a-f0-9]{40}) refs\/heads\/main$/D', $line, $match)) { $head = $match[1]; }
            }
        }
        $lock = json_decode((string) @file_get_contents($root.'/composer.lock'), true, 512, JSON_THROW_ON_ERROR);
        $versions = [];
        foreach ($lock['packages'] ?? [] as $package) {
            if (($package['name'] ?? null) === 'laravel/framework') { $versions[] = ltrim($package['version'], 'v'); }
        }
        $hashes = $paths = [];
        foreach (array_keys(self::migrationHashes()) as $filename) {
            $path = $root.'/database/migrations/'.$filename;
            if (is_link($path) || str_replace('\\', '/', (string) realpath($path)) !== $path) { self::deny(); }
            $paths[$filename] = $path; $hashes[$filename] = @hash_file('sha256', $path);
        }
        $schemaDump = false;
        $schemaDirectory = $root.'/database/schema';
        if (file_exists($schemaDirectory)) {
            if (!is_dir($schemaDirectory) || is_link($schemaDirectory)) { self::deny(); }
            $entries = @scandir($schemaDirectory);
            if ($entries === false) { self::deny(); }
            foreach ($entries as $entry) { if (preg_match('/\.(sql|dump)$/iD', $entry)) { $schemaDump = true; } }
        }
        return ['root' => $root, 'branch' => 'main', 'head' => trim((string) $head), 'php_version' => PHP_VERSION,
            'laravel_version' => count($versions) === 1 ? $versions[0] : null,
            'cached_config' => file_exists($root.'/bootstrap/cache/config.php') || !in_array(getenv('APP_CONFIG_CACHE'), [false, ''], true),
            'schema_dump' => $schemaDump,
            'paths' => $paths, 'hashes' => $hashes];
    }

    public static function migrationHashes(): array
    {
        $result = [];
        foreach (array_keys(Stage15DatabaseGuard::MIGRATIONS) as $index => $filename) {
            $result[$filename] = $index < 6 ? self::FIRST_SIX_HASHES[$index] : Stage15ProtectedMigrationGuard::MIGRATIONS[$filename]['sha256'];
        }
        return $result;
    }

    /** Optional state is a pure test seam, never native acceptance evidence. */
    public static function plan(?array $state = null): array
    {
        try {
            $state ??= self::sourceState();
            self::keys($state, ['root', 'branch', 'head', 'php_version', 'laravel_version', 'cached_config', 'schema_dump', 'paths', 'hashes']);
            $expectedPaths = [];
            foreach (self::migrationHashes() as $filename => $hash) { $expectedPaths[$filename] = self::ROOT.'/database/migrations/'.$filename; }
            if ($state['root'] !== self::ROOT || $state['branch'] !== 'main' || $state['head'] !== self::CHECKPOINT
                || $state['php_version'] !== '8.4.27' || $state['laravel_version'] !== '13.38.0'
                || $state['cached_config'] !== false || $state['schema_dump'] !== false
                || $state['paths'] !== $expectedPaths || $state['hashes'] !== self::migrationHashes()) { self::deny(); }
            $migrate = ['C:/php84/php.exe', 'artisan', 'migrate', '--database=mysql', '--no-interaction'];
            foreach (array_keys(self::migrationHashes()) as $filename) { $migrate[] = '--path=database/migrations/'.$filename; }
            return ['status' => 'SOURCE_ONLY_PASS', 'source_only' => true, 'native_ready' => false, 'connection_attempted' => false,
                'database' => self::DATABASE, 'availability' => 'UNKNOWN_INSUFFICIENT_VISIBILITY',
                'checkpoint' => self::CHECKPOINT, 'migration_sha256' => self::migrationHashes(),
                'future_migrate_argv' => $migrate,
                'future_seed_argv' => ['C:/php84/php.exe', 'artisan', 'db:seed', '--class=\\DevelopmentStorefrontSeeder', '--database=mysql', '--no-interaction'],
                'expected' => ['tables' => 16, 'business_columns' => 109, 'ledger_columns' => 3, 'secondary_indexes' => 28,
                    'ledger_rows' => 15, 'batch' => 1, 'ledger_next_id' => 16, 'business_rows_before_seed' => 0],
                'prerequisites' => ['Separate target-operation approval and authoritative name/account absence',
                    'Verified scoped setup identity, private credentials and selected strict local PDO before writes',
                    'Process-only target configuration before Laravel bootstrap; preserve persistent configuration',
                    'Reviewed seeder autoload registration before the separate seed command',
                    'Independent native schema and fixture acceptance; retain partial state on failure']];
        } catch (Throwable) { self::deny(); }
    }

    /** Combine preserved declaration-only matrices; no migration is included. */
    public static function definitions(): array
    {
        $result = Stage15RehearsalCommand::definitions();
        foreach (Stage15ProtectedMigrationGuard::definitions() as $table => $definition) {
            $columns = [];
            foreach ($definition['columns'] as $name => [$method, $arguments, $nullable]) {
                $type = match ($method) {
                    'integer' => 'int(11)', 'string' => 'varchar('.$arguments[0].')', 'decimal' => 'decimal(18,2)',
                    'dateTime' => 'datetime', 'text', 'date', 'time' => $method,
                    default => self::deny(),
                };
                $columns[$name] = $type.($nullable ? ' DEFAULT NULL' : ' NOT NULL AUTO_INCREMENT');
            }
            $result[$table] = ['columns' => $columns, 'indexes' => []];
            foreach ($definition['index_details'] as $name => $details) { $result[$table]['indexes'][$name] = $details['columns']; }
        }
        ksort($result); return $result;
    }

    /** Expected text for comparison only; never an executable/replay API. */
    public static function expectedDdl(string $table): string
    {
        $definition = self::definitions()[$table] ?? null;
        if ($definition === null) { self::deny(); }
        $parts = [];
        foreach ($definition['columns'] as $name => $type) { $parts[] = '`'.$name.'` '.$type; }
        $parts[] = 'PRIMARY KEY (`id`)';
        foreach ($definition['indexes'] as $name => $columns) { $parts[] = 'KEY `'.$name.'` (`'.implode('`,`', $columns).'`)'; }
        return 'CREATE TABLE `'.$table.'` ('.implode(', ', $parts).') ENGINE=InnoDB AUTO_INCREMENT='.($table === 'migrations' ? '16' : '1').' DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    }

    /** Offline unseeded foundation only. Supplied data never proves live provenance. */
    public static function verifySnapshot(#[\SensitiveParameter] array $snapshot): array
    {
        try {
            self::keys($snapshot, ['database', 'tables', 'ledger']);
            $definitions = self::definitions();
            if ($snapshot['database'] !== self::DATABASE || !is_array($snapshot['tables'])
                || array_keys($snapshot['tables']) !== array_keys($definitions) || !is_array($snapshot['ledger'])) { self::deny(); }
            $expectedLedger = [];
            foreach (\DevelopmentDatabaseGuard::MIGRATIONS as $index => $migration) { $expectedLedger[] = ['id' => $index + 1, 'migration' => $migration, 'batch' => 1]; }
            if ($snapshot['ledger'] !== $expectedLedger) { self::deny(); }
            foreach ($snapshot['tables'] as $table => $metadata) {
                if (!is_array($metadata)) { self::deny(); }
                self::keys($metadata, ['ddl', 'count', 'next_id']);
                $counter = $table === 'migrations' ? 16 : 1;
                if (!is_string($metadata['ddl']) || strlen($metadata['ddl']) > 32768 || preg_match('/;|--|\/\*|#|\x00/', $metadata['ddl'])
                    || $metadata['count'] !== ($table === 'migrations' ? 15 : 0) || $metadata['next_id'] !== $counter) { self::deny(); }
                $normalize = static function (string $text): string {
                    $text = preg_replace('/ AUTO_INCREMENT=1(?=\s|$)/', '', $text);
                    $text = str_replace("DEFAULT '1'", 'DEFAULT 1', $text);
                    return strtolower((string) preg_replace('/\s*([(),])\s*/', '$1', (string) preg_replace('/\s+/', ' ', trim($text))));
                };
                if ($normalize($metadata['ddl']) !== $normalize(self::expectedDdl($table))) { self::deny(); }
            }
            return ['status' => 'OFFLINE_SNAPSHOT_PASS', 'database' => self::DATABASE, 'tables' => 16,
                'secondary_indexes' => 28, 'ledger_rows' => 15, 'native_verified' => false,
                'availability' => 'UNKNOWN_INSUFFICIENT_VISIBILITY', 'execution_authorized' => false,
                'limits' => 'Offline comparison cannot prove provenance, hidden-object absence, session identity or fixtures.'];
        } catch (Throwable) { self::deny(); }
    }

    private static function keys(array $value, array $keys): void
    { $actual = array_keys($value); sort($actual); sort($keys); if ($actual !== $keys) { self::deny(); } }

    private static function deny(): never
    { throw new RuntimeException('Stage 15 development source/offline check blocked; review expected source and metadata.'); }
}
