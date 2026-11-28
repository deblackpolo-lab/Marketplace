<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Middleware\EnforceMarketplaceRouteBoundary;
use App\Models\SellerApplication;
use App\Support\Stage16DevelopmentProfile;
use Illuminate\Container\Container;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Bootstrap\HandleExceptions;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\Stage18SellerFixtures as Fixtures;

/** Ordinary in-process Kernel plus synthetic row endpoints. No native SQL/browser evidence. */
final class Stage18SellerBoundaryTest extends TestCase
{
    /** Nine approved presentation declarations added after the 134-route baseline. */
    private const PRESENTATION_ROUTES = [
        'storefront.shops' => ['shops', 'shops'],
        'storefront.cart' => ['shopping-cart', 'cart'],
        'storefront.checkout' => ['checkout-preview', 'checkout'],
        'storefront.confirmation' => ['order-confirmation-preview', 'confirmation'],
        'auth.customer.wishlist' => ['account/wishlist', 'wishlist'],
        'auth.customer.addresses' => ['account/addresses', 'addresses'],
        'auth.customer.password' => ['account/password', 'password'],
        'auth.customer.notifications' => ['account/notifications', 'notifications'],
        'auth.customer.support' => ['account/support', 'support'],
    ];

    private ?Stage16DevelopmentProfile $profile = null;
    private ?Fixtures $fixture = null;
    private $app = null;
    private $database = null;
    private string $runtime = '';
    private array $cookies = [];

    protected function tearDown(): void
    {
        try {
            if ($this->profile !== null) {
                self::assertSame(0, $this->profile->connectionsVerified);
                self::assertSame([], $this->database->getConnections(), 'Native database manager remains unopened.');
            }
        } finally {
            HandleExceptions::flushState($this);
            $this->app?->flush(); $this->profile?->restoreEnvironment(); $this->fixture?->close();
            Facade::clearResolvedInstances(); Facade::setFacadeApplication(null);
            Model::unsetConnectionResolver(); Container::setInstance(null);
            if ($this->runtime !== '') { $this->removeRuntime($this->runtime); }
        }
    }

    private function startApp(string $uri = '/'): void
    {
        self::assertTrue(defined('STAGE18_SOURCE_ONLY') && STAGE18_SOURCE_ONLY === true);
        self::assertTrue(defined('STAGE16C_SOURCE_ONLY') && STAGE16C_SOURCE_ONLY === true);
        $this->fixture = new Fixtures;
        $directory = sys_get_temp_dir().'/samass-stage18-source-'.bin2hex(random_bytes(12));
        self::assertTrue(mkdir($directory, 0700));
        $this->runtime = str_replace('\\', '/', (string) realpath($directory));
        foreach (['bootstrap', 'sessions', 'cache', 'views', 'storage/framework', 'storage/logs', 'no-environment'] as $child) {
            self::assertTrue(mkdir($this->runtime.'/'.$child, 0700, true));
        }
        $this->profile = new Stage16DevelopmentProfile([
            'runtime_directory' => $this->runtime, 'password' => str_repeat('synthetic-no-database-', 2),
            'application_key' => 'base64:'.base64_encode(random_bytes(32)), 'database_access' => false,
        ]);
        $this->app = $this->profile->application($uri);
        $this->app->make(Kernel::class)->bootstrap();
        $this->database = $this->app['db'];
    }

    public static function sellerRequests(): iterable
    {
        foreach ([['/seller/application', 'GET'], ['/seller/application', 'POST'], ['/seller/profile', 'GET'], ['/seller/profile', 'POST'],
            ['/admin/seller/applications', 'GET'], ['/admin/seller/applications/71', 'GET'],
            ['/admin/seller/applications/71/decision', 'POST'], ['/admin/seller/applications/71/suspend', 'POST']] as [$uri, $method]) {
            foreach (['en', 'fr'] as $locale) { yield $locale.' '.$method.' '.$uri => [($locale === 'fr' ? '/fr' : '').$uri, $method]; }
        }
    }

    #[DataProvider('sellerRequests')]
    public function testAllActualNewRoutesDefaultUnavailableBeforeDatabase(string $uri, string $method): void
    {
        $this->startApp($uri);
        $response = $this->http($uri, $method);
        self::assertContains($response->getStatusCode(), $method === 'POST' ? [419, 503] : [503]);
        self::assertSame([], $this->fixture->queries);
        self::assertStringNotContainsString('SQLSTATE', (string) $response->getContent());
        self::assertFalse($this->app['config']->get('seller.activation_enabled'));
    }

