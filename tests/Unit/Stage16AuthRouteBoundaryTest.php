<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Middleware\AuthenticationResponseHeaders;
use App\Http\Middleware\DenyLegacyBusinessAccess;
use App\Http\Middleware\EnsureAuthenticationFoundationAvailable;
use App\Http\Middleware\ForgetLegacyAuthentication;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\Stage16AuthFixtures;

/** Route declarations and middleware only: no application or route dispatch. */
final class Stage16AuthRouteBoundaryTest extends TestCase
{
    private Stage16AuthFixtures $fx;

    protected function setUp(): void
    {
        $this->fx = new Stage16AuthFixtures;
    }

    protected function tearDown(): void
    {
        $this->fx->close();
    }

    public static function falseGateValues(): iterable
    {
        foreach ([false, null, 0, 1, 'true', 'false', '1', []] as $value) {
            yield get_debug_type($value).'-'.json_encode($value) => [$value];
        }
    }

    #[DataProvider('falseGateValues')]
    public function testUnapprovedFoundationCannotResolveAuthDatabaseOrRunNext(mixed $value): void
    {
        $this->fx->app['config']->set('auth.foundation_enabled', $value);
        $this->fx->app->bind('auth', static fn () => throw new \RuntimeException('Auth resolution before gate.'));
        try {
            (new EnsureAuthenticationFoundationAvailable)->handle($this->fx->request(), static fn () => self::fail('Unavailable foundation reached handler.'));
            self::fail('Unavailable foundation was accepted.');
        } catch (HttpException $exception) {
            self::assertSame(503, $exception->getStatusCode());
        }
        self::assertFalse($this->fx->app->resolved('auth'));
        self::assertFalse($this->fx->app->resolved('db'));
    }

    public function testExplicitBooleanGatePassesInMemoryOnly(): void
    {
        self::assertSame('approved-memory-next', (new EnsureAuthenticationFoundationAvailable)->handle($this->fx->request(), static fn () => 'approved-memory-next'));
    }

    public static function blockedActions(): iterable
    {
        foreach ([
            'AuthentificationController@reset', 'AuthentificationController@resetpass', 'AuthentificationController@verifier',
            'AuthentificationController@confirmpost', 'AuthentificationController@Connecter', 'AuthentificationController@Connecterclient',
            'AuthentificationController@Conclient', 'AuthentificationController@somptesave', 'AuthentificationController@detclt',
            'PermissionController@enre', 'PermissionController@mod', 'PermissionController@suppper',
            'FournisseurController@enregistrer', 'FournisseurController@valider', 'PaymentController@createPaymentIntent',
            'PaymentController@succes', 'PaymentController@callback', 'ProduitController@supprimer',
        ] as $action) {
            foreach (['GET', 'POST'] as $method) {
                yield $action.' '.$method => ['App\\Http\\Controllers\\'.$action, $method];
            }
        }
        yield 'new controller fail closed' => ['App\\Http\\Controllers\\UnreviewedController@store', 'POST'];
        yield 'closure fail closed' => ['Closure', 'GET'];
        yield 'public action wrong method' => ['App\\Http\\Controllers\\AuthentificationController@accueil', 'POST'];
    }

    #[DataProvider('blockedActions')]
    public function testLegacyBoundaryDeniesActionsRegardlessOfStaleRowSession(string $action, string $method): void
    {
        $request = $this->routedRequest($action, $method);
        $this->fx->session->put(['user' => ['id' => 1, 'role' => 'admin'], 'client' => ['id' => 1, 'profil' => 'Vendeur']]);
        try {
            (new DenyLegacyBusinessAccess)->handle($request, static fn () => self::fail('Blocked legacy handler reached.'));
            self::fail('Unsafe legacy action accepted.');
        } catch (HttpException $exception) {
            self::assertSame(403, $exception->getStatusCode());
        }
    }

    public function testGuestAllowlistPreservesOnlyReviewedActionMethods(): void
    {
        foreach (DenyLegacyBusinessAccess::PUBLIC_ACTIONS as $action => $methods) {
            foreach ($methods as $method) {
                self::assertSame('public', (new DenyLegacyBusinessAccess)->handle($this->routedRequest($action, $method), static fn () => 'public'));
            }
        }
        self::assertArrayNotHasKey('App\\Http\\Controllers\\PaymentController@succes', DenyLegacyBusinessAccess::PUBLIC_ACTIONS);
        self::assertArrayNotHasKey('App\\Http\\Controllers\\AuthentificationController@resetpass', DenyLegacyBusinessAccess::PUBLIC_ACTIONS);
    }

    private function routedRequest(string $action, string $method): Request
    {
        $request = $this->fx->request([], $method, 'https://stage16.test/synthetic');
        $route = new Route($method, 'synthetic', ['uses' => $action, 'controller' => $action]);
        $route->setContainer($this->fx->app);
        $request->setRouteResolver(static fn () => $route);

        return $request;
    }

    public function testLegacySessionRowsAreRemovedBeforeNextMiddleware(): void
    {
        $this->fx->session->put(['client' => ['id' => 1], 'user' => ['id' => 1], 'cart-label' => 'preserved']);
        (new ForgetLegacyAuthentication)->handle($this->fx->request(), function () {
            self::assertFalse($this->fx->session->has('client'));
            self::assertFalse($this->fx->session->has('user'));
            self::assertSame('preserved', $this->fx->session->get('cart-label'));

            return new Response('ok');
        });
    }

