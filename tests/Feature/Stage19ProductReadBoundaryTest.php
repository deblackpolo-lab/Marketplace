<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\Seller\ProductController;
use App\Http\Middleware\DenyLegacyBusinessAccess;
use App\Http\Middleware\EnforceMarketplaceRouteBoundary;
use App\Support\Stage16DevelopmentProfile;
use Illuminate\Container\Container;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Database\ConnectionResolver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Bootstrap\HandleExceptions;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Routing\Events\RouteMatched;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\Stage19ProductFixtures as Fixtures;
use Tests\Unit\Stage19DevelopmentReadProfileTest as ProofFixtures;

require_once dirname(__DIR__).'/Unit/Stage19DevelopmentReadProfileTest.php';

/** Real process-profile launcher and HTTP Kernel, finite synthetic rows, no native SQL/browser. */
final class Stage19ProductReadBoundaryTest extends TestCase
{
    private ?Stage16DevelopmentProfile $profile = null;
    private ?Fixtures $fixture = null;
    private mixed $app = null;
    private mixed $database = null;
    private string $runtime = '';
    private array $cookies = [];

    protected function tearDown(): void
    {
        try {
            if ($this->profile !== null) {
                self::assertSame(0, $this->profile->connectionsVerified);
                self::assertSame([], $this->database?->getConnections() ?? [], 'Native manager remains unopened.');
            }
            if ($this->fixture !== null) {
                self::assertSame([], $this->fixture->writes());
                self::assertSame([], $this->fixture->locks());
                self::assertSame([], $this->fixture->transactions);
            }
        } finally {
            HandleExceptions::flushState($this);
            $this->app?->flush(); $this->profile?->restoreEnvironment(); $this->fixture?->close();
            Facade::clearResolvedInstances(); Facade::setFacadeApplication(null);
            Model::unsetConnectionResolver(); Container::setInstance(null);
            if ($this->runtime !== '') { $this->removeRuntime($this->runtime); }
        }
    }

    private function startApp(string $uri = '/', bool $readPurpose = false, bool $products = true): void
    {
        self::assertTrue(defined('STAGE19_SOURCE_ONLY') && STAGE19_SOURCE_ONLY === true);
        self::assertTrue(defined('STAGE16C_SOURCE_ONLY') && STAGE16C_SOURCE_ONLY === true);
        $this->fixture = new Fixtures;
        $directory = realpath(sys_get_temp_dir()).'/samass-stage19c1-source-'.bin2hex(random_bytes(12));
        self::assertTrue(mkdir($directory, 0700));
        $this->runtime = str_replace('\\', '/', (string) realpath($directory));
        foreach (['bootstrap', 'sessions', 'cache', 'views', 'storage/framework', 'storage/logs', 'no-environment'] as $child) {
            self::assertTrue(mkdir($this->runtime.'/'.$child, 0700, true));
        }
        $settings = [
            'runtime_directory' => $this->runtime, 'password' => str_repeat('fictional-no-database-', 2),
            'application_key' => 'base64:'.base64_encode(random_bytes(32)), 'database_access' => false,
        ];
        if ($readPurpose) {
            [$receipt, $binding] = ProofFixtures::fixture('post21_read');
            $settings += ['purpose' => 'runtime', 'seller_integration' => true, 'seller_activation_enabled' => true,
                'seller_reviewer_ids' => [], 'product_phase' => 'post21_read', 'product_proof' => $receipt,
                'product_binding' => $binding];
        }
        $this->profile = new Stage16DevelopmentProfile($settings);
        $this->app = $this->profile->application($uri);
        $this->app->make(Kernel::class)->bootstrap();
        $this->database = $this->app['db'];
        if ($readPurpose) {
            self::assertTrue($this->app['config']->get('seller_products.development_read_only'));
            self::assertTrue($this->app['config']->get('seller_products.enabled'));
            self::assertSame([], $this->app['config']->get('seller.reviewer_ids'));
            self::assertFalse($this->app['config']->get('seller_products.stock_adjustments_enabled'));
            self::assertSame([], $this->app['config']->get('seller_products.stock_adjuster_client_ids'));
            self::assertNull($this->app['config']->get('seller_products.stock_unit'));
            if (!$products) { $this->app['config']->set('seller_products.enabled', false); }
        }
    }

