<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Controllers\Auth\AdminSessionController;
use App\Http\Controllers\Auth\ClientSessionController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredClientController;
use App\Http\Middleware\EnsureAdministratorActive;
use App\Http\Middleware\EnsureClientAccountActive;
use App\Http\Middleware\EnsureClientVerificationEligible;
use App\Models\Administrator;
use App\Models\Client;
use Illuminate\Auth\Passwords\DatabaseTokenRepository;
use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ValidateSignature;
use Illuminate\Routing\Route;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\Stage16AuthFixtures;
use Tests\Support\Stage16MemoryUserProvider;
use Tests\Support\Stage16TokenTable;

/** Native framework components and project handlers; synthetic memory only. */
final class Stage16AuthenticationTest extends TestCase
{
    private Stage16AuthFixtures $fx;
    private const PASSWORD = 'Synthetic password phrase!';

    protected function setUp(): void
    {
        $this->fx = new Stage16AuthFixtures;
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        $this->fx->close();
    }

    private function client(array $values = [], bool $mockSave = false): Client
    {
        $client = $mockSave ? Mockery::mock(Client::class)->makePartial() : new Client;
        $client->setDateFormat('Y-m-d H:i:s');
        $client->forceFill(array_merge([
            'id' => 11, 'email' => 'customer@example.test', 'password' => $this->fx->hasher->make(self::PASSWORD),
            'auth_status' => 'active', 'email_verified_at' => '2026-10-24 12:00:00', 'profil' => 'Client', 'roles' => 1,
        ], $values));

        return $client;
    }

    private function administrator(array $values = []): Administrator
    {
        return (new Administrator)->forceFill(array_merge([
            'id' => 11, 'login' => 'synthetic-admin', 'password' => $this->fx->hasher->make(self::PASSWORD), 'auth_enabled' => 1,
        ], $values));
    }

    private function guards(array $clients = [], array $administrators = []): array
    {
        $client = $this->fx->guard('client', $clients);
        $admin = $this->fx->guard('admin', $administrators);
        $this->fx->app['config']->set('auth.defaults.guard', 'client');
        $this->fx->app['config']->set('auth.guards', [
            'client' => ['driver' => 'stage16-memory'], 'admin' => ['driver' => 'stage16-memory'],
        ]);
        $auth = new \Illuminate\Auth\AuthManager($this->fx->app);
        $auth->extend('stage16-memory', static fn ($app, $name) => $name === 'admin' ? $admin : $client);
        Auth::swap($auth);

        return [$client, $admin, $auth];
    }

    private function broker(array $clients, bool $locking = false): array
    {
        $table = new Stage16TokenTable;
        if ($locking) {
            $table->enableClientLocking();
        }
        $repository = new DatabaseTokenRepository($table->connection, $this->fx->hasher, $table->table, 'synthetic-token-hash-key', 3600, 60);
        $broker = new PasswordBroker($repository, new Stage16MemoryUserProvider($clients, $this->fx->hasher), $this->fx->app['events'], timeboxDuration: 0);
        $manager = Mockery::mock();
        $manager->shouldReceive('broker')->with('clients')->andReturn($broker);
        Password::swap($manager);

        return [$broker, $table, $repository];
    }

    public function testIdentityModelsAreSingularSeparatedAndGuardMassAssignment(): void
    {
        $client = $this->client(['email' => ' Customer@Example.Test ']);
        $admin = $this->administrator();
        self::assertSame('client', $client->getTable());
        self::assertSame('user', $admin->getTable());
        self::assertFalse($client->timestamps);
        self::assertFalse($admin->timestamps);
        self::assertSame('customer@example.test', $client->email);
        self::assertFalse($client->isFillable('roles'));
        self::assertFalse($client->isFillable('auth_status'));
        self::assertFalse($admin->isFillable('auth_enabled'));
        self::assertSame('', $client->getRememberTokenName());
        self::assertSame('', $admin->getRememberTokenName());
        self::assertArrayNotHasKey('password', $client->toArray());
        self::assertArrayNotHasKey('password', $admin->toArray());
    }

    public static function statuses(): iterable
    {
        yield 'active verified' => ['active', true, true, true];
        yield 'pending unverified' => ['pending', false, true, false];
        yield 'active unverified' => ['active', false, false, false];
        yield 'pending verified' => ['pending', true, false, false];
        yield 'suspended verified' => ['suspended', true, false, false];
        yield 'suspended unverified' => ['suspended', false, false, false];
        yield 'legacy active string' => ['Actif', true, false, false];
        yield 'null status' => [null, true, false, false];
    }

    #[DataProvider('statuses')]
    public function testStatusRulesAreFailClosed(?string $status, bool $verified, bool $canAuthenticate, bool $hasAccess): void
    {
        $client = $this->client(['auth_status' => $status, 'email_verified_at' => $verified ? '2026-10-24 12:00:00' : null]);
        self::assertSame($canAuthenticate, $client->canAuthenticate());
        self::assertSame($hasAccess, $client->hasAccountAccess());
    }

