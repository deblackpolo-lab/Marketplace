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
    private ?Application $application = null;
    private array $environment = [];
    public int $connectionsVerified = 0;

    public function __construct(#[\SensitiveParameter] array $settings)
    {
        $sellerIntegration = array_key_exists('seller_integration', $settings) ? $settings['seller_integration'] : false;
        $sellerActivation = array_key_exists('seller_activation_enabled', $settings) ? $settings['seller_activation_enabled'] : false;
        $sellerReviewers = array_key_exists('seller_reviewer_ids', $settings) ? $settings['seller_reviewer_ids'] : [];
        if (array_diff(array_keys($settings), ['runtime_directory', 'password', 'application_key', 'purpose', 'database_access', 'global_sql_mode',
                'seller_integration', 'seller_activation_enabled', 'seller_reviewer_ids']) !== []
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

    /** Arguments only; this class never calls Artisan or a migration. */
    public function migrationArguments(): array
    {
        if ($this->purpose !== 'setup') {
            throw new LogicException('Migration configuration requires the non-web setup profile.');
        }

        return ['--database' => 'mysql', '--path' => $this->sellerIntegration ? self::sellerMigrationPaths() : self::migrationPaths(), '--no-interaction' => true];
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

    public function assertDatabaseAccess(): void
    {
        if (!$this->databaseAccess || (defined('STAGE16C_SOURCE_ONLY') && STAGE16C_SOURCE_ONLY !== false)) {
            throw new LogicException('Database access denied; separate execution approval required.');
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
