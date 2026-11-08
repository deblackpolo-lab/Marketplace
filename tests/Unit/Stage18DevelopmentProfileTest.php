<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Administrator;
use App\Models\Client;
use App\Support\Stage16DevelopmentConnectionFactory;
use App\Support\Stage16DevelopmentProfile as Profile;
use Illuminate\Container\Container;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Bootstrap\HandleExceptions;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Testing\Fakes\MailFake;
use Illuminate\Support\Testing\Fakes\NotificationFake;
use LogicException;
use PDO;
use PDOStatement;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Process configuration and constructor-free PDO doubles; no native SQL or server. */
final class Stage18DevelopmentProfileTest extends TestCase
{
    private string $runtime;
    private ?Profile $profile = null;
    private $app = null;

    protected function setUp(): void
    {
        self::assertTrue(defined('STAGE16C_SOURCE_ONLY') && STAGE16C_SOURCE_ONLY === true);
        $directory = sys_get_temp_dir().'/samass-stage18c-profile-'.bin2hex(random_bytes(12));
        self::assertTrue(mkdir($directory, 0700));
        $this->runtime = str_replace('\\', '/', (string) realpath($directory));
    }

    protected function tearDown(): void
    {
        try {
            if ($this->app !== null) {
                self::assertSame([], $this->app['db']->getConnections());
                self::assertSame(0, $this->profile->connectionsVerified);
            }
        } finally {
            if ($this->app !== null) {
                HandleExceptions::flushState($this);
                $this->app->flush();
                $this->profile->restoreEnvironment();
                Facade::clearResolvedInstances(); Facade::setFacadeApplication(null);
                Model::unsetConnectionResolver(); Container::setInstance(null);
            }
            $this->removeRuntime($this->runtime);
        }
    }

    private function settings(array $changes = []): array
    {
        return array_replace([
            'runtime_directory' => $this->runtime, 'password' => str_repeat('synthetic-only-', 4),
            'application_key' => 'base64:'.base64_encode(str_repeat('s', 32)),
        ], $changes);
    }

    public function testHistoricalDefaultsAndMigrationAuthorityRemainSeparateFromSellerOptIn(): void
    {
        $historical = new Profile($this->settings());
        self::assertTrue($historical->config()['auth.notifications_enabled']);
        self::assertFalse($historical->config()['seller.onboarding_enabled']);
        self::assertFalse($historical->config()['seller.activation_enabled']);
        self::assertSame([], $historical->config()['seller.reviewer_ids']);
        self::assertSame([
            'database/migrations/2026_10_24_000016_add_client_authentication_fields.php',
            'database/migrations/2026_10_24_000017_add_administrator_authentication_fields.php',
            'database/migrations/2026_10_24_000018_create_client_password_reset_tokens_table.php',
        ], Profile::migrationPaths());
        self::assertSame([
            'database/migrations/2026_10_25_000019_create_seller_application_table.php',
            'database/migrations/2026_10_25_000020_create_seller_store_profile_table.php',
        ], Profile::sellerMigrationPaths());
        foreach ([false, true] as $seller) {
            $setup = new Profile($this->settings(['purpose' => 'setup', 'seller_integration' => $seller]));
            self::assertSame(['--database' => 'mysql', '--path' => $seller ? Profile::sellerMigrationPaths() : Profile::migrationPaths(),
                '--no-interaction' => true], $setup->migrationArguments());
            foreach (['auth.foundation_enabled', 'auth.notifications_enabled', 'seller.onboarding_enabled', 'seller.activation_enabled'] as $flag) {
                self::assertFalse($setup->config()[$flag]);
            }
            self::assertSame([], $setup->config()['seller.reviewer_ids']);
            self::assertSame(Profile::SETUP_USER, $setup->config()['database.connections']['mysql']['username']);
        }
    }