    public function testAuthenticationResponsesCannotCacheOrReferTokensToExternalOrigins(): void
    {
        $request = $this->routedRequest('App\\Http\\Controllers\\Auth\\ClientSessionController@store', 'POST');
        $response = (new AuthenticationResponseHeaders)->handle($request, static fn () => new Response('synthetic'));
        self::assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        self::assertSame('no-referrer', $response->headers->get('Referrer-Policy'));
        self::assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $csp = $response->headers->get('Content-Security-Policy');
        self::assertStringContainsString("form-action 'self'", $csp);
        self::assertStringContainsString("connect-src 'self'", $csp);
        self::assertStringContainsString("frame-ancestors 'none'", $csp);
        self::assertStringContainsString("object-src 'none'", $csp);
    }

    public function testSourceConfigurationUsesTwoProvidersAndOneClientBrokerOnly(): void
    {
        $config = require dirname(__DIR__, 2).'/config/auth.php';
        self::assertSame(['client', 'admin'], array_keys($config['guards']));
        self::assertSame('client', $config['defaults']['guard']);
        self::assertSame(['driver' => 'session', 'provider' => 'clients'], $config['guards']['client']);
        self::assertSame(['driver' => 'session', 'provider' => 'administrators'], $config['guards']['admin']);
        self::assertSame(\App\Models\Client::class, $config['providers']['clients']['model']);
        self::assertSame(\App\Models\Administrator::class, $config['providers']['administrators']['model']);
        self::assertSame(['clients'], array_keys($config['passwords']));
        self::assertSame('client_password_reset_tokens', $config['passwords']['clients']['table']);
        self::assertSame(60, $config['passwords']['clients']['expire']);
        self::assertSame(60, $config['passwords']['clients']['throttle']);
        self::assertSame(60, $config['verification']['expire']);
    }

    public function testKernelRetainsCsrfAndPurgesLegacyAuthorityBeforeSensitiveRoutes(): void
    {
        $properties = (new \ReflectionClass(\App\Http\Kernel::class))->getDefaultProperties();
        $web = $properties['middlewareGroups']['web'];
        self::assertContains(\App\Http\Middleware\VerifyCsrfToken::class, $web);
        self::assertContains(\App\Http\Middleware\ForgetLegacyAuthentication::class, $web);
        self::assertLessThan(array_search(\App\Http\Middleware\VerifyCsrfToken::class, $web, true), array_search(\App\Http\Middleware\ForgetLegacyAuthentication::class, $web, true));
        self::assertSame(EnsureAuthenticationFoundationAvailable::class, $properties['routeMiddleware']['auth.foundation']);
        self::assertSame(DenyLegacyBusinessAccess::class, $properties['routeMiddleware']['legacy.blocked']);
        $handler = (new \ReflectionClass(\App\Exceptions\Handler::class))->getDefaultProperties();
        foreach (['password', 'password_confirmation', 'token', 'current_password', 'oldpassword', 'code'] as $secret) {
            self::assertContains($secret, $handler['dontFlash']);
        }
    }

    public static function rateLimitedFlows(): iterable
    {
        yield 'client login' => ['auth.client-login', 'email', 5];
        yield 'administrator login' => ['auth.admin-login', 'login', 5];
        yield 'registration' => ['auth.register', 'email', 3];
        yield 'recovery' => ['auth.recovery', 'email', 3];
        yield 'reset' => ['auth.reset', 'email', 5];
        yield 'verification' => ['auth.verify', null, 6];
    }

    #[DataProvider('rateLimitedFlows')]
    public function testRealNamedThrottleRejectsExcessAttemptsAndExpires(string $name, ?string $field, int $allowed): void
    {
        if ($field !== null) {
            $this->fx->mockCollationWeights();
        }
        (new \App\Providers\AuthServiceProvider($this->fx->app))->boot();
        $limiter = $this->fx->app[\Illuminate\Cache\RateLimiter::class];
        $request = $this->fx->request($field === null ? [] : [$field => 'Customer@Example.Test']);
        $limits = $limiter->limiter($name)($request);
        self::assertCount(2, $limits, 'Independent IP and normalized identity limits.');
        foreach ($limits as $limit) {
            self::assertStringNotContainsString('Customer@Example.Test', $limit->key);
            self::assertStringNotContainsString('127.0.0.1', $limit->key);
        }
        $middleware = new \Illuminate\Routing\Middleware\ThrottleRequests($limiter);
        for ($attempt = 0; $attempt < $allowed; $attempt++) {
            self::assertSame(200, $middleware->handle($request, static fn () => new Response('synthetic'), $name)->getStatusCode());
        }
        try {
            $middleware->handle($request, static fn () => self::fail('Throttled handler executed.'), $name);
            self::fail('Authentication throttle did not reject excess attempt.');
        } catch (\Illuminate\Http\Exceptions\ThrottleRequestsException $exception) {
            self::assertSame(429, $exception->getStatusCode());
            self::assertGreaterThan(0, $exception->getHeaders()['Retry-After']);
        }
        \Illuminate\Support\Carbon::setTestNow(\Illuminate\Support\Carbon::now()->addSeconds(61));
        try {
            self::assertSame(200, $middleware->handle($request, static fn () => new Response('synthetic'), $name)->getStatusCode());
        } finally {
            \Illuminate\Support\Carbon::setTestNow();
        }
    }

