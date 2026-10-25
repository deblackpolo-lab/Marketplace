<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\Stage17NativeProfile;
use Illuminate\Container\Container;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/** Pure input/configuration and real inheritance checks; no application or PDO. */
final class Stage17NativeProfileSourceTest extends TestCase
{
    private function settings(): array
    {
        $evidence = 'C:/Users/Nana Kwadwo/.codex/backups/samassmarket/stage17-native-20990101T000000Z-00000000';

        return ['evidence_directory' => $evidence, 'runtime_directory' => $evidence.'/native-runtime',
            'password' => str_repeat('0', 64), 'application_key' => 'base64:'.base64_encode(str_repeat('x', 32)),
            'global_sql_mode' => 'STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION'];
    }

    public function testConstructorIsInertAndDefaultAccessIsDeniedBeforeApplicationBootstrap(): void
    {
        $container = new \ReflectionClass(Container::class);
        $before = $container->getStaticPropertyValue('instance'); $environment = getenv();
        $profile = new Stage17NativeProfile($this->settings());
        self::assertSame($before, $container->getStaticPropertyValue('instance'));
        self::assertSame($environment, getenv()); self::assertSame(0, $profile->connectionsVerified);
        $this->expectException(LogicException::class);
        $profile->application();
    }

    public function testImmutableSourceModeCannotOptIntoNativeAccess(): void
    {
        self::assertTrue(defined('STAGE17_SOURCE_ONLY') && STAGE17_SOURCE_ONLY === true);
        $profile = new Stage17NativeProfile($this->settings() + ['database_access' => true]);
        $this->expectException(LogicException::class);
        $profile->assertDatabaseAccess();
    }

    public function testOnlyFixedNativeTargetAndPrivateNonDatabaseRuntimeStoresAreConfigured(): void
    {
        $profile = new Stage17NativeProfile($this->settings()); $config = $profile->config();
        self::assertSame(['mysql'], array_keys($config['database.connections']));
        $connection = $config['database.connections']['mysql'];
        self::assertSame('samass_stage16_auth_test', $connection['database']);
        self::assertSame('samass_stage16_test', $connection['username']);
        self::assertSame('127.0.0.1', $connection['host']); self::assertSame(3306, $connection['port']);
        self::assertNull($connection['url']); self::assertSame('', $connection['unix_socket']);
        self::assertSame('', $connection['prefix']); self::assertTrue($connection['strict']);
        self::assertSame(Stage17NativeProfile::MODES, $connection['modes']);
        self::assertFalse($connection['options'][\PDO::ATTR_PERSISTENT]);
        self::assertFalse($connection['options'][\PDO::ATTR_EMULATE_PREPARES]);
        self::assertFalse($connection['options'][\PDO::MYSQL_ATTR_MULTI_STATEMENTS]);
        self::assertSame('file', $config['session.driver']); self::assertSame([0, 100], $config['session.lottery']);
        self::assertSame('file', $config['cache.default']); self::assertSame(['file'], array_keys($config['cache.stores']));
        self::assertNull($config['session.connection']); self::assertNull($config['session.store']);
        self::assertSame('local', $config['app.env']); self::assertFalse($config['app.debug']);
        self::assertSame('http://127.0.0.1:8047', $config['app.url']); self::assertSame('array', $config['mail.default']);
        self::assertSame('null', $config['logging.default']);
        self::assertSame('bcrypt', $config['hashing.driver']); self::assertSame(12, $config['hashing.bcrypt.rounds']);
        $profile->assertConnectionConfig($connection);
        $profile->assertConnectionConfig($connection + ['name' => 'mysql']);
        self::assertSame(0, $profile->connectionsVerified);
    }

    #[DataProvider('invalidSettings')]
    public function testUnreviewedProfileInputsAreRejectedWithoutFilesystemOrDatabaseAccess(string $key, mixed $value): void
    {
        $settings = $this->settings(); $settings[$key] = $value;
        $this->expectException(LogicException::class); new Stage17NativeProfile($settings);
    }

    public static function invalidSettings(): array
    {
        return ['protected target' => ['database', 'samassmarketdb'], 'alternate account' => ['username', 'root'],
            'purpose override' => ['purpose', 'anything'], 'socket override' => ['unix_socket', 'socket'],
            'public runtime' => ['runtime_directory', 'C:/Users/Nana Kwadwo/Documents/Marketplace/storage'],
            'wrong evidence' => ['evidence_directory', 'C:/Users/Nana Kwadwo/Documents/Marketplace'],
            'linked-looking runtime' => ['runtime_directory', 'C:/Users/Nana Kwadwo/.codex/backups/../native-runtime'],
            'empty password' => ['password', ''], 'nonhex password' => ['password', str_repeat('g', 64)],
            'invalid key' => ['application_key', 'base64:short'], 'truthy opt-in' => ['database_access', 1],
            'invalid mode' => ['global_sql_mode', 'STRICT_TRANS_TABLES;SELECT 1']];
    }

    #[DataProvider('alternateConnections')]
    public function testAlternateConnectionConfigurationIsRejectedBeforeAnyConnection(string $key, mixed $value): void
    {
        $profile = new Stage17NativeProfile($this->settings()); $config = $profile->config()['database.connections']['mysql'];
        $config[$key] = $value;
        $this->expectException(LogicException::class); $profile->assertConnectionConfig($config);
    }

