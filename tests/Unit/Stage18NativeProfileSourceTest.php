<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\Stage18NativeConnectionFactory;
use App\Support\Stage18NativeProfile;
use Illuminate\Container\Container;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Pure configuration/guard acceptance: no native bootstrap, filesystem receipt or PDO. */
final class Stage18NativeProfileSourceTest extends TestCase
{
    private function settings(): array
    {
        $evidence = 'C:/Users/Nana Kwadwo/.codex/backups/samassmarket/stage18-native-20990101T000000Z-00000000';

        return ['evidence_directory' => $evidence, 'runtime_directory' => $evidence.'/native-runtime',
            'password' => str_repeat('a', 64), 'application_key' => 'base64:'.base64_encode(str_repeat('x', 32)),
            'global_sql_mode' => 'STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION'];
    }

    public function testConstructionAndConfigurationLeaveContainerEnvironmentAndConnectionCountUntouched(): void
    {
        $container = new \ReflectionClass(Container::class);
        $before = $container->getStaticPropertyValue('instance'); $environment = getenv();
        $profile = new Stage18NativeProfile($this->settings());
        $profile->config();
        self::assertSame($before, $container->getStaticPropertyValue('instance'));
        self::assertSame($environment, getenv());
        self::assertSame(0, $profile->connectionsVerified);
        self::assertSame('98a679d1-84a2-446b-b542-9433f7498ff3', Stage18NativeProfile::AUTHORIZATION);
        self::assertSame('d56d0fd1b5888053ea78b8c1244a23810cae9e4d', Stage18NativeProfile::CHECKPOINT);
    }

    #[DataProvider('guardedEntrypoints')]
    public function testDefaultOptOutAndImmutableSourceModeDenyBeforePrivateReceiptOrApplicationAccess(string $method, bool $optIn): void
    {
        self::assertTrue(defined('STAGE18_SOURCE_ONLY') && STAGE18_SOURCE_ONLY === true);
        self::assertTrue(defined('STAGE16C_SOURCE_ONLY') && STAGE16C_SOURCE_ONLY === true);
        $settings = $this->settings();
        if ($optIn) { $settings['database_access'] = true; }
        $profile = new Stage18NativeProfile($settings);
        $container = new \ReflectionClass(Container::class);
        $before = $container->getStaticPropertyValue('instance'); $environment = getenv();
        try {
            $profile->{$method}();
            self::fail('A source-only entrypoint must refuse before inspecting nonexistent private directories.');
        } catch (LogicException $exception) {
            self::assertSame('Source-only or unapproved native access refused.', $exception->getMessage());
        }
        self::assertSame($before, $container->getStaticPropertyValue('instance'));
        self::assertSame($environment, getenv());
        self::assertSame(0, $profile->connectionsVerified);
    }

    public static function guardedEntrypoints(): iterable
    {
        foreach (['assertDatabaseAccess', 'application', 'connection'] as $method) {
            foreach ([false, true] as $optIn) { yield $method.' '.($optIn ? 'source opt-in' : 'default opt-out') => [$method, $optIn]; }
        }
    }

    public function testNativeConnectionFactoryCannotEscapeSourceOnlyMode(): void
    {
        $profile = new Stage18NativeProfile($this->settings() + ['database_access' => true]);
        $factory = new Stage18NativeConnectionFactory(new Container, $profile);
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Source-only or unapproved native access refused.');
        $factory->make($profile->config()['database.connections']['mysql'], 'mysql');
    }