    public function testThrottleIdentityNormalizationAndIpLimitCannotBeBypassedByChangingEmail(): void
    {
        $this->fx->mockCollationWeights();
        (new \App\Providers\AuthServiceProvider($this->fx->app))->boot();
        $limiter = $this->fx->app[\Illuminate\Cache\RateLimiter::class];
        $factory = $limiter->limiter('auth.client-login');
        $first = $factory($this->fx->request(['email' => ' Customer@Example.Test ']));
        $normalized = $factory($this->fx->request(['email' => 'customer@example.test']));
        self::assertSame($first[1]->key, $normalized[1]->key);
        $other = $factory($this->fx->request(['email' => 'other@example.test']));
        self::assertSame($first[0]->key, $other[0]->key);
        self::assertNotSame($first[1]->key, $other[1]->key);
        $middleware = new \Illuminate\Routing\Middleware\ThrottleRequests($limiter);
        for ($attempt = 0; $attempt < 20; $attempt++) {
            $middleware->handle($this->fx->request(['email' => 'synthetic'.$attempt.'@example.test']), static fn () => new Response('ok'), 'auth.client-login');
        }
        $this->expectException(\Illuminate\Http\Exceptions\ThrottleRequestsException::class);
        $middleware->handle($this->fx->request(['email' => 'fresh@example.test']), static fn () => self::fail('IP throttle bypass.'), 'auth.client-login');
    }

    private function routes(string $locale = ''): \Illuminate\Routing\Router
    {
        if (!class_exists('LaravelLocalization', false)) {
            class_alias(\Mcamara\LaravelLocalization\Facades\LaravelLocalization::class, 'LaravelLocalization');
        }
        $localizer = \Mockery::mock();
        $localizer->shouldReceive('setLocale')->andReturn($locale);
        \Mcamara\LaravelLocalization\Facades\LaravelLocalization::swap($localizer);
        $router = new \Illuminate\Routing\Router($this->fx->app['events'], $this->fx->app);
        $application = \Mockery::mock(\Illuminate\Contracts\Foundation\Application::class);
        // Only constructor synchronization runs; handle/bootstrap never runs.
        new \App\Http\Kernel($application, $router);
        $this->fx->app->instance('router', $router);
        \Illuminate\Support\Facades\Route::swap($router);
        $router->group(['namespace' => 'App\\Http\\Controllers', 'middleware' => 'web'], static function (): void {
            require dirname(__DIR__, 2).'/routes/web.php';
        });
        $router->getRoutes()->refreshNameLookups();

        return $router;
    }

    public function testActualEnglishFrenchRouteDefinitionsKeepGuardsStatusCsrfAndLegacyBoundaries(): void
    {
        foreach (['', 'fr'] as $locale) {
            $router = $this->routes($locale);
            $collection = $router->getRoutes();
            $names = [];
            foreach ($collection as $route) {
                $middleware = $route->gatherMiddleware();
                self::assertContains('web', $middleware);
                $name = $route->getName();
                if ($name !== null) {
                    self::assertNotContains($name, $names, 'No shadowed authentication/legacy route names.');
                    $names[] = $name;
                }
                if (str_starts_with($route->getActionName(), 'App\\Http\\Controllers\\Auth\\')) {
                    self::assertContains('auth.headers', $middleware);
                    if (in_array('POST', $route->methods(), true) || str_starts_with((string) $name, 'verification.') || in_array($name, ['auth.account', 'auth.admin-status'], true)) {
                        self::assertContains('auth.foundation', $middleware, (string) $name);
                    }
                } elseif (isset(\App\Http\Middleware\EnforceMarketplaceRouteBoundary::SELLER_ACTIONS[$route->getActionName()])) {
                    foreach (['auth.headers', 'auth.foundation', 'seller.onboarding', 'auth.session'] as $required) {
                        self::assertContains($required, $middleware, (string) $name);
                    }
                    $admin = str_starts_with((string) $name, 'admin.seller-applications.');
                    self::assertContains($admin ? 'auth:admin' : 'auth:client', $middleware);
                    self::assertContains($admin ? 'admin.active' : 'client.active', $middleware);
                    if ($admin) { self::assertContains('can:review-seller-applications', $middleware); }
                } else {
                    self::assertContains('legacy.blocked', $middleware, (string) $name);
                }
            }
            foreach (['client', 'login_client', 'Login', 'register', 'password.request', 'password.reset', 'accueil', 'boutique', 'articles-par-categorie2', 'produit.show', 'Produits'] as $name) {
                self::assertNotNull($collection->getByName($name), $name);
            }
            foreach (['Deconnexion', 'Deconnexion_client'] as $name) {
                self::assertSame(['POST'], $collection->getByName($name)->methods());
            }
            self::assertContains('auth:client', $collection->getByName('auth.account')->gatherMiddleware());
            self::assertContains('client.active', $collection->getByName('auth.account')->gatherMiddleware());
            self::assertContains('auth:admin', $collection->getByName('auth.admin-status')->gatherMiddleware());
            self::assertContains('admin.active', $collection->getByName('auth.admin-status')->gatherMiddleware());
            $verification = $collection->getByName('verification.verify')->gatherMiddleware();
            foreach (['auth:client', 'auth.session', 'client.verification', 'signed', 'throttle:auth.verify'] as $middleware) {
                self::assertContains($middleware, $verification);
            }
            foreach (['clientPost' => 'auth.client-login', 'loginclientPost' => 'auth.client-login', 'loginPost' => 'auth.admin-login', 'registerPost' => 'auth.register', 'password.email' => 'auth.recovery', 'password.store' => 'auth.reset'] as $name => $limiter) {
                self::assertContains('throttle:'.$limiter, $collection->getByName($name)->gatherMiddleware());
            }
            $prefix = $locale === '' ? '' : '/'.$locale;
            self::assertSame('client', $collection->match(Request::create('https://stage16.test'.$prefix.'/client'))->getName());
            self::assertSame('loginPost', $collection->match(Request::create('https://stage16.test'.$prefix.'/loginPost', 'POST'))->getName());
            self::assertContains('legacy.blocked', $collection->match(Request::create('https://stage16.test'.$prefix.'/resetPost/11', 'POST'))->gatherMiddleware());
        }
    }