    public function testClientLoginUsesModernHashRotatesSessionAndCannotAuthenticateAdmin(): void
    {
        [$clientGuard, $adminGuard] = $this->guards([$this->client()], [$this->administrator()]);
        $this->fx->session->put(['client' => ['id' => 999], 'user' => ['id' => 999], 'url.intended' => 'https://foreign.test']);
        $before = $this->fx->session->getId();
        $response = (new ClientSessionController)->store($this->fx->request(['email' => ' CUSTOMER@EXAMPLE.TEST ', 'password' => self::PASSWORD]));
        self::assertSame('https://stage16.test/account', $response->getTargetUrl());
        self::assertNotSame($before, $this->fx->session->getId());
        self::assertTrue($clientGuard->check());
        self::assertFalse($adminGuard->check());
        self::assertFalse($this->fx->session->has('client'));
        self::assertFalse($this->fx->session->has('user'));
        self::assertFalse($this->fx->session->has('url.intended'));
        self::assertNotSame($clientGuard->getName(), $adminGuard->getName());
        self::assertSame(11, $this->fx->session->get($clientGuard->getName()));
    }

    public function testPendingClientCanOnlyReachVerificationAndSuspendedClientCannotLogin(): void
    {
        [$clientGuard] = $this->guards([$this->client(['auth_status' => 'pending', 'email_verified_at' => null])]);
        $response = (new ClientSessionController)->store($this->fx->request(['email' => 'customer@example.test', 'password' => self::PASSWORD]));
        self::assertSame('https://stage16.test/verify-email', $response->getTargetUrl());
        self::assertFalse($clientGuard->user()->hasAccountAccess());
        $this->guards([$this->client(['auth_status' => 'suspended'])]);
        $this->expectException(ValidationException::class);
        (new ClientSessionController)->store($this->fx->request(['email' => 'customer@example.test', 'password' => self::PASSWORD]));
    }

    public static function rejectedLogins(): iterable
    {
        yield 'wrong modern password' => ['wrong-password', null, 'customer@example.test'];
        yield 'unknown account' => [self::PASSWORD, null, 'unknown@example.test'];
        yield 'legacy md5' => [self::PASSWORD, md5(self::PASSWORD), 'customer@example.test'];
    }

    #[DataProvider('rejectedLogins')]
    public function testLoginFailureIsGenericAndDoesNotRotateIntoAuthenticatedSession(string $password, ?string $hash, string $email): void
    {
        $client = $this->client($hash === null ? [] : ['password' => $hash]);
        [$guard, $admin] = $this->guards([$client]);
        $before = $this->fx->session->getId();
        try {
            (new ClientSessionController)->store($this->fx->request(compact('email', 'password')));
            self::fail('Invalid authentication must be rejected.');
        } catch (ValidationException $exception) {
            self::assertSame(['email' => ['auth.failed']], $exception->errors());
        }
        self::assertFalse($guard->check());
        self::assertFalse($admin->check());
        self::assertSame($before, $this->fx->session->getId());
    }

    public function testAdministratorLoginDoesNotUseClientIdentityAndRejectsDisabledAccount(): void
    {
        [$client, $admin] = $this->guards([$this->client()], [$this->administrator()]);
        $before = $this->fx->session->getId();
        $response = (new AdminSessionController)->store($this->fx->request(['login' => ' synthetic-admin ', 'password' => self::PASSWORD]));
        self::assertSame('https://stage16.test/admin/status', $response->getTargetUrl());
        self::assertTrue($admin->check());
        self::assertFalse($client->check());
        self::assertNotSame($before, $this->fx->session->getId());
        $this->guards([], [$this->administrator(['auth_enabled' => 0])]);
        $this->expectException(ValidationException::class);
        (new AdminSessionController)->store($this->fx->request(['login' => 'synthetic-admin', 'password' => self::PASSWORD]));
    }

    public function testRememberMeCannotBeRequested(): void
    {
        [$client] = $this->guards([$this->client()]);
        try {
            (new ClientSessionController)->store($this->fx->request(['email' => 'customer@example.test', 'password' => self::PASSWORD, 'remember' => '1']));
            self::fail('Persistent login requires separate approval.');
        } catch (ValidationException $exception) {
            self::assertArrayHasKey('remember', $exception->errors());
        }
        self::assertFalse($client->check());
    }

    public static function logoutControllers(): iterable
    {
        yield 'customer logout' => [ClientSessionController::class, 'login'];
        yield 'administrator logout' => [AdminSessionController::class, 'admin/login'];
    }