    public static function alternateConnections(): array
    {
        return ['protected database' => ['database', 'samassmarketdb'], 'development database' => ['database', 'samassmarket_dev_v2'],
            'alias' => ['name', 'alternate'], 'url' => ['url', 'mysql://invalid.invalid/other'],
            'socket' => ['unix_socket', 'other'], 'read split' => ['read', ['host' => '127.0.0.1']],
            'write split' => ['write', ['host' => '127.0.0.1']], 'prefix' => ['prefix', 'other_'],
            'alternate host' => ['host', 'localhost'], 'alternate port' => ['port', 3307],
            'account' => ['username', 'root'], 'relaxed strict' => ['strict', false], 'relaxed modes' => ['modes', []],
            'persistent connection' => ['options', [\PDO::ATTR_PERSISTENT => true]]];
    }

    public function testProfileSerializationCannotExposePrivateSettings(): void
    {
        $profile = new Stage17NativeProfile($this->settings());
        self::assertSame(['database' => Stage17NativeProfile::DATABASE, 'connectionsVerified' => 0], $profile->__debugInfo());
        $this->expectException(LogicException::class); serialize($profile);
    }

    public function testInstalledConnectionAliasApiIsAvailableWithoutOpeningPdo(): void
    {
        $connection = new \Illuminate\Database\MySqlConnection(static fn () => throw new LogicException('No native PDO in source tests.'),
            'samass_stage16_auth_test', '', ['name' => 'mysql']);
        self::assertSame('mysql', $connection->getNameWithReadWriteType());
        $connection->setReadWriteType('read');
        self::assertSame('mysql::read', $connection->getNameWithReadWriteType());
    }

    public function testRealNativeInheritanceCompilesWithoutBootstrapContextOrApplication(): void
    {
        $source = <<<'PHP'
declare(strict_types=1);
ini_set('zend.exception_ignore_args', '1'); ini_set('display_errors', '0'); ini_set('log_errors', '0');
define('STAGE17_SOURCE_ONLY', true); define('STAGE16C_SOURCE_ONLY', true);
require getcwd().'/vendor/autoload.php';
require getcwd().'/tests/Support/Stage17NativeFixtures.php';
require getcwd().'/tests/Feature/Stage17NativeAuthorizationTest.php';
$test = new ReflectionClass(Tests\Feature\Stage17NativeAuthorizationTest::class);
$container = new ReflectionClass(Illuminate\Container\Container::class);
echo json_encode(['loaded' => $test->isSubclassOf(Illuminate\Foundation\Testing\TestCase::class),
    'source_only' => STAGE17_SOURCE_ONLY && STAGE16C_SOURCE_ONLY,
    'private_context_absent' => !array_key_exists('stage17_native', $GLOBALS),
    'application_absent' => $container->getStaticPropertyValue('instance') === null,
    'profile_not_loaded' => !class_exists(App\Support\Stage17NativeProfile::class, false),
    'inherited_status_preserved' => $test->getMethod('status')->isFinal()
        && $test->getMethod('status')->getDeclaringClass()->getName() === PHPUnit\Framework\TestCase::class], JSON_THROW_ON_ERROR);
PHP;
        $environment = [];
        foreach (['SystemRoot', 'WINDIR', 'TEMP', 'TMP'] as $name) { if (getenv($name) !== false) { $environment[$name] = getenv($name); } }
        $process = proc_open([PHP_BINARY, '-d', 'zend.exception_ignore_args=1', '-d', 'display_errors=0', '-d', 'log_errors=0', '-r', $source],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, dirname(__DIR__, 2), $environment, ['bypass_shell' => true]);
        if (!is_resource($process)) { throw new RuntimeException('Source inheritance child could not start.'); }
        fclose($pipes[0]); stream_set_blocking($pipes[1], false); stream_set_blocking($pipes[2], false);
        $stdout = $stderr = ''; $deadline = microtime(true) + 15;
        try {
            do {
                $stdout .= stream_get_contents($pipes[1]); $stderr .= stream_get_contents($pipes[2]); $status = proc_get_status($process);
                if (strlen($stdout) > 16384 || strlen($stderr) > 16384) { throw new RuntimeException('Source inheritance output exceeded its bound.'); }
                if (!$status['running']) {
                    $stdout .= stream_get_contents($pipes[1]); $stderr .= stream_get_contents($pipes[2]);
                    self::assertSame(0, $status['exitcode'], 'Actual native inheritance must compile.');
                    self::assertSame('', $stderr);
                    self::assertSame(['loaded' => true, 'source_only' => true, 'private_context_absent' => true,
                        'application_absent' => true, 'profile_not_loaded' => true, 'inherited_status_preserved' => true], json_decode($stdout, true, 8, JSON_THROW_ON_ERROR));
                    return;
                }
                usleep(10000);
            } while (microtime(true) < $deadline);
            throw new RuntimeException('Source inheritance child exceeded its bounded wait.');
        } finally {
            if (proc_get_status($process)['running']) { proc_terminate($process); }
            fclose($pipes[1]); fclose($pipes[2]); proc_close($process);
        }
    }
}