    public function testRealKernelPrioritySortKeepsFoundationGateBeforeAnyGuard(): void
    {
        $router = $this->routes();
        foreach (['auth.account', 'auth.admin-status', 'verification.verify'] as $name) {
            $route = $router->getRoutes()->getByName($name);
            $sorted = $router->gatherRouteMiddleware($route);
            $gate = array_search(EnsureAuthenticationFoundationAvailable::class, $sorted, true);
            $guard = array_search(\App\Http\Middleware\Authenticate::class.':'.($name === 'auth.admin-status' ? 'admin' : 'client'), $sorted, true);
            self::assertIsInt($gate);
            self::assertIsInt($guard);
            self::assertLessThan($guard, $gate, $name.' must fail before auth/DB resolution.');
            $csrf = array_search(\App\Http\Middleware\VerifyCsrfToken::class, $sorted, true);
            $headers = array_search(AuthenticationResponseHeaders::class, $sorted, true);
            self::assertIsInt($csrf);
            self::assertIsInt($headers);
            self::assertLessThan($csrf, $headers, 'Headers must surround CSRF failures.');
        }
    }

    public static function privateFailures(): iterable
    {
        yield 'csrf' => [new \Illuminate\Session\TokenMismatchException('synthetic-token-do-not-echo'), 419];
        yield 'foundation unavailable' => [new HttpException(503, 'synthetic-token-do-not-echo'), 503];
        yield 'throttled' => [new \Illuminate\Http\Exceptions\ThrottleRequestsException('synthetic-token-do-not-echo', null, ['Retry-After' => 60]), 429];
        yield 'storage failure' => [new \RuntimeException('SQL synthetic-token-do-not-echo'), 503];
    }

    #[DataProvider('privateFailures')]
    public function testAuthenticationFailuresRenderPrivateSafeBodyWithoutLogging(\Throwable $failure, int $status): void
    {
        $request = $this->routedRequest('App\\Http\\Controllers\\Auth\\NewPasswordController@store', 'POST');
        $logCalls = $viewCalls = 0;
        $response = $this->routingPipeline($request, [new AuthenticationResponseHeaders], static fn () => throw $failure, $logCalls, $viewCalls);
        $this->assertPrivatePipelineResponse($response, $status, $logCalls, $viewCalls);
        self::assertStringNotContainsString('synthetic-token-do-not-echo', $response->getContent());
    }

    public function testNativeValidationRenderingDoesNotFlashPasswordResetOrLegacySecrets(): void
    {
        $handler = new \App\Exceptions\Handler($this->fx->app);
        $this->fx->app->instance(\Illuminate\Contracts\Debug\ExceptionHandler::class, $handler);
        $request = $this->routedRequest('App\\Http\\Controllers\\Auth\\NewPasswordController@store', 'POST');
        $request->merge(['email' => 'synthetic@example.test', 'password' => 'synthetic-secret', 'password_confirmation' => 'synthetic-secret', 'token' => 'synthetic-token', 'oldpassword' => 'synthetic-legacy', 'code' => 'synthetic-code']);
        $exception = \Illuminate\Validation\ValidationException::withMessages(['password' => 'auth.failed']);
        $response = (new AuthenticationResponseHeaders)->handle($request, static fn () => throw $exception);
        self::assertSame(302, $response->getStatusCode());
        self::assertSame(['email' => 'synthetic@example.test'], $this->fx->session->getOldInput());
        self::assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }

    public static function closedLegacyMethods(): iterable
    {
        foreach (['resetpass', 'reset', 'verifier', 'pass', 'somptesave', 'confirm', 'confirmpost', 'enregistrerclient', 'login', 'loginclient', 'logclient', 'reg', 'Connecter', 'Connecterclient', 'Conclient', 'deconnecter', 'deconnecterclt'] as $method) {
            yield 'legacy auth '.$method => [\App\Http\Controllers\AuthentificationController::class, $method];
        }
        foreach (['enregistrer', 'valider'] as $method) {
            yield 'shared seller password '.$method => [\App\Http\Controllers\FournisseurController::class, $method];
        }
    }

    #[DataProvider('closedLegacyMethods')]
    public function testLegacyHandlersAlsoDenyDirectInvocationBeforeAnyDatabase(string $controller, string $method): void
    {
        $reflection = new \ReflectionMethod($controller, $method);
        $arguments = [];
        foreach ($reflection->getParameters() as $parameter) {
            $arguments[] = (string) $parameter->getType() === Request::class ? $this->fx->request(['id' => 11, 'password' => 'synthetic', 'code' => 'synthetic']) : 11;
        }
        try {
            $reflection->invokeArgs(new $controller, $arguments);
            self::fail('Legacy password/identity handler remained executable.');
        } catch (HttpException $exception) {
            self::assertSame(403, $exception->getStatusCode());
        }
        self::assertFalse($this->fx->app->resolved('db'));
        self::assertFalse($this->fx->session->has('client'));
        self::assertFalse($this->fx->session->has('user'));
    }