    #[DataProvider('logoutControllers')]
    public function testLogoutClearsBothGuardsInvalidatesSessionAndRegeneratesCsrf(string $controller, string $path): void
    {
        [$client, $admin] = $this->guards([$this->client()], [$this->administrator()]);
        $client->login($this->client(), false);
        $admin->login($this->administrator(), false);
        $this->fx->session->put(['client' => 'stale', 'user' => 'stale', 'private-draft' => 'synthetic']);
        $id = $this->fx->session->getId();
        $csrf = $this->fx->session->token();
        $response = (new $controller)->destroy($this->fx->request());
        self::assertSame('https://stage16.test/'.$path, $response->getTargetUrl());
        self::assertFalse($client->check());
        self::assertFalse($admin->check());
        self::assertNotSame($id, $this->fx->session->getId());
        self::assertNotSame($csrf, $this->fx->session->token());
        self::assertFalse($this->fx->session->has('private-draft'));
        self::assertFalse($this->fx->session->has('client'));
        self::assertFalse($this->fx->session->has('user'));
    }

    public function testNativeResetTokenIsHashedBoundToOwnerExpiringAndConsumedOnce(): void
    {
        $client = $this->client();
        $other = $this->client(['id' => 12, 'email' => 'other@example.test']);
        [$broker, $table, $repository] = $this->broker([$client, $other]);
        $token = $broker->createToken($client);
        self::assertMatchesRegularExpression('/\A[0-9a-f]{64}\z/', $token);
        self::assertNotSame($token, $table->rows[$client->email]['token']);
        self::assertTrue($this->fx->hasher->check($token, $table->rows[$client->email]['token']));
        self::assertTrue($repository->exists($client, $token));
        self::assertFalse($repository->exists($other, $token));
        self::assertFalse($repository->exists($client, str_repeat('0', 64)));
        $calls = 0;
        self::assertSame(PasswordBroker::PASSWORD_RESET, $broker->reset(['email' => $client->email, 'token' => $token, 'password' => 'Replacement synthetic phrase!'], function ($user, $password) use (&$calls, $client) {
            self::assertSame($client, $user);
            self::assertSame('Replacement synthetic phrase!', $password);
            $calls++;
        }));
        self::assertSame(1, $calls);
        self::assertSame([], $table->rows);
        self::assertSame(PasswordBroker::INVALID_TOKEN, $broker->reset(['email' => $client->email, 'token' => $token, 'password' => 'Replacement synthetic phrase!'], static fn () => self::fail('Consumed token callback ran.')));
        $expired = $broker->createToken($client);
        $table->rows[$client->email]['created_at'] = Carbon::now()->subSeconds(3601);
        self::assertFalse($repository->exists($client, $expired));
        self::assertSame(PasswordBroker::INVALID_TOKEN, $broker->reset(['email' => $client->email, 'token' => $expired, 'password' => 'Replacement synthetic phrase!'], static fn () => self::fail('Expired token callback ran.')));
    }

    public function testNativeRecoveryThrottleAndUnknownAccountsShareControllerResponse(): void
    {
        $client = $this->client();
        [$broker, $table] = $this->broker([$client]);
        $controller = new PasswordResetLinkController;
        $known = $controller->store($this->fx->request(['email' => ' CUSTOMER@EXAMPLE.TEST ']));
        $knownStatus = $this->fx->session->get('status');
        self::assertCount(1, $table->rows);
        $firstHash = $table->rows[$client->email]['token'];
        $throttled = $controller->store($this->fx->request(['email' => $client->email]));
        self::assertSame($firstHash, $table->rows[$client->email]['token']);
        $unknown = $controller->store($this->fx->request(['email' => 'unknown@example.test']));
        self::assertSame($known->getTargetUrl(), $unknown->getTargetUrl());
        self::assertSame($known->getTargetUrl(), $throttled->getTargetUrl());
        self::assertSame($knownStatus, $this->fx->session->get('status'));
        self::assertStringNotContainsString($firstHash, $unknown->getContent());
    }

    public function testResetControllerChangesOnlyProvedClientPasswordAndInvalidatesSession(): void
    {
        $client = $this->client([], true);
        [$broker, $table] = $this->broker([$client], true);
        $client->shouldReceive('save')->once()->andReturnUsing(function () use ($table): bool {
            $table->operations[] = 'password-save';

            return true;
        });
        $token = $broker->createToken($client);
        $table->operations = [];
        $id = $this->fx->session->getId();
        $csrf = $this->fx->session->token();
        $password = 'Replacement synthetic password!';
        $response = (new NewPasswordController)->store($this->fx->request(['email' => $client->email, 'token' => $token, 'password' => $password, 'password_confirmation' => $password]));
        self::assertSame('https://stage16.test/login', $response->getTargetUrl());
        self::assertTrue($this->fx->hasher->check($password, $client->password));
        self::assertSame('active', $client->auth_status);
        self::assertSame([], $table->rows);
        self::assertNotSame($id, $this->fx->session->getId());
        self::assertNotSame($csrf, $this->fx->session->token());
        self::assertNull($client->getRememberToken());
        self::assertSame(['transaction-begin', 'client-lock', 'client-lock-read', 'token-read', 'password-save', 'token-delete', 'transaction-commit'], $table->operations);
    }

