<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Controllers\Seller\ProductController;
use App\Http\Middleware\EnsureSellerProductsAvailable;
use App\Models\Product;
use App\Policies\ProductPolicy;
use App\Services\SellerProducts;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\Stage19ProductFixtures as Fixtures;

/** Real Eloquent SQL compilation over finite fictional rows; no PDO, network or app boot. */
final class Stage19ProductReadListTest extends TestCase
{
    private Fixtures $fx;

    protected function setUp(): void
    {
        $this->fx = new Fixtures;
        $this->fx->base->app['config']->set('seller_products.enabled', true);
    }

    protected function tearDown(): void { $this->fx->close(); }

    private function request(array $query = []): Request
    {
        $request = $this->fx->base->request($query, 'GET', 'https://stage16.test/seller/products');
        $request->setUserResolver(static fn ($guard = null) => $guard === 'client' ? Fixtures::client() : null);

        return $request;
    }

    private function viewData(callable $action, string $name): array
    {
        $data = [];
        $view = Mockery::mock(View::class);
        $factory = Mockery::mock(Factory::class);
        $factory->shouldReceive('make')->once()->withArgs(function ($actual, $values, $merge) use ($name, &$data): bool {
            $data = $values;
            return $actual === $name && $merge === [];
        })->andReturn($view);
        $this->fx->base->app->instance(Factory::class, $factory);
        self::assertSame($view, $action());

        return $data;
    }

    public function testDisabledAvailabilityAndCollectionDenyBeforeAnyRead(): void
    {
        $this->fx->base->app['config']->set('seller_products.enabled', false);
        try { (new EnsureSellerProductsAvailable)->handle($this->request(), static fn () => self::fail('Disabled next invoked.')); }
        catch (HttpException $error) { self::assertSame(503, $error->getStatusCode()); }
        try { (new SellerProducts)->ownPage(Fixtures::client()); self::fail('Disabled list allowed.'); }
        catch (HttpException $error) { self::assertSame(403, $error->getStatusCode()); }
        self::assertSame([], $this->fx->queries);
        self::assertSame([], $this->fx->transactions);
    }

    public function testAvailableMiddlewareDoesNotReadOrChangeRequest(): void
    {
        $request = $this->request();
        self::assertSame($request, (new EnsureSellerProductsAvailable)->handle($request, static fn ($next) => $next));
        self::assertSame([], $this->fx->queries);
    }

    public static function invalidPages(): iterable
    {
        foreach ([0, '0', '01', -1, true, 1.0, [], null, '1e2', '+1', '1 ', '10001', '2147483647'] as $i => $page) {
            yield 'invalid-'.$i => [$page];
        }
    }

    #[DataProvider('invalidPages')]
    public function testNoncanonicalAndUnboundedPagesRefuseBeforeRead(mixed $page): void
    {
        try { (new SellerProducts)->ownPage(Fixtures::client(), $page); self::fail('Invalid page accepted.'); }
        catch (HttpException $error) { self::assertSame(404, $error->getStatusCode()); }
        self::assertSame([], $this->fx->queries);
    }

    public function testListUsesFreshProfileScopeAndNeverLegacyOwnerFields(): void
    {
        $service = new SellerProducts;
        self::assertSame([101], $service->ownPage(Fixtures::client())->pluck('id')->all());
        self::assertSame([102], $service->ownPage(Fixtures::client(['id' => 22]))->pluck('id')->all());
        $queries = array_values(array_filter($this->fx->queries, static fn ($q) => str_contains($q['sql'], 'inner join')));
        self::assertCount(2, $queries);
        self::assertSame([81], $queries[0]['bindings']);
        self::assertSame([82], $queries[1]['bindings']);
        self::assertStringContainsString('`seller_product`.`seller_store_profile_id` = ?', $queries[0]['sql']);
        self::assertStringNotContainsString('count(', $queries[0]['sql']);
        self::assertStringNotContainsString('`fou_id`', $queries[0]['sql']);
        self::assertStringNotContainsString('`client_id`', $queries[0]['sql']);
        self::assertSame([], $this->fx->writes());
        self::assertSame([], $this->fx->locks());
        self::assertSame([], $this->fx->transactions);
    }

    public function testEmptyManagedTableReturnsAnEmptyReadOnlyPaginator(): void
    {
        $this->fx->rows['seller_product'] = [];
        $page = (new SellerProducts)->ownPage(Fixtures::client());
        self::assertSame([], $page->items());
        self::assertSame(20, $page->perPage());
        self::assertFalse($page->hasMorePages());
        self::assertCount(4, $this->fx->queries);
        self::assertSame([], $this->fx->writes());
    }

