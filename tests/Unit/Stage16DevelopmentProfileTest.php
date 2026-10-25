<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\Stage16DevelopmentConnectionFactory;
use App\Support\Stage16DevelopmentProfile;
use Illuminate\Container\Container;
use LogicException;
use PDO;
use PDOStatement;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Pure settings and constructor-free PDO contracts: never opens a connection. */
final class Stage16DevelopmentProfileTest extends TestCase
{
    private string $runtime;

    protected function setUp(): void
    {
        $this->runtime = str_replace('\\', '/', sys_get_temp_dir()).'/samass-stage16c-profile-'.bin2hex(random_bytes(8));
        self::assertTrue(mkdir($this->runtime));
        $this->runtime = str_replace('\\', '/', (string) realpath($this->runtime));
    }

    protected function tearDown(): void
    {
        self::assertTrue(rmdir($this->runtime));
    }

    private function settings(array $changes = []): array
    {
        return array_replace([
            'runtime_directory' => $this->runtime,
            'password' => str_repeat('synthetic-only-', 4),
            'application_key' => 'base64:'.base64_encode(str_repeat('s', 32)),
        ], $changes);
    }

    public function testRuntimeDefaultsAreProcessOnlyFictionalDevelopmentSettings(): void
    {
        $profile = new Stage16DevelopmentProfile($this->settings());
        $config = $profile->config();
        self::assertSame(['mysql'], array_keys($config['database.connections']));
        self::assertSame(Stage16DevelopmentProfile::DATABASE, $config['database.connections']['mysql']['database']);
        self::assertSame(Stage16DevelopmentProfile::RUNTIME_USER, $config['database.connections']['mysql']['username']);
        self::assertSame(Stage16DevelopmentProfile::MODES, $config['database.connections']['mysql']['modes']);
        self::assertSame('file', $config['cache.default']);
        self::assertSame('file', $config['session.driver']);
        self::assertSame($this->runtime.'/sessions', $config['session.files']);
        self::assertSame([0, 100], $config['session.lottery']);
        self::assertTrue($config['session.http_only']);
        self::assertSame('lax', $config['session.same_site']);
        self::assertFalse($config['app.debug']);
        self::assertSame('null', $config['logging.default']);
        self::assertSame(['array'], array_keys($config['mail.mailers']));
        self::assertSame(0, $profile->connectionsVerified);
        self::assertStringNotContainsString('synthetic-only', print_r($profile->__debugInfo(), true));
        self::assertSame([], array_values(array_diff(scandir($this->runtime), ['.', '..'])));
    }

    public function testSetupHasNoWebAuthenticationAndOnlyThreeMigrationArguments(): void
    {
        $profile = new Stage16DevelopmentProfile($this->settings(['purpose' => 'setup']));
        self::assertFalse($profile->config()['auth.foundation_enabled']);
        self::assertFalse($profile->config()['auth.notifications_enabled']);
        self::assertSame(Stage16DevelopmentProfile::SETUP_USER, $profile->config()['database.connections']['mysql']['username']);
        self::assertSame([
            '--database' => 'mysql', '--path' => Stage16DevelopmentProfile::migrationPaths(), '--no-interaction' => true,
        ], $profile->migrationArguments());
        self::assertCount(3, Stage16DevelopmentProfile::migrationPaths());
        foreach (Stage16DevelopmentProfile::migrationPaths() as $path) {
            self::assertFileExists(dirname(__DIR__, 2).'/'.$path);
        }
    }

    public function testRuntimeCannotProvideMigrationConfiguration(): void
    {
        $this->expectException(LogicException::class);
        (new Stage16DevelopmentProfile($this->settings()))->migrationArguments();
    }

    public function testFactoryRefusesDefaultAccessBeforeAnyConnectorOrPdoCanResolve(): void
    {
        $profile = new Stage16DevelopmentProfile($this->settings());
        $container = new Container;
        $container->bind('db.connector.mysql', static fn () => self::fail('Connector was resolved.'));
        $factory = new Stage16DevelopmentConnectionFactory($container, $profile);
        $this->expectExceptionMessage('Database access denied; separate execution approval required.');
        $factory->make($profile->config()['database.connections']['mysql'], 'mysql');
    }

