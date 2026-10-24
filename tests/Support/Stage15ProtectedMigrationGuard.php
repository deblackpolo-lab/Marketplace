<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Database\MySqlConnection;
use Illuminate\Database\Schema\Blueprint;
use RuntimeException;

/** Pure policy. No configuration loading, PDO construction or migration inclusion. */
final class Stage15ProtectedMigrationGuard
{
    public const ROOT = 'C:/Users/Nana Kwadwo/Documents/Marketplace';
    public const CHECKPOINT = 'c4c1ee59413e10fdd96614b6418668af0324610a';
    public const CONNECTION = 'stage15c_protected';
    public const DATABASE = 'samassmarketdb';
    public const ACCOUNT = 'samass_stage15_migrator@127.0.0.1';
    public const SESSION_SQL_MODE = 'STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';
    public const SESSION_STATEMENT = "SET SESSION sql_mode = '".self::SESSION_SQL_MODE."'";
    public const MIGRATIONS = [
        '2026_10_23_000007_create_role_table.php' => ['table' => 'role', 'sha256' => '414b126f1e5b83d076926143b19dfad36aca0b7b5b44355b80a9165c2414b65d'],
        '2026_10_23_000008_create_vue_table.php' => ['table' => 'vue', 'sha256' => '3e731350b35084d14d8c0fe6edd8a8202dc0630386835f7ae4cc6a08bf163ddd'],
        '2026_10_23_000009_create_type_permission_table.php' => ['table' => 'type_permission', 'sha256' => '924816b555fb1cc762898871fb890f4f0de656e0e9c71ed01106d5eb595ebfff'],
        '2026_10_23_000010_create_user_table.php' => ['table' => 'user', 'sha256' => 'efc4a1933284e679dbb270334b5d4e330572b8db004dcd7ba4658d01f6b92ed0'],
        '2026_10_23_000011_create_commande_table.php' => ['table' => 'commande', 'sha256' => '4c735831dce5567678d4bf3293d21646ec4b1189461faae6633377d135aaf988'],
        '2026_10_23_000012_create_ligne_commande_table.php' => ['table' => 'ligne_commande', 'sha256' => '95da8c07325ae1e4e6b7a6e72e85bc4a9e8501632473275274e0ab27d1615cb0'],
        '2026_10_23_000013_create_transaction_table.php' => ['table' => 'transaction', 'sha256' => '8e7fccefb0167aa439c7b11aac454dab63236ddede3e02aebcc800a1cec156f3'],
        '2026_10_23_000014_create_permission_table.php' => ['table' => 'permission', 'sha256' => '9dc243bb5b7ce53f8fee0ee30ffa3424b0c9ac816778f4e68b9e6bc8cfd54c5e'],
        '2026_10_23_000015_create_ligne_permission_table.php' => ['table' => 'ligne_permission', 'sha256' => '70d488de1a46fb17f5cc9bc4a6b858a26ccec90ce786b83fab8d3b75b3bfe4d9'],
    ];
    public const ORIGINAL_TABLES = ['categorie', 'client', 'information', 'produit', 'seller', 'similaire'];
    public const BACKUP_MANIFEST_SHA256 = '1a62011b650b879d32d88248440db9bfd3911bdbc7c9c80041255a4209ede183';
    public const ORIGINAL_BASELINE = [
        'categorie' => ['schema_sha256' => 'a39f8f7d37f0aa9b1f89787ef52f7a8936c6c3dd778e7eabf0c5d56b9b31edc5', 'rows_sha256' => '13ebdd4258796aa071e2996a6e6ad1bf10915f8f37a3743a18cecf5c038b5625', 'count' => 3],
        'client' => ['schema_sha256' => 'c782e847d679febc852ccfa8fefd5ef0b4225344376f9199ec7b85bcd89a993c', 'rows_sha256' => '4f53cda18c2baa0c0354bb5f9a3ecbe5ed12ab4d8e11ba873c2f11161202b945', 'count' => 0],
        'information' => ['schema_sha256' => '3eaef39dc42a39a126e3967a9aa52d3917d18480d37ecce9c490c7afaa5d09d6', 'rows_sha256' => 'b79cc53692ef73592856a8d03ed5e986da5fe7448334ac9c600bee4acd6b9042', 'count' => 1],
        'produit' => ['schema_sha256' => '39f2299747c2d9ad123fc362b5da6432e3b46bbd48d0ab1e1cb3eebc01407811', 'rows_sha256' => '6115959169878573b1ede7674146748896bcd678b11a3b06670ab3cf43880a09', 'count' => 3],
        'seller' => ['schema_sha256' => 'd7675db31956d4854d5c26391a99cdf3d163174b56732f868ec2042ff5558b7d', 'rows_sha256' => '4f53cda18c2baa0c0354bb5f9a3ecbe5ed12ab4d8e11ba873c2f11161202b945', 'count' => 0],
        'similaire' => ['schema_sha256' => 'f53d43137aa85ec3afce79138856d7148b7cb42a7438ad00d389dcfe6559504f', 'rows_sha256' => '4f53cda18c2baa0c0354bb5f9a3ecbe5ed12ab4d8e11ba873c2f11161202b945', 'count' => 0],
    ];
    private array $current;