    public function testProcessConfigurationFixesScopeAndKeepsSellerActivationAndDeliveryDisabled(): void
    {
        $settings = $this->settings(); $profile = new Stage18NativeProfile($settings); $config = $profile->config();
        self::assertSame('mysql', $config['database.default']);
        self::assertSame(['mysql'], array_keys($config['database.connections']));
        $connection = $config['database.connections']['mysql'];
        self::assertSame('mysql', $connection['driver']);
        self::assertSame('samass_stage16_auth_test', $connection['database']);
        self::assertSame('samass_stage16_test', $connection['username']);
        self::assertSame('127.0.0.1', $connection['host']); self::assertSame(3306, $connection['port']);
        self::assertNull($connection['url']); self::assertSame('', $connection['unix_socket']);
        self::assertSame('', $connection['prefix']); self::assertTrue($connection['strict']);
        self::assertSame(['ONLY_FULL_GROUP_BY', 'STRICT_TRANS_TABLES', 'NO_ZERO_IN_DATE', 'NO_ZERO_DATE',
            'ERROR_FOR_DIVISION_BY_ZERO', 'NO_ENGINE_SUBSTITUTION'], $connection['modes']);
        self::assertFalse($connection['options'][\PDO::ATTR_PERSISTENT]);
        self::assertFalse($connection['options'][\PDO::ATTR_EMULATE_PREPARES]);
        self::assertFalse($connection['options'][\PDO::MYSQL_ATTR_MULTI_STATEMENTS]);
        self::assertSame('utf8mb4', $connection['charset']); self::assertSame('utf8mb4_unicode_ci', $connection['collation']);
        self::assertTrue($config['auth.foundation_enabled']); self::assertTrue($config['seller.onboarding_enabled']);
        self::assertFalse($config['auth.notifications_enabled']); self::assertFalse($config['seller.activation_enabled']);
        self::assertSame([], $config['seller.reviewer_ids']);
        self::assertSame('local', $config['app.env']); self::assertFalse($config['app.debug']);
        self::assertSame('http://127.0.0.1:8048', $config['app.url']);
        self::assertSame('bcrypt', $config['hashing.driver']); self::assertSame(12, $config['hashing.bcrypt.rounds']);
        self::assertSame('file', $config['session.driver']); self::assertSame([0, 100], $config['session.lottery']);
        self::assertSame('samass_stage18_native', $config['session.cookie']); self::assertNull($config['session.domain']);
        self::assertSame('/', $config['session.path']); self::assertTrue($config['session.http_only']);
        self::assertSame('lax', $config['session.same_site']);
        self::assertNull($config['session.connection']); self::assertNull($config['session.store']);
        self::assertSame($settings['runtime_directory'].'/sessions', $config['session.files']);
        self::assertSame('file', $config['cache.default']); self::assertSame(['file'], array_keys($config['cache.stores']));
        self::assertSame($settings['runtime_directory'].'/cache', $config['cache.stores']['file']['path']);
        self::assertSame($settings['runtime_directory'].'/cache', $config['cache.stores']['file']['lock_path']);
        self::assertSame($settings['runtime_directory'].'/views', $config['view.compiled']);
        self::assertSame('array', $config['mail.default']); self::assertSame(['array'], array_keys($config['mail.mailers']));
        self::assertSame('null', $config['logging.default']); self::assertNull($config['flare.key']);
        $profile->assertConnectionConfig($connection);
        $profile->assertConnectionConfig($connection + ['name' => 'mysql']);
        unset($connection['url']); $profile->assertConnectionConfig($connection);
        self::assertSame(0, $profile->connectionsVerified);
        self::assertSame(['onboarding_enabled' => false, 'activation_enabled' => false, 'reviewer_ids' => []],
            require dirname(__DIR__, 2).'/config/seller.php');
    }

    #[DataProvider('permittedRuntimeSuffixes')]
    public function testOnlyReviewedPrivateRuntimePurposesAreAcceptedWithoutAccessingThem(string $suffix): void
    {
        $settings = $this->settings(); $settings['runtime_directory'] = $settings['evidence_directory'].'/'.$suffix;
        $profile = new Stage18NativeProfile($settings);
        self::assertSame($settings['runtime_directory'].'/sessions', $profile->config()['session.files']);
        self::assertSame(0, $profile->connectionsVerified);
    }

    public static function permittedRuntimeSuffixes(): iterable
    {
        foreach (['native-runtime', 'browser-runtime', 'migration-runtime', 'worker-one-runtime', 'worker-two-runtime'] as $suffix) {
            yield $suffix => [$suffix];
        }
    }

    #[DataProvider('invalidSettings')]
    public function testMalformedOrExpandedSettingsAreRejectedBeforeFilesystemOrDatabaseAccess(string $key, mixed $value): void
    {
        $settings = $this->settings(); $settings[$key] = $value;
        $this->expectException(LogicException::class); new Stage18NativeProfile($settings);
    }