    public static function unsafeSettings(): iterable
    {
        yield 'database override' => [['database' => 'samassmarketdb']];
        yield 'host override' => [['host' => 'localhost']];
        yield 'unknown credential identity' => [['username' => 'root']];
        yield 'short secret' => [['password' => 'synthetic']];
        yield 'missing key' => [['application_key' => '']];
        yield 'unrecognized purpose' => [['purpose' => 'administrator']];
        yield 'string enable' => [['database_access' => 'true']];
        yield 'relative runtime' => [['runtime_directory' => 'storage/profile']];
        yield 'repository runtime' => [['runtime_directory' => dirname(__DIR__, 2)]];
        yield 'nonexistent runtime' => [['runtime_directory' => dirname(__DIR__, 2).'/uncreated-profile']];
    }

    #[DataProvider('unsafeSettings')]
    public function testUnapprovedSettingsRefuseBeforeApplicationOrDatabase(array $settings): void
    {
        $this->expectException(LogicException::class);
        new Stage16DevelopmentProfile($this->settings($settings));
    }

    public static function connectionDrift(): iterable
    {
        foreach ([
            'driver' => 'sqlite', 'host' => 'localhost', 'port' => 3307, 'database' => 'samassmarketdb',
            'username' => 'samass_stage16_test', 'password' => 'different-synthetic-only',
            'url' => 'mysql://example.invalid/other', 'unix_socket' => '/tmp/mysql.sock', 'prefix' => 'legacy_',
            'charset' => 'latin1', 'collation' => 'utf8mb4_general_ci', 'strict' => false,
            'modes' => ['NO_ENGINE_SUBSTITUTION'], 'options' => [], 'name' => 'alternate',
            'read' => ['host' => '127.0.0.1'], 'write' => ['host' => '127.0.0.1'], 'extra' => true,
        ] as $key => $value) {
            yield $key => [$key, $value];
        }
    }

    #[DataProvider('connectionDrift')]
    public function testResolvedConnectionDriftRefusedBeforePdo(string $key, mixed $value): void
    {
        $profile = new Stage16DevelopmentProfile($this->settings());
        $config = $profile->config()['database.connections']['mysql'];
        $config[$key] = $value;
        $this->expectException(LogicException::class);
        $profile->assertConnectionConfig($config);
    }

    public function testNativeUrlParserNullRemovalAndArrayOrderDoNotCauseFalseDrift(): void
    {
        $profile = new Stage16DevelopmentProfile($this->settings());
        $config = $profile->config()['database.connections']['mysql'];
        unset($config['url']);
        $config['name'] = 'mysql';
        $profile->assertConnectionConfig(array_reverse($config, true));
        self::assertSame(0, $profile->connectionsVerified);
    }

    public function testImmutableSourceOnlyBootstrapCannotEnableDatabaseAccess(): void
    {
        if (!defined('STAGE16C_SOURCE_ONLY')) {
            // This test file also runs under the autoload-only isolated command.
            self::assertSame(0, (new Stage16DevelopmentProfile($this->settings()))->connectionsVerified);
            return;
        }
        self::assertTrue(STAGE16C_SOURCE_ONLY);
        $this->expectException(LogicException::class);
        new Stage16DevelopmentProfile($this->settings(['database_access' => true]));
    }

    public static function ambientOverrides(): iterable
    {
        yield 'process URL hidden by blank superglobals' => ['process', 'DATABASE_URL'];
        yield 'environment SQL host' => ['_ENV', 'MYSQL_HOST'];
        yield 'server database' => ['_SERVER', 'DB_DATABASE'];
        yield 'cached config' => ['_ENV', 'APP_CONFIG_CACHE'];
        yield 'alternate bootstrap' => ['_SERVER', 'APP_BASE_PATH'];
    }

    #[DataProvider('ambientOverrides')]
    public function testEachAmbientSourceIsCheckedWithoutBlankShadowing(string $source, string $name): void
    {
        $old = [getenv($name), array_key_exists($name, $_ENV), $_ENV[$name] ?? null, array_key_exists($name, $_SERVER), $_SERVER[$name] ?? null];
        try {
            putenv($name); $_ENV[$name] = $_SERVER[$name] = '';
            if ($source === 'process') {
                putenv($name.'=synthetic-refused');
            } else {
                $GLOBALS[$source][$name] = 'synthetic-refused';
            }
            $profile = new Stage16DevelopmentProfile($this->settings());
            try {
                $profile->application();
                self::fail('Ambient override accepted.');
            } catch (LogicException $exception) {
                self::assertSame('Ambient database or bootstrap override refused.', $exception->getMessage());
                self::assertSame(0, $profile->connectionsVerified);
            }
        } finally {
            $old[0] === false ? putenv($name) : putenv($name.'='.$old[0]);
            if ($old[1]) { $_ENV[$name] = $old[2]; } else { unset($_ENV[$name]); }
            if ($old[3]) { $_SERVER[$name] = $old[4]; } else { unset($_SERVER[$name]); }
        }
    }