    /** Reinstall only the finite synthetic endpoint after the real database-disabled launcher bootstraps. */
    private function syntheticOwner(): void
    {
        $resolver = new ConnectionResolver(['stage19_synthetic' => $this->fixture->connection]);
        $resolver->setDefaultConnection('stage19_synthetic'); Model::setConnectionResolver($resolver);
        DB::swap(new class($this->fixture->connection) implements \Illuminate\Database\ConnectionResolverInterface {
            public function __construct(private mixed $connection) {}
            public function connection($name = null) {
                if ($name !== null && $name !== 'stage19_synthetic') { throw new \LogicException('Alternate synthetic connection denied.'); }
                return $this->connection;
            }
            public function getDefaultConnection() { return 'stage19_synthetic'; }
            public function setDefaultConnection($name) { throw new \LogicException('Changing source-only connection denied.'); }
            public function table($table) { return $this->connection->table($table); }
        });
        $this->app['auth']->guard('client')->setUser(Fixtures::client(['password' => 'fictional-source-hash']));
    }

    public static function productRequests(): iterable
    {
        foreach (['', '/fr'] as $locale) {
            foreach (['/seller/products', '/seller/products/101'] as $uri) {
                foreach (['GET', 'HEAD'] as $method) { yield $locale.' '.$method.' '.$uri => [$locale.$uri, $method]; }
            }
        }
    }

    #[DataProvider('productRequests')]
    public function testActualLocalizedRoutesDefaultOffBeforeAuthenticationAndDatabase(string $uri, string $method): void
    {
        $this->startApp($uri);
        self::assertSame(503, $this->http($uri, $method)->getStatusCode());
        self::assertSame([], $this->fixture->queries);
    }

    public static function localizedMethods(): iterable
    {
        foreach (['', '/fr'] as $prefix) {
            foreach (['GET', 'HEAD'] as $method) { yield $prefix.' '.$method => [$prefix, $method]; }
        }
    }

    #[DataProvider('localizedMethods')]
    public function testEmptyOwnerWorkspaceUsesActualKernelWithPrivateHeaders(string $prefix, string $method): void
    {
        $this->startApp($prefix.'/seller/products', true);
        $this->syntheticOwner(); $this->fixture->rows['seller_product'] = [];
        $response = $this->http($prefix.'/seller/products?client_id=22&seller_store_profile_id=82', $method);
        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        self::assertSame('no-cache', $response->headers->get('Pragma'));
        self::assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        self::assertStringContainsString("frame-ancestors 'none'", (string) $response->headers->get('Content-Security-Policy'));
        if ($method === 'HEAD') { self::assertSame('', $response->getContent()); }
        else {
            $messages = require dirname(__DIR__, 2).'/resources/lang/'.($prefix === '/fr' ? 'fr' : 'en').'/sellerstage19.php';
            self::assertStringContainsString($messages['no_assigned_products'], (string) $response->getContent());
        }
        $joined = array_values(array_filter($this->fixture->queries, static fn ($q) => str_contains($q['sql'], 'inner join')));
        self::assertCount(1, $joined); self::assertSame([81], $joined[0]['bindings']);
        self::assertStringNotContainsString('count(', $joined[0]['sql']);
        self::assertSame([], $this->database->getConnections());
    }

    public static function unownedDetails(): iterable
    {
        foreach (['', '/fr'] as $prefix) {
            foreach ([102, 103, 999] as $id) { yield $prefix.' '.$id => [$prefix, $id]; }
        }
    }

    #[DataProvider('unownedDetails')]
    public function testActualKernelForeignUnmappedAndMissingSyntheticDetailsAreNotFound(string $prefix, int $id): void
    {
        $this->startApp($prefix.'/seller/products/'.$id, true); $this->syntheticOwner();
        self::assertSame(404, $this->http($prefix.'/seller/products/'.$id)->getStatusCode());
    }

