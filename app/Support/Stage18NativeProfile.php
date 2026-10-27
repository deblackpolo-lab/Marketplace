<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Database\Connection;
use Illuminate\Database\Connectors\ConnectionFactory;
use Illuminate\Database\Connectors\MySqlConnector;
use Illuminate\Database\Events\ConnectionEstablished;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Bootstrap\RegisterProviders;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use LogicException;
use PDO;

/** Optional native acceptance profile; never registered by the normal application. */
final class Stage18NativeProfile
{
    public const ROOT = 'C:/Users/Nana Kwadwo/Documents/Marketplace';
    public const DATABASE = 'samass_stage16_auth_test';
    public const USER = 'samass_stage16_test';
    public const HOST = '127.0.0.1';
    public const PORT = 3306;
    public const URL = 'http://127.0.0.1:8048';
    public const AUTHORIZATION = '98a679d1-84a2-446b-b542-9433f7498ff3';
    public const CHECKPOINT = 'd56d0fd1b5888053ea78b8c1244a23810cae9e4d';
    public const MODES = ['ONLY_FULL_GROUP_BY', 'STRICT_TRANS_TABLES', 'NO_ZERO_IN_DATE', 'NO_ZERO_DATE', 'ERROR_FOR_DIVISION_BY_ZERO', 'NO_ENGINE_SUBSTITUTION'];

    private readonly array $settings;
    private ?Application $app = null;
    private ?PDO $pdo = null;
    private array $environment = [];
    public int $connectionsVerified = 0;