    public function testCachedPrivateConfigurationRefusesBeforeAnyEnvironmentMutation(): void
    {
        mkdir($this->runtime.'/bootstrap');
        file_put_contents($this->runtime.'/bootstrap/config.php', '<?php return [];');
        $old = getenv('APP_CONFIG_CACHE');
        try {
            try {
                (new Stage16DevelopmentProfile($this->settings()))->application();
                self::fail('Cached private configuration accepted.');
            } catch (LogicException $exception) {
                self::assertSame('Existing runtime bootstrap cache refused.', $exception->getMessage());
                self::assertSame($old, getenv('APP_CONFIG_CACHE'));
            }
        } finally {
            unlink($this->runtime.'/bootstrap/config.php');
            rmdir($this->runtime.'/bootstrap');
        }
    }

    public function testEffectiveRuntimeGrantsAcceptServerReorderingAndSplitColumnUpdates(): void
    {
        $profile = new Stage16DevelopmentProfile($this->settings());
        $pdo = new Stage16ProfileFakePdo(self::row(), self::grants());
        $profile->verifyConnection($pdo);
        self::assertSame(1, $profile->connectionsVerified);
        self::assertCount(2, $pdo->queries);
        self::assertSame('SHOW GRANTS', $pdo->queries[1]);
        $profile->verifyConnection(new Stage16ProfileFakePdo(self::row(), array_reverse(self::grants())));
        self::assertSame(2, $profile->connectionsVerified);
    }

    public function testSetupAccountAcceptsOnlyFourLiteralSchemaPrivileges(): void
    {
        $profile = new Stage16DevelopmentProfile($this->settings(['purpose' => 'setup']));
        $row = self::row();
        $row['account'] = Stage16DevelopmentProfile::SETUP_USER.'@127.0.0.1';
        $profile->verifyConnection(new Stage16ProfileFakePdo($row, [
            'GRANT USAGE ON *.* TO `samass_dev_v2_setup`@`127.0.0.1`',
            'GRANT SELECT, INSERT, CREATE, ALTER ON `samassmarket\\_dev\\_v2`.* TO `samass_dev_v2_setup`@`127.0.0.1`',
        ]));
        self::assertSame(1, $profile->connectionsVerified);
    }

    public function testIncompleteRuntimeGrantsRefuse(): void
    {
        $grants = self::grants();
        array_pop($grants);
        $this->expectException(LogicException::class);
        (new Stage16DevelopmentProfile($this->settings()))->verifyConnection(new Stage16ProfileFakePdo(self::row(), $grants));
    }

    public static function identityDrift(): iterable
    {
        foreach ([
            'db' => 'samassmarketdb', 'account' => 'root@localhost', 'active_role' => 'operator',
            'host' => 'Other', 'port' => 3307, 'version' => '10.5.0-MariaDB',
            'mode' => 'STRICT_TRANS_TABLES', 'global_mode' => 'STRICT_TRANS_TABLES',
        ] as $key => $value) {
            yield $key => [$key, $value];
        }
    }

    #[DataProvider('identityDrift')]
    public function testEachActualConnectionIdentityStrictSessionAndGlobalModeMustMatch(string $key, mixed $value): void
    {
        $profile = new Stage16DevelopmentProfile($this->settings());
        $row = self::row(); $row[$key] = $value;
        $pdo = new Stage16ProfileFakePdo($row, self::grants());
        try {
            $profile->verifyConnection($pdo);
            self::fail('Unsafe connection accepted.');
        } catch (LogicException) {
            self::assertSame(0, $profile->connectionsVerified);
            self::assertCount(1, $pdo->queries);
        }
    }