    public function testInvalidResetProofCannotSaveOrActivateAndDoesNotLeakToken(): void
    {
        $client = $this->client(['auth_status' => 'pending', 'email_verified_at' => null], true);
        $client->shouldNotReceive('save');
        $this->broker([$client], true);
        $password = 'Replacement synthetic password!';
        $response = (new NewPasswordController)->store($this->fx->request(['email' => $client->email, 'token' => str_repeat('a', 64), 'password' => $password, 'password_confirmation' => $password]));
        self::assertSame('https://stage16.test/forgot-password', $response->getTargetUrl());
        self::assertSame('pending', $client->auth_status);
        self::assertFalse($client->hasVerifiedEmail());
        self::assertStringNotContainsString(str_repeat('a', 64), $response->getContent());
    }

    public function testCsrfRejectsMissingOrForeignProofWithoutPhpunitBypass(): void
    {
        $app = Mockery::mock(\Illuminate\Contracts\Foundation\Application::class);
        $app->shouldReceive('runningInConsole')->andReturn(false);
        $encrypter = Mockery::mock(\Illuminate\Contracts\Encryption\Encrypter::class);
        $middleware = new PreventRequestForgery($app, $encrypter);
        foreach ([[], ['_token' => 'foreign-token']] as $input) {
            try {
                $middleware->handle($this->fx->request($input), static fn () => self::fail('CSRF bypass.'));
                self::fail('Missing/foreign CSRF token accepted.');
            } catch (TokenMismatchException $exception) {
                self::assertSame('CSRF token mismatch.', $exception->getMessage());
            }
        }
        $response = $middleware->handle($this->fx->request(['_token' => $this->fx->session->token()]), static fn () => new Response('accepted'));
        self::assertSame('accepted', $response->getContent());
    }

    public function testSignedVerificationRequiresCorrectOwnerHashAndUnexpiredSignature(): void
    {
        $client = $this->client(['auth_status' => 'pending', 'email_verified_at' => null]);
        $url = $this->fx->url->temporarySignedRoute('verification.verify', Carbon::now()->addMinutes(60), ['id' => 11, 'hash' => sha1($client->email)]);
        $request = $this->verificationRequest($url, $client);
        self::assertTrue($request->authorize());
        self::assertSame('accepted', (new ValidateSignature)->handle($request, static fn () => 'accepted'));
        $foreign = $this->verificationRequest(str_replace('/11/', '/12/', $url), $client);
        self::assertFalse($foreign->authorize());
        $wrongEmail = $this->verificationRequest(str_replace(sha1($client->email), sha1('other@example.test'), $url), $client);
        self::assertFalse($wrongEmail->authorize());
        foreach ([$foreign, $wrongEmail, $this->verificationRequest($url.'&extra=changed', $client)] as $invalid) {
            try {
                (new ValidateSignature)->handle($invalid, static fn () => self::fail('Invalid signature accepted.'));
                self::fail('Invalid signature accepted.');
            } catch (\Illuminate\Routing\Exceptions\InvalidSignatureException) {
                self::assertTrue(true);
            }
        }
        Carbon::setTestNow(Carbon::now()->addMinutes(61));
        $this->expectException(\Illuminate\Routing\Exceptions\InvalidSignatureException::class);
        (new ValidateSignature)->handle($request, static fn () => self::fail('Expired signature accepted.'));
    }

    private function verificationRequest(string $url, Client $client): EmailVerificationRequest
    {
        $request = EmailVerificationRequest::create($url, 'GET');
        $request->setLaravelSession($this->fx->session);
        $request->setUserResolver(static fn ($guard = null) => $client);
        $route = (new Route('GET', 'verify-email/{id}/{hash}', static fn () => null))->bind($request);
        $request->setRouteResolver(static fn () => $route);

        return $request;
    }

    public function testVerifiedVisitIsIdempotentAndNeverReactivatesSuspendedIdentity(): void
    {
        $client = $this->client([], true);
        $client->shouldNotReceive('markEmailAsVerified');
        $request = $this->verificationRequest('https://stage16.test/verify-email/11/'.sha1($client->email), $client);
        $response = (new EmailVerificationController)->verify($request);
        self::assertSame('https://stage16.test/account', $response->getTargetUrl());
        $client->forceFill(['auth_status' => 'suspended']);
        $this->expectException(HttpException::class);
        (new EmailVerificationController)->verify($request);
    }