    public function testEightRoutesHaveDistinctMethodsAndCompleteEffectiveContracts(): void
    {
        $this->startApp();
        $names = ['seller.application.show', 'seller.application.store', 'seller.profile.show', 'seller.profile.update',
            'admin.seller-applications.index', 'admin.seller-applications.show', 'admin.seller-applications.decision', 'admin.seller-applications.suspend'];
        self::assertCount(134 + count(self::PRESENTATION_ROUTES) + 11, $this->app['router']->getRoutes(),
            '134 accepted routes, nine presentation declarations, and eleven independently tested draft/review declarations.');
        foreach ($names as $name) {
            $route = $this->app['router']->getRoutes()->getByName($name);
            self::assertNotNull($route);
            $request = Request::create(Stage16DevelopmentProfile::URL.'/synthetic', $route->methods()[0]);
            $request->setRouteResolver(static fn () => $route);
            $this->app['events']->dispatch(new \Illuminate\Routing\Events\RouteMatched($route, $request));
            foreach (['auth.headers', 'auth.foundation', 'seller.onboarding', 'auth.session'] as $required) { self::assertContains($required, $route->gatherMiddleware()); }
            $administrator = str_starts_with($name, 'admin.');
            self::assertContains($administrator ? 'auth:admin' : 'auth:client', $route->gatherMiddleware());
            self::assertContains($administrator ? 'admin.active' : 'client.active', $route->gatherMiddleware());
            if ($administrator) { self::assertContains('can:review-seller-applications', $route->gatherMiddleware()); }
            $throttle = $administrator ? 'throttle:seller.review' : (str_starts_with($name, 'seller.profile') ? 'throttle:seller.profile' : 'throttle:seller.application');
            self::assertContains($throttle, $route->gatherMiddleware());
            $exclusions = ['auth.headers', 'auth.foundation', 'seller.onboarding', 'auth.session', $throttle,
                $administrator ? 'auth:admin' : 'auth:client', $administrator ? 'admin.active' : 'client.active',
                \App\Http\Middleware\VerifyCsrfToken::class, \Illuminate\Session\Middleware\StartSession::class,
                \App\Http\Middleware\ForgetLegacyAuthentication::class];
            if ($administrator) { $exclusions[] = 'can:review-seller-applications'; }
            foreach ($exclusions as $exclusion) {
                $alias = clone $route; $alias->withoutMiddleware($exclusion);
                $request->setRouteResolver(static fn () => $alias);
                try { (new EnforceMarketplaceRouteBoundary($this->app['router']))->handle($request, static fn () => self::fail('Excluded seller protection accepted.')); self::fail('Excluded middleware accepted.'); }
                catch (HttpException $error) { self::assertSame(403, $error->getStatusCode()); }
            }
            $wrong = new Route('DELETE', '/synthetic', ['uses' => $route->getActionName(), 'controller' => $route->getActionName()]);
            $wrong->middleware($route->gatherMiddleware());
            $request = Request::create(Stage16DevelopmentProfile::URL.'/synthetic', 'DELETE');
            $request->setRouteResolver(static fn () => $wrong);
            try { $this->app['events']->dispatch(new \Illuminate\Routing\Events\RouteMatched($wrong, $request)); self::fail('Wrong seller action method accepted.'); }
            catch (HttpException $error) { self::assertSame(403, $error->getStatusCode()); }
        }
        self::assertSame([], $this->fixture->queries);
    }

    public function testNineAdditionalPresentationRoutesKeepExactReadOnlyBoundaries(): void
    {
        $this->startApp();
        self::assertCount(9, self::PRESENTATION_ROUTES);
        foreach (self::PRESENTATION_ROUTES as $name => [$uri, $page]) {
            $route = $this->app['router']->getRoutes()->getByName($name);
            self::assertNotNull($route, $name);
            self::assertTrue(str_ends_with('/'.$route->uri(), '/'.$uri), $name);
            self::assertSame(['GET', 'HEAD'], $route->methods(), $name);
            $customer = str_starts_with($name, 'auth.customer.');
            self::assertSame($customer
                ? 'App\\Http\\Controllers\\Auth\\ClientRecordController@page'
                : 'App\\Http\\Controllers\\AuthentificationController@accueil', $route->getActionName());
            self::assertSame($page, $route->defaults[$customer ? 'account_page' : 'storefront_page']);
            $required = $customer
                ? ['auth.headers', 'auth.foundation', 'auth:client', 'auth.session', 'client.active']
                : ['legacy.blocked'];
            foreach ($required as $middleware) {
                self::assertContains($middleware, $route->gatherMiddleware());
            }
            foreach (['GET', 'HEAD'] as $method) {
                $request = Request::create(Stage16DevelopmentProfile::URL.'/'.$uri, $method);
                $request->setRouteResolver(static fn () => $route);
                $this->app['events']->dispatch(new \Illuminate\Routing\Events\RouteMatched($route, $request));
            }
            foreach ([...$required, \App\Http\Middleware\VerifyCsrfToken::class,
                \Illuminate\Session\Middleware\StartSession::class, \App\Http\Middleware\ForgetLegacyAuthentication::class] as $middleware) {
                $excluded = clone $route;
                $excluded->withoutMiddleware($middleware);
                $request = Request::create(Stage16DevelopmentProfile::URL.'/'.$uri, 'GET');
                $request->setRouteResolver(static fn () => $excluded);
                try {
                    $this->app['events']->dispatch(new \Illuminate\Routing\Events\RouteMatched($excluded, $request));
                    self::fail('Presentation protection exclusion accepted: '.$name.' '.$middleware);
                } catch (HttpException $error) {
                    self::assertSame(403, $error->getStatusCode());
                }
            }
            $request = Request::create(Stage16DevelopmentProfile::URL.'/'.$uri, 'POST');
            $request->setRouteResolver(static fn () => $route);
            try {
                $this->app['events']->dispatch(new \Illuminate\Routing\Events\RouteMatched($route, $request));
                self::fail('Presentation route accepted a mutation method: '.$name);
            } catch (HttpException $error) {
                self::assertSame(403, $error->getStatusCode());
            }
        }
        self::assertSame([], $this->fixture->queries);
    }