    public function __construct(
        #[\SensitiveParameter] private readonly array $approval,
        #[\SensitiveParameter] private readonly array $environment,
        private readonly array $workspace,
    ) {
        self::keys($approval, ['approval_id', 'checkpoint', 'root', 'host', 'port', 'hostname', 'server_version', 'database', 'charset', 'collation', 'migration', 'operations', 'backup_manifest_sha256', 'maintenance_reference', 'inspection_reference']);
        foreach (['approval_id', 'maintenance_reference', 'inspection_reference'] as $key) {
            if (!is_string($approval[$key]) || trim($approval[$key]) === '') { self::deny('required human authority reference'); }
        }
        if ($approval['checkpoint'] !== self::CHECKPOINT || $approval['root'] !== self::ROOT || $approval['host'] !== '127.0.0.1'
            || !in_array($approval['port'], [3306, '3306'], true) || $approval['hostname'] !== 'King' || $approval['server_version'] !== '10.4.32-MariaDB'
            || $approval['database'] !== self::DATABASE || $approval['charset'] !== 'utf8mb4' || $approval['collation'] !== 'utf8mb4_unicode_ci'
            || $approval['operations'] !== self::operations() || !is_string($approval['migration']) || !isset(self::MIGRATIONS[$approval['migration']])) {
            self::deny('exact protected approval required');
        }
        self::hash($approval['backup_manifest_sha256']);
        if ($approval['backup_manifest_sha256'] !== self::BACKUP_MANIFEST_SHA256) { self::deny('accepted backup manifest required'); }
        self::keys($workspace, ['root', 'head', 'branch', 'php_version', 'laravel_version', 'cached_config', 'hashes', 'paths']);
        if ($workspace['root'] !== self::ROOT || $workspace['head'] !== self::CHECKPOINT || $workspace['branch'] !== 'main'
            || $workspace['php_version'] !== '8.4.27' || $workspace['laravel_version'] !== '13.38.0' || $workspace['cached_config'] !== false
            || !is_array($workspace['hashes']) || !is_array($workspace['paths'])
            || array_keys($workspace['hashes']) !== array_keys(self::MIGRATIONS) || array_keys($workspace['paths']) !== array_keys(self::MIGRATIONS)) {
            self::deny('workspace checkpoint or runtime drift');
        }
        foreach (self::MIGRATIONS as $name => $definition) {
            if ($workspace['hashes'][$name] !== $definition['sha256'] || $workspace['paths'][$name] !== self::ROOT.'/database/migrations/'.$name) {
                self::deny('migration source or canonical path drift');
            }
        }
        $allowed = ['STAGE15C_MODE', 'STAGE15C_APPROVAL_JSON', 'STAGE15C_MIGRATOR_USERNAME', 'STAGE15C_MIGRATOR_PASSWORD', 'STAGE15C_EVIDENCE_DIRECTORY'];
        if (!in_array($environment['STAGE15C_MODE'] ?? 'pure', ['pure', 'approved-protected'], true) || !empty($environment['__conflict'])) { self::deny('unsafe execution mode'); }
        foreach ($environment as $key => $value) {
            if ((preg_match('/^(DB_|DATABASE_|MYSQL_)/', (string) $key) || $key === 'APP_CONFIG_CACHE') && $value !== '' && $value !== null && $value !== false) { self::deny('ambient database or cache override'); }
            if (str_starts_with((string) $key, 'STAGE15C_') && !in_array($key, $allowed, true)) { self::deny('unknown protected configuration'); }
        }
        if (isset($environment['STAGE15C_MIGRATOR_USERNAME']) && $environment['STAGE15C_MIGRATOR_USERNAME'] !== 'samass_stage15_migrator') { self::deny('unexpected credentials'); }
        if (isset($environment['STAGE15C_MIGRATOR_PASSWORD']) && (!is_string($environment['STAGE15C_MIGRATOR_PASSWORD']) || $environment['STAGE15C_MIGRATOR_PASSWORD'] === '')) { self::deny('missing private credentials'); }
        if (($environment['STAGE15C_MODE'] ?? 'pure') === 'approved-protected'
            && (($environment['STAGE15C_MIGRATOR_USERNAME'] ?? null) !== 'samass_stage15_migrator'
                || !is_string($environment['STAGE15C_MIGRATOR_PASSWORD'] ?? null) || $environment['STAGE15C_MIGRATOR_PASSWORD'] === '')) { self::deny('complete private scoped credentials required'); }
        $index = array_search($approval['migration'], array_keys(self::MIGRATIONS), true);
        $this->current = ['filename' => $approval['migration'], 'table' => self::MIGRATIONS[$approval['migration']]['table'], 'index' => $index, 'batch' => $index + 7];
    }