    public function testPendingAccountMiddlewareRedirectsAndWrongGuardCannotPass(): void
    {
        $pending = $this->client(['auth_status' => 'pending', 'email_verified_at' => null]);
        $request = $this->fx->request();
        $request->setUserResolver(static fn ($guard = null) => $guard === 'client' ? $pending : null);
        $response = (new EnsureClientAccountActive)->handle($request, static fn () => self::fail('Pending account reached protected content.'));
        self::assertSame('https://stage16.test/verify-email', $response->getTargetUrl());
        self::assertSame('ok', (new EnsureClientVerificationEligible)->handle($request, static fn () => new Response('ok'))->getContent());
        $this->expectException(HttpException::class);
        (new EnsureAdministratorActive)->handle($request, static fn () => self::fail('Client passed admin middleware.'));
    }

    public function testNotificationDefaultsDoNotResolveTransport(): void
    {
        $client = $this->client([], true);
        $client->shouldNotReceive('notify');
        $client->sendEmailVerificationNotification();
        $client->sendPasswordResetNotification('synthetic-test-token');
        self::assertFalse($this->fx->app->resolved('mailer'));
        self::assertFalse($this->fx->app->resolved('mail.manager'));
    }

    public function testRegistrationUsesOnlyApprovedCustomerFieldsAndGenericDuplicateResponse(): void
    {
        $connection = Mockery::mock(\Illuminate\Database\MySqlConnection::class)->makePartial();
        $connection->__construct(static fn () => throw new \RuntimeException('PDO is forbidden.'), 'synthetic', '', ['name' => 'synthetic']);
        $resolver = new \Illuminate\Database\ConnectionResolver(['synthetic' => $connection]);
        $resolver->setDefaultConnection('synthetic');
        \Illuminate\Database\Eloquent\Model::setConnectionResolver($resolver);
        $connection->shouldReceive('getPdo', 'getReadPdo')->andThrow(new \RuntimeException('PDO is forbidden.'));
        $connection->shouldReceive('select')->twice()->andReturn([(object) ['exists' => 0]], [(object) ['exists' => 1]]);
        $connection->shouldReceive('insert')->once()->withArgs(function ($sql, $bindings) {
            self::assertStringStartsWith('insert into `client`', $sql);
            self::assertStringNotContainsString('`profile`', $sql);
            self::assertStringNotContainsString('`etat`', $sql);
            self::assertNotContains('Vendeur', $bindings);
            self::assertNotContains('active', $bindings);

            return true;
        })->andReturnTrue();
        $connection->shouldReceive('getLastInsertId')->once()->andReturn(31);
        $registered = [];
        $this->fx->app['events']->listen(\Illuminate\Auth\Events\Registered::class, function ($event) use (&$registered) { $registered[] = $event->user; });
        $data = ['nom' => 'Synthetic', 'prenom' => 'Customer', 'email' => ' NEW@EXAMPLE.TEST ', 'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD,
            'profil' => 'Vendeur', 'roles' => 999, 'auth_status' => 'active', 'email_verified_at' => '2026-10-24', 'profile' => 'admin', 'etat' => 'Actif'];
        $controller = new RegisteredClientController;
        $first = $controller->store($this->fx->request($data));
        $status = $this->fx->session->get('status');
        self::assertCount(1, $registered);
        $client = $registered[0];
        self::assertSame('new@example.test', $client->email);
        self::assertSame('Client', $client->profil);
        self::assertSame(1, $client->roles);
        self::assertSame('pending', $client->auth_status);
        self::assertNull($client->email_verified_at);
        self::assertFalse($client->hasAccountAccess());
        self::assertTrue($this->fx->hasher->check(self::PASSWORD, $client->password));
        self::assertArrayNotHasKey('profile', $client->getAttributes());
        self::assertArrayNotHasKey('etat', $client->getAttributes());
        $duplicate = $controller->store($this->fx->request($data));
        self::assertSame($first->getTargetUrl(), $duplicate->getTargetUrl());
        self::assertSame($status, $this->fx->session->get('status'));
        self::assertCount(1, $registered);
        self::assertFalse($this->fx->session->has('client'));
        self::assertFalse($this->fx->session->has('user'));
    }

    public static function invalidPasswords(): iterable
    {
        yield 'too short' => ['short', 'short'];
        yield 'confirmation mismatch' => [self::PASSWORD, 'different confirmation'];
        yield 'bcrypt byte truncation' => [str_repeat('é', 40), str_repeat('é', 40)];
        yield 'too many characters' => [str_repeat('a', 73), str_repeat('a', 73)];
    }

    #[DataProvider('invalidPasswords')]
    public function testInvalidRegistrationPasswordStopsBeforeDatabase(string $password, string $confirmation): void
    {
        $this->expectException(ValidationException::class);
        (new RegisteredClientController)->store($this->fx->request(['nom' => 'Synthetic', 'prenom' => 'Customer', 'email' => 'new@example.test', 'password' => $password, 'password_confirmation' => $confirmation]));
    }