    public static function unsafeGrants(): iterable
    {
        yield 'global privilege' => ['GRANT SELECT ON *.* TO `samass_dev_v2_app`@`127.0.0.1`'];
        yield 'schema wildcard' => ['GRANT SELECT ON `samassmarket_dev_v2`.* TO `samass_dev_v2_app`@`127.0.0.1`'];
        yield 'ddl' => ['GRANT CREATE ON `samassmarket_dev_v2`.`client` TO `samass_dev_v2_app`@`127.0.0.1`'];
        yield 'administrator provision' => ['GRANT INSERT ON `samassmarket_dev_v2`.`user` TO `samass_dev_v2_app`@`127.0.0.1`'];
        yield 'administrator enable' => ['GRANT UPDATE (`auth_enabled`) ON `samassmarket_dev_v2`.`user` TO `samass_dev_v2_app`@`127.0.0.1`'];
        yield 'unbounded client update' => ['GRANT UPDATE ON `samassmarket_dev_v2`.`client` TO `samass_dev_v2_app`@`127.0.0.1`'];
        yield 'protected source' => ['GRANT SELECT ON `samassmarketdb`.`client` TO `samass_dev_v2_app`@`127.0.0.1`'];
        yield 'financial read' => ['GRANT SELECT ON `samassmarket_dev_v2`.`transaction` TO `samass_dev_v2_app`@`127.0.0.1`'];
        yield 'grant option' => ['GRANT SELECT ON `samassmarket_dev_v2`.`client` TO `samass_dev_v2_app`@`127.0.0.1` WITH GRANT OPTION'];
        yield 'role grant' => ['GRANT `developer` TO `samass_dev_v2_app`@`127.0.0.1`'];
        yield 'wrong host' => ['GRANT SELECT ON `samassmarket_dev_v2`.`client` TO `samass_dev_v2_app`@`localhost`'];
    }

    #[DataProvider('unsafeGrants')]
    public function testEffectivePrivilegeExpansionStopsWithoutPrintingRawGrants(string $extra): void
    {
        $profile = new Stage16DevelopmentProfile($this->settings());
        try {
            $profile->verifyConnection(new Stage16ProfileFakePdo(self::row(), [...self::grants(), $extra]));
            self::fail('Unsafe grant accepted.');
        } catch (LogicException $exception) {
            self::assertSame(0, $profile->connectionsVerified);
            self::assertStringNotContainsString($extra, $exception->getMessage());
        }
    }

    private static function row(): array
    {
        return ['db' => Stage16DevelopmentProfile::DATABASE, 'account' => Stage16DevelopmentProfile::RUNTIME_USER.'@127.0.0.1',
            'active_role' => null, 'host' => 'King', 'port' => 3306, 'version' => '10.4.32-MariaDB',
            'mode' => implode(',', array_reverse(Stage16DevelopmentProfile::MODES)),
            'global_mode' => 'NO_ENGINE_SUBSTITUTION,NO_ZERO_DATE,NO_ZERO_IN_DATE'];
    }

    private static function grants(): array
    {
        $to = ' TO `samass_dev_v2_app`@`127.0.0.1`';
        $grants = ['GRANT USAGE ON *.*'.$to];
        foreach (['information', 'categorie', 'produit', 'similaire', 'seller'] as $table) {
            $grants[] = 'GRANT SELECT ON `samassmarket_dev_v2`.`'.$table.'`'.$to;
        }

        return [...$grants,
            'GRANT INSERT, SELECT ON `samassmarket_dev_v2`.`client`'.$to,
            'GRANT UPDATE (`password`, `email_verified_at`, `auth_status`) ON `samassmarket_dev_v2`.`client`'.$to,
            'GRANT SELECT, UPDATE (`password`) ON `samassmarket_dev_v2`.`user`'.$to,
            'GRANT DELETE, SELECT, INSERT ON `samassmarket_dev_v2`.`client_password_reset_tokens`'.$to];
    }
}

/** No parent constructor: impossible for this double to establish a native PDO. */
final class Stage16ProfileFakePdo extends PDO
{
    public array $queries = [];

    public function __construct(private readonly array $identity, private readonly array $grants) {}

    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false
    {
        $this->queries[] = $query;
        if (str_starts_with($query, 'SELECT DATABASE() AS db,')) {
            return new Stage16ProfileFakeStatement($this->identity);
        }
        if ($query === 'SHOW GRANTS') {
            return new Stage16ProfileFakeStatement($this->grants);
        }
        throw new LogicException('Unexpected fake SQL.');
    }

    public function getAttribute(int $attribute): mixed
    {
        return $attribute === PDO::ATTR_CONNECTION_STATUS ? '127.0.0.1 via TCP/IP' : null;
    }
}

final class Stage16ProfileFakeStatement extends PDOStatement
{
    public function __construct(private readonly array $result) {}
    public function fetch(int $mode = PDO::FETCH_DEFAULT, int $cursorOrientation = PDO::FETCH_ORI_NEXT, int $cursorOffset = 0): mixed { return $this->result; }
    public function fetchAll(int $mode = PDO::FETCH_DEFAULT, mixed ...$args): array { return $this->result; }
}