    public function testDraftAndProductReviewRoutesRequireEveryProtectionAndStayOutsideC1ReadOnly(): void
    {
        $this->startApp();
        $contracts = [
            'seller.products.create' => ['create', ['GET', 'HEAD']],
            'seller.products.store' => ['store', ['POST']],
            'seller.products.edit' => ['edit', ['GET', 'HEAD']],
            'seller.products.update' => ['update', ['POST']],
            'seller.products.images.store' => ['upload', ['POST']],
            'seller.products.images.remove' => ['removeImage', ['POST']],
            'seller.products.images.show' => ['image', ['GET', 'HEAD']],
            'seller.products.stock' => ['stock', ['POST']],
            'admin.products.index' => ['index', ['GET', 'HEAD']],
            'admin.products.show' => ['show', ['GET', 'HEAD']],
            'admin.products.images.show' => ['image', ['GET', 'HEAD']],
        ];
        foreach ($contracts as $name => [$action, $methods]) {
            $route = $this->app['router']->getRoutes()->getByName($name);
            self::assertNotNull($route, $name);
            $admin = str_starts_with($name, 'admin.');
            self::assertSame('App\\Http\\Controllers\\'.($admin ? 'Admin\\ProductReviewController@' : 'Seller\\ProductController@').$action, $route->getActionName());
            self::assertSame($methods, $route->methods());
            $required = ['auth.headers', 'auth.foundation', 'seller.onboarding', 'seller.products', 'auth.session',
                $admin ? 'auth:admin' : 'auth:client', $admin ? 'admin.active' : 'client.active',
                $admin ? 'throttle:seller.review' : 'throttle:seller.profile',
                \App\Http\Middleware\VerifyCsrfToken::class, \Illuminate\Session\Middleware\StartSession::class,
                \App\Http\Middleware\ForgetLegacyAuthentication::class];
            if ($admin) { $required[] = 'can:review-marketplace-products'; }
            $request = Request::create(Stage16DevelopmentProfile::URL.'/synthetic', $methods[0]);
            $request->setRouteResolver(static fn () => $route);
            $this->app['events']->dispatch(new \Illuminate\Routing\Events\RouteMatched($route, $request));
            foreach ($required as $middleware) {
                $excluded = clone $route; $excluded->withoutMiddleware($middleware);
                $request->setRouteResolver(static fn () => $excluded);
                try { (new EnforceMarketplaceRouteBoundary($this->app['router']))->handle($request, static fn () => self::fail('Removed draft protection accepted')); self::fail('Removed protection accepted'); }
                catch (HttpException $error) { self::assertSame(403, $error->getStatusCode(), $name.' '.$middleware); }
            }
            $request->setRouteResolver(static fn () => $route);
            $this->app['config']->set('seller_products.development_read_only', true);
            try { (new EnforceMarketplaceRouteBoundary($this->app['router']))->handle($request, static fn () => self::fail('C1 inherited draft capability')); self::fail('Read-only runtime allowed draft route'); }
            catch (HttpException $error) { self::assertSame(403, $error->getStatusCode()); }
            $this->app['config']->set('seller_products.development_read_only', false);
        }
        self::assertSame([], $this->fixture->queries);
        self::assertSame([], $this->fixture->transactions);
    }

    public function testDraftEndpointsDenyAnonymousAccountsAndTokenlessWritesBeforeDatabase(): void
    {
        $this->startApp('/seller/products/create');
        $this->app['config']->set('seller.onboarding_enabled', true);
        $this->app['config']->set('seller.activation_enabled', true);
        $this->app['config']->set('seller_products.enabled', true);
        $this->app['config']->set('seller_products.drafts_enabled', true);
        foreach (['/seller/products/create', '/seller/products/101/edit', '/seller/products/101/images/4d529a56-5f2d-4ec8-b7c4-dc886aac673f',
            '/admin/products', '/admin/products/101'] as $uri) {
            self::assertSame(401, $this->http($uri)->getStatusCode(), $uri);
        }
        $this->app['auth']->guard('client')->setUser(Fixtures::client(['password' => 'synthetic-source-hash']));
        foreach (['/seller/products', '/seller/products/101', '/seller/products/101/images',
            '/seller/products/101/images/4d529a56-5f2d-4ec8-b7c4-dc886aac673f/remove', '/seller/products/101/stock'] as $uri) {
            self::assertSame(419, $this->http($uri, 'POST', ['designation_en' => 'Fictional'])->getStatusCode(), $uri);
        }
        self::assertSame([], $this->fixture->queries);
        self::assertSame([], $this->fixture->transactions);
    }

