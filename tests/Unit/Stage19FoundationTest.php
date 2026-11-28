<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Administrator;
use App\Services\ProductInventory;
use App\Services\SellerProducts;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\Stage19ProductFixtures as Fixtures;

final class Stage19FoundationTest extends TestCase
{
    public function testSourceEntryRequiresNativeConnectionRestrictions(): void
    {
        self::assertTrue(defined('STAGE19_SOURCE_ONLY') && STAGE19_SOURCE_ONLY === true);
        self::assertTrue(defined('STAGE18_SOURCE_ONLY') && STAGE18_SOURCE_ONLY === true);
        self::assertTrue(defined('STAGE16C_SOURCE_ONLY') && STAGE16C_SOURCE_ONLY === true);
        $classes = array_map('strtolower', explode(',', ini_get('disable_classes')));
        foreach (['pdo', 'mysqli', 'sqlite3'] as $class) { self::assertContains($class, $classes); }
        foreach (['mysqli_connect', 'stream_socket_client', 'socket_create', 'fsockopen', 'curl_exec'] as $function) {
            self::assertFalse(function_exists($function));
        }
        self::assertFalse(filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN));
    }

    public function testPermanentConfigurationLeavesAuthorityAndUnitsUnapproved(): void
    {
        $config = require dirname(__DIR__, 2).'/config/seller_products.php';
        self::assertSame(['enabled' => false, 'drafts_enabled' => false, 'admin_review_enabled' => false,
            'product_reviewer_admin_ids' => [], 'stock_adjustments_enabled' => false,
            'stock_adjuster_client_ids' => [], 'stock_unit' => null], $config);
        foreach (['routes/web.php', 'routes/seller.php'] as $file) {
            self::assertStringNotContainsString('ProductInventory', file_get_contents(dirname(__DIR__, 2).'/'.$file));
        }
        self::assertStringNotContainsString('seller.products', file_get_contents(dirname(__DIR__, 2).'/routes/web.php'));
        self::assertStringContainsString('seller.products', file_get_contents(dirname(__DIR__, 2).'/routes/seller.php'));
    }

    public function testDefaultOffOwnershipAndInventoryDenyBeforeAnySyntheticQuery(): void
    {
        $fixture = new Fixtures;
        try {
            foreach ([static fn () => (new SellerProducts)->own(Fixtures::client(), 101),
                static fn () => (new ProductInventory)->adjust(Fixtures::client(), 101, [])] as $call) {
                try { $call(); self::fail('A default-off operation was accepted.'); }
                catch (HttpException $error) { self::assertSame(403, $error->getStatusCode()); }
            }
            self::assertSame([], $fixture->queries); self::assertSame([], $fixture->transactions);
        } finally { $fixture->close(); }
    }

    public static function unapprovedAuthority(): iterable
    {
        yield 'missing unit decision' => ['stock_unit', null];
        yield 'fractional unit not approved' => ['stock_unit', 'decimal'];
        yield 'adjustments disabled' => ['stock_adjustments_enabled', false];
        yield 'string feature flag' => ['enabled', 'true'];
        yield 'string adjustment flag' => ['stock_adjustments_enabled', 'true'];
        yield 'unassigned actor' => ['stock_adjuster_client_ids', [22]];
        yield 'unassigned empty list' => ['stock_adjuster_client_ids', []];
        yield 'associative capability list' => ['stock_adjuster_client_ids', ['actor' => 11]];
        yield 'duplicate capability list' => ['stock_adjuster_client_ids', [11, '11']];
        yield 'noncanonical capability' => ['stock_adjuster_client_ids', ['011']];
        yield 'malformed second capability' => ['stock_adjuster_client_ids', [11, -1]];
    }

    #[DataProvider('unapprovedAuthority')]
    public function testUnresolvedOrMalformedAuthorityRejectsBeforeValidationOrQueries(string $key, mixed $value): void
    {
        $fixture = new Fixtures;
        try {
            $fixture->enableStock(); $fixture->base->app['config']->set('seller_products.'.$key, $value);
            try { (new ProductInventory)->adjust(Fixtures::client(), 101, []); self::fail('Unapproved authority accepted.'); }
            catch (HttpException $error) { self::assertSame(403, $error->getStatusCode()); }
            self::assertSame([], $fixture->queries); self::assertSame([], $fixture->transactions);
        } finally { $fixture->close(); }
    }

    public function testAnonymousAndReviewerDoNotInheritInventoryAuthority(): void
    {
        $fixture = new Fixtures;
        try {
            $fixture->enableStock();
            foreach ([null, (new Administrator)->forceFill(['id' => 31, 'auth_enabled' => true]),
                Fixtures::client(['auth_status' => 'suspended']), Fixtures::client(['email_verified_at' => null])] as $actor) {
                try { (new ProductInventory)->adjust($actor, 101, []); self::fail('Unauthorized actor accepted.'); }
                catch (HttpException $error) { self::assertSame(403, $error->getStatusCode()); }
            }
            self::assertSame([], $fixture->queries); self::assertSame([], $fixture->transactions);
        } finally { $fixture->close(); }
    }

    public function testSyntheticEndpointRefusesNativeAndUnsupportedSqlOperations(): void
    {
        $fixture = new Fixtures;
        try {
            foreach ([static fn () => $fixture->connection->getPdo(), static fn () => $fixture->connection->getReadPdo(),
                static fn () => $fixture->connection->statement('SELECT 1'),
                static fn () => $fixture->connection->delete('delete from `produit`'),
                static fn () => $fixture->connection->select('select * from `unrelated` where `id` = ? limit 1', [1])] as $call) {
                try { $call(); self::fail('Unsupported endpoint operation accepted.'); }
                catch (RuntimeException $error) { self::assertNotSame('', $error->getMessage()); }
            }
            self::assertSame([], $fixture->writes()); self::assertSame([], $fixture->transactions);
        } finally { $fixture->close(); }
    }
}
