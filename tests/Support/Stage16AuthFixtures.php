<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Auth\SessionGuard;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\RateLimiter;
use Illuminate\Cache\Repository;
use Illuminate\Config\Repository as Configuration;
use Illuminate\Container\Container;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Contracts\Events\Dispatcher as DispatcherContract;
use Illuminate\Contracts\Validation\Factory as ValidationContract;
use Illuminate\Cookie\CookieJar;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;
use Illuminate\Events\Dispatcher;
use Illuminate\Hashing\BcryptHasher;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Illuminate\Routing\Route;
use Illuminate\Routing\RouteCollection;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Hash;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use Mockery;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpException;

/** A container, not an application bootstrap; all state is synthetic/in memory. */
final class Stage16Container extends Container
{
    public function abort($code, $message = '', array $headers = []): never
    {
        throw new HttpException($code, $message, null, $headers);
    }

    public function getLocale(): string
    {
        return $this['config']->get('app.locale', 'en');
    }

    public function setLocale(string $locale): void
    {
        $this['config']->set('app.locale', $locale);
        $this['translator']->setLocale($locale);
    }

    public function environment(...$environments): string|bool
    {
        $environment = $this['config']->get('app.env', 'local');

        return $environments === [] ? $environment : in_array($environment, $environments, true);
    }

    public function path(string $path = ''): string
    {
        return dirname(__DIR__, 2).'/app'.($path === '' ? '' : '/'.$path);
    }
}

final class Stage16AuthFixtures
{
    public Stage16Container $app;
    public Store $session;
    public BcryptHasher $hasher;
    public Factory $validator;
    public UrlGenerator $url;
    public Request $request;