    public static function ineligibleStates(): iterable
    {
        foreach (['suspended', 'pending', 'rejected'] as $state) { yield $state => ['seller_application', 'status', $state]; }
        yield 'inactive account' => ['client', 'auth_status', 'suspended'];
        yield 'unverified fresh account' => ['client', 'email_verified_at', null];
        yield 'missing fresh approval proof' => ['seller_application', 'reviewed_at', null];
    }

    #[DataProvider('ineligibleStates')]
    public function testFreshEligibilityOverridesSyntheticSessionBeforeAnyProductRead(string $table, string $field, mixed $value): void
    {
        $this->startApp('/seller/products', true); $this->syntheticOwner();
        $this->fixture->rows[$table][$table === 'client' ? 11 : 71][$field] = $value;
        self::assertSame(403, $this->http('/seller/products')->getStatusCode());
        foreach ($this->fixture->queries as $query) { self::assertStringNotContainsString('`produit`', $query['sql']); }
    }

    public function testProductRouteContractsRejectEveryExcludedProtectionRealiasedGateAndWrongMethod(): void
    {
        $this->startApp('/seller/products', true);
        $router = $this->app['router'];
        foreach (['seller.products.index', 'seller.products.show'] as $name) {
            $route = $router->getRoutes()->getByName($name); self::assertNotNull($route);
            self::assertSame(['GET', 'HEAD'], $route->methods());
            foreach (['auth.headers', 'auth.foundation', 'seller.onboarding', 'seller.products',
                'auth:client', 'auth.session', 'client.active', 'throttle:seller.profile',
                \Illuminate\Session\Middleware\StartSession::class,
                \App\Http\Middleware\VerifyCsrfToken::class,
                \App\Http\Middleware\ForgetLegacyAuthentication::class] as $protection) {
                $copy = clone $route; $copy->withoutMiddleware($protection);
                $this->assertMatchedDenied($copy, 'GET');
            }
            $wrong = new Route('POST', '/synthetic', ['uses' => $route->getActionName(), 'controller' => $route->getActionName()]);
            $wrong->middleware($route->gatherMiddleware()); $this->assertMatchedDenied($wrong, 'POST');
        }
        $router->aliasMiddleware('seller.products', \App\Http\Middleware\AuthenticationResponseHeaders::class);
        $this->assertMatchedDenied($router->getRoutes()->getByName('seller.products.index'), 'GET');
        self::assertSame([], $this->fixture->queries);
    }

    public function testReadPurposeAllowsOnlyExactClientSessionProductAndAuditedPublicActions(): void
    {
        $this->startApp('/seller/products', true);
        $router = $this->app['router'];
        foreach (EnforceMarketplaceRouteBoundary::AUTH_ACTIONS + EnforceMarketplaceRouteBoundary::SELLER_ACTIONS as $action => $methods) {
            if (str_starts_with($action, 'App\\Http\\Controllers\\Auth\\ClientSessionController@')) { continue; }
            foreach ($methods as $method) {
                $route = new Route($method, '/synthetic', ['uses' => $action, 'controller' => $action]);
                $route->middleware(['web', 'auth.headers', 'auth.foundation', 'seller.onboarding',
                    'auth:client', 'auth.session', 'client.active']);
                $this->assertMatchedDenied($route, $method);
            }
        }
        // Safe public POST search stays allowed by the boundary, not replaced by a blanket method ban.
        foreach (DenyLegacyBusinessAccess::PUBLIC_ACTIONS as $action => $methods) {
            foreach ($methods as $method) {
                $route = new Route($method, '/synthetic', ['uses' => $action, 'controller' => $action]);
                $route->setContainer($this->app); $route->setRouter($router);
                $route->middleware(['web', 'legacy.blocked']);
                $request = Request::create(Stage16DevelopmentProfile::URL.'/synthetic', $method);
                $request->setRouteResolver(static fn () => $route);
                $this->app['events']->dispatch(new RouteMatched($route, $request));
                self::assertSame($route, $request->route());
            }
        }
        self::assertSame([], $this->fixture->queries);
    }