    public function testVerificationActivatesExactlyOnePendingIdentityThroughConditionalUpdate(): void
    {
        $client = $this->client(['auth_status' => 'pending', 'email_verified_at' => null], true);
        $query = Mockery::mock(\Illuminate\Database\Eloquent\Builder::class);
        $client->shouldReceive('newQuery')->once()->andReturn($query);
        $query->shouldReceive('whereKey')->once()->with(11)->andReturnSelf();
        $query->shouldReceive('whereRaw')->once()->with('BINARY `email` = ?', ['customer@example.test'])->andReturnSelf();
        $query->shouldReceive('where')->once()->with('auth_status', 'pending')->andReturnSelf();
        $query->shouldReceive('whereNull')->once()->with('email_verified_at')->andReturnSelf();
        $query->shouldReceive('update')->once()->withArgs(static function (array $values): bool {
            self::assertSame(['email_verified_at', 'auth_status'], array_keys($values));
            self::assertSame('active', $values['auth_status']);
            self::assertInstanceOf(\DateTimeInterface::class, $values['email_verified_at']);

            return true;
        })->andReturn(1);
        $client->shouldReceive('refresh')->once()->andReturnUsing(function () use ($client) {
            $client->forceFill(['auth_status' => 'active', 'email_verified_at' => '2026-10-24 12:00:00']);

            return $client;
        });
        $verified = 0;
        $this->fx->app['events']->listen(\Illuminate\Auth\Events\Verified::class, function () use (&$verified) { $verified++; });
        $request = $this->verificationRequest('https://stage16.test/verify-email/11/'.sha1($client->email), $client);
        $before = $this->fx->session->getId();
        $response = (new EmailVerificationController)->verify($request);
        self::assertSame('https://stage16.test/account', $response->getTargetUrl());
        self::assertNotSame($before, $this->fx->session->getId());
        self::assertSame(1, $verified);
        self::assertTrue($client->hasAccountAccess());
        (new EmailVerificationController)->verify($request);
        self::assertSame(1, $verified, 'Native-style repeated visits are idempotent.');
    }

    public function testSuspendedClientCannotBeReactivatedByVerificationModel(): void
    {
        $client = $this->client(['auth_status' => 'suspended', 'email_verified_at' => null], true);
        $client->shouldNotReceive('newQuery');
        self::assertFalse($client->markEmailAsVerified());
        self::assertSame('suspended', $client->auth_status);
        self::assertFalse($client->hasVerifiedEmail());
    }

    public function testNativeSessionMiddlewareRejectsOldPasswordSessionAfterReset(): void
    {
        $client = $this->client();
        [$guard, , $auth] = $this->guards([$client]);
        (new ClientSessionController)->store($this->fx->request(['email' => $client->email, 'password' => self::PASSWORD]));
        $request = $this->fx->request();
        $request->setUserResolver($auth->userResolver());
        $middleware = new \Illuminate\Session\Middleware\AuthenticateSession($auth);
        self::assertSame('accepted', $middleware->handle($request, static fn () => new Response('accepted'))->getContent());
        $client->forceFill(['password' => $this->fx->hasher->make('Replacement synthetic password!')]);
        try {
            $middleware->handle($request, static fn () => self::fail('Old password session remained authorized.'));
            self::fail('Password-changed session was accepted.');
        } catch (\Illuminate\Auth\AuthenticationException $exception) {
            self::assertSame(['client'], $exception->guards());
        }
        self::assertFalse($guard->check());
        self::assertSame([], $this->fx->session->all());
    }

    public static function multibyteLoginGuards(): iterable
    {
        yield 'customer' => [ClientSessionController::class, 'email', 'customer@example.test'];
        yield 'administrator' => [AdminSessionController::class, 'login', 'synthetic-admin'];
    }

    #[DataProvider('multibyteLoginGuards')]
    public function testLoginRejectsPasswordsBeyondBcryptByteLimit(string $controller, string $identifier, string $value): void
    {
        $hash = $this->fx->hasher->make(str_repeat('é', 36));
        [$client, $admin] = $this->guards([$this->client(['password' => $hash])], [$this->administrator(['password' => $hash])]);
        try {
            (new $controller)->store($this->fx->request([$identifier => $value, 'password' => str_repeat('é', 37)]));
            self::fail('A longer byte sequence must not authenticate through bcrypt truncation.');
        } catch (ValidationException $exception) {
            self::assertArrayHasKey('password', $exception->errors());
        }
        self::assertFalse($client->check());
        self::assertFalse($admin->check());
    }

