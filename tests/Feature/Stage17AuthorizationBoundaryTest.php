<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Middleware\EnforceMarketplaceRouteBoundary;
use App\Models\Administrator;
use App\Support\Stage16DevelopmentProfile;
use Illuminate\Container\Container;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Bootstrap\HandleExceptions;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\Stage17AuthorizationFixtures as Fixtures;

/** Normal Kernel/real route collection with immutable database denial and mock rows. */
final class Stage17AuthorizationBoundaryTest extends TestCase
{
    private ?Stage16DevelopmentProfile $profile = null;
    private $app = null;
    private $database = null;
    private ?Fixtures $fixture = null;
    private string $runtime = '';

    protected function tearDown(): void
    {
        try {
            if ($this->profile !== null) {
                self::assertSame(0, $this->profile->connectionsVerified, 'No native PDO is permitted.');
                self::assertSame([], $this->database->getConnections());
            }
        } finally {
            HandleExceptions::flushState($this);
            $this->app?->flush();
            $this->profile?->restoreEnvironment();
            $this->fixture?->close();
            Facade::clearResolvedInstances(); Facade::setFacadeApplication(null);
            Model::unsetConnectionResolver(); Container::setInstance(null);
            if ($this->runtime !== '') { $this->removeRuntime($this->runtime); }
        }
    }