    public static function operations(): array { return ['connect_migrator', 'set_session_sql_mode', 'up', 'append_ledger', 'verify_independently', 'write_private_evidence']; }
    public function step(): array { return $this->current; }
    public function mode(): string { return $this->environment['STAGE15C_MODE'] ?? 'pure'; }
    public function reference(): string { return $this->approval['inspection_reference']; }
    public static function currentWorkspace(): array
    {
        $root = self::ROOT;
        if (str_replace('\\', '/', (string) realpath(getcwd())) !== $root || @file_get_contents($root.'/.git/HEAD') === false
            || trim((string) @file_get_contents($root.'/.git/HEAD')) !== 'ref: refs/heads/main') { self::deny('canonical main workspace required'); }
        $head = @file_get_contents($root.'/.git/refs/heads/main');
        if ($head === false) {
            foreach (@file($root.'/.git/packed-refs', FILE_IGNORE_NEW_LINES) ?: [] as $line) { if (preg_match('/^([a-f0-9]{40}) refs\/heads\/main$/D', $line, $match)) { $head = $match[1]; } }
        }
        $lock = json_decode((string) @file_get_contents($root.'/composer.lock'), true, 512, JSON_THROW_ON_ERROR); $version = null;
        foreach ($lock['packages'] ?? [] as $package) { if (($package['name'] ?? null) === 'laravel/framework') { if ($version !== null) { self::deny('framework source drift'); } $version = ltrim($package['version'], 'v'); } }
        $hashes = $paths = [];
        foreach (self::MIGRATIONS as $name => $definition) {
            $path = $root.'/database/migrations/'.$name;
            if (is_link($path) || str_replace('\\', '/', (string) realpath($path)) !== $path) { self::deny('canonical source required'); }
            $hashes[$name] = @hash_file('sha256', $path); $paths[$name] = $path;
        }
        return ['root' => $root, 'head' => trim((string) $head), 'branch' => 'main', 'php_version' => PHP_VERSION, 'laravel_version' => $version,
            'cached_config' => is_file($root.'/bootstrap/cache/config.php'), 'hashes' => $hashes, 'paths' => $paths];
    }
    public static function environment(): array
    {
        $result = [];
        foreach ([getenv(), $_ENV, $_SERVER] as $source) {
            foreach ($source as $key => $value) {
                if (!is_string($key) || (!preg_match('/^(DB_|DATABASE_|MYSQL_|STAGE15C_)/', $key) && $key !== 'APP_CONFIG_CACHE')) { continue; }
                if (array_key_exists($key, $result) && $result[$key] !== $value) { $result['__conflict'] = true; }
                $result[$key] = $value;
            }
        }
        return $result;
    }
    public function assertPath(string $path): void
    {
        if ($path !== self::ROOT.'/database/migrations/'.$this->current['filename']) { self::deny('one exact migration path required'); }
    }