    public function testActualPurposeFenceBlocksMutatingGetAndValidTokenMutationsBeforeAnyQuery(): void
    {
        $this->startApp('/client', true);
        self::assertSame(200, $this->http('/client')->getStatusCode());
        $token = $this->app['session.store']->token(); self::assertNotSame('', $token);
        foreach ([['/email/verify/11/'.str_repeat('a', 40), 'GET'], ['/register', 'GET'],
            ['/forgot-password', 'POST'], ['/seller/application', 'POST'], ['/seller/profile', 'POST'],
            ['/admin/seller/applications/71/decision', 'POST'], ['/admin/seller/applications/71/suspend', 'POST']] as [$uri, $method]) {
            self::assertSame(403, $this->http($uri, $method, ['_token' => $token, 'decision' => 'approved', 'reason' => 'Fictional'])->getStatusCode(), $uri);
        }
        self::assertSame(419, $this->http('/clientPost', 'POST', ['email' => 'nobody@example.test', 'password' => 'fictional-no-login'])->getStatusCode());
        self::assertSame(419, $this->http('/Deconnexion_client', 'POST')->getStatusCode());
        self::assertSame(302, $this->http('/Deconnexion_client', 'POST', ['_token' => $token])->getStatusCode());
        self::assertSame([], $this->fixture->queries);
    }

    public function testOffProductGatePrecedesGuestAndPresentOwnerAuthenticationWithoutQueries(): void
    {
        $this->startApp('/seller/products', true, false);
        self::assertSame(503, $this->http('/seller/products')->getStatusCode());
        $this->syntheticOwner();
        self::assertSame(503, $this->http('/seller/products')->getStatusCode());
        self::assertSame([], $this->fixture->queries);
        $this->app->instance('middleware.disable', true);
        self::assertSame(403, $this->http('/seller/products')->getStatusCode());
    }

    public function testEnabledReadPurposeStillRequiresClientGuardAndRejectsAdministratorSubstitutionBeforeQueries(): void
    {
        $this->startApp('/seller/products', true);
        self::assertSame(401, $this->http('/seller/products')->getStatusCode());
        $this->app['auth']->guard('admin')->setUser(\Tests\Support\Stage18SellerFixtures::administrator());
        self::assertSame(401, $this->http('/seller/products')->getStatusCode());
        self::assertSame([], $this->fixture->queries);
    }