    public function testSellerOptInAloneDoesNotAssignReviewerOrActivateProfiles(): void
    {
        $profile = new Profile($this->settings(['seller_integration' => true]));
        self::assertTrue($profile->config()['auth.foundation_enabled']);
        self::assertTrue($profile->config()['seller.onboarding_enabled']);
        self::assertFalse($profile->config()['auth.notifications_enabled']);
        self::assertFalse($profile->config()['seller.activation_enabled']);
        self::assertSame([], $profile->config()['seller.reviewer_ids']);
        self::assertSame(Profile::DATABASE, $profile->config()['database.connections']['mysql']['database']);
        self::assertSame(Profile::RUNTIME_USER, $profile->config()['database.connections']['mysql']['username']);
        $this->expectExceptionMessage('Migration configuration requires the non-web setup profile.');
        $profile->migrationArguments();
    }

    public static function invalidSettings(): iterable
    {
        foreach (['seller_integration', 'seller_activation_enabled'] as $flag) {
            foreach (['true', 1, null, []] as $value) { yield $flag.' '.get_debug_type($value) => [[$flag => $value]]; }
        }
        foreach ([null, '1', [1 => 9001], [0], [-1], [true], [1.0], ['01'], [' 1'], ['1e1'],
            ['2147483648'], [9001, '9001'], [[]]] as $index => $ids) {
            yield 'reviewer '.$index => [['seller_reviewer_ids' => $ids]];
        }
        yield 'activation without opt-in' => [['seller_integration' => false, 'seller_activation_enabled' => true]];
        yield 'reviewer without opt-in' => [['seller_integration' => false, 'seller_reviewer_ids' => [9001]]];
        yield 'setup activation' => [['purpose' => 'setup', 'seller_activation_enabled' => true]];
        yield 'setup reviewer' => [['purpose' => 'setup', 'seller_reviewer_ids' => [9001]]];
        yield 'unknown seller input' => [['seller_database' => 'samassmarketdb']];
    }

    #[DataProvider('invalidSettings')]
    public function testInvalidProcessSettingsRefuseBeforeApplicationOrConnection(array $changes): void
    {
        $this->expectException(LogicException::class);
        new Profile($this->settings(array_replace(['seller_integration' => true], $changes)));
    }

    public function testImmutableSourceBootstrapRefusesSellerDatabaseOptIn(): void
    {
        $this->expectExceptionMessage('Explicit private development settings required.');
        new Profile($this->settings(['seller_integration' => true, 'database_access' => true]));
    }

    public function testSellerFactoryRefusesDatabaseBeforeConnectorResolution(): void
    {
        $profile = new Profile($this->settings(['seller_integration' => true]));
        $container = new Container;
        $container->bind('db.connector.mysql', static fn () => self::fail('Native connector resolved.'));
        $factory = new Stage16DevelopmentConnectionFactory($container, $profile);
        $this->expectExceptionMessage('Database access denied; separate execution approval required.');
        $factory->make($profile->config()['database.connections']['mysql'], 'mysql');
    }

