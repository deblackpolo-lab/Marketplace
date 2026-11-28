<?php

declare(strict_types=1);

namespace App\Support;

use App\Policies\ClientPolicy;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Database\Connectors\ConnectionFactory;
use Illuminate\Database\Events\ConnectionEstablished;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Bootstrap\RegisterProviders;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Testing\Fakes\NotificationFake;
use LogicException;
use PDO;

/**
 * Optional, process-only development settings. Main application defaults stay OFF.
 * Construction/import does not connect, migrate, provision, read .env or deliver mail.
 * A true database_access input is configuration, never evidence of owner approval.
 * The future approved launcher must verify its backup/baseline before enabling it.
 */
final class Stage16DevelopmentProfile
{
    public const DATABASE = 'samassmarket_dev_v2';
    public const HOST = '127.0.0.1';
    public const PORT = 3306;
    public const RUNTIME_USER = 'samass_dev_v2_app';
    public const SETUP_USER = 'samass_dev_v2_setup';
    public const URL = 'http://127.0.0.1:8046';
    public const MODES = ['ONLY_FULL_GROUP_BY', 'STRICT_TRANS_TABLES', 'NO_ZERO_IN_DATE', 'NO_ZERO_DATE', 'ERROR_FOR_DIVISION_BY_ZERO', 'NO_ENGINE_SUBSTITUTION'];

    private readonly string $runtime;
    private readonly string $password;
    private readonly string $key;
    private readonly string $purpose;
    private readonly bool $databaseAccess;
    private readonly string $globalMode;
    private readonly bool $sellerIntegration;
    private readonly bool $sellerActivationEnabled;
    private readonly array $sellerReviewerIds;
    private readonly ?string $productPhase;
    private readonly array $productProof;
    private readonly array $productBinding;
    private ?Application $application = null;
    private array $environment = [];
    public int $connectionsVerified = 0;