    public function testLegacyApiIdentityAndCacheMutationClosuresAreHardDenied(): void
    {
        $router = $this->routes();
        $cache = $router->getRoutes()->match(Request::create('https://stage16.test/clear-cache'));
        try {
            ($cache->getAction('uses'))();
            self::fail('Web cache mutation remains executable.');
        } catch (HttpException $exception) {
            self::assertSame(403, $exception->getStatusCode());
        }
        $router->group(['prefix' => 'api'], static function (): void {
            require dirname(__DIR__, 2).'/routes/api.php';
        });
        $api = $router->getRoutes()->match(Request::create('https://stage16.test/api/user'));
        try {
            ($api->getAction('uses'))();
            self::fail('Legacy API scaffold identity remains executable.');
        } catch (HttpException $exception) {
            self::assertSame(403, $exception->getStatusCode());
        }
        self::assertFalse($this->fx->app->resolved('db'));
    }

    public function testActualAuthenticationViewComposerNeverReadsBusinessSchema(): void
    {
        $composer = null;
        $views = \Mockery::mock(\Illuminate\Contracts\View\Factory::class);
        $views->shouldReceive('composer')->once()->with('*', \Mockery::type(\Closure::class))->andReturnUsing(function ($pattern, $callback) use (&$composer) { $composer = $callback; });
        $views->shouldNotReceive('share');
        \Illuminate\Support\Facades\View::swap($views);
        $schema = \Mockery::mock();
        $schema->shouldNotReceive('hasTable');
        \Illuminate\Support\Facades\Schema::swap($schema);
        // Call this provider method in the in-memory container, never register or
        // boot an Application. ProductHelper contains function declarations only.
        (new \App\Providers\AppServiceProvider($this->fx->app))->boot();
        self::assertInstanceOf(\Closure::class, $composer);
        foreach (['layout', 'client-login', 'admin-login', 'register', 'forgot-password', 'reset-password', 'verify-email', 'account', 'admin-status'] as $name) {
            $view = new class('auth.stage16.'.$name) {
                public function __construct(private string $viewName) {}
                public function name(): string { return $this->viewName; }
            };
            $composer($view);
        }
        self::assertFalse($this->fx->app->resolved('db'));
        self::assertFalse($this->fx->app->resolved('mailer'));
    }

    private function privateHandler(int &$logCalls, int &$viewCalls): void
    {
        $logger = \Mockery::mock(\Psr\Log\LoggerInterface::class);
        $logger->shouldReceive('emergency', 'alert', 'critical', 'error', 'warning', 'notice', 'info', 'debug', 'log')
            ->andReturnUsing(function () use (&$logCalls): void { $logCalls++; });
        $this->fx->app->instance(\Psr\Log\LoggerInterface::class, $logger);
        $this->fx->app->bind('view', function () use (&$viewCalls): never {
            $viewCalls++;
            throw new \RuntimeException('Business views forbidden in authentication failure rendering.');
        });
        $this->fx->app->instance(\Illuminate\Contracts\Debug\ExceptionHandler::class, new \App\Exceptions\Handler($this->fx->app));
    }

    private function routingPipeline(Request $request, array $pipes, \Closure $destination, int &$logCalls, int &$viewCalls): Response
    {
        $this->privateHandler($logCalls, $viewCalls);

        // The routing pipeline calls report/render for each inner slice before
        // an outer middleware's catch sees the exception. Use the real pipeline
        // and project handler; direct middleware invocation cannot prove this.
        return (new \Illuminate\Routing\Pipeline($this->fx->app))->send($request)->through($pipes)->then($destination);
    }

    private function assertPrivatePipelineResponse(Response $response, int $status, int $logCalls, int $viewCalls): void
    {
        self::assertSame($status, $response->getStatusCode());
        self::assertStringNotContainsString('synthetic-private-proof', $response->getContent());
        self::assertStringNotContainsString('SQL bindings', $response->getContent());
        self::assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        self::assertSame('no-referrer', $response->headers->get('Referrer-Policy'));
        self::assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        self::assertStringContainsString("form-action 'self'", $response->headers->get('Content-Security-Policy'));
        self::assertSame(0, $logCalls, 'Inner routing exception reporting must not log tokens or bindings.');
        self::assertSame(0, $viewCalls, 'Error pages must not invoke the business view composer.');
        self::assertFalse($this->fx->app->resolved('db'));
    }

    public function testRealRoutingPipelineSanitizesAuthenticationStorageExceptionsBeforeOuterMiddleware(): void
    {
        $request = $this->routedRequest('App\\Http\\Controllers\\Auth\\NewPasswordController@store', 'POST');
        $logCalls = $viewCalls = 0;
        $response = $this->routingPipeline($request, [new AuthenticationResponseHeaders], static function (): never {
            throw new \RuntimeException('SQL bindings password=synthetic-private-proof');
        }, $logCalls, $viewCalls);
        $this->assertPrivatePipelineResponse($response, 503, $logCalls, $viewCalls);
    }