    private function startApp(string $uri = '/'): void
    {
        self::assertTrue(defined('STAGE17_SOURCE_ONLY') && STAGE17_SOURCE_ONLY === true);
        self::assertTrue(defined('STAGE16C_SOURCE_ONLY') && STAGE16C_SOURCE_ONLY === true);
        $this->fixture = new Fixtures;
        $directory = sys_get_temp_dir().'/samass-stage17-source-'.bin2hex(random_bytes(12));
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

    public function testEveryRegisteredRouteAndMethodPassesOnlyItsApprovedBoundary(): void
    {
        $this->startApp();
        $public = [
            'AuthentificationController@accueil', 'AuthentificationController@contact',
            'ProduitController@show', 'ProduitController@VoirSuppression', 'ProduitController@boutique',
            'ProduitController@boutique2', 'ProduitController@bouti3', 'ProduitController@boutique3', 'ProduitController@search',
        ];
        $auth = [
            'ClientSessionController' => ['create', 'store', 'destroy', 'account'],
            'AdminSessionController' => ['create', 'store', 'destroy', 'account'],
            'RegisteredClientController' => ['create', 'store'],
            'PasswordResetLinkController' => ['create', 'store'],
            'NewPasswordController' => ['create', 'store'],
            'EmailVerificationController' => ['notice', 'send', 'verify'],
            'ClientRecordController' => ['profile', 'orders', 'order', 'page'],
        ];
        $approved = [];
        foreach ($public as $action) {
            $approved['App\\Http\\Controllers\\'.$action] = in_array($action, ['ProduitController@boutique2', 'ProduitController@search'], true) ? ['POST'] : ['GET', 'HEAD'];
        }
        foreach ($auth as $controller => $methods) {
            foreach ($methods as $method) {
                $approved['App\\Http\\Controllers\\Auth\\'.$controller.'@'.$method] = in_array($method, ['store', 'destroy', 'send'], true) ? ['POST'] : ['GET', 'HEAD'];
            }
        }
        foreach ([
            'Seller\\ApplicationController@show' => ['GET', 'HEAD'],
            'Seller\\ApplicationController@store' => ['POST'],
            'Seller\\StoreProfileController@show' => ['GET', 'HEAD'],
            'Seller\\StoreProfileController@update' => ['POST'],
            'Seller\\ProductController@index' => ['GET', 'HEAD'],
            'Seller\\ProductController@show' => ['GET', 'HEAD'],
            'Seller\\ProductController@create' => ['GET', 'HEAD'],
            'Seller\\ProductController@store' => ['POST'],
            'Seller\\ProductController@edit' => ['GET', 'HEAD'],
            'Seller\\ProductController@update' => ['POST'],
            'Seller\\ProductController@upload' => ['POST'],
            'Seller\\ProductController@removeImage' => ['POST'],
            'Seller\\ProductController@image' => ['GET', 'HEAD'],
            'Seller\\ProductController@stock' => ['POST'],
            'Admin\\ProductReviewController@index' => ['GET', 'HEAD'],
            'Admin\\ProductReviewController@show' => ['GET', 'HEAD'],
            'Admin\\ProductReviewController@image' => ['GET', 'HEAD'],
            'Admin\\SellerReviewController@index' => ['GET', 'HEAD'],
            'Admin\\SellerReviewController@show' => ['GET', 'HEAD'],
            'Admin\\SellerReviewController@decision' => ['POST'],
            'Admin\\SellerReviewController@suspend' => ['POST'],
        ] as $action => $methods) {
            $approved['App\\Http\\Controllers\\'.$action] = $methods;
        }
        $count = $denied = 0;
        self::assertCount(154, $this->app['router']->getRoutes(), '151 application declarations plus three denied package routes stay audited.');
        self::assertTrue($this->app['events']->hasListeners(\Illuminate\Routing\Events\RouteMatched::class));
        foreach ($this->app['router']->getRoutes() as $route) {
            foreach ($route->methods() as $method) {
                $request = Request::create(Stage16DevelopmentProfile::URL.'/synthetic', $method);
                $request->setRouteResolver(static fn () => $route);
                $expected = in_array($method, $approved[$route->getActionName()] ?? [], true);
                try {
                    $this->app['events']->dispatch(new \Illuminate\Routing\Events\RouteMatched($route, $request));
                    self::assertTrue($expected, 'An unreviewed route reached its controller boundary: '.$route->getActionName());
                } catch (HttpException $exception) {
                    self::assertFalse($expected, 'A reviewed route was incorrectly denied: '.$route->getActionName());
                    self::assertSame(403, $exception->getStatusCode()); ++$denied;
                }
                ++$count;
            }
        }
        self::assertGreaterThan(100, $count, 'The full actual route collection must be covered.');
        self::assertGreaterThan(50, $denied, 'Sensitive legacy aliases must remain closed.');
        foreach (['detail_compte', 'client_commande', 'detail_commande_client', 'auth.customer.wishlist', 'auth.customer.addresses', 'auth.customer.password', 'auth.customer.notifications', 'auth.customer.support'] as $name) {
            $route = $this->app['router']->getRoutes()->getByName($name);
            self::assertNotNull($route);
            foreach (['auth.headers', 'auth.foundation', 'auth:client', 'auth.session', 'client.active'] as $middleware) {
                self::assertContains($middleware, $route->gatherMiddleware());
            }
        }
    }

    public function testUnreviewedClosureActionAndWrongMethodsFailClosedEvenWithLegacyRows(): void
    {
        $this->startApp();
        foreach ([['Closure', 'GET'], ['App\\Http\\Controllers\\NewController@store', 'POST'],
            ['App\\Http\\Controllers\\Auth\\ClientRecordController@profile', 'POST'],
            ['App\\Http\\Controllers\\ProduitController@show', 'DELETE']] as [$action, $method]) {
            $route = new Route($method, 'synthetic', ['uses' => $action, 'controller' => $action]);
            $request = Request::create(Stage16DevelopmentProfile::URL.'/synthetic', $method);
            $request->setRouteResolver(static fn () => $route);
            try { (new EnforceMarketplaceRouteBoundary($this->app['router']))->handle($request, static fn () => self::fail('Unknown action executed.')); self::fail('Unknown action permitted.'); }
            catch (HttpException $exception) { self::assertSame(403, $exception->getStatusCode()); }
        }
        $this->app['router']->middleware('web')->get('/stage17-unknown', static fn () => throw new \RuntimeException('Unknown closure executed.'));
        self::assertSame(403, $this->http('/stage17-unknown')->getStatusCode());
        $this->app['router']->get('/stage17-ungrouped', static fn () => throw new \RuntimeException('Ungrouped handler executed.'));
        self::assertSame(403, $this->http('/stage17-ungrouped')->getStatusCode());
    }

    public function testCustomerPresentationRoutesKeepFoundationAndAnonymousDenialBeforePdo(): void
    {
        $this->startApp('/account/wishlist');
        foreach(['wishlist','addresses','password','notifications','support'] as $page) {
            $this->app['config']->set('auth.foundation_enabled',false);
            self::assertSame(503,$this->http('/account/'.$page,'GET',[],true)->getStatusCode());
            $this->app['config']->set('auth.foundation_enabled',true);
            self::assertSame(401,$this->http('/account/'.$page,'GET',[],true)->getStatusCode());
            self::assertContains($this->http('/account/'.$page,'POST',[],true)->getStatusCode(),[403,405,419]);
        }
    }

    public function testCustomerPresentationDoesNotExpandTheStage19ProductReadRuntime(): void
    {
        $this->startApp('/account/wishlist');
        $this->app['config']->set('seller_products.development_read_only',true);
        foreach(['wishlist','addresses','password','notifications','support'] as $page) {
            self::assertSame(403,$this->http('/account/'.$page,'GET',[],true)->getStatusCode());
        }
    }

    public function testKnownControllerAliasesCannotExcludeTheirEffectiveProtections(): void
    {
        $this->startApp();
        foreach (['detail_compte' => ['auth:client', 'auth.session', 'client.active', 'auth.foundation', 'auth.headers',
            \App\Http\Middleware\VerifyCsrfToken::class, \Illuminate\Session\Middleware\StartSession::class,
            \App\Http\Middleware\ForgetLegacyAuthentication::class],
            'accueil' => ['legacy.blocked'],
            'clientPost' => ['throttle:auth.client-login'], 'verification.verify' => ['signed', 'client.verification'],
            'auth.admin-status' => ['auth:admin', 'admin.active']] as $name => $exclusions) {
            $original = $this->app['router']->getRoutes()->getByName($name);
            self::assertNotNull($original);
            foreach ($exclusions as $exclusion) {
                $route = clone $original;
                $route->withoutMiddleware($exclusion);
                $request = Request::create(Stage16DevelopmentProfile::URL.'/synthetic', $route->methods()[0]);
                $request->setRouteResolver(static fn () => $route);
                try { (new EnforceMarketplaceRouteBoundary($this->app['router']))->handle($request, static fn () => self::fail('Excluded protection accepted.')); self::fail('Known alias bypass accepted.'); }
                catch (HttpException $exception) { self::assertSame(403, $exception->getStatusCode()); }
            }
        }
    }

    public function testNativeRouteMatchedGateCannotBeSkippedByDisablingMiddleware(): void
    {
        $this->startApp('/client');
        $this->app->instance('middleware.disable', true);
        self::assertSame(403, $this->http('/client')->getStatusCode());
    }

    public function testKnownActionsCannotBeExposedByAliasesMissingTheirWebProtections(): void
    {
        $this->startApp();
        $this->app['router']->post('/stage17-unsafe-known-login', [\App\Http\Controllers\Auth\ClientSessionController::class, 'store']);
        $this->app['router']->middleware('api')->get('/stage17-unsafe-known-profile', [\App\Http\Controllers\Auth\ClientRecordController::class, 'profile']);
        self::assertSame(403, $this->http('/stage17-unsafe-known-login', 'POST')->getStatusCode());
        self::assertSame(403, $this->http('/stage17-unsafe-known-profile')->getStatusCode());
    }

    public function testUnavailableFoundationStopsBeforeAnyNativeIdentityRead(): void
    {
        $this->startApp('/detail_compte');
        $this->app['config']->set('auth.foundation_enabled', false);
        self::assertSame(503, $this->http('/detail_compte', 'GET', [], true)->getStatusCode());
    }

    public static function closedRequests(): iterable
    {
        foreach (['/liste_client', '/liste_commande', '/liste_transaction', '/Permission/1', '/Photos/1',
            '/Informations/1', '/Categories/1', '/clear-cache', '/transaction/status/fictional', '/api/user', '/mes-publications', '/_ignition/health-check'] as $uri) {
            yield $uri => [$uri, 'GET'];
        }
        foreach (['/permissionPost/1', '/nouveau_fouPost', '/nouveau_photoPost/1', '/SupprimerprouPost',
            '/create-payment-intent', '/traitcommandePost', '/savePost', '/_ignition/execute-solution', '/_ignition/update-config'] as $uri) { yield $uri => [$uri, 'POST']; }
    }

    #[DataProvider('closedRequests')]
    public function testActualKernelBlocksSensitiveAliasesBeforeDatabaseOrHandler(string $uri, string $method): void
    {
        $this->startApp($uri);
        $response = $this->http($uri, $method, ['id' => 22, 'client_id' => 22, 'roles' => 999], true);
        self::assertContains($response->getStatusCode(), [403, 419], 'CSRF or authorization must stop the sensitive request.');
        self::assertStringNotContainsString('SQLSTATE', (string) $response->getContent());
        self::assertStringNotContainsString('stack', strtolower((string) $response->getContent()));
    }

    public function testAnonymousPrivateReadsAndAdministratorGuardDoNotBecomeCustomerAuthority(): void
    {
        $this->startApp('/detail_compte');
        foreach (['/detail_compte', '/client_commande', '/detail_commande_client/81'] as $uri) {
            self::assertSame(401, $this->http($uri, 'GET', [], true)->getStatusCode());
        }
        $admin = (new Administrator)->forceFill(['id' => 11, 'auth_enabled' => true]);
        $this->app['auth']->guard('admin')->setUser($admin);
        self::assertSame(401, $this->http('/client_commande', 'GET', [], true)->getStatusCode());
        self::assertTrue(Gate::forUser($admin)->allows('view-own-administrator-status'));
        self::assertFalse(Gate::forUser(Fixtures::client())->allows('view-own-administrator-status'));
        foreach (['products', 'categories', 'information', 'customers', 'orders', 'transactions', 'permissions', 'uploads'] as $area) {
            self::assertFalse(Gate::forUser($admin)->allows('manage-marketplace-'.$area));
        }
        self::assertFalse(Gate::forUser($admin)->allows('activate-marketplace-sellers'));
    }

    public static function accountStatuses(): iterable
    {
        yield 'pending' => ['pending', null, 302];
        yield 'active-unverified' => ['active', null, 403];
        yield 'suspended' => ['suspended', '2026-10-25 01:00:00', 403];
    }

    #[DataProvider('accountStatuses')]
    public function testNormalKernelRejectsIneligibleCustomerSessions(string $status, ?string $verified, int $expected): void
    {
        $this->startApp('/client_commande');
        $client = Fixtures::client(['auth_status' => $status, 'email_verified_at' => $verified, 'password' => 'synthetic-unusable-source-hash']);
        $this->app['auth']->guard('client')->setUser($client);
        self::assertSame($expected, $this->http('/client_commande')->getStatusCode());
    }

    public static function publicPages(): iterable
    {
        foreach (['en', 'fr'] as $locale) {
            foreach (['/', '/boutique', '/produits/1'] as $uri) { yield $locale.$uri => [$locale, $uri]; }
        }
    }

    #[DataProvider('publicPages')]
    public function testNormalKernelRendersExistingPublicStorefrontWithMockRows(string $locale, string $uri): void
    {
        $uri = ($locale === 'fr' ? '/fr' : '').$uri;
        $this->startApp($uri);
        $this->mockStorefront($locale);
        $response = $this->http($uri);
        self::assertSame(200, $response->getStatusCode());
        $html = (string) $response->getContent();
        self::assertSame($locale, $this->app->getLocale());
        self::assertStringContainsString('Samass Market', $html);
        self::assertStringContainsString($locale === 'fr' ? 'Cabas en toile' : 'Canvas Bag', $html);
        self::assertStringContainsString('assets/images/storefront-placeholder.svg', $html);
        self::assertStringContainsString('lang="fr"', $html);
        self::assertStringContainsString('lang="en"', $html);
        self::assertStringNotContainsString('stage17-private-marker', $html);
    }

    public function testOrderDetailViewHandlesEmptyAndMissingProductDataWithoutQueryingOtherOrders(): void
    {
        $this->startApp();
        $this->mockStorefront('en');
        foreach ([[], [(object) ['id' => 1, 'produit_id' => 999, 'qte' => 2]]] as $lines) {
            $before = count($this->fixture->queries);
            $html = $this->app['view']->make('commande_details_client', [
                'deta' => collect($lines), 'productsById' => collect(), 'tot' => 0, 'idcmde' => '81', 'idcli' => '11',
                'errors' => new \Illuminate\Support\ViewErrorBag,
            ])->render();
            self::assertStringContainsString('FCFA', $html);
            self::assertStringNotContainsString('stage17-private-marker', $html);
            foreach (array_slice($this->fixture->queries, $before) as $query) {
                self::assertStringNotContainsString('ligne_commande', $query['sql']);
                self::assertStringNotContainsString('commande`', $query['sql']);
                self::assertStringNotContainsString('produit`', $query['sql']);
            }
        }
    }

    public function testNormalKernelVerifiedOwnerReadsOnlyOwnProfileOrdersAndDetail(): void
    {
        $this->startApp('/detail_compte');
        $this->mockStorefront('en');
        $actor = Fixtures::client(['password' => 'synthetic-unusable-source-hash', 'prenom' => 'Owned Customer', 'adresse' => 'Fictional']);
        $this->app['auth']->guard('client')->setUser($actor);
        $this->fixture->queries(static function ($sql, $bindings) use ($actor): array {
            if (str_contains($sql, 'from `information`')) {
                return [(object) ['id' => 1, 'adresse' => 'Fictional', 'telephone1' => null, 'telephone2' => null,
                    'email' => 'stage17@example.test', 'logo' => null]];
            }
            if (str_contains($sql, 'from `client`')) {
                self::assertSame(['11'], $bindings);

                return [(object) $actor->getAttributes()];
            }
            if (str_contains($sql, 'from `commande`')) {
                self::assertStringContainsString('`client_id` = ?', $sql);
                self::assertSame('11', $bindings[0]);
                if (($bindings[1] ?? null) === '82') { return []; }

                return [(object) ['id' => 81, 'client_id' => 11, 'reference' => 'Owned fictional order',
                    'datecmde' => '2026-10-25', 'etat' => 'En cours', 'etat1' => 'Non traitée', 'montant' => '12.30']];
            }
            if (str_contains($sql, 'from `ligne_commande`')) {
                self::assertStringContainsString('`commande_id` = ? and `client_id` = ?', $sql);
                self::assertSame(['81', '11'], $bindings);

                return [(object) ['id' => 1, 'client_id' => 11, 'commande_id' => 81, 'produit_id' => 7, 'qte' => 2, 'somligne' => '12.30']];
            }
            self::assertStringContainsString('from `produit`', $sql);
            self::assertSame(['7'], $bindings);

            return [(object) ['id' => 7, 'designation' => 'Owned fictional product', 'prix' => '12.30']];
        });
        foreach (['/detail_compte?id=22&client_id=22' => 'Owned Customer', '/client_commande?client_id=22' => 'Owned fictional order',
            '/detail_commande_client/81?client_id=22' => 'Owned fictional product'] as $uri => $visible) {
            $response = $this->http($uri);
            self::assertSame(200, $response->getStatusCode());
            self::assertStringContainsString($visible, (string) $response->getContent());
        }
        $before = count($this->fixture->queries);
        self::assertSame(404, $this->http('/detail_commande_client/82')->getStatusCode());
        self::assertCount($before + 1, $this->fixture->queries, 'Foreign order must stop before child or layout queries.');
        self::assertSame(404, $this->http('/detail_commande_client/01')->getStatusCode());
        self::assertCount($before + 1, $this->fixture->queries);
    }

    private function mockStorefront(string $locale): void
    {
        $schema = \Mockery::mock();
        $schema->shouldReceive('hasTable')->with('information')->andReturn(true);
        Schema::swap($schema);
        $this->fixture->queries(static function ($sql, $bindings) use ($locale): array {
            if (str_contains($sql, 'from `information`')) {
                return [(object) ['id' => 1, 'adresse' => 'Fictional marketplace', 'telephone1' => null, 'telephone2' => null,
                    'email' => 'stage17@example.test', 'slogan' => 'Fictional demonstration', 'nom_logo' => null, 'logo' => null]];
            }
            if (str_contains($sql, 'from `categorie`')) { return [(object) ['id' => 1, 'libelle' => $locale === 'fr' ? 'Sacs' : 'Bags', 'image_categorie' => null]]; }
            if (str_contains($sql, 'from `seller`')) { return []; } // Before its published-product subquery.
            if (str_contains($sql, 'from `produit`')) {
                if (str_contains($sql, 'count(*)')) { return [(object) ['aggregate' => 1]]; }

                return [(object) ['id' => 1, 'designation' => $locale === 'fr' ? 'Cabas en toile' : 'Canvas Bag',
                    'description' => 'Fictional description', 'image_produit' => null, 'categorie_id' => 1,
                    'prix' => '15000.00', 'etat_pub' => 'Publié', 'dispo' => 'Oui', 'dateent' => '2026-10-25', 'statent' => 'Nouveau', 'etat_dispo' => 'Vente']];
            }
            if (str_contains($sql, 'from `client`') || str_contains($sql, 'from `seller`') || str_contains($sql, 'from `similaire`')) { return []; }
            throw new \RuntimeException('Unreviewed synthetic storefront query.');
        });
    }

    private function http(string $uri, string $method = 'GET', array $input = [], bool $json = false)
    {
        $request = Request::create(Stage16DevelopmentProfile::URL.$uri, $method, $input, [], [], $json ? ['HTTP_ACCEPT' => 'application/json'] : []);
        $kernel = $this->app->make(Kernel::class);
        $response = $kernel->handle($request);
        $kernel->terminate($request, $response);

        return $response;
    }

    private function removeRuntime(string $path): void
    {
        $temporary = str_replace('\\', '/', (string) realpath(sys_get_temp_dir()));
        if (!str_starts_with($this->runtime, $temporary.'/samass-stage17-source-') || !str_starts_with($path.'/', $this->runtime.'/') || is_link($path)) {
            throw new \LogicException('Only this owned synthetic runtime may be removed.');
        }
        foreach (new \FilesystemIterator($path, \FilesystemIterator::SKIP_DOTS) as $entry) {
            if ($entry->isLink()) { throw new \LogicException('Linked synthetic runtime refused.'); }
            $entry->isDir() ? $this->removeRuntime(str_replace('\\', '/', $entry->getPathname())) : unlink($entry->getPathname());
        }
        rmdir($path);
    }
}