    public function __construct(#[\SensitiveParameter] array $settings)
    {
        $sellerIntegration = array_key_exists('seller_integration', $settings) ? $settings['seller_integration'] : false;
        $sellerActivation = array_key_exists('seller_activation_enabled', $settings) ? $settings['seller_activation_enabled'] : false;
        $sellerReviewers = array_key_exists('seller_reviewer_ids', $settings) ? $settings['seller_reviewer_ids'] : [];
        if (array_diff(array_keys($settings), ['runtime_directory', 'password', 'application_key', 'purpose', 'database_access', 'global_sql_mode',
                'seller_integration', 'seller_activation_enabled', 'seller_reviewer_ids',
                'product_phase', 'product_proof', 'product_binding']) !== []
            || !is_string($settings['runtime_directory'] ?? null) || !is_string($settings['password'] ?? null)
            || strlen($settings['password']) < 32 || strlen($settings['password']) > 256
            || !is_string($settings['application_key'] ?? null)
            || !preg_match('/\Abase64:[A-Za-z0-9+\/]{43}=\z/D', $settings['application_key'])
            || !in_array($settings['purpose'] ?? 'runtime', ['runtime', 'setup'], true)
            || !is_bool($settings['database_access'] ?? false)
            || !is_bool($sellerIntegration) || !is_bool($sellerActivation)
            || !is_array($sellerReviewers) || !array_is_list($sellerReviewers)
            || ((!$sellerIntegration || ($settings['purpose'] ?? 'runtime') === 'setup') && ($sellerActivation || $sellerReviewers !== []))
            || (defined('STAGE16C_SOURCE_ONLY') && STAGE16C_SOURCE_ONLY !== false && ($settings['database_access'] ?? false))) {
            throw new LogicException('Explicit private development settings required.');
        }
        $reviewerIds = [];
        foreach ($sellerReviewers as $value) {
            $id = ClientPolicy::identifier($value);
            if ($id === null || in_array($id, $reviewerIds, true)) {
                throw new LogicException('Explicit distinct development reviewer identifiers required.');
            }
            $reviewerIds[] = $id;
        }
        $runtime = self::normalized($settings['runtime_directory']);
        $root = self::normalized(dirname(__DIR__, 2));
        if (!preg_match('~\A(?:[A-Za-z]:/|/)[^\x00-\x1f]*\z~D', $runtime)
            || !is_dir($runtime) || self::normalized((string) realpath($runtime)) !== $runtime
            || str_starts_with(strtolower($runtime).'/', strtolower($root).'/')) {
            throw new LogicException('Existing private runtime outside the repository required.');
        }
        for ($path = $runtime; dirname($path) !== $path; $path = dirname($path)) {
            if (is_link($path)) {
                throw new LogicException('Linked runtime paths refused.');
            }
        }
        $this->runtime = $runtime;
        $this->password = $settings['password'];
        $this->key = $settings['application_key'];
        $this->purpose = $settings['purpose'] ?? 'runtime';
        $this->databaseAccess = $settings['database_access'] ?? false;
        $this->sellerIntegration = $sellerIntegration;
        $this->sellerActivationEnabled = $sellerActivation;
        $this->sellerReviewerIds = $reviewerIds;
        $phase = $settings['product_phase'] ?? null;
        if (($phase !== null && !in_array($phase, ['pre19_setup', 'post21_read'], true))
            || !is_array($settings['product_proof'] ?? []) || !is_array($settings['product_binding'] ?? [])
            || ($phase === null && (array_key_exists('product_proof', $settings) || array_key_exists('product_binding', $settings)))
            || ($phase !== null && (!$sellerIntegration || $reviewerIds !== []
                || ($phase === 'pre19_setup' ? ($this->purpose !== 'setup' || $sellerActivation)
                    : ($this->purpose !== 'runtime' || !$sellerActivation))))) {
            throw new LogicException('Exact product setup or read purpose required.');
        }
        $this->productPhase = $phase;
        $this->productProof = $settings['product_proof'] ?? [];
        $this->productBinding = $settings['product_binding'] ?? [];
        $globalMode = $settings['global_sql_mode'] ?? 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION';
        if (!is_string($globalMode) || !preg_match('/\A[A-Z_]+(?:,[A-Z_]+)*\z/D', $globalMode)) {
            throw new LogicException('Expected global mode from preflight required.');
        }
        $this->globalMode = $globalMode;
    }

    public function __debugInfo(): array
    {
        return ['database' => self::DATABASE, 'purpose' => $this->purpose, 'database_access' => $this->databaseAccess];
    }

    public static function migrationPaths(): array
    {
        return [
            'database/migrations/2026_10_24_000016_add_client_authentication_fields.php',
            'database/migrations/2026_10_24_000017_add_administrator_authentication_fields.php',
            'database/migrations/2026_10_24_000018_create_client_password_reset_tokens_table.php',
        ];
    }

    public static function sellerMigrationPaths(): array
    {
        return [
            'database/migrations/2026_10_25_000019_create_seller_application_table.php',
            'database/migrations/2026_10_25_000020_create_seller_store_profile_table.php',
        ];
    }

    public static function productMigrationPaths(): array
    {
        return [
            'database/migrations/2026_11_09_000021_create_seller_product_table.php',
            'database/migrations/2026_11_09_000022_create_product_stock_movement_table.php',
        ];
    }

    /** Arguments only; this class never calls Artisan or a migration. */
    public function migrationArguments(): array
    {
        if ($this->purpose !== 'setup') {
            throw new LogicException('Migration configuration requires the non-web setup profile.');
        }

        return ['--database' => 'mysql', '--path' => $this->productPhase === 'pre19_setup'
            ? self::productMigrationPaths() : ($this->sellerIntegration ? self::sellerMigrationPaths() : self::migrationPaths()), '--no-interaction' => true];
    }

    public function config(): array
    {
        return [
            'app.env' => 'local', 'app.debug' => false, 'app.url' => self::URL, 'app.key' => $this->key,
            'auth.foundation_enabled' => $this->purpose === 'runtime',
            'auth.notifications_enabled' => $this->purpose === 'runtime' && !$this->sellerIntegration,
            'seller.onboarding_enabled' => $this->purpose === 'runtime' && $this->sellerIntegration,
            'seller.activation_enabled' => $this->purpose === 'runtime' && $this->sellerActivationEnabled,
            'seller.reviewer_ids' => $this->sellerReviewerIds,
            'seller_products.enabled' => $this->productPhase === 'post21_read',
            'seller_products.development_read_only' => $this->productPhase === 'post21_read',
            'seller_products.stock_adjustments_enabled' => false,
            'seller_products.stock_adjuster_client_ids' => [], 'seller_products.stock_unit' => null,
            'database.default' => 'mysql',
            'database.connections' => ['mysql' => $this->connectionConfig()],
            'session.driver' => 'file', 'session.files' => $this->runtime.'/sessions',
            'session.cookie' => 'samass_stage16c_development', 'session.lottery' => [0, 100],
            'session.path' => '/', 'session.domain' => null, 'session.secure' => false,
            'session.http_only' => true, 'session.same_site' => 'lax', 'session.connection' => null, 'session.store' => null,
            'cache.default' => 'file', 'cache.prefix' => 'samass_stage16c_development',
            'cache.stores' => ['file' => ['driver' => 'file', 'path' => $this->runtime.'/cache', 'lock_path' => $this->runtime.'/cache']],
            'view.compiled' => $this->runtime.'/views',
            'mail.default' => 'array', 'mail.mailers' => ['array' => ['transport' => 'array']],
            'logging.default' => 'null',
            'logging.channels' => ['null' => ['driver' => 'monolog', 'handler' => \Monolog\Handler\NullHandler::class]],
            'queue.default' => 'sync', 'flare.key' => null,
        ];
    }

    /** Normal Laravel bootstrap; the returned application has not been bootstrapped. */
    public function application(string $uri = '/'): Application
    {
        if ($this->application !== null || !preg_match('~\A/(?!/)[^\x00-\x20#]*\z~D', $uri)
            || ($this->purpose === 'setup' && $uri !== '/')) {
            throw new LogicException('One local application per profile required.');
        }
        $this->assertAmbientEnvironment();
        // A stale or unaware native launcher must fail before requiring bootstrap.
        if ($this->databaseAccess && $this->productPhase === null) {
            throw new LogicException('Native development requires the current product proof contract.');
        }
        if ($this->productPhase !== null) {
            self::assertProductProof($this->productProof, $this->productPhase, $this->productBinding, time());
        }
        $this->assertRuntimePaths();
        $root = dirname(__DIR__, 2);
        if (is_file($root.'/bootstrap/cache/config.php')) {
            throw new LogicException('Cached project configuration refused.');
        }
        $environmentPath = $this->runtime.'/no-environment';
        if (glob($environmentPath.'/.env*') !== []) {
            throw new LogicException('Private environment files refused.');
        }
        $cachePaths = [];
        foreach (['CONFIG' => 'config', 'ROUTES' => 'routes', 'EVENTS' => 'events', 'PACKAGES' => 'packages', 'SERVICES' => 'services'] as $kind => $file) {
            $destination = $this->runtime.'/bootstrap/'.$file.'.php';
            if (is_link($destination) || (in_array($kind, ['CONFIG', 'ROUTES', 'EVENTS'], true) && file_exists($destination))) {
                throw new LogicException('Existing runtime bootstrap cache refused.');
            }
            $cachePaths['APP_'.$kind.'_CACHE'] = $destination;
        }
        try {
            foreach ($cachePaths as $name => $destination) {
                $this->setEnvironment($name, $destination);
            }
            $this->setEnvironment('APP_ENV', 'local');
            $app = require $root.'/bootstrap/app.php';
            $app->addAbsoluteCachePathPrefix('C:/');
            $app->useEnvironmentPath($environmentPath);
            $app->useStoragePath($this->runtime.'/storage');
            $app->instance('request', Request::create(self::URL.$uri));
            // Eloquent may resolve its lazy manager during provider registration.
            // Resolving an unfenced factory, in contrast, is always refused.
            $app->resolving('db.factory', static function ($factory): void {
                if (!$factory instanceof Stage16DevelopmentConnectionFactory) {
                    throw new LogicException('Unscoped development connection factory refused.');
                }
            });
            $app->afterBootstrapping(LoadConfiguration::class, function (Application $app): void {
                $app['config']->set($this->config());
            });
            $app->afterBootstrapping(RegisterProviders::class, function (Application $app): void {
                $app->singleton('db.factory', fn ($app) => new Stage16DevelopmentConnectionFactory($app, $this));
            });
            $app['events']->listen(ConnectionEstablished::class, function (ConnectionEstablished $event): void {
                $this->assertConnectionConfig($event->connection->getConfig());
                $this->verifyConnection($event->connection->getPdo());
            });
            $app->booted(static function (): void {
                Notification::fake();
                Mail::fake();
                Http::preventStrayRequests();
            });
            $this->application = $app;

            return $app;
        } catch (\Throwable $exception) {
            $this->restoreEnvironment();
            throw $exception;
        }
    }

    /** Restore only this process's temporary cache/environment overrides after use. */
    public function restoreEnvironment(): void
    {
        foreach ($this->environment as $name => $old) {
            $old['process'] === false ? putenv($name) : putenv($name.'='.$old['process']);
            foreach (['_ENV', '_SERVER'] as $global) {
                if ($old[$global][0]) {
                    $GLOBALS[$global][$name] = $old[$global][1];
                } else {
                    unset($GLOBALS[$global][$name]);
                }
            }
        }
        $this->environment = [];
    }

    /** Trusted non-web capture receipt, never a request-supplied inspection fallback. */
    public static function assertProductProof(array $receipt, string $purpose, array $binding, int $now): void
    {
        $need = static function (bool $value): void {
            if (!$value) { throw new LogicException('Fresh qualified development product proof required.'); }
        };
        $json = static fn (mixed $value): string => json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $hash = static fn (mixed $value): string => hash('sha256', $json($value));
        $digest = static fn (mixed $value): bool => is_string($value) && preg_match('/\A[a-f0-9]{64}\z/D', $value) === 1;
        $need(in_array($purpose, ['pre19_setup', 'post21_read'], true));
        $stage = $purpose === 'pre19_setup' ? Stage19DatabaseManifest::PRE : Stage19DatabaseManifest::POST;
        $need(array_keys($binding) === ['authorization', 'run_id', 'source_pins', 'source_bundle_sha256']
            && ($binding['authorization'] ?? null) === 'owner-attachment-f6ac09ce-aafd-4705-8f6d-902d355eaa55'
            && is_string($binding['run_id'] ?? null) && preg_match('/\A[a-f0-9]{32}\z/D', $binding['run_id']) === 1
            && is_array($binding['source_pins'] ?? null) && $binding['source_pins'] !== []
            && ($binding['source_bundle_sha256'] ?? null) === $hash($binding['source_pins']));
        $root = self::normalized(dirname(__DIR__, 2));
        $required = [$root.'/app/Support/Stage16DevelopmentProfile.php',
            $root.'/app/Support/Stage19DatabaseManifest.php', $root.'/app/Support/Stage19BackupPlan.php',
            $root.'/tests/Support/Stage19DevelopmentIntegration.php'];
        foreach (Stage19DatabaseManifest::migrationHashes($stage) as $file => $expected) {
            $path = $root.'/database/migrations/'.$file;
            $required[] = $path;
            $need(($binding['source_pins'][$path] ?? null) === $expected);
        }
        $need(array_diff($required, array_keys($binding['source_pins'])) === []);
        foreach ($binding['source_pins'] as $path => $expected) {
            $need(is_string($path) && preg_match('~\A[A-Za-z]:/~D', $path) === 1
                && !str_contains($path, '..') && $digest($expected)
                && is_file($path) && !is_link($path) && hash_file('sha256', $path) === $expected);
        }
        $capture = $receipt['capture'] ?? [];
        $objects = $receipt['object_verification'] ?? [];
        $need(is_array($capture) && is_array($objects));
        foreach ($binding + ['purpose' => $purpose, 'target_database' => self::DATABASE, 'stage' => $stage] as $key => $value) {
            $need(($capture[$key] ?? null) === $value && ($objects[$key] ?? null) === $value);
        }
        $account = '0a44f8735cbc275f1efcdf43159dcd20e54a1c994d0daeb92d04c389078057b5';
        $need(($capture['authoritative'] ?? null) === true && ($capture['read_only'] ?? null) === true
            && ($capture['strict_mode_verified'] ?? null) === true && ($capture['selected_database'] ?? null) === 'samassmarketdb'
            && ($receipt['diagnostic_only'] ?? null) === false
            && ($capture['explicit_defaults_for_timestamp'] ?? null) === false
            && ($capture['autocommit_at_identity_check'] ?? null) === 1
            && ($capture['in_transaction_at_identity_check'] ?? null) === false
            && ($capture['account_sha256'] ?? null) === $account && array_key_exists('active_role', $capture) && $capture['active_role'] === null
            && ($capture['isolation'] ?? null) === 'REPEATABLE-READ'
            && ($capture['server'] ?? null) === ['host' => 'King', 'port' => 3306, 'version' => '10.4.32-MariaDB', 'transport' => '127.0.0.1 via TCP/IP']
            && ($capture['visibility_qualification'] ?? null) === ['method' => 'CURRENT_USER+SHOW_GRANTS', 'account_sha256' => $account, 'global_all_privileges_verified' => true]
            && is_int($capture['connection_id'] ?? null) && $capture['connection_id'] > 0
            && ($objects['connection_id'] ?? null) === $capture['connection_id']
            && ($objects['source'] ?? null) === 'qualified_readonly_observer'
            && ($objects['captured_inside_readonly_snapshot'] ?? null) === true);
        $times = [];
        foreach (['snapshot_started_utc', 'snapshot_finished_utc'] as $key) {
            $value = $capture[$key] ?? null;
            $need(is_string($value));
            $time = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s.u\Z', $value, new \DateTimeZone('UTC'));
            $need($time !== false && $time->format('Y-m-d\TH:i:s.u\Z') === $value);
            $times[] = (float) $time->format('U.u');
        }
        $need($times[0] <= $times[1] && $times[1] - $times[0] <= 60
            && $times[0] >= $now - 60 && $times[1] <= $now + 1);
        $clock = $capture['clock'] ?? [];
        $need(($clock['aligned'] ?? null) === true && ($clock['max_span_us'] ?? null) === 1000000
            && ($clock['precision_us'] ?? null) === 1 && is_int($clock['elapsed_us'] ?? null)
            && $clock['elapsed_us'] >= 0 && $clock['elapsed_us'] <= 1000000
            && is_int($clock['wall_span_us'] ?? null) && $clock['wall_span_us'] >= 0 && $clock['wall_span_us'] <= 1000000);
        foreach (Stage19DatabaseManifest::totals($stage) as $key => $total) {
            if ($key !== 'migrations') { $need(($receipt[$key] ?? null) === $total); }
        }
        $counts = ['categorie'=>3,'client'=>6,'client_password_reset_tokens'=>0,'commande'=>0,'information'=>1,
            'ligne_commande'=>0,'ligne_permission'=>0,'migrations'=>$stage === 'pre19' ? 20 : 22,'permission'=>0,
            'produit'=>3,'role'=>0,'seller'=>0,'seller_application'=>4,'seller_store_profile'=>4,'similaire'=>0,
            'transaction'=>0,'type_permission'=>0,'user'=>1,'vue'=>0];
        if ($stage === 'post21') { $counts += ['seller_product'=>0,'product_stock_movement'=>0]; }
        ksort($counts);
        $need(($receipt['counts'] ?? null) === $counts && ($receipt['full_objects_verified'] ?? null) === true);
        $ledger = [];
        foreach (Stage19DatabaseManifest::migrations($stage) as $i => $migration) {
            $ledger[] = ['id'=>$i+1,'migration'=>$migration,'batch'=>$i<15?1:($i<18?2:($i===18?3:($i===19?4:5)))];
        }
        $need(($receipt['ledger'] ?? null) === $ledger);
        foreach (['schema_sha256','schema_without_counters_sha256','record_sha256','digests','next_ids'] as $map) {
            $need(is_array($receipt[$map] ?? null) && array_keys($receipt[$map]) === array_keys($counts));
        }
        foreach ($counts as $table => $count) {
            $need($digest($receipt['schema_sha256'][$table]) && $digest($receipt['schema_without_counters_sha256'][$table])
                && $digest($receipt['record_sha256'][$table]) && ($receipt['digests'][$table]['count'] ?? null) === $count
                && ($receipt['digests'][$table]['schema_sha256'] ?? null) === $receipt['schema_sha256'][$table]
                && $digest($receipt['digests'][$table]['rows_sha256'] ?? null));
        }
        $counters = ['categorie'=>4,'client'=>7,'client_password_reset_tokens'=>null,'commande'=>1,'information'=>2,
            'ligne_commande'=>1,'ligne_permission'=>1,'migrations'=>$stage === 'pre19' ? 21 : 23,'permission'=>1,
            'produit'=>4,'role'=>1,'seller'=>1,'seller_application'=>5,'seller_store_profile'=>5,'similaire'=>1,
            'transaction'=>1,'type_permission'=>1,'user'=>2,'vue'=>1];
        if ($stage === 'post21') { $counters += ['seller_product'=>null,'product_stock_movement'=>1]; }
        ksort($counters);
        $need($receipt['next_ids'] === $counters);
        $specs = [
            ['seller_application','seller_application_client_id_foreign','client_id','client','id'],
            ['seller_application','seller_application_reviewed_by_foreign','reviewed_by','user','id'],
            ['seller_application','seller_application_suspended_by_foreign','suspended_by','user','id'],
            ['seller_store_profile','seller_store_profile_seller_application_id_foreign','seller_application_id','seller_application','id'],
        ];
        if ($stage === 'post21') {
            $specs[] = ['seller_product','seller_product_produit_id_foreign','produit_id','produit','id'];
            $specs[] = ['seller_product','seller_product_seller_store_profile_id_foreign','seller_store_profile_id','seller_store_profile','id'];
            $specs[] = ['product_stock_movement','product_stock_movement_produit_id_foreign','produit_id','seller_product','produit_id'];
            $specs[] = ['product_stock_movement','product_stock_movement_actor_client_id_foreign','actor_client_id','client','id'];
        }
        usort($specs, static fn (array $a, array $b): int => strcmp($a[0], $b[0]) ?: strcmp($a[1], $b[1]));
        $foreign = ['rules'=>[], 'columns'=>[]];
        foreach ($specs as [$table, $constraint, $column, $parent, $reference]) {
            $foreign['rules'][] = ['TABLE_NAME'=>$table,'CONSTRAINT_NAME'=>$constraint,'REFERENCED_TABLE_NAME'=>$parent,'UPDATE_RULE'=>'RESTRICT','DELETE_RULE'=>'RESTRICT'];
            $foreign['columns'][] = ['TABLE_NAME'=>$table,'CONSTRAINT_NAME'=>$constraint,'COLUMN_NAME'=>$column,'REFERENCED_TABLE_SCHEMA'=>self::DATABASE,'REFERENCED_TABLE_NAME'=>$parent,'REFERENCED_COLUMN_NAME'=>$reference];
        }
        $need(($receipt['foreign_key_definitions'] ?? null) === $foreign);
        $zeroObjects = ['triggers'=>0,'events'=>0,'routines'=>0,'check_constraints'=>0,'partitions'=>0];
        $inventory = $objects['inventory'] ?? [];
        $need(($receipt['visible_object_counts'] ?? null) === $zeroObjects
            && ($inventory['visible_object_counts'] ?? null) === $zeroObjects
            && ($inventory['foreign_keys'] ?? null) === ($receipt['foreign_key_definitions'] ?? null)
            && is_array($inventory['foreign_keys']['rules'] ?? null)
            && count($inventory['foreign_keys']['rules']) === $receipt['foreign_keys']
            && ($objects['inventory_sha256'] ?? null) === $hash($inventory)
            && ($objects['schema_sha256'] ?? null) === $hash($receipt['schema_sha256'])
            && $digest($receipt['metadata_sha256'] ?? null)
            && ($objects['metadata_sha256'] ?? null) === $receipt['metadata_sha256']
            && ($objects['ledger_sha256'] ?? null) === $hash($ledger));
    }

    public function assertDatabaseAccess(): void
    {
        if (!$this->databaseAccess || (defined('STAGE16C_SOURCE_ONLY') && STAGE16C_SOURCE_ONLY !== false)) {
            throw new LogicException('Database access denied; separate execution approval required.');
        }
        if ($this->productPhase === null) {
            throw new LogicException('Native development requires the current product proof contract.');
        }
    }

    public function assertConnectionConfig(#[\SensitiveParameter] array $config): void
    {
        if (isset($config['name']) && $config['name'] !== 'mysql') {
            throw new LogicException('Alternate development connection refused.');
        }
        unset($config['name']);
        if (array_key_exists('url', $config) && $config['url'] === null) {
            unset($config['url']);
        }
        $expected = $this->connectionConfig();
        unset($expected['url']);
        ksort($expected); ksort($config);
        if ($config !== $expected) {
            throw new LogicException('Development database configuration drift refused.');
        }
    }

    /** Injectable PDO contract: pure tests supply constructor-free PDO doubles only. */
    public function verifyConnection(PDO $pdo): void
    {
        if ($this->productPhase === 'post21_read') {
            // ConnectionEstablished runs before the first application query and on reconnect.
            $pdo->exec('SET SESSION TRANSACTION READ ONLY');
            if ((int) $pdo->query('SELECT @@SESSION.tx_read_only')->fetchColumn() !== 1) {
                throw new LogicException('Read-only development session required.');
            }
        } elseif ($this->productPhase === 'pre19_setup'
            && (int) $pdo->query('SELECT @@SESSION.tx_read_only')->fetchColumn() !== 0) {
            throw new LogicException('Non-web setup session required.');
        }
        $row = $pdo->query('SELECT DATABASE() AS db,CURRENT_USER() AS account,CURRENT_ROLE() AS active_role,@@hostname AS host,@@port AS port,VERSION() AS version,@@SESSION.sql_mode AS mode,@@GLOBAL.sql_mode AS global_mode')->fetch(PDO::FETCH_ASSOC);
        if (!is_array($row) || ($row['db'] ?? null) !== self::DATABASE
            || ($row['account'] ?? null) !== $this->username().'@'.self::HOST
            || !array_key_exists('active_role', $row) || $row['active_role'] !== null
            || ($row['host'] ?? null) !== 'King' || (int) ($row['port'] ?? 0) !== self::PORT
            || ($row['version'] ?? null) !== '10.4.32-MariaDB'
            || $pdo->getAttribute(PDO::ATTR_CONNECTION_STATUS) !== '127.0.0.1 via TCP/IP'
            || self::modeSet($row['mode'] ?? '') !== self::modeSet(implode(',', self::MODES))
            || self::modeSet($row['global_mode'] ?? '') !== self::modeSet($this->globalMode)) {
            throw new LogicException('Exact scoped development identity and strict session required.');
        }
        $grants = $pdo->query('SHOW GRANTS')->fetchAll(PDO::FETCH_COLUMN);
        $this->verifyGrants($grants);
        ++$this->connectionsVerified;
    }

    /** Returns secret-bearing action URLs to a private operator in memory only. */
    public function captureNotifications(): array
    {
        if ($this->application === null || Notification::getFacadeApplication() !== $this->application
            || !(Notification::getFacadeRoot() instanceof NotificationFake)) {
            throw new LogicException('Native fake notifications required.');
        }
        $captured = [];
        foreach (Notification::getFacadeRoot()->sentNotifications() as $identities) {
            foreach ($identities as $types) {
                foreach ($types as $items) {
                    foreach ($items as $item) {
                        $notification = $item['notification'];
                        $notifiable = $item['notifiable'];
                        if (!in_array(get_class($notification), [ResetPassword::class, VerifyEmail::class], true)
                            || !is_string($notifiable->email ?? null)
                            || !preg_match('/\A[^\s@]+@example\.test\z/D', $notifiable->email)) {
                            throw new LogicException('Only fictional native authentication notifications may be captured.');
                        }
                        $locale = $this->application->getLocale();
                        try {
                            $this->application->setLocale($item['locale'] ?? $locale);
                            $url = $notification->toMail($notifiable)->actionUrl;
                        } finally {
                            $this->application->setLocale($locale);
                        }
                        $parts = is_string($url) ? parse_url($url) : false;
                        if (!is_array($parts) || ($parts['scheme'] ?? null) !== 'http' || ($parts['host'] ?? null) !== self::HOST
                            || ($parts['port'] ?? null) !== 8046 || isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment'])
                            || !preg_match('~\A/(?:fr/)?(?:reset-password/[a-f0-9]{64}|email/verify/[1-9][0-9]*/[a-f0-9]{40})\z~D', $parts['path'] ?? '')) {
                            throw new LogicException('Trusted local authentication action required.');
                        }
                        $captured[] = ['kind' => $notification instanceof ResetPassword ? 'reset' : 'verification', 'url' => $url];
                    }
                }
            }
        }

        return $captured;
    }

    private function connectionConfig(): array
    {
        return [
            'driver' => 'mysql', 'url' => null, 'host' => self::HOST, 'port' => self::PORT,
            'database' => self::DATABASE, 'username' => $this->username(), 'password' => $this->password,
            'unix_socket' => '', 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '', 'strict' => true, 'modes' => self::MODES,
            'options' => [PDO::ATTR_PERSISTENT => false, PDO::ATTR_EMULATE_PREPARES => false, PDO::MYSQL_ATTR_MULTI_STATEMENTS => false],
        ];
    }

    private function username(): string
    {
        return $this->purpose === 'setup' ? self::SETUP_USER : self::RUNTIME_USER;
    }

    private function verifyGrants(#[\SensitiveParameter] array $grants): void
    {
        $actual = [];
        foreach ($grants as $grant) {
            if (!is_string($grant) || !preg_match('/\AGRANT (.+) ON (\*\.\*|`[^`]+`\.(?:\*|`[^`]+`)) TO `'.preg_quote($this->username(), '/').'`@`127\.0\.0\.1`(?: IDENTIFIED BY PASSWORD \'[^\'\r\n]*\')?\z/D', $grant, $match)) {
                throw new LogicException('Unexpected development account grant.');
            }
            if (!preg_match_all('/(?:\A|, )([A-Z]+)(?: \((`[a-z_]+`(?:, `[a-z_]+`)*)\))?(?=, [A-Z]|\z)/', $match[1], $tokens, PREG_SET_ORDER)
                || implode(', ', array_column($tokens, 0)) === '') {
                throw new LogicException('Unsupported development grant syntax.');
            }
            $reconstructed = [];
            foreach ($tokens as $index => $token) {
                $reconstructed[] = ($index > 0 ? substr($token[0], 2) : $token[0]);
                $columns = isset($token[2]) && $token[2] !== '' ? explode(', ', str_replace('`', '', $token[2])) : [];
                sort($columns);
                if (isset($actual[$match[2]][$token[1]])) {
                    throw new LogicException('Duplicate development privilege refused.');
                }
                $actual[$match[2]][$token[1]] = $columns;
            }
            if (implode(', ', $reconstructed) !== $match[1]) {
                throw new LogicException('Unsupported development privilege clause.');
            }
        }
        $expected = ['*.*' => ['USAGE' => []]];
        if ($this->purpose === 'setup') {
            $expected['`samassmarket\\_dev\\_v2`.*'] = ['SELECT' => [], 'INSERT' => [], 'CREATE' => [], 'ALTER' => []];
        } else {
            foreach (['information', 'categorie', 'produit', 'similaire', 'seller'] as $table) {
                $expected['`'.self::DATABASE.'`.`'.$table.'`'] = ['SELECT' => []];
            }
            $expected['`'.self::DATABASE.'`.`client`'] = ['SELECT' => [], 'INSERT' => [], 'UPDATE' => ['auth_status', 'email_verified_at', 'password']];
            $expected['`'.self::DATABASE.'`.`user`'] = ['SELECT' => [], 'UPDATE' => ['password']];
            $expected['`'.self::DATABASE.'`.`client_password_reset_tokens`'] = ['SELECT' => [], 'INSERT' => [], 'DELETE' => []];
            if ($this->sellerIntegration) {
                $expected['`'.self::DATABASE.'`.`seller_application`'] = [
                    'SELECT' => [],
                    'INSERT' => ['client_id', 'created_at', 'rejection_reason', 'reviewed_at', 'reviewed_by', 'status',
                        'suspended_at', 'suspended_by', 'suspension_reason', 'updated_at'],
                    'UPDATE' => ['rejection_reason', 'reviewed_at', 'reviewed_by', 'status',
                        'suspended_at', 'suspended_by', 'suspension_reason', 'updated_at'],
                ];
                $expected['`'.self::DATABASE.'`.`seller_store_profile`'] = [
                    'SELECT' => [],
                    'INSERT' => ['created_at', 'description', 'seller_application_id', 'store_name', 'updated_at'],
                    'UPDATE' => ['description', 'store_name', 'updated_at'],
                ];
            }
            if ($this->productPhase === 'post21_read') {
                $expected['`'.self::DATABASE.'`.`seller_product`'] = ['SELECT' => []];
            }
        }
        foreach ([&$expected, &$actual] as &$map) {
            ksort($map);
            foreach ($map as &$privileges) { ksort($privileges); }
            unset($privileges);
        }
        unset($map);
        if ($actual !== $expected) {
            throw new LogicException('Exact development privilege boundaries required.');
        }
    }

    private function assertAmbientEnvironment(): void
    {
        foreach ([getenv(), $_ENV, $_SERVER] as $ambient) {
            foreach ($ambient as $name => $value) {
                if (preg_match('/\A(?:DB_|DATABASE_|MYSQL_|APP_(?:BASE_PATH|CONFIG_CACHE|ROUTES_CACHE|EVENTS_CACHE|PACKAGES_CACHE|SERVICES_CACHE))/', (string) $name)
                    && $value !== '' && $value !== null && $value !== false) {
                    throw new LogicException('Ambient database or bootstrap override refused.');
                }
            }
        }
    }

    private function assertRuntimePaths(): void
    {
        // The approved future launcher supplies a private ACL; PHP never repairs it.
        // Reject existing child redirections before Laravel can write a runtime file.
        foreach (['', '/bootstrap', '/storage', '/sessions', '/views', '/cache', '/no-environment'] as $suffix) {
            $path = $this->runtime.$suffix;
            if (is_link($path) || (file_exists($path)
                && (!is_dir($path) || self::normalized((string) realpath($path)) !== $path))) {
                throw new LogicException('Private runtime path redirection refused.');
            }
        }
    }

    private function setEnvironment(string $name, string $value): void
    {
        $this->environment[$name] = ['process' => getenv($name), '_ENV' => [array_key_exists($name, $_ENV), $_ENV[$name] ?? null], '_SERVER' => [array_key_exists($name, $_SERVER), $_SERVER[$name] ?? null]];
        putenv($name.'='.$value);
        $_ENV[$name] = $_SERVER[$name] = $value;
    }

    private static function modeSet(string $mode): array
    {
        $modes = explode(',', $mode);
        sort($modes);

        return $modes;
    }

    private static function normalized(string $path): string
    {
        return rtrim(str_replace('\\', '/', $path), '/');
    }
}

/** A thin check around Laravel's ordinary factory, including every reconnect. */
final class Stage16DevelopmentConnectionFactory extends ConnectionFactory
{
    public function __construct($container, private readonly Stage16DevelopmentProfile $profile)
    {
        parent::__construct($container);
    }

    public function make(array $config, $name = null)
    {
        $this->profile->assertConnectionConfig($config);
        $this->profile->assertDatabaseAccess();

        return parent::make($config, $name);
    }
}