    public function testRealRoutingPipelineDisabledFoundationNeedsNoErrorViewOrDatabase(): void
    {
        $request = $this->routedRequest('App\\Http\\Controllers\\Auth\\ClientSessionController@account', 'GET');
        $this->fx->app['config']->set('auth.foundation_enabled', false);
        $logCalls = $viewCalls = 0;
        $response = $this->routingPipeline($request, [new AuthenticationResponseHeaders, new EnsureAuthenticationFoundationAvailable], static fn () => self::fail('Disabled account handler executed.'), $logCalls, $viewCalls);
        $this->assertPrivatePipelineResponse($response, 503, $logCalls, $viewCalls);
    }

    public function testRealRoutingPipelineDeniedLegacyRouteNeedsNoBusinessErrorView(): void
    {
        $request = $this->routedRequest('App\\Http\\Controllers\\PermissionController@enre', 'POST');
        $logCalls = $viewCalls = 0;
        $response = $this->routingPipeline($request, [new DenyLegacyBusinessAccess], static fn () => self::fail('Legacy permission mutation executed.'), $logCalls, $viewCalls);
        $this->assertPrivatePipelineResponse($response, 403, $logCalls, $viewCalls);
    }

    public function testRealRoutingPipelineValidationRetainsRedactionWithoutLoggingOrBusinessView(): void
    {
        $request = $this->routedRequest('App\\Http\\Controllers\\Auth\\NewPasswordController@store', 'POST');
        $request->merge(['email' => 'synthetic@example.test', 'password' => 'synthetic-private-proof', 'password_confirmation' => 'synthetic-private-proof', 'token' => 'synthetic-private-proof', 'oldpassword' => 'synthetic-private-proof', 'code' => 'synthetic-private-proof']);
        $exception = \Illuminate\Validation\ValidationException::withMessages(['email' => 'auth.failed']);
        $logCalls = $viewCalls = 0;
        $response = $this->routingPipeline($request, [new AuthenticationResponseHeaders], static fn () => throw $exception, $logCalls, $viewCalls);
        $this->assertPrivatePipelineResponse($response, 302, $logCalls, $viewCalls);
        self::assertSame(['email' => 'synthetic@example.test'], $this->fx->session->getOldInput());
    }

    public static function staleSessionGuards(): iterable
    {
        yield 'client html' => ['client', false, 'https://stage16.test/login'];
        yield 'administrator html' => ['admin', false, 'https://stage16.test/admin/login'];
        yield 'client json' => ['client', true, null];
        yield 'administrator json' => ['admin', true, null];
    }

    #[DataProvider('staleSessionGuards')]
    public function testActualSessionRevocationNullRedirectPassesThroughRealPipelineAndGuardAwareHandler(string $guardName, bool $json, ?string $redirect): void
    {
        $oldHash = $this->fx->hasher->make('Original synthetic password!');
        $user = $guardName === 'admin' ? new \App\Models\Administrator : new \App\Models\Client;
        $user->setDateFormat('Y-m-d H:i:s');
        $user->forceFill(['id' => 31, 'email' => 'synthetic@example.test', 'password' => $oldHash,
            'auth_status' => 'active', 'email_verified_at' => '2026-10-24 12:00:00', 'auth_enabled' => true]);
        $guard = $this->fx->guard($guardName, [$user]);
        $this->fx->app['config']->set('auth.defaults.guard', $guardName);
        $this->fx->app['config']->set('auth.guards', [$guardName => ['driver' => 'stage16-memory']]);
        $auth = new \Illuminate\Auth\AuthManager($this->fx->app);
        $auth->extend('stage16-memory', static fn () => $guard);
        \Illuminate\Support\Facades\Auth::swap($auth);
        $guard->login($user, false);
        $this->fx->session->put('password_hash_'.$guardName, $guard->hashPasswordForCookie($oldHash));
        $user->forceFill(['password' => $this->fx->hasher->make('Replacement synthetic password!')]);
        $request = $this->routedRequest('App\\Http\\Controllers\\Auth\\'.($guardName === 'admin' ? 'AdminSessionController' : 'ClientSessionController').'@account', 'GET');
        $request->route()->middleware('auth:'.$guardName);
        $request->setUserResolver($auth->userResolver());
        if ($json) {
            $request->headers->set('Accept', 'application/json');
        }
        $logCalls = $viewCalls = 0;
        $response = $this->routingPipeline($request, [new AuthenticationResponseHeaders, new \Illuminate\Session\Middleware\AuthenticateSession($auth)], static fn () => self::fail('Revoked session reached protected account.'), $logCalls, $viewCalls);
        $this->assertPrivatePipelineResponse($response, $json ? 401 : 302, $logCalls, $viewCalls);
        self::assertFalse($guard->check());
        self::assertFalse($this->fx->session->has($guard->getName()));
        if ($json) {
            self::assertSame(['message' => 'authstage16.unavailable'], json_decode($response->getContent(), true, 512, JSON_THROW_ON_ERROR));
        } else {
            self::assertSame($redirect, $response->getTargetUrl());
        }
    }