    #[DataProvider('localizedMethods')]
    public function testPopulatedSyntheticOwnerViewsUseDtoEscapingAndLocaleWhileNativePositivesRemainDeferred(string $prefix, string $method): void
    {
        $this->startApp($prefix.'/seller/products', true); $this->syntheticOwner();
        $locale = $prefix === '/fr' ? 'fr' : 'en';
        $name = '<script>fictional-'.$locale.'</script>';
        $this->fixture->rows['produit'][101]['designation_'.$locale] = $name;
        $this->fixture->rows['produit'][101]['description_'.$locale] = '<img src=x onerror=fictional()> ';
        foreach (['/seller/products', '/seller/products/101'] as $path) {
            $response = $this->http($prefix.$path.'?client_id=22&seller_store_profile_id=82', $method);
            self::assertSame(200, $response->getStatusCode());
            if ($method === 'HEAD') { self::assertSame('', $response->getContent()); continue; }
            self::assertStringContainsString(htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), (string) $response->getContent());
            self::assertStringNotContainsString($name, (string) $response->getContent());
            self::assertStringNotContainsString('Synthetic other product', (string) $response->getContent());
            self::assertStringNotContainsString('<img src=x onerror=fictional()>', (string) $response->getContent());
        }
        self::assertSame([], $this->fixture->writes());
    }

    public function testStaleOrMissingProductProofRefusesActualLauncherBeforeEnvironmentBootstrapOrNativeAccess(): void
    {
        $this->startApp('/client');
        [$receipt, $binding] = ProofFixtures::fixture('post21_read');
        $settings = ['runtime_directory' => $this->runtime, 'password' => str_repeat('fictional-no-database-', 2),
            'application_key' => 'base64:'.base64_encode(random_bytes(32)), 'database_access' => false,
            'purpose' => 'runtime', 'seller_integration' => true, 'seller_activation_enabled' => true,
            'seller_reviewer_ids' => [], 'product_phase' => 'post21_read', 'product_binding' => $binding];
        $stale = $receipt;
        $stale['capture']['snapshot_finished_utc'] = gmdate('Y-m-d\TH:i:s', time() - 61).'.000000Z';
        foreach ([[], $stale] as $proof) {
            $candidate = new Stage16DevelopmentProfile($settings + ['product_proof' => $proof]);
            $before = getenv('APP_CONFIG_CACHE');
            try { $candidate->application('/seller/products'); self::fail('Unproven C1 launcher booted.'); }
            catch (\LogicException) {
                self::assertSame(0, $candidate->connectionsVerified);
                self::assertSame($before, getenv('APP_CONFIG_CACHE'));
            }
        }
        self::assertSame([], $this->fixture->queries);
    }

    public static function viewCases(): iterable
    {
        foreach (['en', 'fr'] as $locale) {
            foreach (['index', 'show'] as $view) { yield $locale.' '.$view => [$locale, $view]; }
        }
    }

    #[DataProvider('viewCases')]
    public function testActualBilingualViewsEscapeDtoAndPreserveExistingLockedLayout(string $locale, string $kind): void
    {
        $this->startApp(($locale === 'fr' ? '/fr' : '').'/seller/products', true);
        $this->app->setLocale($locale);
        $dto = ['id' => 101, 'name' => '<script>fictional-name</script>', 'description' => '<img src=x onerror=fictional()>', 'stock_quantity' => 10];
        $data = $kind === 'index' ? ['products' => new Paginator([$dto], 20, 1)] : ['product' => $dto];
        $data['errors'] = new \Illuminate\Support\ViewErrorBag;
        $html = $this->app['view']->make('seller.stage19.'.$kind, $data)->render();
        self::assertStringContainsString('&lt;script&gt;fictional-name&lt;/script&gt;', $html);
        self::assertStringNotContainsString('<script>fictional-name</script>', $html);
        if ($kind === 'show') { self::assertStringContainsString('&lt;img src=x onerror=fictional()&gt;', $html); }
        self::assertStringNotContainsString('<img src=x onerror=fictional()>', $html);
        $dom = new \DOMDocument;
        @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new \DOMXPath($dom);
        self::assertSame(1, $xpath->query('//form')->length, 'Only the existing CSRF-protected logout form is available.');
        self::assertSame('post', strtolower($xpath->query('//form')->item(0)->getAttribute('method')));
        self::assertSame(route('Deconnexion_client'), $xpath->query('//form')->item(0)->getAttribute('action'));
        self::assertSame(1, $xpath->query('//form//input[@name="_token"]')->length);
        foreach (['seller_store_profile_id', 'client_id', 'price', 'currency', 'stock_unit', 'reviewed_by'] as $field) {
            self::assertStringNotContainsString('name="'.$field.'"', $html);
        }
        self::assertStringContainsString("@extends('seller.stage19.layout')", file_get_contents(dirname(__DIR__, 2).'/resources/views/seller/stage19/'.$kind.'.blade.php'));
        self::assertStringContainsString(__($kind === 'index' ? 'sellerpages.products' : 'sellerstage19.product_title'), $html);
        self::assertSame([], $this->fixture->queries);
    }

    public static function sellerDestinations(): iterable
    {
        foreach (['', '/fr'] as $prefix) {
            foreach (['dashboard','products','orders','sales','promotions','reviews','store','reports','payouts','settings'] as $page) {
                yield $prefix.' '.$page => [$prefix, $page, $page];
            }
            yield $prefix.' unknown' => [$prefix, '../../admin', 'products'];
            yield $prefix.' array' => [$prefix, ['dashboard'], 'products'];
        }
    }

    #[DataProvider('sellerDestinations')]
    public function testSellerDestinationsUseTheExistingGuardedOwnerFeedWithoutFictionOrNewQueries(string $prefix, mixed $requested, string $expected): void
    {
        $this->startApp($prefix.'/seller/products', true); $this->syntheticOwner();
        $response = $this->http($prefix.'/seller/products?'.http_build_query(['view'=>$requested,'client_id'=>22,'demo'=>'1','sellerPreview'=>['demo'=>true,'net_amount'=>1000000]]));
        self::assertSame(200, $response->getStatusCode());
        $html = (string) $response->getContent();
        $dom = new \DOMDocument;
        @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new \DOMXPath($dom);
        self::assertSame(10, $xpath->query('//a[@data-seller-destination]')->length);
        self::assertSame(1, $xpath->query('//button[@data-seller-brand and @aria-controls="seller-navigation"]')->length);
        self::assertStringNotContainsString('sellerreference.', $html);
        $active = $xpath->query('//a[@data-seller-destination and @aria-current="page"]');
        self::assertSame(1, $active->length);
        self::assertSame($expected, $active->item(0)->getAttribute('data-seller-destination'));
        self::assertSame($prefix === '/fr' ? 'fr' : 'en', $dom->documentElement->getAttribute('lang'));
        foreach (['Bluebird Demo','SAMPLE DATA','SAMPLE-','DEMO-','1,248,000','1 248 000','Synthetic other product','sellerpages.'] as $forbidden) {
            self::assertStringNotContainsString($forbidden, $html);
        }
        self::assertSame(0, $xpath->query('//a[contains(@href,"/seller/profile")]')->length, 'Read-only product runtime must keep profile editing unavailable.');
        self::assertSame(1, $xpath->query('//form')->length);
        self::assertSame(route('Deconnexion_client'), $xpath->query('//form')->item(0)->getAttribute('action'));
        if ($expected === 'products') { self::assertSame(1, $xpath->query('//table[@data-owned-table]')->length); }
        else { self::assertSame(0, $xpath->query('//table[@data-owned-table]')->length); }
        $joined = array_values(array_filter($this->fixture->queries, static fn ($q) => str_contains($q['sql'], 'inner join')));
        self::assertCount(1, $joined); self::assertSame([81], $joined[0]['bindings']);
        self::assertStringNotContainsString('count(', $joined[0]['sql']);
        self::assertSame([], $this->fixture->writes());
        self::assertSame([], $this->database->getConnections());
    }

    private function assertMatchedDenied(Route $route, string $method): void
    {
        $request = Request::create(Stage16DevelopmentProfile::URL.'/synthetic', $method);
        $request->setRouteResolver(static fn () => $route);
        try { $this->app['events']->dispatch(new RouteMatched($route, $request)); self::fail('Unsafe route reached middleware or binding.'); }
        catch (HttpException $error) { self::assertSame(403, $error->getStatusCode()); }
    }

    private function http(string $uri, string $method = 'GET', array $input = []): mixed
    {
        $request = Request::create(Stage16DevelopmentProfile::URL.$uri, $method, $input, $this->cookies, [], ['HTTP_ACCEPT' => 'application/json']);
        $kernel = $this->app->make(Kernel::class); $response = $kernel->handle($request); $kernel->terminate($request, $response);
        foreach ($response->headers->getCookies() as $cookie) { $this->cookies[$cookie->getName()] = $cookie->getValue(); }
        return $response;
    }

    private function removeRuntime(string $path): void
    {
        $temporary = str_replace('\\', '/', (string) realpath(sys_get_temp_dir()));
        if (!str_starts_with($this->runtime, $temporary.'/samass-stage19c1-source-')
            || !str_starts_with($path.'/', $this->runtime.'/') || is_link($path)) {
            throw new \LogicException('Only this owned source-test runtime may be removed.');
        }
        foreach (new \FilesystemIterator($path, \FilesystemIterator::SKIP_DOTS) as $entry) {
            if ($entry->isLink()) { throw new \LogicException('Linked source-test runtime denied.'); }
            $entry->isDir() ? $this->removeRuntime(str_replace('\\', '/', $entry->getPathname())) : unlink($entry->getPathname());
        }
        rmdir($path);
    }
}
