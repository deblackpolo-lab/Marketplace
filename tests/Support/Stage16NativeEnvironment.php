<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Database\Connectors\ConnectionFactory;
use Illuminate\Database\Events\ConnectionEstablished;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Bootstrap\RegisterProviders;
use Illuminate\Support\Facades\Notification;
use LogicException;
use PDO;

/** Process-only native acceptance settings. Never reads the project's .env. */
final class Stage16NativeEnvironment
{
    public const DATABASE = 'samass_stage16_auth_test';
    public const USER = 'samass_stage16_test';
    public const ROOT = 'C:/Users/Nana Kwadwo/Documents/Marketplace';
    public const MODES = ['ONLY_FULL_GROUP_BY', 'STRICT_TRANS_TABLES', 'NO_ZERO_IN_DATE', 'NO_ZERO_DATE', 'ERROR_FOR_DIVISION_BY_ZERO', 'NO_ENGINE_SUBSTITUTION'];
    private static array $input = [];
    private static string $key;
    public static int $connectionsVerified = 0;

    public static function initialize(array $input, #[\SensitiveParameter] ?string $applicationKey = null): void
    {
        if (self::$input !== [] || PHP_VERSION !== '8.4.27' || str_replace('\\', '/', getcwd()) !== self::ROOT
            || !is_string($input['evidence'] ?? null) || !is_string($input['password'] ?? null)
            || !preg_match('/\A[a-f0-9]{64}\z/D', $input['password'])) {
            throw new LogicException('Private native acceptance settings required.');
        }
        $directory = str_replace('\\', '/', $input['evidence']);
        if (!preg_match('~\AC:/Users/Nana Kwadwo/\.codex/backups/samassmarket/stage16b-[0-9]{8}T[0-9]{6}Z-[a-f0-9]{8}\z~D', $directory)
            || str_replace('\\', '/', (string) realpath($directory)) !== $directory
            || !is_file($directory.'/create.json') || is_file($directory.'/migration-failure.json')
            || is_file(self::ROOT.'/bootstrap/cache/config.php')) {
            throw new LogicException('Verified isolated database creation required.');
        }
        $created = json_decode((string) file_get_contents($directory.'/create.json'), true, 16, JSON_THROW_ON_ERROR);
        if (($created['status'] ?? null) !== 'CREATE_PASS' || ($created['database'] ?? null) !== self::DATABASE) {
            throw new LogicException('Approved isolated target required.');
        }
        if (is_file($directory.'/failure.json')) {
            $failure = json_decode((string) file_get_contents($directory.'/failure.json'), true, 8, JSON_THROW_ON_ERROR);
            $diagnostic = is_file($directory.'/index-diagnostic.json')
                ? json_decode((string) file_get_contents($directory.'/index-diagnostic.json'), true, 16, JSON_THROW_ON_ERROR) : [];
            $empty = is_file($directory.'/verify-empty.json')
                ? json_decode((string) file_get_contents($directory.'/verify-empty.json'), true, 64, JSON_THROW_ON_ERROR) : [];
            if (($failure['code'] ?? null) !== 'index_definition' || ($failure['phase'] ?? null) !== 'verify-empty_inventory'
                || ($failure['completed_statements'] ?? null) !== 0 || ($diagnostic['status'] ?? null) !== 'INDEX_ORDER_ONLY_CONFIRMED'
                || ($diagnostic['read_only'] ?? null) !== true || ($diagnostic['canonical_index_mismatches'] ?? null) !== []
                || ($empty['status'] ?? null) !== 'EMPTY_PASS' || ($empty['database'] ?? null) !== self::DATABASE) {
                throw new LogicException('Independent empty-schema acceptance required after verification failure.');
            }
        }
        foreach (getenv() as $name => $value) {
            if (preg_match('/^(DB_|DATABASE_|MYSQL_)/', (string) $name) && $value !== '') {
                throw new LogicException('Ambient database overrides refused.');
            }
        }
        self::$input = ['evidence' => $directory, 'password' => $input['password']];
        if ($applicationKey !== null && !preg_match('/\Abase64:[A-Za-z0-9+\/]{43}=\z/D', $applicationKey)) {
            throw new LogicException('Ephemeral browser application key required.');
        }
        self::$key = $applicationKey ?? 'base64:'.base64_encode(random_bytes(32));
    }

    public static function runtime(): string
    {
        if (self::$input === []) {
            throw new LogicException('Private acceptance input required before application bootstrap.');
        }

        return self::$input['evidence'].'/runtime';
    }

    public static function application(string $uri = '/'): Application
    {
        $runtime = self::runtime();
        $envPath = dirname($runtime).'/no-environment';
        foreach (['.env', '.env.local'] as $file) {
            if (file_exists($envPath.'/'.$file)) {
                throw new LogicException('Environment file loading is prohibited.');
            }
        }
        foreach (['CONFIG' => 'config', 'ROUTES' => 'routes', 'EVENTS' => 'events', 'PACKAGES' => 'packages', 'SERVICES' => 'services'] as $kind => $file) {
            $path = $runtime.'/bootstrap/'.$file.'.php';
            if (in_array($kind, ['CONFIG', 'ROUTES', 'EVENTS'], true) && file_exists($path)) {
                throw new LogicException('Cached configuration or routing refused.');
            }
            putenv('APP_'.$kind.'_CACHE='.$path);
            $_ENV['APP_'.$kind.'_CACHE'] = $_SERVER['APP_'.$kind.'_CACHE'] = $path;
        }
        putenv('APP_ENV=local');
        $_ENV['APP_ENV'] = $_SERVER['APP_ENV'] = 'local';
        $app = require self::ROOT.'/bootstrap/app.php';
        $app->addAbsoluteCachePathPrefix('C:/');
        $app->useStoragePath($runtime.'/storage');
        $app->useEnvironmentPath($envPath);
        $app->instance('request', \Illuminate\Http\Request::create('http://127.0.0.1:8045'.$uri));
        // Refuse a provider resolving the ordinary factory before the scoped replacement.
        $app->resolving('db.factory', static function ($factory): void {
            if (!$factory instanceof Stage16NativeConnectionFactory) {
                throw new LogicException('Unverified native factory refused.');
            }
        });
        $app->afterBootstrapping(LoadConfiguration::class, static function ($app) use ($runtime): void {
            $app['config']->set([
                'app.env' => 'local', 'app.debug' => false, 'app.key' => self::$key,
                'app.url' => 'http://127.0.0.1:8045',
                'auth.foundation_enabled' => true, 'auth.notifications_enabled' => true,
                'database.default' => 'mysql',
                'database.connections' => ['mysql' => [
                    'driver' => 'mysql', 'url' => null, 'host' => '127.0.0.1', 'port' => 3306,
                    'database' => self::DATABASE, 'username' => self::USER, 'password' => self::$input['password'],
                    'unix_socket' => '', 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci',
                    'prefix' => '', 'strict' => true, 'modes' => self::MODES,
                    'options' => [PDO::ATTR_PERSISTENT => false, PDO::ATTR_EMULATE_PREPARES => false, PDO::MYSQL_ATTR_MULTI_STATEMENTS => false],
                ]],
                'session.driver' => 'file', 'session.files' => $runtime.'/sessions',
                'session.lottery' => [0, 100], 'session.cookie' => 'samass_stage16_native',
                'session.domain' => null, 'session.secure' => false,
                'cache.default' => 'file', 'cache.stores.file' => ['driver' => 'file', 'path' => $runtime.'/cache'],
                'view.compiled' => $runtime.'/views',
                'mail.default' => 'array', 'mail.mailers' => ['array' => ['transport' => 'array']],
                'logging.default' => 'null',
                'logging.channels' => ['null' => ['driver' => 'monolog', 'handler' => \Monolog\Handler\NullHandler::class]],
                'flare.key' => null,
            ]);
        });
        $app->afterBootstrapping(RegisterProviders::class, static function ($app): void {
            $app->singleton('db.factory', static fn ($app) => new Stage16NativeConnectionFactory($app));
        });
        $app['events']->listen(ConnectionEstablished::class, static function (ConnectionEstablished $event): void {
            self::verify($event->connection->getPdo());
        });
        $app->booted(static function (): void {
            Notification::fake();
            \Illuminate\Support\Facades\Http::preventStrayRequests();
        });

        return $app;
    }

    public static function configuration(array $config): void
    {
        self::runtime();
        foreach (['driver' => 'mysql', 'host' => '127.0.0.1', 'database' => self::DATABASE, 'username' => self::USER, 'password' => self::$input['password']] as $name => $value) {
            if (($config[$name] ?? null) !== $value) {
                throw new LogicException('Alternate native connection refused.');
            }
        }
        if ((string) ($config['port'] ?? '') !== '3306' || !empty($config['url']) || !empty($config['read']) || !empty($config['write'])
            || !empty($config['unix_socket']) || ($config['modes'] ?? null) !== self::MODES) {
            throw new LogicException('Native connection override refused.');
        }
    }

    public static function verify(PDO $pdo): void
    {
        $row = $pdo->query('SELECT DATABASE() AS db,CURRENT_USER() AS account,CURRENT_ROLE() AS active_role,@@hostname AS host,@@port AS port,VERSION() AS version,@@SESSION.sql_mode AS mode')->fetch(PDO::FETCH_ASSOC);
        $modes = explode(',', $row['mode']); $expected = self::MODES; sort($modes); sort($expected);
        if ($row['db'] !== self::DATABASE || $row['account'] !== self::USER.'@127.0.0.1' || $row['active_role'] !== null
            || $row['host'] !== 'King' || (int) $row['port'] !== 3306 || $row['version'] !== '10.4.32-MariaDB'
            || $pdo->getAttribute(PDO::ATTR_CONNECTION_STATUS) !== '127.0.0.1 via TCP/IP' || $modes !== $expected) {
            throw new LogicException('Actual scoped identity and strict session required.');
        }
        $scope = $usage = 0;
        foreach ($pdo->query('SHOW GRANTS')->fetchAll(PDO::FETCH_COLUMN) as $grant) {
            if (!preg_match('/\AGRANT ([A-Z ,]+) ON (\*|`[^`]+`)\.\* TO `samass_stage16_test`@`127\.0\.0\.1`(?: IDENTIFIED BY PASSWORD \'[^\'\r\n]*\')?\z/D', $grant, $match)) {
                throw new LogicException('Unexpected isolated account grant.');
            }
            $privileges = explode(', ', $match[1]); sort($privileges);
            if ($match[2] === '*' && $privileges === ['USAGE']) { ++$usage; continue; }
            if ($match[2] !== '`samass\\_stage16\\_auth\\_test`' || $privileges !== ['ALTER', 'CREATE', 'DELETE', 'INDEX', 'INSERT', 'SELECT', 'UPDATE']) {
                throw new LogicException('Isolated account privileges exceeded.');
            }
            ++$scope;
        }
        if ($scope !== 1 || $usage !== 1) {
            throw new LogicException('Exact scoped grants required.');
        }
        ++self::$connectionsVerified;
    }
}

final class Stage16NativeConnectionFactory extends ConnectionFactory
{
    public function make(array $config, $name = null)
    {
        Stage16NativeEnvironment::configuration($config);

        return parent::make($config, $name);
    }
}