    public function testExplicitSellerFlagsSurviveNativeConfigurationLifecycleWithoutPersistentEnablement(): void
    {
        foreach (['sessions', 'cache', 'views', 'bootstrap', 'storage/framework', 'storage/logs', 'no-environment'] as $child) {
            self::assertTrue(mkdir($this->runtime.'/'.$child, 0700, true));
        }
        $this->profile = new Profile($this->settings([
            'seller_integration' => true, 'seller_activation_enabled' => true, 'seller_reviewer_ids' => [9001, '2147483647'],
        ]));
        $this->app = $this->profile->application();
        $this->app->make(Kernel::class)->bootstrap();
        self::assertTrue(config('auth.foundation_enabled'));
        self::assertFalse(config('auth.notifications_enabled'));
        self::assertTrue(config('seller.onboarding_enabled'));
        self::assertTrue(config('seller.activation_enabled'));
        self::assertSame(['9001', '2147483647'], config('seller.reviewer_ids'));
        self::assertTrue(Gate::forUser((new Administrator)->forceFill(['id' => 9001, 'auth_enabled' => true]))->allows('review-seller-applications'));
        self::assertFalse(Gate::forUser((new Administrator)->forceFill(['id' => 9002, 'auth_enabled' => true]))->allows('review-seller-applications'));
        self::assertFalse(Gate::forUser((new Client)->forceFill(['id' => 9001]))->allows('review-seller-applications'));
        self::assertFalse(Gate::forUser((new Administrator)->forceFill(['id' => 9001, 'auth_enabled' => true]))->allows('manage-marketplace-products'));
        self::assertInstanceOf(NotificationFake::class, Notification::getFacadeRoot());
        self::assertInstanceOf(MailFake::class, Mail::getFacadeRoot());
        self::assertTrue(Http::preventingStrayRequests());
        Notification::assertNothingSent(); Mail::assertNothingSent(); Http::assertNothingSent();
        self::assertSame(['onboarding_enabled' => false, 'activation_enabled' => false, 'reviewer_ids' => []], require dirname(__DIR__, 2).'/config/seller.php');
        $fresh = new Profile($this->settings());
        self::assertFalse($fresh->config()['seller.onboarding_enabled']);
        self::assertFalse($fresh->config()['seller.activation_enabled']);
        self::assertSame([], $fresh->config()['seller.reviewer_ids']);
    }

    public function testSellerRuntimeAcceptsOnlyExactBasePlusColumnScopedSellerGrants(): void
    {
        $profile = new Profile($this->settings(['seller_integration' => true]));
        $pdo = new Stage18DevelopmentFakePdo(self::row(), array_reverse(self::grants()));
        $profile->verifyConnection($pdo);
        self::assertSame(1, $profile->connectionsVerified);
        self::assertSame(2, $pdo->queryCount);
    }

    public function testSellerSetupRetainsHistoricalFourSchemaPrivileges(): void
    {
        $profile = new Profile($this->settings(['purpose' => 'setup', 'seller_integration' => true]));
        $row = self::row(); $row['account'] = Profile::SETUP_USER.'@127.0.0.1';
        $profile->verifyConnection(new Stage18DevelopmentFakePdo($row, [
            'GRANT USAGE ON *.* TO `samass_dev_v2_setup`@`127.0.0.1`',
            'GRANT ALTER, CREATE, INSERT, SELECT ON `samassmarket\\_dev\\_v2`.* TO `samass_dev_v2_setup`@`127.0.0.1`',
        ]));
        self::assertSame(1, $profile->connectionsVerified);
    }

    public static function invalidGrantChanges(): iterable
    {
        yield 'missing seller application' => ['remove', 'seller_application', ''];
        yield 'missing seller profile' => ['remove', 'seller_store_profile', ''];
        yield 'broad insert' => ['replace', 'seller_application', 'SELECT, INSERT, UPDATE (`status`)'];
        yield 'broad update' => ['replace', 'seller_store_profile', 'SELECT, INSERT (`store_name`), UPDATE'];
        yield 'ownership update' => ['append', 'seller_application', 'UPDATE (`client_id`)'];
        yield 'profile ownership update' => ['append', 'seller_store_profile', 'UPDATE (`seller_application_id`)'];
        yield 'primary key insert' => ['append', 'seller_application', 'INSERT (`id`)'];
        yield 'runtime delete' => ['append', 'seller_application', 'DELETE'];
        yield 'runtime ddl' => ['append', 'seller_store_profile', 'ALTER'];
        yield 'extra table' => ['append', 'transaction', 'SELECT'];
    }

    #[DataProvider('invalidGrantChanges')]
    public function testSellerPrivilegeDriftFailsClosed(string $operation, string $table, string $privileges): void
    {
        $grants = self::grants();
        if ($operation !== 'append') {
            $grants = array_values(array_filter($grants, static fn (string $grant): bool => !str_contains($grant, '`.`'.$table.'`')));
        }
        if ($operation !== 'remove') {
            $grants[] = 'GRANT '.$privileges.' ON `samassmarket_dev_v2`.`'.$table.'` TO `samass_dev_v2_app`@`127.0.0.1`';
        }
        $profile = new Profile($this->settings(['seller_integration' => true]));
        try {
            $profile->verifyConnection(new Stage18DevelopmentFakePdo(self::row(), $grants));
            self::fail('Seller privilege drift accepted.');
        } catch (LogicException $exception) {
            self::assertSame(0, $profile->connectionsVerified);
            self::assertStringNotContainsString('GRANT ', $exception->getMessage());
        }
    }