    public function testVerificationLostStatusTransitionDoesNotDispatchVerifiedOrActivate(): void
    {
        $client = $this->client(['auth_status' => 'pending', 'email_verified_at' => null], true);
        $query = Mockery::mock(\Illuminate\Database\Eloquent\Builder::class);
        $client->shouldReceive('newQuery')->once()->andReturn($query);
        $query->shouldReceive('whereKey', 'whereRaw', 'where', 'whereNull')->andReturnSelf();
        $query->shouldReceive('update')->once()->andReturn(0);
        $client->shouldReceive('refresh')->once()->andReturnUsing(function () use ($client) {
            $client->forceFill(['auth_status' => 'suspended']);

            return $client;
        });
        $verified = 0;
        $this->fx->app['events']->listen(\Illuminate\Auth\Events\Verified::class, function () use (&$verified) { $verified++; });
        try {
            (new EmailVerificationController)->verify($this->verificationRequest('https://stage16.test/verify-email/11/'.sha1($client->email), $client));
            self::fail('A lost conditional update must not produce activation.');
        } catch (HttpException $exception) {
            self::assertSame(403, $exception->getStatusCode());
        }
        self::assertSame(0, $verified);
        self::assertSame('suspended', $client->auth_status);
        self::assertFalse($client->hasVerifiedEmail());
    }

    public function testSuspendingClientInvalidatesPreviouslyIssuedRecoveryProof(): void
    {
        $client = $this->client([], true);
        $client->shouldNotReceive('save');
        [$broker, $table] = $this->broker([$client], true);
        $token = $broker->createToken($client);
        $client->forceFill(['auth_status' => 'suspended']);
        $password = 'Replacement synthetic password!';
        $response = (new NewPasswordController)->store($this->fx->request(['email' => $client->email, 'token' => $token, 'password' => $password, 'password_confirmation' => $password]));
        self::assertSame('https://stage16.test/forgot-password', $response->getTargetUrl());
        self::assertSame('suspended', $client->auth_status);
        self::assertTrue($this->fx->hasher->check(self::PASSWORD, $client->password));
        self::assertCount(1, $table->rows, 'Denied proof is not reported as consumed success.');
    }

    public static function untrustedNotificationHosts(): iterable
    {
        yield 'direct attacker host' => [[]];
        yield 'standard forwarded attacker host' => [['Forwarded' => 'for=192.0.2.1;host=forwarded-attacker.example.test;proto=http']];
        yield 'x-forwarded attacker host' => [['X-Forwarded-Host' => 'proxy-attacker.example.test', 'X-Forwarded-Proto' => 'http']];
    }

    #[DataProvider('untrustedNotificationHosts')]
    public function testNativeNotificationMailActionsUseTrustedRootWithoutMutatingRequestUrl(array $headers): void
    {
        $this->fx->app['config']->set('app.url', 'https://approved.example.test:8443/localapp');
        (new \App\Providers\AuthServiceProvider($this->fx->app))->boot();
        $request = $this->fx->request([], 'GET', 'http://attacker.example.test/reset-password/synthetic');
        $request->headers->add($headers);
        $previousProxies = Request::getTrustedProxies();
        $previousHeaderSet = Request::getTrustedHeaderSet();
        Request::setTrustedProxies(['127.0.0.1'], Request::HEADER_FORWARDED | Request::HEADER_X_FORWARDED_HOST | Request::HEADER_X_FORWARDED_PROTO);
        try {
            $this->fx->url->setRequest($request);
            $requestRoot = $this->fx->url->to('/unchanged');
            self::assertStringContainsString('attacker', $requestRoot);
            // Real pages commonly generate route links before notifying. A clone
            // must not retain a cached RouteUrlGenerator pointing at the original.
            $prewarmedRoute = $this->fx->url->route('password.reset', ['token' => str_repeat('c', 64)]);
            self::assertStringContainsString('attacker', $prewarmedRoute);
            $client = $this->client(['auth_status' => 'pending', 'email_verified_at' => null]);
            $token = str_repeat('a', 64); // Synthetic proof, not a delivered credential.
            $reset = (new \Illuminate\Auth\Notifications\ResetPassword($token))->toMail($client);
            $verify = (new \Illuminate\Auth\Notifications\VerifyEmail)->toMail($client);
            foreach ([$reset->actionUrl, $verify->actionUrl] as $url) {
                self::assertSame('https', parse_url($url, PHP_URL_SCHEME));
                self::assertSame('approved.example.test', parse_url($url, PHP_URL_HOST));
                self::assertSame(8443, parse_url($url, PHP_URL_PORT));
                self::assertStringStartsWith('/localapp/', parse_url($url, PHP_URL_PATH));
                self::assertStringNotContainsString('attacker', $url);
            }
            self::assertStringContainsString('/reset-password/'.$token, $reset->actionUrl);
            parse_str((string) parse_url($reset->actionUrl, PHP_URL_QUERY), $query);
            self::assertSame($client->email, $query['email']);
            self::assertTrue($this->fx->url->hasValidSignature(Request::create($verify->actionUrl)));
            $foreign = str_replace('https://approved.example.test:8443', 'https://attacker.example.test', $verify->actionUrl);
            self::assertFalse($this->fx->url->hasValidSignature(Request::create($foreign)));
            self::assertSame($requestRoot, $this->fx->url->to('/unchanged'), 'Notification root forcing must remain on the cloned generator.');
            self::assertSame($prewarmedRoute, $this->fx->url->route('password.reset', ['token' => str_repeat('c', 64)]));
            self::assertSame('attacker.example.test', $request->headers->get('host'));
            self::assertFalse($this->fx->app->resolved('db'));
            self::assertFalse($this->fx->app->resolved('mailer'));
            self::assertFalse($this->fx->app->resolved('mail.manager'));
        } finally {
            Request::setTrustedProxies($previousProxies, $previousHeaderSet);
        }
    }