    /** Inert: input validation only, no application, environment, PDO or receipt access. */
    public function __construct(#[\SensitiveParameter] array $settings)
    {
        if (array_diff(array_keys($settings), ['evidence_directory', 'runtime_directory', 'password', 'application_key', 'database_access', 'global_sql_mode']) !== []
            || !is_string($settings['evidence_directory'] ?? null)
            || !preg_match('~\AC:/Users/Nana Kwadwo/\.codex/backups/samassmarket/stage18-native-[0-9]{8}T[0-9]{6}Z-[a-f0-9]{8}\z~D', $settings['evidence_directory'])
            || !in_array($settings['runtime_directory'] ?? null, [$settings['evidence_directory'].'/native-runtime', $settings['evidence_directory'].'/browser-runtime', $settings['evidence_directory'].'/migration-runtime', $settings['evidence_directory'].'/worker-one-runtime', $settings['evidence_directory'].'/worker-two-runtime'], true)
            || !is_string($settings['password'] ?? null) || !preg_match('/\A[a-f0-9]{64}\z/D', $settings['password'])
            || !is_string($settings['application_key'] ?? null) || !preg_match('/\Abase64:[A-Za-z0-9+\/]{43}=\z/D', $settings['application_key'])
            || !is_bool($settings['database_access'] ?? false)
            || !is_string($settings['global_sql_mode'] ?? null) || !preg_match('/\A[A-Z_]+(?:,[A-Z_]+)*\z/D', $settings['global_sql_mode'])) {
            throw new LogicException('Explicit fixed-target private native settings required.');
        }
        $this->settings = $settings + ['database_access' => false];
    }

    public function __debugInfo(): array
    {
        return ['database' => self::DATABASE, 'connectionsVerified' => $this->connectionsVerified];
    }

    public function __serialize(): array
    {
        throw new LogicException('Private native profile serialization refused.');
    }

    public function config(): array
    {
        $runtime = $this->settings['runtime_directory'];

        return [
            'app.env' => 'local', 'app.debug' => false, 'app.url' => self::URL, 'app.key' => $this->settings['application_key'],
            'auth.foundation_enabled' => true, 'auth.notifications_enabled' => false,
            'seller.onboarding_enabled' => true, 'seller.activation_enabled' => false, 'seller.reviewer_ids' => [],
            'hashing.driver' => 'bcrypt', 'hashing.bcrypt.rounds' => 12,
            'database.default' => 'mysql', 'database.connections' => ['mysql' => $this->connectionConfig()],
            'session.driver' => 'file', 'session.files' => $runtime.'/sessions', 'session.lottery' => [0, 100],
            'session.cookie' => 'samass_stage18_native', 'session.domain' => null, 'session.path' => '/',
            'session.secure' => false, 'session.http_only' => true, 'session.same_site' => 'lax',
            'session.connection' => null, 'session.store' => null,
            'cache.default' => 'file', 'cache.prefix' => 'samass_stage18_native',
            'cache.stores' => ['file' => ['driver' => 'file', 'path' => $runtime.'/cache', 'lock_path' => $runtime.'/cache']],
            'view.compiled' => $runtime.'/views', 'queue.default' => 'sync',
            'mail.default' => 'array', 'mail.mailers' => ['array' => ['transport' => 'array']],
            'logging.default' => 'null', 'flare.key' => null,
            'logging.channels' => ['null' => ['driver' => 'monolog', 'handler' => \Monolog\Handler\NullHandler::class]],
        ];
    }

    /** Ordinary Laravel bootstrap, returned unbootstrapped; fixture ownership is external. */
    public function application(string $uri = '/'): Application
    {
        $this->assertDatabaseAccess();
        if ($this->app !== null || self::normalize((string) getcwd()) !== self::ROOT
            || !preg_match('~\A/(?!/)[^\x00-\x20#]*\z~D', $uri) || is_file(self::ROOT.'/bootstrap/cache/config.php')) {
            throw new LogicException('One canonical uncached local application required.');
        }
        foreach ([getenv(), $_ENV, $_SERVER] as $ambient) {
            foreach ($ambient as $name => $value) {
                if (preg_match('/\A(?:DB_|DATABASE_|MYSQL_|APP_(?:BASE_PATH|CONFIG_CACHE|ROUTES_CACHE|EVENTS_CACHE|PACKAGES_CACHE|SERVICES_CACHE))/', (string) $name)
                    && $value !== '' && $value !== false && $value !== null) {
                    throw new LogicException('Ambient database or bootstrap overrides refused.');
                }
            }
        }
        $runtime = $this->settings['runtime_directory'];
        foreach (['', '/bootstrap', '/storage', '/sessions', '/cache', '/views', '/no-environment'] as $suffix) {
            self::assertDirectory($runtime.$suffix);
        }
        if (glob($runtime.'/no-environment/.env*') !== []) {
            throw new LogicException('Private environment loading refused.');
        }
        try {
            foreach (['CONFIG' => 'config', 'ROUTES' => 'routes', 'EVENTS' => 'events', 'PACKAGES' => 'packages', 'SERVICES' => 'services'] as $kind => $name) {
                $path = $runtime.'/bootstrap/'.$name.'.php';
                if (is_link($path) || (in_array($kind, ['CONFIG', 'ROUTES', 'EVENTS'], true) && file_exists($path))) {
                    throw new LogicException('Existing native bootstrap cache refused.');
                }
                $this->setEnvironment('APP_'.$kind.'_CACHE', $path);
            }
            $this->setEnvironment('APP_ENV', 'local');
            $app = require self::ROOT.'/bootstrap/app.php';
            $app->addAbsoluteCachePathPrefix('C:/');
            $app->useEnvironmentPath($runtime.'/no-environment');
            $app->useStoragePath($runtime.'/storage');
            $app->instance('request', Request::create(self::URL.$uri));
            $app->resolving('db.factory', static function ($factory): void {
                if (!$factory instanceof Stage18NativeConnectionFactory) {
                    throw new LogicException('Unscoped provider connection factory refused.');
                }
            });
            $app->afterBootstrapping(LoadConfiguration::class, function (Application $app): void {
                $app['config']->set($this->config());
            });
            $app->afterBootstrapping(RegisterProviders::class, function (Application $app): void {
                $app->singleton('db.factory', fn ($app) => new Stage18NativeConnectionFactory($app, $this));
            });
            $app['events']->listen(ConnectionEstablished::class, function (ConnectionEstablished $event): void {
                $this->assertConnectionConfig($event->connection->getConfig());
                if ($event->connection->getNameWithReadWriteType() !== 'mysql') {
                    throw new LogicException('Native connection aliases refused.');
                }
                $event->connection->setReconnector(static fn () => throw new LogicException('Native reconnection refused.'));
            });
            $app->booted(static function (): void {
                Notification::fake(); Mail::fake(); Http::preventStrayRequests();
            });

            return $this->app = $app;
        } catch (\Throwable $exception) {
            $this->restoreEnvironment();
            throw $exception;
        }
    }

    public function assertDatabaseAccess(): void
    {
        if (!$this->settings['database_access']
            || (defined('STAGE18_SOURCE_ONLY') && STAGE18_SOURCE_ONLY !== false)
            || (defined('STAGE16C_SOURCE_ONLY') && STAGE16C_SOURCE_ONLY !== false)) {
            throw new LogicException('Source-only or unapproved native access refused.');
        }
        $evidence = $this->settings['evidence_directory'];
        self::assertDirectory($evidence);
        foreach (glob($evidence.'/*.json') ?: [] as $path) {
            if (preg_match('/(?:failure|stop)/i', basename($path))) {
                throw new LogicException('Existing failure or stop evidence requires review.');
            }
        }
        foreach (['preflight.json' => 'PREFLIGHT_PASS', 'backup-verification.json' => 'BACKUP_VERIFIED'] as $file => $status) {
            $path = $evidence.'/'.$file;
            if (!is_file($path) || is_link($path) || filesize($path) > 1048576) {
                throw new LogicException('Fresh verified native prerequisites required.');
            }
            $receipt = json_decode((string) file_get_contents($path), true, 64, JSON_THROW_ON_ERROR);
            foreach (['status' => $status, 'authorization' => self::AUTHORIZATION, 'checkpoint' => self::CHECKPOINT, 'database' => self::DATABASE] as $field => $expected) {
                if (($receipt[$field] ?? null) !== $expected) {
                    throw new LogicException('Native prerequisite binding mismatch.');
                }
            }
        }
    }

    public function assertConnectionConfig(#[\SensitiveParameter] array $config): void
    {
        if (isset($config['name']) && $config['name'] !== 'mysql') {
            throw new LogicException('Alternate native connection refused.');
        }
        unset($config['name']);
        if (array_key_exists('url', $config) && $config['url'] === null) {
            unset($config['url']);
        }
        $expected = $this->connectionConfig();
        unset($expected['url']);
        ksort($config); ksort($expected);
        if ($config !== $expected) {
            throw new LogicException('Native configuration drift refused.');
        }
    }

    /** Called before the sole native Laravel connection leaves the factory. */
    public function verify(PDO $pdo): void
    {
        $this->assertDatabaseAccess();
        if ($this->pdo !== null && $this->pdo !== $pdo) {
            throw new LogicException('A second native PDO is prohibited.');
        }
        $row = $pdo->query('SELECT DATABASE() AS db,CURRENT_USER() AS account,CURRENT_ROLE() AS active_role,@@hostname AS host,@@port AS port,VERSION() AS version,@@SESSION.sql_mode AS mode,@@GLOBAL.sql_mode AS global_mode')->fetch(PDO::FETCH_ASSOC);
        if (!is_array($row) || ($row['db'] ?? null) !== self::DATABASE || ($row['account'] ?? null) !== self::USER.'@'.self::HOST
            || !array_key_exists('active_role', $row) || $row['active_role'] !== null || ($row['host'] ?? null) !== 'King'
            || (int) ($row['port'] ?? 0) !== self::PORT || ($row['version'] ?? null) !== '10.4.32-MariaDB'
            || $pdo->getAttribute(PDO::ATTR_CONNECTION_STATUS) !== '127.0.0.1 via TCP/IP'
            || self::modes($row['mode'] ?? '') !== self::modes(implode(',', self::MODES))
            || self::modes($row['global_mode'] ?? '') !== self::modes($this->settings['global_sql_mode'])) {
            throw new LogicException('Actual scoped native identity and strict session required.');
        }
        $scoped = $usage = 0;
        foreach ($pdo->query('SHOW GRANTS')->fetchAll(PDO::FETCH_COLUMN) as $grant) {
            if (!is_string($grant) || !preg_match('/\AGRANT ([A-Z ,]+) ON (\*|`[^`]+`)\.\* TO `samass_stage16_test`@`127\.0\.0\.1`(?: IDENTIFIED BY PASSWORD \'[^\'\r\n]*\')?\z/D', $grant, $match)) {
                throw new LogicException('Unexpected native grant refused.');
            }
            $privileges = explode(', ', $match[1]); sort($privileges);
            if ($match[2] === '*' && $privileges === ['USAGE']) { ++$usage; continue; }
            if ($match[2] !== '`samass\\_stage16\\_auth\\_test`' || $privileges !== ['ALTER', 'CREATE', 'DELETE', 'INDEX', 'INSERT', 'SELECT', 'UPDATE']) {
                throw new LogicException('Exact literal isolated privilege scope required.');
            }
            ++$scoped;
        }
        if ($usage !== 1 || $scoped !== 1) {
            throw new LogicException('Exact isolated grants required.');
        }
        if ($this->pdo === null) { $this->pdo = $pdo; ++$this->connectionsVerified; }
    }

    public function connection(): Connection
    {
        $this->assertDatabaseAccess();
        if ($this->app === null || !$this->app->isBooted()) {
            throw new LogicException('Native application must be bootstrapped first.');
        }

        return $this->app['db']->connection('mysql');
    }

    public function restoreEnvironment(): void
    {
        foreach ($this->environment as $name => $old) {
            $old['process'] === false ? putenv($name) : putenv($name.'='.$old['process']);
            foreach (['_ENV', '_SERVER'] as $global) {
                if ($old[$global][0]) { $GLOBALS[$global][$name] = $old[$global][1]; }
                else { unset($GLOBALS[$global][$name]); }
            }
        }
        $this->environment = [];
    }

    private function connectionConfig(): array
    {
        return [
            'driver' => 'mysql', 'url' => null, 'host' => self::HOST, 'port' => self::PORT,
            'database' => self::DATABASE, 'username' => self::USER, 'password' => $this->settings['password'],
            'unix_socket' => '', 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '', 'strict' => true, 'modes' => self::MODES,
            'options' => [PDO::ATTR_PERSISTENT => false, PDO::ATTR_EMULATE_PREPARES => false, PDO::MYSQL_ATTR_MULTI_STATEMENTS => false],
        ];
    }

    private function setEnvironment(string $name, string $value): void
    {
        $this->environment[$name] = ['process' => getenv($name), '_ENV' => [array_key_exists($name, $_ENV), $_ENV[$name] ?? null], '_SERVER' => [array_key_exists($name, $_SERVER), $_SERVER[$name] ?? null]];
        putenv($name.'='.$value); $_ENV[$name] = $_SERVER[$name] = $value;
    }

    private static function assertDirectory(string $path): void
    {
        if (!is_dir($path) || self::normalize((string) realpath($path)) !== $path) {
            throw new LogicException('Existing unredirected private directory required.');
        }
        for ($ancestor = $path; dirname($ancestor) !== $ancestor; $ancestor = dirname($ancestor)) {
            if (is_link($ancestor)) { throw new LogicException('Linked private paths refused.'); }
        }
    }

    private static function modes(string $mode): array
    {
        $modes = explode(',', $mode); sort($modes);

        return $modes;
    }

    private static function normalize(string $path): string
    {
        return rtrim(str_replace('\\', '/', $path), '/');
    }
}

/** One ordinary Laravel connection, verified synchronously before it can issue DML. */
final class Stage18NativeConnectionFactory extends ConnectionFactory
{
    private bool $used = false;

    public function __construct($container, private readonly Stage18NativeProfile $profile)
    {
        parent::__construct($container);
    }

    public function make(array $config, $name = null)
    {
        $this->profile->assertDatabaseAccess();
        $this->profile->assertConnectionConfig($config);
        if ($this->used || $name !== 'mysql') {
            throw new LogicException('A second or alternate native connection refused.');
        }
        $this->used = true;
        $connection = parent::make($config, $name);
        $this->profile->verify($connection->getPdo());

        return $connection;
    }

    public function createConnector(array $config)
    {
        $this->profile->assertConnectionConfig($config);

        return new class extends MySqlConnector {
            public function createConnection($dsn, array $config, array $options)
            {
                // Preserve native session setup, suppress only its automatic retry.
                return $this->createPdoConnection($dsn, $config['username'], $config['password'], $options);
            }
        };
    }
}