    public function __construct()
    {
        $this->app = new Stage16Container;
        Container::setInstance($this->app);
        $this->app->instance('app', $this->app);
        // Providers now register native authorization policies; this resolver has no user or SQL.
        $this->app->instance(\Illuminate\Contracts\Auth\Access\Gate::class,
            new \Illuminate\Auth\Access\Gate($this->app, static fn () => null));
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);
        $this->app->instance('config', new Configuration([
            'app' => ['locale' => 'en', 'key' => 'synthetic-test-key', 'url' => 'https://stage16.test', 'env' => 'local'],
            'auth' => ['foundation_enabled' => true, 'notifications_enabled' => false,
                'defaults' => ['guard' => 'client', 'passwords' => 'clients'],
                'passwords' => ['clients' => ['expire' => 60]], 'verification' => ['expire' => 60]],
            'session' => ['lifetime' => 120, 'path' => '/', 'domain' => null, 'secure' => true, 'same_site' => 'lax'],
        ]));
        // Accidental Eloquent access stops in PHP, before a connection/PDO exists.
        $resolver = Mockery::mock(\Illuminate\Database\ConnectionResolverInterface::class);
        $resolver->shouldReceive('connection')->andThrow(new RuntimeException('Database forbidden in Stage 16 source tests.'));
        Model::setConnectionResolver($resolver);
        $this->app->bind('db', static fn () => throw new RuntimeException('Database manager forbidden in source tests.'));
        $this->app->bind('mailer', static fn () => throw new RuntimeException('Real mail forbidden in source tests.'));
        $this->app->bind('mail.manager', static fn () => throw new RuntimeException('Mail manager forbidden in source tests.'));
        $this->session = new Store('stage16-synthetic', new ArraySessionHandler(120));
        $this->session->start();
        $this->app->instance('session', $this->session);
        $this->app->instance('session.store', $this->session);
        $this->hasher = new BcryptHasher(['rounds' => 4]); // Test cost only, never production configuration.
        Hash::swap($this->hasher);
        $translator = new Translator(new ArrayLoader, 'en');
        $this->app->instance('translator', $translator);
        $this->validator = new Factory($translator, $this->app);
        $this->app->instance('validator', $this->validator);
        $this->app->instance(ValidationContract::class, $this->validator);
        $events = new Dispatcher($this->app);
        $this->app->instance('events', $events);
        $this->app->instance(DispatcherContract::class, $events);
        $this->app->instance(RateLimiter::class, new RateLimiter(new Repository(new ArrayStore)));
        $routes = new RouteCollection;
        foreach (['client' => 'login', 'Login' => 'admin/login', 'verification.notice' => 'verify-email', 'auth.account' => 'account', 'auth.admin-status' => 'admin/status', 'password.request' => 'forgot-password', 'password.email' => 'forgot-password/send', 'password.store' => 'reset-password', 'register' => 'register', 'accueil' => '/', 'home' => 'home'] as $name => $uri) {
            $routes->add((new Route(['GET', 'POST'], $uri, static fn () => null))->name($name));
        }
        $routes->add((new Route('GET', 'verify-email/{id}/{hash}', static fn () => null))->name('verification.verify'));
        $routes->add((new Route('GET', 'reset-password/{token}', static fn () => null))->name('password.reset'));
        $routes->refreshNameLookups();
        $this->request = $this->request();
        $this->url = new UrlGenerator($routes, $this->request);
        $this->url->setKeyResolver(static fn () => 'synthetic-signing-key-not-a-credential');
        $this->app->instance('url', $this->url);
        $this->app->instance(\Illuminate\Contracts\Routing\UrlGenerator::class, $this->url);
        $redirector = new Redirector($this->url);
        $redirector->setSession($this->session);
        $this->app->instance('redirect', $redirector);
        $this->app->instance(\Illuminate\Contracts\Routing\ResponseFactory::class, new \Illuminate\Routing\ResponseFactory(
            Mockery::mock(\Illuminate\Contracts\View\Factory::class), $redirector,
        ));
        Request::macro('validate', function (array $rules, ...$params): array {
            return app('validator')->make($this->all(), $rules, ...$params)->validate();
        });
        Request::macro('hasValidSignatureWhileIgnoring', function (array $ignore = [], bool $absolute = true): bool {
            return app('url')->hasValidSignature($this, $absolute, $ignore);
        });
    }

    public function request(array $input = [], string $method = 'POST', string $url = 'https://stage16.test/login'): Request
    {
        $request = Request::create($url, $method, $input, [], [], ['REMOTE_ADDR' => '127.0.0.1']);
        $request->setLaravelSession($this->session);
        $this->app->instance('request', $request);

        return $request;
    }

    public function guard(string $name, array $users): SessionGuard
    {
        $guard = new SessionGuard($name, new Stage16MemoryUserProvider($users, $this->hasher), $this->session, $this->request, timeboxDuration: 0, hashKey: 'synthetic-cookie-hash-key');
        $guard->setCookieJar(new CookieJar);
        $guard->setDispatcher($this->app['events']);

        return $guard;
    }

    /** Explicit synthetic query endpoint; this does not emulate MariaDB collation. */
    public function mockCollationWeights(array $weights = []): \Mockery\MockInterface
    {
        $database = Mockery::mock();
        $database->shouldReceive('selectOne')->with(
            'SELECT HEX(WEIGHT_STRING(CONVERT(? USING utf8mb4) COLLATE utf8mb4_unicode_ci AS CHAR(255))) AS identity_weight',
            Mockery::on(static fn ($bindings): bool => is_array($bindings) && count($bindings) === 1 && is_string($bindings[0])),
        )->andReturnUsing(static fn ($sql, array $bindings): object => (object) [
            'identity_weight' => $weights[$bindings[0]] ?? strtoupper(bin2hex($bindings[0])),
        ]);
        \Illuminate\Support\Facades\DB::swap($database);

        return $database;
    }

    public function close(): void
    {
        \Illuminate\Auth\Notifications\ResetPassword::$createUrlCallback = null;
        \Illuminate\Auth\Notifications\VerifyEmail::$createUrlCallback = null;
        Model::unsetConnectionResolver();
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        Container::setInstance(null);
        Request::flushMacros();
        Mockery::close();
    }
}

/** Native guards use a test provider; it can never read SQL or accept MD5. */
final class Stage16MemoryUserProvider implements UserProvider
{
    public function __construct(private array $users, private BcryptHasher $hasher) {}

    public function retrieveById($identifier)
    {
        foreach ($this->users as $user) {
            if ((string) $user->getAuthIdentifier() === (string) $identifier) {
                return $user;
            }
        }

        return null;
    }