    public function testDraftFormsRenderBothLanguagesWithoutOwnershipInputsOrUnsafeContent(): void
    {
        $this->startApp('/seller/products/create');
        $product = ['id' => 101, 'revision' => 1, 'designation_en' => '<script>fixture</script>', 'designation_fr' => 'Article fictif',
            'description_en' => '<img src=x onerror=fixture()>', 'description_fr' => 'Description fictive', 'category_id' => 1, 'price_fcfa' => '24900'];
        foreach (['en', 'fr'] as $locale) {
            $this->app->setLocale($locale);
            foreach ([null, $product] as $row) {
                $html = $this->app['view']->make('seller.stage19.form', ['product' => $row,
                    'categories' => [['id' => 1, 'name' => '<Fictional category>']], 'errors' => new \Illuminate\Support\ViewErrorBag])->render();
                $this->retainDraftVisual($locale.'-'.($row === null ? 'create' : 'edit'), $html);
                self::assertStringContainsString('draft-products.css', $html);
                self::assertStringContainsString('name="_token"', $html);
                self::assertStringContainsString('name="designation_en"', $html);
                self::assertStringContainsString('name="designation_fr"', $html);
                self::assertStringContainsString('name="price_fcfa"', $html);
                self::assertStringNotContainsString('draftproducts.', $html);
                foreach (['seller_store_profile_id', 'client_id', 'fou_id', 'etat_pub', 'stock_quantity'] as $field) {
                    self::assertStringNotContainsString('name="'.$field.'"', $html);
                }
                if ($row !== null) {
                    self::assertStringContainsString('&lt;script&gt;fixture&lt;/script&gt;', $html);
                    self::assertStringNotContainsString('<script>fixture</script>', $html);
                    self::assertStringContainsString('name="revision"', $html);
                }
            }
        }
        self::assertSame([], $this->fixture->queries);
        self::assertSame(array_keys(require dirname(__DIR__, 2).'/resources/lang/en/draftproducts.php'),
            array_keys(require dirname(__DIR__, 2).'/resources/lang/fr/draftproducts.php'));
    }