    public function testPaginationIsBoundedStableAndOwnerScopedOnEveryPage(): void
    {
        for ($id = 110; $id < 134; ++$id) {
            $this->fx->rows['produit'][$id] = ['id' => $id, 'designation_en' => 'Synthetic '.$id];
            $this->fx->rows['seller_product'][$id] = ['produit_id' => $id, 'seller_store_profile_id' => 81, 'stock_quantity' => $id];
        }
        $service = new SellerProducts;
        $first = $service->ownPage(Fixtures::client(), '1');
        $second = $service->ownPage(Fixtures::client(), 2);
        self::assertCount(20, $first->items());
        self::assertTrue($first->hasMorePages());
        self::assertSame(array_merge([101], range(110, 128)), $first->pluck('id')->all());
        self::assertSame(range(129, 133), $second->pluck('id')->all());
        self::assertFalse($second->hasMorePages());
        self::assertSame(2, $second->currentPage());
        self::assertSame([], $service->ownPage(Fixtures::client(), 10000)->items());
        self::assertSame([], $this->fx->writes());
    }

    public static function deniedFreshStates(): iterable
    {
        yield 'suspended customer' => ['client', 'auth_status', 'suspended'];
        yield 'unverified customer' => ['client', 'email_verified_at', null];
        foreach (['pending', 'rejected', 'suspended'] as $state) {
            yield $state.' application' => ['seller_application', 'status', $state];
        }
        yield 'missing approval proof' => ['seller_application', 'reviewed_at', null];
    }

    #[DataProvider('deniedFreshStates')]
    public function testFreshStatusOverridesStaleEligibleSessionBeforeProductReads(string $table, string $field, mixed $value): void
    {
        $this->fx->rows[$table][$table === 'client' ? 11 : 71][$field] = $value;
        try { (new SellerProducts)->ownPage(Fixtures::client()); self::fail('Stale eligibility allowed.'); }
        catch (AuthorizationException $error) { self::assertSame(403, $error->status() ?? 403); }
        foreach ($this->fx->queries as $query) {
            self::assertStringNotContainsString('`produit`', $query['sql']);
            self::assertStringNotContainsString('`seller_product`', $query['sql']);
        }
        self::assertSame([], $this->fx->writes());
    }

    public function testMissingApplicationOrProfileCannotBroadenCollection(): void
    {
        foreach (['seller_application', 'seller_store_profile'] as $table) {
            $before = $this->fx->rows;
            $this->fx->rows[$table] = [];
            try { (new SellerProducts)->ownPage(Fixtures::client()); self::fail('Missing scope allowed.'); }
            catch (ModelNotFoundException) { self::assertTrue(true); }
            $this->fx->rows = $before;
        }
        foreach ($this->fx->queries as $query) { self::assertStringNotContainsString('inner join', $query['sql']); }
    }

    public function testForeignUnmappedAndUnknownDetailsKeepNotFoundBehavior(): void
    {
        foreach ([102, 103, 999] as $id) {
            try { (new SellerProducts)->own(Fixtures::client(), $id); self::fail('Unowned detail allowed.'); }
            catch (ModelNotFoundException) { self::assertTrue(true); }
        }
        self::assertSame([], $this->fx->writes());
        self::assertSame([], $this->fx->locks());
    }

    public function testControllerExposesOnlyLocalizedDtoFieldsForIndexAndDetail(): void
    {
        $this->fx->rows['produit'][101] += ['designation_fr' => 'Article fictif',
            'description_en' => 'Synthetic description', 'description_fr' => '<script>fictional</script>',
            'media' => 'private', 'currency' => 'unapproved', 'owner_secret' => 'fictional-hidden'];
        $controller = new ProductController(new SellerProducts);
        foreach (['en' => ['Synthetic owned product', 'Synthetic description'],
            'fr' => ['Article fictif', '<script>fictional</script>']] as $locale => [$name, $description]) {
            $this->fx->base->app->setLocale($locale);
            $expected = ['id' => 101, 'name' => $name, 'description' => $description, 'stock_quantity' => 10];
            $data = $this->viewData(fn () => $controller->index($this->request()), 'seller.stage19.index');
            self::assertSame(['products'], array_keys($data));
            self::assertSame([$expected], $data['products']->items());
            $data = $this->viewData(fn () => $controller->show($this->request(), '101'), 'seller.stage19.show');
            self::assertSame(['product' => $expected], $data);
        }
        self::assertSame([], $this->fx->writes());
        self::assertSame([], $this->fx->transactions);
        $policy = new ProductPolicy;
        self::assertFalse($policy->viewAny(Fixtures::client()));
        foreach (['update', 'delete', 'restore', 'forceDelete', 'transfer', 'publish'] as $ability) {
            self::assertFalse($policy->$ability(Fixtures::client(), new Product));
        }
        self::assertFalse($policy->create(Fixtures::client()));
    }

    public function testAnonymousControllerRefusesWithoutQueries(): void
    {
        $request = $this->request();
        $request->setUserResolver(static fn () => null);
        $controller = new ProductController(new SellerProducts);
        foreach (['index', 'show'] as $method) {
            try { $controller->$method($request, '101'); self::fail('Anonymous controller accepted.'); }
            catch (HttpException $error) { self::assertSame(403, $error->getStatusCode()); }
        }
        self::assertSame([], $this->fx->queries);
    }
}