    public static function invalidSettings(): iterable
    {
        yield 'protected target' => ['database', 'samassmarketdb'];
        yield 'development target' => ['database', 'samassmarket_dev_v2'];
        yield 'administrator account' => ['username', 'root'];
        yield 'host override' => ['host', '127.0.0.2'];
        yield 'socket override' => ['unix_socket', 'socket'];
        yield 'url override' => ['url', 'mysql://invalid.invalid/other'];
        yield 'reviewer assignment' => ['reviewer_ids', [1]];
        yield 'activation override' => ['activation_enabled', true];
        yield 'public runtime' => ['runtime_directory', 'C:/Users/Nana Kwadwo/Documents/Marketplace/storage'];
        yield 'traversal runtime' => ['runtime_directory', 'C:/Users/Nana Kwadwo/.codex/backups/samassmarket/../native-runtime'];
        yield 'wrong milestone evidence' => ['evidence_directory', 'C:/Users/Nana Kwadwo/.codex/backups/samassmarket/stage17-native-20990101T000000Z-00000000'];
        yield 'unbounded evidence suffix' => ['evidence_directory', 'C:/Users/Nana Kwadwo/.codex/backups/samassmarket/stage18-native-20990101T000000Z-00000000/child'];
        yield 'empty password' => ['password', ''];
        yield 'nonhex password' => ['password', str_repeat('g', 64)];
        yield 'short password' => ['password', str_repeat('a', 63)];
        yield 'long password' => ['password', str_repeat('a', 65)];
        yield 'invalid key' => ['application_key', 'base64:short'];
        yield 'truthy integer opt-in' => ['database_access', 1];
        yield 'truthy string opt-in' => ['database_access', 'true'];
        yield 'invalid mode statement' => ['global_sql_mode', 'STRICT_TRANS_TABLES;SELECT 1'];
        yield 'empty mode' => ['global_sql_mode', ''];
    }

    #[DataProvider('alternateConnections')]
    public function testEveryConnectionRedirectionOrRelaxationIsRefusedBeforeConnectorCreation(string $key, mixed $value): void
    {
        $profile = new Stage18NativeProfile($this->settings()); $config = $profile->config()['database.connections']['mysql'];
        $config[$key] = $value;
        $this->expectException(LogicException::class); $profile->assertConnectionConfig($config);
    }

    public static function alternateConnections(): iterable
    {
        yield 'protected database' => ['database', 'samassmarketdb'];
        yield 'development database' => ['database', 'samassmarket_dev_v2'];
        yield 'connection alias' => ['name', 'mysql::read'];
        yield 'database URL' => ['url', 'mysql://invalid.invalid/other'];
        yield 'socket' => ['unix_socket', 'other'];
        yield 'read replica' => ['read', ['host' => '127.0.0.1']];
        yield 'write replica' => ['write', ['host' => '127.0.0.1']];
        yield 'table prefix' => ['prefix', 'other_'];
        yield 'localhost socket alias' => ['host', 'localhost'];
        yield 'other TCP port' => ['port', 3307];
        yield 'administrator principal' => ['username', 'root'];
        yield 'relaxed strict mode' => ['strict', false];
        yield 'relaxed mode set' => ['modes', []];
        yield 'additional mode' => ['modes', [...Stage18NativeProfile::MODES, 'ANSI_QUOTES']];
        yield 'persistent PDO' => ['options', [\PDO::ATTR_PERSISTENT => true]];
        yield 'multistatement PDO' => ['options', [\PDO::MYSQL_ATTR_MULTI_STATEMENTS => true]];
        yield 'different driver' => ['driver', 'mariadb'];
        yield 'different collation' => ['collation', 'utf8mb4_general_ci'];
    }

    public function testSerializationAndDebuggingDoNotDisclosePrivateSettings(): void
    {
        $profile = new Stage18NativeProfile($this->settings());
        self::assertSame(['database' => 'samass_stage16_auth_test', 'connectionsVerified' => 0], $profile->__debugInfo());
        $this->expectException(LogicException::class); serialize($profile);
    }

    public function testConsumedStage17ProfileAndBootstrapRemainByteIdentical(): void
    {
        self::assertSame('1d074e64bc182afdaa58b3467fcc0380d6eee9c3fb52e85ef703e7dcdbbacbf5',
            hash_file('sha256', dirname(__DIR__, 2).'/app/Support/Stage17NativeProfile.php'));
        self::assertSame('7dc95a999b44034de744937371bcaae962977db040e70daf705e47828cbd16dc',
            hash_file('sha256', dirname(__DIR__, 2).'/tests/stage17-native-bootstrap.php'));
    }
}