    public function testHistoricalRuntimeDoesNotAcceptSellerGrantsWithoutOptIn(): void
    {
        $this->expectExceptionMessage('Exact development privilege boundaries required.');
        (new Profile($this->settings()))->verifyConnection(new Stage18DevelopmentFakePdo(self::row(), self::grants()));
    }

    private static function row(): array
    {
        return ['db' => Profile::DATABASE, 'account' => Profile::RUNTIME_USER.'@127.0.0.1', 'active_role' => null,
            'host' => 'King', 'port' => 3306, 'version' => '10.4.32-MariaDB', 'mode' => implode(',', Profile::MODES),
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
            'GRANT DELETE, SELECT, INSERT ON `samassmarket_dev_v2`.`client_password_reset_tokens`'.$to,
            'GRANT SELECT, INSERT (`client_id`, `status`, `reviewed_by`, `reviewed_at`, `rejection_reason`, `suspended_by`, `suspended_at`, `suspension_reason`, `created_at`, `updated_at`), UPDATE (`status`, `reviewed_by`, `reviewed_at`, `rejection_reason`, `suspended_by`, `suspended_at`, `suspension_reason`, `updated_at`) ON `samassmarket_dev_v2`.`seller_application`'.$to,
            'GRANT SELECT, INSERT (`seller_application_id`, `store_name`, `description`, `created_at`, `updated_at`), UPDATE (`store_name`, `description`, `updated_at`) ON `samassmarket_dev_v2`.`seller_store_profile`'.$to];
    }

    private function removeRuntime(string $path): void
    {
        $root = str_replace('\\', '/', (string) realpath(sys_get_temp_dir()));
        if (!str_starts_with($this->runtime, $root.'/samass-stage18c-profile-') || !str_starts_with($path.'/', $this->runtime.'/') || is_link($path)) {
            throw new LogicException('Only this synthetic test runtime may be removed.');
        }
        foreach (new \FilesystemIterator($path, \FilesystemIterator::SKIP_DOTS) as $entry) {
            if ($entry->isLink()) { throw new LogicException('Linked synthetic runtime refused.'); }
            $entry->isDir() ? $this->removeRuntime(str_replace('\\', '/', $entry->getPathname())) : unlink($entry->getPathname());
        }
        rmdir($path);
    }
}

/** No parent PDO constructor: this double cannot create a database connection. */
final class Stage18DevelopmentFakePdo extends PDO
{
    public int $queryCount = 0;
    public function __construct(private readonly array $identity, private readonly array $grants) {}
    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false
    {
        ++$this->queryCount;
        if (str_starts_with($query, 'SELECT DATABASE() AS db,')) { return new Stage18DevelopmentFakeStatement($this->identity); }
        if ($query === 'SHOW GRANTS') { return new Stage18DevelopmentFakeStatement($this->grants); }
        throw new LogicException('Unexpected fake query.');
    }
    public function getAttribute(int $attribute): mixed { return $attribute === PDO::ATTR_CONNECTION_STATUS ? '127.0.0.1 via TCP/IP' : null; }
}

final class Stage18DevelopmentFakeStatement extends PDOStatement
{
    public function __construct(private readonly array $result) {}
    public function fetch(int $mode = PDO::FETCH_DEFAULT, int $cursorOrientation = PDO::FETCH_ORI_NEXT, int $cursorOffset = 0): mixed { return $this->result; }
    public function fetchAll(int $mode = PDO::FETCH_DEFAULT, mixed ...$args): array { return $this->result; }
}