    public function retrieveByToken($identifier, #[\SensitiveParameter] $token) { return null; }

    public function updateRememberToken(Authenticatable $user, #[\SensitiveParameter] $token)
    {
        throw new RuntimeException('Remember-me forbidden in source fixtures.');
    }

    public function retrieveByCredentials(#[\SensitiveParameter] $credentials)
    {
        foreach ($this->users as $user) {
            foreach ($credentials as $key => $value) {
                if ($key !== 'password' && $key !== 'password_confirmation') {
                    $actual = $user->getAttribute($key);
                    if (is_array($value) ? !in_array($actual, $value, true) : $actual !== $value) {
                        continue 2;
                    }
                }
            }

            return $user;
        }

        return null;
    }

    public function validateCredentials(Authenticatable $user, #[\SensitiveParameter] $credentials)
    {
        return $this->hasher->check($credentials['password'], $user->getAuthPassword());
    }

    public function rehashPasswordIfRequired(Authenticatable $user, #[\SensitiveParameter] $credentials, bool $force = false)
    {
        if ($force || $this->hasher->needsRehash($user->getAuthPassword())) {
            $user->setAttribute('password', $this->hasher->make($credentials['password']));
        }
    }
}

/** Mocked query endpoints exercise Laravel's real token repository; no PDO. */
final class Stage16TokenTable
{
    public array $rows = [];
    public array $operations = [];
    public ConnectionInterface $connection;

    public function __construct(public readonly string $table = 'client_password_reset_tokens')
    {
        $this->connection = Mockery::mock(ConnectionInterface::class);
        $this->connection->shouldReceive('table')->with($table)->andReturnUsing(function () {
            $email = null;
            $builder = Mockery::mock(Builder::class);
            $builder->shouldReceive('where')->with('email', Mockery::type('string'))->andReturnUsing(function ($column, $value) use (&$email, $builder) {
                $email = $value;

                return $builder;
            });
            $builder->shouldReceive('first')->andReturnUsing(function () use (&$email) {
                $this->operations[] = 'token-read';
                return $this->rows[$email] ?? null;
            });
            $builder->shouldReceive('insert')->andReturnUsing(function (array $row) {
                $this->rows[$row['email']] = $row;

                return true;
            });
            $builder->shouldReceive('delete')->andReturnUsing(function () use (&$email) {
                $this->operations[] = 'token-delete';
                $exists = isset($this->rows[$email]);
                unset($this->rows[$email]);

                return (int) $exists;
            });

            return $builder;
        });
    }

    /** Only controller-reset tests opt into this entirely mocked SQL boundary. */
    public function enableClientLocking(): void
    {
        $this->connection->shouldReceive('getName')->andReturn('stage16-synthetic');
        $this->connection->shouldReceive('transaction')->andReturnUsing(function (\Closure $callback) {
            $this->operations[] = 'transaction-begin';
            try {
                $result = $callback();
                $this->operations[] = 'transaction-commit';

                return $result;
            } catch (\Throwable $error) {
                $this->operations[] = 'transaction-rollback';
                throw $error;
            }
        });
        $this->connection->shouldReceive('query')->andReturnUsing(function () {
            $query = Mockery::mock(Builder::class);
            $query->shouldReceive('getConnection')->andReturn($this->connection);
            $query->shouldReceive('from')->with('client')->andReturnSelf();
            $query->shouldReceive('where')->with('email', Mockery::type('string'))->andReturnSelf();
            $query->shouldReceive('lockForUpdate')->andReturnUsing(function () use ($query) {
                $this->operations[] = 'client-lock';

                return $query;
            });
            $query->shouldReceive('limit')->with(1)->andReturnSelf();
            $query->shouldReceive('get')->andReturnUsing(function () {
                $this->operations[] = 'client-lock-read';

                return new \Illuminate\Support\Collection;
            });

            return $query;
        });
        $resolver = Mockery::mock(\Illuminate\Database\ConnectionResolverInterface::class);
        $resolver->shouldReceive('connection')->with('stage16-synthetic')->andReturn($this->connection);
        Model::setConnectionResolver($resolver);
    }
}