    public function assertIdentity(array $identity, #[\SensitiveParameter] array $grants, bool $strict = true): void
    {
        $this->assertTargetIdentity($identity, $strict);
        $this->assertGrants($grants, $identity['account']);
    }

    public function assertTargetIdentity(array $identity, bool $strict = true): void
    {
        $expected = ['host' => '127.0.0.1', 'port' => '3306', 'hostname' => 'King', 'version' => '10.4.32-MariaDB', 'db' => self::DATABASE, 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci', 'account' => self::ACCOUNT, 'active_role' => null];
        foreach ($expected as $key => $value) {
            if (!array_key_exists($key, $identity) || ($key === 'port' ? !in_array($identity[$key], [3306, '3306'], true) : $identity[$key] !== $value)) { self::deny('execution identity mismatch'); }
        }
        if ($strict) {
            $actual = is_string($identity['sql_mode'] ?? null) ? explode(',', $identity['sql_mode']) : [];
            $expectedModes = explode(',', self::SESSION_SQL_MODE); sort($actual); sort($expectedModes);
            if ($actual !== $expectedModes) { self::deny('strict actual execution session required'); }
        }
    }

    public function assertGrants(#[\SensitiveParameter] array $grants, string $account): void
    {
        if ($account !== self::ACCOUNT || !array_is_list($grants) || $grants === []) { self::deny('scoped identity required'); }
        $seen = [];
        foreach ($grants as $grant) {
            if (!is_string($grant) || !preg_match('/\AGRANT ([A-Z ,]+) ON (\*|`[^`]+`)\.(\*|`[^`]+`) TO `samass_stage15_migrator`@`127\.0\.0\.1`(?: IDENTIFIED BY PASSWORD \'[^\'\r\n]*\')?\z/D', $grant, $match)) { self::deny('unrecognized scoped grant'); }
            $privileges = explode(', ', $match[1]); sort($privileges);
            if ($match[2] === '*' && $match[3] === '*' && $privileges === ['USAGE']) { continue; }
            $table = substr($match[3], 1, -1);
            $expected = $table === 'migrations' ? ['INSERT', 'SELECT'] : ($table === 'role' ? ['CREATE'] : ['ALTER', 'CREATE']);
            if ($match[2] !== '`samassmarketdb`' || !in_array($table, [...array_column(self::MIGRATIONS, 'table'), 'migrations'], true) || $privileges !== $expected || isset($seen[$table])) { self::deny('privileges outside exact ten table scopes'); }
            $seen[$table] = true;
        }
        $tables = array_keys($seen); sort($tables); $expected = [...array_column(self::MIGRATIONS, 'table'), 'migrations']; sort($expected);
        if ($tables !== $expected) { self::deny('incomplete exact scoped grants'); }
    }

    public static function expectedLedger(int $completed): array
    {
        if ($completed < 0 || $completed > 9) { self::deny('invalid completion prefix'); }
        $base = ['2026_10_23_000001_create_information_table', '2026_10_23_000002_create_categorie_table', '2026_10_23_000003_create_client_table', '2026_10_23_000004_create_produit_table', '2026_10_23_000005_create_seller_table', '2026_10_23_000006_create_similaire_table'];
        $names = [...$base, ...array_map(static fn (string $name): string => substr($name, 0, -4), array_slice(array_keys(self::MIGRATIONS), 0, $completed))];
        return array_map(static fn (string $name, int $index): array => ['id' => $index + 1, 'migration' => $name, 'batch' => $index + 1], $names, array_keys($names));
    }
    public static function expectedInventory(int $completed): array
    {
        self::expectedLedger($completed);
        $tables = [...self::ORIGINAL_TABLES, 'migrations', ...array_slice(array_column(self::MIGRATIONS, 'table'), 0, $completed)]; sort($tables); return $tables;
    }
    public function assertLedger(array $ledger, int $completed): void { if ($ledger !== self::expectedLedger($completed)) { self::deny('ledger prefix drift'); } }

    /**
     * Existing ledger baseline, independently recorded by the accepted B canonical
     * renderer: Stage15RehearsalCommand::definitions()/renderTable(), not a new DDL
     * proposal. The observer must inspect actual schema/defaults/indexes/counter;
     * correct rows alone do not prove the ledger definition has been preserved.
     */
    public static function expectedLedgerMetadata(int $completed): array
    {
        self::expectedLedger($completed);
        return ['engine' => 'InnoDB', 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci',
            'columns' => ['id' => 'int(10) unsigned NOT NULL AUTO_INCREMENT', 'migration' => 'varchar(255) NOT NULL', 'batch' => 'int(11) NOT NULL'],
            'primary' => ['id'], 'auto_increment' => ['column' => 'id', 'next' => 7 + $completed],
            'defaults' => ['id' => null, 'migration' => null, 'batch' => null],
            'indexes' => [], 'index_details' => [], 'unique_indexes' => ['PRIMARY' => ['id']],
            'foreign_keys' => [], 'checks' => [], 'generated' => []];
    }

    /** Evidence must come from a trusted LIVE independent inspector, not approval JSON. */
    public function assertInspection(array $evidence, int $tablesCompleted, int $ledgerCompleted, ?array $originalBaseline = null): array
    {
        self::keys($evidence, ['reference', 'checkpoint', 'database', 'inventory', 'ledger', 'ledger_metadata', 'original_six', 'metadata', 'empty_tables', 'no_extra_objects']);
        if ($evidence['reference'] !== $this->reference() || $evidence['checkpoint'] !== self::CHECKPOINT || $evidence['database'] !== self::DATABASE
            || $evidence['inventory'] !== self::expectedInventory($tablesCompleted) || $evidence['no_extra_objects'] !== true) { self::deny('independent full inventory attestation required'); }
        if (!is_array($evidence['ledger'])) { self::deny('invalid ledger evidence'); }
        $this->assertLedger($evidence['ledger'], $ledgerCompleted);
        if ($evidence['ledger_metadata'] !== self::expectedLedgerMetadata($ledgerCompleted)) { self::deny('existing ledger schema or next-counter drift'); }
        if (!is_array($evidence['original_six']) || array_keys($evidence['original_six']) !== self::ORIGINAL_TABLES) { self::deny('original six evidence required'); }
        foreach ($evidence['original_six'] as $table => $value) {
            if (!is_array($value)) { self::deny('invalid protected digest'); }
            self::keys($value, ['schema_sha256', 'rows_sha256', 'count']); self::hash($value['schema_sha256']); self::hash($value['rows_sha256']);
            $counts = ['categorie' => 3, 'client' => 0, 'information' => 1, 'produit' => 3, 'seller' => 0, 'similaire' => 0];
            if ($value['count'] !== $counts[$table]) { self::deny('protected synthetic count drift'); }
        }
        if ($evidence['original_six'] !== self::ORIGINAL_BASELINE || ($originalBaseline !== null && $evidence['original_six'] !== $originalBaseline)) { self::deny('original six schema row or counter drift'); }
        $tables = array_slice(array_column(self::MIGRATIONS, 'table'), 0, $tablesCompleted);
        if ($evidence['empty_tables'] !== $tables || !is_array($evidence['metadata']) || array_keys($evidence['metadata']) !== $tables) { self::deny('live exact empty new-table verification required'); }
        foreach ($tables as $table) {
            if ($evidence['metadata'][$table] !== ['engine' => 'InnoDB', 'collation' => 'utf8mb4_unicode_ci', ...self::definitions()[$table]]) { self::deny('new metadata or constraints drift'); }
        }
        return $evidence['original_six'];
    }

    /** Independent schema matrix; no migration source is executed to construct it. */
    public static function definitions(): array
    {
        $id = ['integer', [true], false]; $i = ['integer', [], true]; $v = static fn (int $n = 255): array => ['string', [$n], true]; $d = ['decimal', [18, 2], true]; $date = ['date', [], true]; $text = ['text', [], true];
        $definitions = [
            'role' => ['columns' => ['id' => $id, 'lib' => $v()], 'indexes' => []],
            'vue' => ['columns' => ['id' => $id, 'lib' => $v()], 'indexes' => [['lib']]],
            'type_permission' => ['columns' => ['id' => $id, 'lib' => $v()], 'indexes' => [['lib']]],
            'user' => ['columns' => ['id' => $id, 'login' => $v(), 'password' => $v(), 'role' => $v(), 'nom_user' => $v(), 'prenom' => $v(), 'sexe' => $v(), 'adresse' => $v(), 'photo' => $v(), 'tel' => $v()], 'indexes' => [['login']]],
            'commande' => ['columns' => ['id' => $id, 'reference' => $v(), 'client_id' => $i, 'etat' => $v(100), 'etat1' => $v(100), 'datecmde' => $date, 'montant' => $d], 'indexes' => [['client_id', 'etat'], ['etat1']]],
            'ligne_commande' => ['columns' => ['id' => $id, 'commande_id' => $i, 'produit_id' => $i, 'client_id' => $i, 'qte' => $i, 'etat' => $v(100), 'somligne' => $d, 'etat1' => $v(100)], 'indexes' => [['commande_id', 'client_id', 'produit_id'], ['client_id', 'etat'], ['produit_id']]],
            'transaction' => ['columns' => ['id' => $id, 'commande_id' => $i, 'client_id' => $i, 'montant' => $d, 'datecmde' => $date, 'stripe_id' => $v(), 'email' => $v(), 'status' => $v(50), 'nom' => $v(), 'datepaie' => $date, 'heurepaie' => ['time', [], true], 'payment' => $v(), 'paypal_id' => $v(), 'fichier_preuve' => $text, 'zelle_id' => $v(), 'tel' => $v(100), 'tx_reference' => $v(), 'message' => $text, 'updated_at' => ['dateTime', [], true]], 'indexes' => [['commande_id'], ['client_id', 'status', 'id'], ['status'], ['tx_reference']]],
            'permission' => ['columns' => ['id' => $id, 'role_id' => $i], 'indexes' => [['role_id']]],
            'ligne_permission' => ['columns' => ['id' => $id, 'permission_id' => $i, 'vue_id' => $i, 'role_id' => $i, 'typepermission_id' => $i], 'indexes' => [['permission_id'], ['role_id', 'vue_id', 'typepermission_id']]],
        ];
        foreach ($definitions as $table => &$definition) {
            $definition += ['primary' => ['id'], 'auto_increment' => ['column' => 'id', 'next' => 1],
                'defaults' => array_fill_keys(array_keys($definition['columns']), null),
                'foreign_keys' => [], 'checks' => [], 'generated' => [], 'unique_indexes' => ['PRIMARY' => ['id']]];
            $definition['index_details'] = [];
            foreach ($definition['indexes'] as $columns) {
                $definition['index_details'][$table.'_'.implode('_', $columns).'_index'] = ['columns' => $columns, 'non_unique' => 1, 'type' => 'BTREE'];
            }
        }
        unset($definition);
        return $definitions;
    }

    public function expectedStatements(): array
    {
        // The grammar sees a fixed offline version, never a PDO or application.
        $connection = new class(null, self::DATABASE, '', ['name' => self::CONNECTION, 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci']) extends MySqlConnection {
            public function isMaria() { return true; }
            public function getServerVersion(): string { return '10.4.32'; }
        };
        $connection->useDefaultSchemaGrammar();
        $blueprint = new Blueprint($connection, $this->current['table']); $blueprint->create(); $blueprint->engine = 'InnoDB';
        $definition = self::definitions()[$this->current['table']];
        foreach ($definition['columns'] as $name => [$method, $arguments, $nullable]) {
            $column = $blueprint->$method($name, ...$arguments); if ($nullable) { $column->nullable(); }
        }
        foreach ($definition['indexes'] as $columns) { $blueprint->index($columns); }
        return [...$blueprint->toSql(), 'insert into `migrations` (`migration`, `batch`) values (?, ?)'];
    }
    public function ledgerBindings(): array { return [substr($this->current['filename'], 0, -4), $this->current['batch']]; }
    public function assertStatement(string $sql, #[\SensitiveParameter] array $bindings, int $sequence): void
    {
        $statements = $this->expectedStatements(); $expected = $statements[$sequence] ?? null;
        if ($sql !== $expected || $bindings !== ($sequence === count($statements) - 1 ? $this->ledgerBindings() : [])) { self::deny('SQL outside exact ordered DDL and ledger append'); }
    }
    public function assertRead(string $sql, array $bindings): void
    {
        if ($bindings !== [] || !in_array($sql, ['select `migration` from `migrations` order by `batch` asc, `migration` asc', 'select max(`batch`) as aggregate from `migrations`'], true)) { self::deny('framework read outside existing ledger'); }
    }
    private static function keys(array $value, array $keys): void { $actual = array_keys($value); sort($actual); sort($keys); if ($actual !== $keys) { self::deny('unexpected policy fields'); } }
    private static function hash(mixed $value): void { if (!is_string($value) || !preg_match('/^[a-f0-9]{64}$/D', $value)) { self::deny('invalid digest'); } }
    private static function deny(string $message): never { throw new RuntimeException('Stage 15C blocked: '.$message.'.'); }
}