    public static function invalidNotificationRoots(): iterable
    {
        yield 'missing' => [null, 'local'];
        yield 'wrong type' => [[], 'local'];
        yield 'relative' => ['/localapp', 'local'];
        yield 'host only' => ['//approved.example.test', 'local'];
        yield 'non-http' => ['ftp://approved.example.test', 'local'];
        yield 'userinfo' => ['https://synthetic@approved.example.test', 'local'];
        yield 'password userinfo' => ['https://synthetic:synthetic@approved.example.test', 'local'];
        yield 'query' => ['https://approved.example.test?tracking=unsafe', 'local'];
        yield 'fragment' => ['https://approved.example.test#unsafe', 'local'];
        yield 'production requires tls' => ['http://approved.example.test', 'production'];
    }

    #[DataProvider('invalidNotificationRoots')]
    public function testInvalidNotificationRootCannotBuildMailActionOrResolveTransport(mixed $root, string $environment): void
    {
        $this->fx->app['config']->set('app.url', $root);
        $this->fx->app['config']->set('app.env', $environment);
        (new \App\Providers\AuthServiceProvider($this->fx->app))->boot();
        $client = $this->client();
        foreach ([new \Illuminate\Auth\Notifications\ResetPassword(str_repeat('b', 64)), new \Illuminate\Auth\Notifications\VerifyEmail] as $notification) {
            try {
                $notification->toMail($client);
                self::fail('Invalid configured notification origin was accepted.');
            } catch (\LogicException $exception) {
                self::assertSame('Authentication notification root is unavailable.', $exception->getMessage());
            }
        }
        self::assertSame('https://stage16.test/unchanged', $this->fx->url->to('/unchanged'));
        self::assertFalse($this->fx->app->resolved('db'));
        self::assertFalse($this->fx->app->resolved('mailer'));
        self::assertFalse($this->fx->app->resolved('mail.manager'));
    }

    public function testResetStorageFailureRollsBackWithoutConsumingProofOrReportingSuccess(): void
    {
        $client = $this->client([], true);
        [$broker, $table] = $this->broker([$client], true);
        $token = $broker->createToken($client);
        $tokenHash = $table->rows[$client->email]['token'];
        $table->operations = [];
        $client->shouldReceive('save')->once()->andThrow(new \RuntimeException('Synthetic storage failure.'));
        $events = 0;
        $this->fx->app['events']->listen(\Illuminate\Auth\Events\PasswordReset::class, function () use (&$events): void { $events++; });
        $password = 'Replacement synthetic password!';
        $beforeId = $this->fx->session->getId();
        try {
            (new NewPasswordController)->store($this->fx->request(['email' => $client->email, 'token' => $token, 'password' => $password, 'password_confirmation' => $password]));
            self::fail('Failed password storage must not report reset success.');
        } catch (\RuntimeException $exception) {
            self::assertSame('Synthetic storage failure.', $exception->getMessage());
        }
        self::assertSame(['transaction-begin', 'client-lock', 'client-lock-read', 'token-read', 'transaction-rollback'], $table->operations);
        self::assertTrue(hash_equals($tokenHash, $table->rows[$client->email]['token']));
        self::assertTrue(hash_equals($beforeId, $this->fx->session->getId()));
        self::assertSame(0, $events);
    }

    public function testVerificationUsesBoundByteExactAddressAndCannotApproveChangedAlias(): void
    {
        $client = $this->client(['auth_status' => 'pending', 'email_verified_at' => null], true);
        $query = Mockery::mock(\Illuminate\Database\Eloquent\Builder::class);
        $client->shouldReceive('newQuery')->once()->andReturn($query);
        $query->shouldReceive('whereKey')->once()->with(11)->andReturnSelf();
        $query->shouldReceive('whereRaw')->once()->with('BINARY `email` = ?', ['customer@example.test'])->andReturnSelf();
        $query->shouldReceive('where')->once()->with('auth_status', 'pending')->andReturnSelf();
        $query->shouldReceive('whereNull')->once()->with('email_verified_at')->andReturnSelf();
        $query->shouldReceive('update')->once()->andReturn(0);
        $client->shouldReceive('refresh')->once()->andReturnUsing(function () use ($client) {
            $client->forceFill(['email' => 'cústomer@example.test']);

            return $client;
        });
        self::assertFalse($client->markEmailAsVerified());
        self::assertSame('cústomer@example.test', $client->email);
        self::assertSame('pending', $client->auth_status);
        self::assertFalse($client->hasVerifiedEmail());
    }
}