    public function testDraftDetailAndReadOnlyAdminProductsRenderWithoutDemoDataOrUnsafeActions(): void
    {
        $this->startApp('/seller/products/101');
        $this->app['config']->set('seller.onboarding_enabled', true);
        $this->app['config']->set('seller.activation_enabled', true);
        $this->app['config']->set('seller_products.enabled', true);
        $this->app['config']->set('seller_products.admin_review_enabled', true);
        $this->app['config']->set('seller_products.product_reviewer_admin_ids', [31]);
        $product = ['id' => 101, 'name' => '<script>fictional</script>', 'revision' => 1,
            'designation_en' => '<script>fictional</script>', 'designation_fr' => 'Article fictif',
            'description_en' => '<img src=x onerror=fictional()>', 'description_fr' => 'Description fictive',
            'category_id' => 1, 'categorie_id' => 1, 'price_fcfa' => '24900', 'stock_quantity' => 0,
            'can_edit' => true, 'etat_pub' => 'Non publié', 'status' => 'Non publié', 'client_id' => 11,
            'store_id' => 81, 'store_name' => 'Fictional store'];
        $history = new \Illuminate\Pagination\Paginator([], 20);
        foreach (['en', 'fr'] as $locale) {
            $this->app->setLocale($locale);
            $html = $this->app['view']->make('seller.stage19.show', ['product' => $product, 'images' => [],
                'history' => $history, 'canAdjustStock' => true, 'draftsAvailable' => true,
                'errors' => new \Illuminate\Support\ViewErrorBag])->render();
            $this->retainDraftVisual($locale.'-seller-detail', $html);
            self::assertStringContainsString('&lt;script&gt;fictional&lt;/script&gt;', $html);
            self::assertStringNotContainsString('<script>fictional</script>', $html);
            self::assertStringContainsString('name="idempotency_key"', $html);
            self::assertStringContainsString('enctype="multipart/form-data"', $html);
            self::assertStringNotContainsString('draftproducts.', $html);
            foreach (['index', 'show'] as $page) {
                $data = ['product' => $product, 'products' => new \Illuminate\Pagination\Paginator([$product], 20),
                    'owner' => ['id' => 81, 'store_name' => 'Fictional store', 'client_id' => 11], 'history' => $history,
                    'images' => [], 'administrator' => Fixtures::administrator(), 'adminPage' => 'products'];
                $html = $this->app['view']->make('auth.stage16.admin.products.'.$page, $data)->render();
                $this->retainDraftVisual($locale.'-admin-'.$page, $html);
                self::assertStringContainsString('draft-products.css', $html);
                self::assertStringContainsString(__('draftproducts.admin_intro'), $html);
                self::assertStringNotContainsString('SAMPLE DATA', $html);
                self::assertStringNotContainsString('name="decision"', $html);
                self::assertStringNotContainsString('name="seller_store_profile_id"', $html);
                self::assertStringNotContainsString('draftproducts.', $html);
                // The only submitted form is the existing CSRF-protected sign-out.
                $doc = new \DOMDocument;
                self::assertTrue($doc->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING));
                self::assertSame(1, (new \DOMXPath($doc))->query('//form')->length);
            }
        }
        self::assertSame([], $this->fixture->queries);
    }

    /** Optional fictional screenshots reuse these very tests; no second application/server harness. */
    private function retainDraftVisual(string $name, string $html): void
    {
        $requested = getenv('SAMASS_DRAFT_VISUAL_DIRECTORY');
        if ($requested === false || $requested === '') { return; }
        $directory = str_replace('\\', '/', (string) realpath($requested));
        $root = str_replace('\\', '/', (string) realpath(dirname(__DIR__, 2).'/storage/app/private'));
        self::assertNotSame('', $directory);
        self::assertTrue(str_starts_with(strtolower($directory).'/', strtolower($root).'/'));
        $assets = 'file:///'.str_replace(' ', '%20', str_replace('\\', '/', dirname(__DIR__, 2).'/public/assets/'));
        $html = preg_replace_callback('~https?://127\.0\.0\.1(?::[0-9]+)?/assets/([^"<>]+)~',
            static fn ($match) => $assets.$match[1], $html);
        $file = fopen($directory.'/'.$name.'.html', 'xb');
        self::assertIsResource($file);
        try { self::assertSame(strlen($html), fwrite($file, $html)); }
        finally { fclose($file); }
    }

    public function testUnsafeKnownSellerAliasesAndDisabledMiddlewareCannotBypassBoundary(): void
    {
        $this->startApp();
        $this->app['router']->post('/unsafe-seller', [\App\Http\Controllers\Seller\ApplicationController::class, 'store']);
        $this->app['router']->middleware('api')->get('/unsafe-review', [\App\Http\Controllers\Admin\SellerReviewController::class, 'index']);
        self::assertSame(403, $this->http('/unsafe-seller', 'POST')->getStatusCode());
        self::assertSame(403, $this->http('/unsafe-review')->getStatusCode());
        $this->app->instance('middleware.disable', true);
        self::assertSame(403, $this->http('/seller/application')->getStatusCode());
    }

    public function testEnabledSourceProfileRetainsGuestGuardAndReviewerSeparation(): void
    {
        $this->startApp('/seller/application');
        $this->app['config']->set('seller.onboarding_enabled', true);
        self::assertSame(401, $this->http('/seller/application')->getStatusCode());
        $this->app['auth']->guard('admin')->setUser(Fixtures::administrator());
        self::assertSame(401, $this->http('/seller/application')->getStatusCode());
        self::assertSame(403, $this->http('/admin/seller/applications')->getStatusCode(), 'Enabled administrators are not automatically seller reviewers.');
        $this->app['auth']->guard('admin')->forgetUser();
        $this->app['auth']->guard('client')->setUser(Fixtures::client(['password' => 'synthetic-source-hash']));
        self::assertSame(401, $this->http('/admin/seller/applications')->getStatusCode());
        self::assertSame(403, $this->http('/seller/profile')->getStatusCode(), 'Seller activation remains disabled before native acceptance.');
        self::assertSame([], $this->fixture->queries);
    }

    public function testTokenlessSellerMutationRetainsActualCsrfProtection(): void
    {
        $this->startApp('/seller/application'); $this->app['config']->set('seller.onboarding_enabled', true);
        $this->app['auth']->guard('client')->setUser(Fixtures::client(['password' => 'synthetic-source-hash']));
        self::assertSame(419, $this->http('/seller/application', 'POST', ['store_name' => 'Fictional'])->getStatusCode());
        self::assertSame([], $this->fixture->queries); self::assertSame([], $this->fixture->transactions);
    }

    public static function newViews(): iterable
    {
        foreach (['en', 'fr'] as $locale) {
            foreach (['application', 'status', 'profile', 'admin-index', 'admin-show'] as $view) { yield $locale.' '.$view => [$locale, $view]; }
        }
    }

    #[DataProvider('newViews')]
    public function testEssentialBilingualFormsReuseLayoutEscapeFixturesAndNeverExposeAuthorityInputs(string $locale, string $kind): void
    {
        $this->startApp($locale === 'fr' ? '/fr/seller/application' : '/seller/application');
        $this->app->setLocale($locale);
        $profile = ['id' => 81, 'store_name' => '<script>fictional-name</script>', 'description' => '<img src=x onerror=fictional()>'];
        $application = Fixtures::application(); $application->setRelation('profile', Fixtures::profile($profile));
        $data = match ($kind) {
            'application' => ['application' => null, 'profile' => null],
            'status' => ['application' => ['id' => 71, 'status' => 'pending'], 'profile' => $profile],
            'profile' => ['profile' => $profile],
            'admin-index' => ['applications' => new LengthAwarePaginator(collect([$application]), 1, 20, 1)],
            'admin-show' => ['application' => $application],
        };
        $data['errors'] = new \Illuminate\Support\ViewErrorBag;
        $name = $kind === 'status' ? 'application' : $kind;
        $html = $this->app['view']->make('seller.stage18.'.$name, $data)->render();
        self::assertStringContainsString('Samass Market', $html);
        self::assertStringNotContainsString('<script>fictional-name</script>', $html);
        self::assertStringNotContainsString('<img src=x onerror=fictional()>', $html);
        if ($kind !== 'application') { self::assertStringContainsString('&lt;script&gt;fictional-name&lt;/script&gt;', $html); }
        foreach (['client_id', 'status', 'reviewed_by', 'suspended_by', 'roles', 'reviewer_ids', 'activation_enabled'] as $field) {
            self::assertStringNotContainsString('name="'.$field.'"', $html);
        }
        if (in_array($kind, ['application', 'profile', 'admin-show'], true)) {
            self::assertStringContainsString('name="_token"', $html);
            self::assertStringContainsString('method="post"', $html);
        }
        if ($kind === 'admin-show') {
            self::assertSame(2, substr_count($html, '<form '));
            self::assertSame(2, substr_count($html, 'name="_token"'));
            self::assertStringContainsString('name="decision" value="approved"', $html);
            self::assertStringContainsString('name="decision" value="rejected"', $html);
            self::assertStringNotContainsString('/71/suspend', $html);
        }
        $title = match ($kind) { 'application', 'status' => 'application_title', 'profile' => 'profile_title',
            'admin-index' => 'review_title', 'admin-show' => 'review_application_title' };
        self::assertStringContainsString(__('sellerstage18.'.$title), $html);
        self::assertSame([], $this->fixture->queries);
        $en = require dirname(__DIR__, 2).'/resources/lang/en/sellerstage18.php';
        $fr = require dirname(__DIR__, 2).'/resources/lang/fr/sellerstage18.php';
        self::assertSame(array_keys($en), array_keys($fr));
        self::assertNotSame($en['application_title'], $fr['application_title']);
        self::assertStringContainsString("@extends('auth.stage16.layout')", file_get_contents(dirname(__DIR__, 2).'/resources/views/seller/stage18/'.$name.'.blade.php'));
    }

    public static function reviewedApplicationViews(): iterable
    {
        foreach (['en', 'fr'] as $locale) {
            foreach (['approved', 'rejected', 'suspended'] as $status) { yield $locale.' '.$status => [$locale, $status]; }
        }
    }

    #[DataProvider('reviewedApplicationViews')]
    public function testReviewedBilingualAdminFormsExposeOnlyTheApplicableAction(string $locale, string $status): void
    {
        $this->startApp(($locale === 'fr' ? '/fr' : '').'/admin/seller/applications/71');
        $this->app->setLocale($locale);
        $this->app['session.store']->start();
        $this->app['session.store']->regenerateToken();
        $application = Fixtures::application([
            'status' => $status, 'reviewed_by' => 31, 'reviewed_at' => '2026-10-25 02:00:00',
            'rejection_reason' => $status === 'rejected' ? 'Fictional review reason' : null,
            'suspended_by' => $status === 'suspended' ? 31 : null,
            'suspended_at' => $status === 'suspended' ? '2026-10-25 03:00:00' : null,
            'suspension_reason' => $status === 'suspended' ? 'Fictional suspension reason' : null,
        ]);
        $application->setRelation('profile', Fixtures::profile([
            'store_name' => '<script>fictional-name</script>',
            'description' => '<img src=x onerror=fictional()>',
        ]));
        $html = $this->app['view']->make('seller.stage18.admin-show', [
            'application' => $application, 'errors' => new \Illuminate\Support\ViewErrorBag,
        ])->render();
        self::assertStringContainsString(__('sellerstage18.status_'.$status), $html);
        self::assertStringContainsString(__('sellerstage18.review_application_title'), $html);
        self::assertStringContainsString('&lt;script&gt;fictional-name&lt;/script&gt;', $html);
        self::assertStringContainsString('&lt;img src=x onerror=fictional()&gt;', $html);
        self::assertStringNotContainsString('<script>fictional-name</script>', $html);
        self::assertStringNotContainsString('<img src=x onerror=fictional()>', $html);
        self::assertStringNotContainsString('name="decision"', $html);
        self::assertStringNotContainsString('/71/decision', $html);
        $document = new \DOMDocument;
        self::assertTrue($document->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING));
        $xpath = new \DOMXPath($document);
        $forms = $xpath->query('//form');
        self::assertSame($status === 'approved' ? 1 : 0, $forms->length);
        if ($status === 'approved') {
            $form = $forms->item(0);
            self::assertSame('post', $form->getAttribute('method'));
            self::assertStringEndsWith('/admin/seller/applications/71/suspend', $form->getAttribute('action'));
            $tokens = $xpath->query('.//input[@name="_token" and @type="hidden"]', $form);
            self::assertSame(1, $tokens->length);
            self::assertSame($this->app['session.store']->token(), $tokens->item(0)->getAttribute('value'));
            self::assertNotSame('', $tokens->item(0)->getAttribute('value'));
            $reasons = $xpath->query('.//textarea[@name="reason" and @required and @maxlength="1000"]', $form);
            self::assertSame(1, $reasons->length);
            self::assertStringContainsString(__('sellerstage18.suspend'), $form->textContent);
        } else {
            self::assertSame(0, $xpath->query('//input[@name="_token"]')->length);
            self::assertStringNotContainsString('/71/suspend', $html);
            self::assertSame(0, $xpath->query('//textarea[@name="reason"]')->length);
        }
        foreach (['client_id', 'status', 'reviewed_by', 'suspended_by', 'roles', 'reviewer_ids', 'activation_enabled'] as $field) {
            self::assertSame(0, $xpath->query('//*[@name="'.$field.'"]')->length);
        }
        self::assertSame([], $this->fixture->queries);
        self::assertSame([], $this->fixture->transactions);
    }

    public function testKernelOwnApplicationAndApprovedProfileUseOnlyFreshOwnerPredicates(): void
    {
        $this->startApp('/seller/application');
        $this->app['config']->set('seller.onboarding_enabled', true);
        $this->fixture->installConnections();
        $this->app['auth']->guard('client')->setUser(Fixtures::client(['password' => 'synthetic-source-hash']));
        $this->fixture->addApplication(['status' => 'approved', 'reviewed_by' => 31, 'reviewed_at' => '2026-10-25 02:00:00']);
        self::assertSame(200, $this->http('/seller/application?client_id=22&id=999')->getStatusCode());
        $this->app['config']->set('seller.activation_enabled', true);
        $response = $this->http('/seller/profile?client_id=22&seller_application_id=999');
        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('Fictional Canvas Shop', (string) $response->getContent());
        foreach ($this->fixture->queries as $query) {
            if (str_contains($query['sql'], 'from `client`')) { self::assertSame(['11'], array_map('strval', $query['bindings'])); }
            if (str_contains($query['sql'], 'from `seller_application`')) { self::assertSame(['11'], array_map('strval', $query['bindings'])); }
            if (str_contains($query['sql'], 'from `seller_store_profile`')) {
                if ($query['bindings'] === []) { self::assertStringContainsString('`seller_store_profile`.`seller_application_id` in (71)', $query['sql']); }
                else { self::assertSame(['71'], array_map('strval', $query['bindings'])); }
            }
        }
        self::assertSame([], $this->fixture->transactions);
    }

    public function testOrdinaryKernelSyntheticSubmissionReviewProfileAndSuspensionRespectCsrfAndCapabilities(): void
    {
        $this->startApp('/seller/application');
        $this->app['config']->set('seller.onboarding_enabled', true);
        $this->fixture->installConnections();
        $client = Fixtures::client(['password' => 'synthetic-source-hash']);
        $administrator = Fixtures::administrator(['password' => 'synthetic-administrator-hash']);
        $this->app['auth']->guard('client')->setUser($client);
        self::assertSame(200, $this->http('/seller/application')->getStatusCode());
        $token = $this->app['session.store']->token();
        $response = $this->http('/seller/application', 'POST', ['_token' => $token, 'store_name' => 'Kernel Fictional Shop']);
        self::assertSame(302, $response->getStatusCode());
        self::assertStringEndsWith('/seller/application', $response->headers->get('Location'));
        $application = array_values($this->fixture->rows['seller_application'])[0];
        $id = $application['id'];
        self::assertSame('pending', $application['status']);
        self::assertSame(11, $application['client_id']);
        self::assertSame(401, $this->http('/admin/seller/applications/'.$id.'/decision', 'POST', [
            '_token' => $token, 'decision' => 'approved',
        ])->getStatusCode(), 'Customer cannot self-approve through the administrator route.');
        self::assertSame('pending', $this->fixture->rows['seller_application'][$id]['status']);
        $this->app['auth']->guard('client')->forgetUser();
        $this->app['auth']->guard('admin')->setUser($administrator);
        self::assertSame(403, $this->http('/admin/seller/applications')->getStatusCode());
        $this->app['config']->set('seller.reviewer_ids', [31]);
        self::assertSame(200, $this->http('/admin/seller/applications/'.$id)->getStatusCode());
        $token = $this->app['session.store']->token();
        self::assertSame(422, $this->http('/admin/seller/applications/'.$id.'/decision', 'POST', [
            '_token' => $token, 'decision' => 'approved', 'reviewed_by' => 32,
        ])->getStatusCode(), 'Review audit input remains server-owned.');
        self::assertSame('pending', $this->fixture->rows['seller_application'][$id]['status']);
        self::assertSame(302, $this->http('/admin/seller/applications/'.$id.'/decision', 'POST', [
            '_token' => $token, 'decision' => 'approved',
        ])->getStatusCode());
        self::assertSame('approved', $this->fixture->rows['seller_application'][$id]['status']);
        self::assertSame(31, $this->fixture->rows['seller_application'][$id]['reviewed_by']);
        $this->app['auth']->guard('admin')->forgetUser();
        $this->app['auth']->guard('client')->setUser($client);
        self::assertSame(403, $this->http('/seller/profile')->getStatusCode());
        $this->app['config']->set('seller.activation_enabled', true); // Synthetic process only; permanent configuration remains false.
        self::assertSame(200, $this->http('/seller/profile')->getStatusCode());
        $token = $this->app['session.store']->token();
        self::assertSame(422, $this->http('/seller/profile', 'POST', [
            '_token' => $token, 'store_name' => 'Forged', 'client_id' => 22,
        ])->getStatusCode());
        self::assertSame(302, $this->http('/seller/profile', 'POST', [
            '_token' => $token, 'store_name' => 'Updated Kernel Fictional Shop',
        ])->getStatusCode());
        self::assertSame('Updated Kernel Fictional Shop', array_values($this->fixture->rows['seller_store_profile'])[0]['store_name']);
        $this->app['auth']->guard('client')->forgetUser();
        $this->app['auth']->guard('admin')->setUser($administrator);
        self::assertSame(302, $this->http('/admin/seller/applications/'.$id.'/suspend', 'POST', [
            '_token' => $token, 'reason' => 'Synthetic source suspension',
        ])->getStatusCode());
        self::assertSame('suspended', $this->fixture->rows['seller_application'][$id]['status']);
        $this->app['auth']->guard('admin')->forgetUser(); $this->app['auth']->guard('client')->setUser($client);
        self::assertSame(403, $this->http('/seller/profile')->getStatusCode());
        self::assertSame(['begin', 'commit', 'begin', 'commit', 'begin', 'commit', 'begin', 'commit'], $this->fixture->transactions);
        self::assertFalse((require dirname(__DIR__, 2).'/config/seller.php')['activation_enabled']);
    }

    public function testTwoApprovedKernelSellersIgnoreForeignQueryTargetsInSeparateSyntheticSessions(): void
    {
        $this->startApp('/seller/profile');
        $this->app['config']->set('seller.onboarding_enabled', true);
        $this->app['config']->set('seller.activation_enabled', true);
        $this->fixture->installConnections();
        $audit = ['status' => 'approved', 'reviewed_by' => 31, 'reviewed_at' => '2026-10-25 02:00:00'];
        $this->fixture->addApplication($audit, ['store_name' => 'Kernel owner A private marker']);
        $this->fixture->addApplication($audit + ['id' => 72, 'client_id' => 22], ['store_name' => 'Kernel owner B private marker']);
        self::assertCount(2, $this->fixture->rows['seller_store_profile']);
        $sessions = [];
        foreach ([[11, 22, 72, 82, 'A', 'B'], [22, 11, 71, 81, 'B', 'A']] as [$owner, $foreignOwner, $foreignApplication, $foreignProfile, $label, $foreignLabel]) {
            $this->app['auth']->guard('client')->forgetUser();
            $this->cookies = [];
            $this->app['session.store']->invalidate();
            $this->app['auth']->guard('client')->setUser(Fixtures::client(['id' => $owner, 'password' => 'synthetic-source-hash']));
            foreach (['/seller/application', '/seller/profile'] as $uri) {
                $response = $this->http($uri.'?id='.$foreignProfile.'&client_id='.$foreignOwner.'&seller_application_id='.$foreignApplication);
                self::assertSame(200, $response->getStatusCode());
                $html = (string) $response->getContent();
                self::assertStringContainsString('Kernel owner '.$label.' private marker', $html);
                self::assertStringNotContainsString('Kernel owner '.$foreignLabel.' private marker', $html);
            }
            $sessions[] = $this->app['session.store']->getId();
        }
        self::assertNotSame($sessions[0], $sessions[1], 'The two source-only guard visits must use distinct sessions.');
        self::assertSame([], $this->fixture->transactions);
        self::assertSame('Kernel owner A private marker', $this->fixture->rows['seller_store_profile'][81]['store_name']);
        self::assertSame('Kernel owner B private marker', $this->fixture->rows['seller_store_profile'][82]['store_name']);
    }

    private function http(string $uri, string $method = 'GET', array $input = [])
    {
        $request = Request::create(Stage16DevelopmentProfile::URL.$uri, $method, $input, $this->cookies, [], ['HTTP_ACCEPT' => 'application/json']);
        $kernel = $this->app->make(Kernel::class); $response = $kernel->handle($request); $kernel->terminate($request, $response);
        foreach ($response->headers->getCookies() as $cookie) { $this->cookies[$cookie->getName()] = $cookie->getValue(); }
        return $response;
    }

    private function removeRuntime(string $path): void
    {
        $temporary = str_replace('\\', '/', (string) realpath(sys_get_temp_dir()));
        if (!str_starts_with($this->runtime, $temporary.'/samass-stage18-source-') || !str_starts_with($path.'/', $this->runtime.'/') || is_link($path)) {
            throw new \LogicException('Only this owned synthetic runtime may be removed.');
        }
        foreach (new \FilesystemIterator($path, \FilesystemIterator::SKIP_DOTS) as $entry) {
            if ($entry->isLink()) { throw new \LogicException('Linked synthetic runtime refused.'); }
            $entry->isDir() ? $this->removeRuntime(str_replace('\\', '/', $entry->getPathname())) : unlink($entry->getPathname());
        }
        rmdir($path);
    }
}