    public function testNativeVerificationFormAuthorizationFailureRemains403ThroughRoutingPipeline(): void
    {
        $client = new \App\Models\Client;
        $client->forceFill(['id' => 11, 'email' => 'synthetic@example.test', 'auth_status' => 'pending']);
        $request = \Illuminate\Foundation\Auth\EmailVerificationRequest::create('https://stage16.test/email/verify/12/'.sha1($client->email), 'GET');
        $request->setContainer($this->fx->app);
        $request->setLaravelSession($this->fx->session);
        $request->setUserResolver(static fn () => $client);
        $route = (new Route('GET', 'email/verify/{id}/{hash}', ['uses' => 'App\\Http\\Controllers\\Auth\\EmailVerificationController@verify', 'controller' => 'App\\Http\\Controllers\\Auth\\EmailVerificationController@verify']))->bind($request);
        $route->setContainer($this->fx->app);
        $request->setRouteResolver(static fn () => $route);
        $this->fx->app->instance('request', $request);
        $logCalls = $viewCalls = 0;
        $response = $this->routingPipeline($request, [new AuthenticationResponseHeaders], static function ($request): never {
            $request->validateResolved();
            self::fail('Foreign identity passed native FormRequest authorization.');
        }, $logCalls, $viewCalls);
        $this->assertPrivatePipelineResponse($response, 403, $logCalls, $viewCalls);
        self::assertFalse($client->hasVerifiedEmail());
        self::assertSame('pending', $client->auth_status);
    }

    public static function nativeHttpStatusExceptions(): iterable
    {
        yield 'origin mismatch' => [new \Illuminate\Http\Exceptions\OriginMismatchException('synthetic-private-proof'), 403];
        yield 'explicit hidden authorization' => [(new \Illuminate\Auth\Access\AuthorizationException('synthetic-private-proof'))->asNotFound(), 404];
        yield 'model not found' => [(new \Illuminate\Database\Eloquent\ModelNotFoundException)->setModel(\App\Models\Client::class, ['synthetic-private-proof']), 404];
    }

    #[DataProvider('nativeHttpStatusExceptions')]
    public function testNativeExceptionStatusMappingIsPreservedWithoutErrorViews(\Throwable $exception, int $status): void
    {
        $request = $this->routedRequest('App\\Http\\Controllers\\Auth\\EmailVerificationController@verify', 'GET');
        $logCalls = $viewCalls = 0;
        $response = $this->routingPipeline($request, [new AuthenticationResponseHeaders], static fn () => throw $exception, $logCalls, $viewCalls);
        $this->assertPrivatePipelineResponse($response, $status, $logCalls, $viewCalls);
    }

    public function testDirectHeaderFallbackUsesRealHandlerWithoutLeakingStorageFailure(): void
    {
        $request = $this->routedRequest('App\\Http\\Controllers\\Auth\\NewPasswordController@store', 'POST');
        $logCalls = $viewCalls = 0;
        $this->privateHandler($logCalls, $viewCalls);
        // Direct invocation covers the middleware fallback separately from the
        // native routing pipeline, whose inner slices already handle failures.
        $response = (new AuthenticationResponseHeaders)->handle($request, static function (): never {
            throw new \RuntimeException('SQL bindings password=synthetic-private-proof');
        });
        $this->assertPrivatePipelineResponse($response, 503, $logCalls, $viewCalls);
    }

    public static function foundationEnablementForMergedConfiguration(): iterable
    {
        yield 'source defaults disabled' => [false];
        yield 'isolated native acceptance enabled' => [true];
    }

    #[DataProvider('foundationEnablementForMergedConfiguration')]
    public function testActualFrameworkAuthMergeCannotRestoreUnapprovedGuardsProvidersOrBroker(bool $enabled): void
    {
        $root = dirname(__DIR__, 2);
        $frameworkAuth = require $root.'/vendor/laravel/framework/config/auth.php';
        $repository = new \Illuminate\Config\Repository;
        $loader = new class extends \Illuminate\Foundation\Bootstrap\LoadConfiguration {
            public function authFile(\Illuminate\Contracts\Config\Repository $repository, string $path, array $base): array
            {
                return $this->loadConfigurationFile($repository, 'auth', $path, $base);
            }
        };
        // Exercise the real mergeableOptions lifecycle, not a handwritten merge.
        self::assertSame([], $loader->authFile($repository, $root.'/config/auth.php', ['auth' => $frameworkAuth]));
        self::assertArrayHasKey('web', $repository->get('auth.guards'));
        self::assertArrayHasKey('users', $repository->get('auth.providers'));
        self::assertArrayHasKey('users', $repository->get('auth.passwords'));
        $repository->set('auth.foundation_enabled', $enabled);
        $repository->set('auth.notifications_enabled', $enabled);
        $defaults = $repository->get('auth.defaults');
        $passwordTimeout = $repository->get('auth.password_timeout');
        $approvedClientBroker = $repository->get('auth.passwords.clients');
        $this->fx->app->instance('config', $repository);
        (new \App\Providers\AuthServiceProvider($this->fx->app))->register();
        self::assertSame(['client', 'admin'], array_keys($repository->get('auth.guards')));
        self::assertSame(['clients', 'administrators'], array_keys($repository->get('auth.providers')));
        self::assertSame(['clients'], array_keys($repository->get('auth.passwords')));
        self::assertSame($approvedClientBroker, $repository->get('auth.passwords.clients'));
        self::assertSame($defaults, $repository->get('auth.defaults'));
        self::assertSame($passwordTimeout, $repository->get('auth.password_timeout'));
        self::assertSame($enabled, $repository->get('auth.foundation_enabled'));
        self::assertSame($enabled, $repository->get('auth.notifications_enabled'));
        self::assertFalse($this->fx->app->resolved('db'));
        self::assertFalse($this->fx->app->resolved('mailer'));
    }

    public static function equivalentWeightLimiterFlows(): iterable
    {
        yield 'customer login' => ['auth.client-login', 'email', 5];
        yield 'administrator login' => ['auth.admin-login', 'login', 5];
        yield 'registration' => ['auth.register', 'email', 3];
        yield 'recovery' => ['auth.recovery', 'email', 3];
        yield 'reset' => ['auth.reset', 'email', 5];
    }

    #[DataProvider('equivalentWeightLimiterFlows')]
    public function testSyntheticEquivalentDatabaseWeightsShareOneIdentifierAttemptBudget(string $name, string $field, int $allowed): void
    {
        $aliases = ['resume@example.test', 'résumé@example.test'];
        $database = $this->fx->mockCollationWeights(array_fill_keys($aliases, 'ABCD1234'));
        (new \App\Providers\AuthServiceProvider($this->fx->app))->boot();
        $limiter = $this->fx->app[\Illuminate\Cache\RateLimiter::class];
        $factory = $limiter->limiter($name);
        $first = $factory($this->fx->request([$field => $aliases[0]]));
        $second = $factory($this->fx->request([$field => $aliases[1]]));
        self::assertTrue(hash_equals($first[1]->key, $second[1]->key), 'EQUIVALENT_DATABASE_WEIGHT_SHARES_IDENTIFIER_KEY');
        self::assertStringNotContainsString('ABCD1234', $first[1]->key);
        $middleware = new \Illuminate\Routing\Middleware\ThrottleRequests($limiter);
        for ($attempt = 0; $attempt < $allowed; $attempt++) {
            $middleware->handle($this->fx->request([$field => $aliases[$attempt % 2]]), static fn () => new Response('ok'), $name);
        }
        try {
            $middleware->handle($this->fx->request([$field => $aliases[1]]), static fn () => self::fail('Equivalent spelling bypassed attempt budget.'), $name);
            self::fail('Equivalent database weights did not share the identity limit.');
        } catch (\Illuminate\Http\Exceptions\ThrottleRequestsException $exception) {
            self::assertSame(429, $exception->getStatusCode());
        }
        $database->shouldHaveReceived('selectOne')->with(
            'SELECT HEX(WEIGHT_STRING(CONVERT(? USING utf8mb4) COLLATE utf8mb4_unicode_ci AS CHAR(255))) AS identity_weight', [$aliases[1]],
        )->atLeast()->once();
    }

    public static function malformedLimiterIdentifiers(): iterable
    {
        yield 'array' => [[]];
        yield 'integer' => [123];
        yield 'null' => [null];
        yield 'empty' => [''];
        yield 'blank' => ['   '];
        yield 'too many characters' => [str_repeat('a', 256)];
        yield 'malformed utf8' => ["\xC3\x28"];
    }

    #[DataProvider('malformedLimiterIdentifiers')]
    public function testMalformedLimiterInputCannotResolveDatabase(mixed $value): void
    {
        (new \App\Providers\AuthServiceProvider($this->fx->app))->boot();
        $factory = $this->fx->app[\Illuminate\Cache\RateLimiter::class]->limiter('auth.client-login');
        self::assertCount(2, $factory($this->fx->request(['email' => $value])));
        self::assertFalse($this->fx->app->resolved('db'));
    }

    public function testLimiterIdentityIsBoundAsDataRatherThanInterpolatedIntoScalarSql(): void
    {
        $value = "synthetic' OR 1=1 --@example.test";
        $database = $this->fx->mockCollationWeights();
        (new \App\Providers\AuthServiceProvider($this->fx->app))->boot();
        $factory = $this->fx->app[\Illuminate\Cache\RateLimiter::class]->limiter('auth.recovery');
        self::assertCount(2, $factory($this->fx->request(['email' => $value])));
        $database->shouldHaveReceived('selectOne')->once()->with(
            'SELECT HEX(WEIGHT_STRING(CONVERT(? USING utf8mb4) COLLATE utf8mb4_unicode_ci AS CHAR(255))) AS identity_weight', [mb_strtolower($value)],
        );
    }

    public function testWeightQueryFailureUsesPrivatePipelineErrorBeforeAuthenticationHandler(): void
    {
        $database = \Mockery::mock();
        $database->shouldReceive('selectOne')->once()->with(
            'SELECT HEX(WEIGHT_STRING(CONVERT(? USING utf8mb4) COLLATE utf8mb4_unicode_ci AS CHAR(255))) AS identity_weight', ['synthetic@example.test'],
        )->andThrow(new \RuntimeException('SQL bindings synthetic-private-proof'));
        \Illuminate\Support\Facades\DB::swap($database);
        (new \App\Providers\AuthServiceProvider($this->fx->app))->boot();
        $limiter = $this->fx->app[\Illuminate\Cache\RateLimiter::class];
        $request = $this->routedRequest('App\\Http\\Controllers\\Auth\\ClientSessionController@store', 'POST');
        $request->merge(['email' => 'synthetic@example.test']);
        $logCalls = $viewCalls = 0;
        $response = $this->routingPipeline($request, [new AuthenticationResponseHeaders,
            static fn ($request, $next) => (new \Illuminate\Routing\Middleware\ThrottleRequests($limiter))->handle($request, $next, 'auth.client-login'),
        ], static fn () => self::fail('Failed identity weight query reached authentication.'), $logCalls, $viewCalls);
        self::assertSame(503, $response->getStatusCode());
        self::assertFalse(str_contains($response->getContent(), 'synthetic-private-proof'));
        self::assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        self::assertSame('no-referrer', $response->headers->get('Referrer-Policy'));
        self::assertSame(0, $logCalls);
        self::assertSame(0, $viewCalls);
    }
}
