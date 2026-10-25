<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Administrator;
use App\Models\Client;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Stage16NativeTestCase;

/**
 * Native Kernel/SQL tests for the separately approved isolated Stage 16 target.
 * The parent owns target/account preflight and a transaction per test. No schema
 * discovery, migrations, cleanup SQL, RefreshDatabase or real delivery lives here.
 */
final class Stage16NativeAuthenticationTest extends Stage16NativeTestCase
{
    private const SYNTHETIC_PASSWORD = 'Stage16 fictional password!';

    private function activeClient(array $attributes = []): Client
    {
        return $this->client(array_merge([
            'password' => Hash::make(self::SYNTHETIC_PASSWORD),
            'auth_status' => 'active', 'email_verified_at' => now(),
        ], $attributes));
    }

    private function enabledAdministrator(array $attributes = []): Administrator
    {
        return $this->administrator(array_merge([
            'password' => Hash::make(self::SYNTHETIC_PASSWORD), 'auth_enabled' => true,
        ], $attributes));
    }

    private function registration(array $attributes = []): array
    {
        return array_merge([
            'nom' => 'Fictional', 'prenom' => 'Customer', 'email' => 'new.registration@example.test',
            'password' => self::SYNTHETIC_PASSWORD, 'password_confirmation' => self::SYNTHETIC_PASSWORD,
        ], $attributes);
    }

    public function testBootstrappedConfigurationHasOnlyApprovedIdentityProvidersAndBroker(): void
    {
        self::assertSame(['client', 'admin'], array_keys(config('auth.guards')));
        self::assertSame(['clients', 'administrators'], array_keys(config('auth.providers')));
        self::assertSame(['clients'], array_keys(config('auth.passwords')));
        self::assertSame('client', config('auth.defaults.guard'));
        self::assertSame('clients', config('auth.defaults.passwords'));
    }

    public function testRegistrationPersistsNormalizedPendingCustomerWithModernHash(): void
    {
        $before = Client::query()->count();
        $this->postWithCsrf('/registerPost', $this->registration(['email' => ' NEW.REGISTRATION@EXAMPLE.TEST ']))
            ->assertRedirect(route('client'))->assertSessionHas('status');
        self::assertSame($before + 1, Client::query()->count());
        $created = Client::query()->where('email', 'new.registration@example.test')->sole();
        self::assertTrue(Hash::check(self::SYNTHETIC_PASSWORD, $created->password));
        self::assertTrue(password_get_info($created->password)['algo'] !== null);
        self::assertSame('Client', $created->profil);
        self::assertSame(1, (int) $created->roles);
        self::assertSame('pending', $created->auth_status);
        self::assertNull($created->email_verified_at);
        $this->assertGuest('client');
        $this->assertGuest('admin');
        Notification::assertSentTo($created, VerifyEmail::class);
    }

    public function testSubmittedSellerAdminAndActivationFieldsCannotElevateRegistration(): void
    {
        $this->postWithCsrf('/registerPost', $this->registration([
            'profil' => 'Vendeur', 'profile' => 'admin', 'roles' => 999,
            'auth_status' => 'active', 'email_verified_at' => '2026-10-25 00:00:00',
            'auth_enabled' => 1, 'etat' => 'Actif',
        ]))->assertRedirect(route('client'));
        $created = Client::query()->where('email', 'new.registration@example.test')->sole();
        self::assertSame('Client', $created->profil);
        self::assertSame(1, (int) $created->roles);
        self::assertSame('pending', $created->auth_status);
        self::assertNull($created->email_verified_at);
        self::assertNull($created->profile);
        self::assertNull($created->etat);
        $this->assertGuest('client');
        $this->assertGuest('admin');
    }

    public function testDuplicateNormalizedEmailReturnsSamePublicResponseWithoutReplacingPassword(): void
    {
        $client = $this->activeClient(['email' => 'duplicate@example.test']);
        $original = $client->password;
        $before = Client::query()->count();
        $response = $this->postWithCsrf('/registerPost', $this->registration(['email' => ' DUPLICATE@EXAMPLE.TEST ']));
        $response->assertRedirect(route('client'))->assertSessionHas('status', __('authstage16.registration_received'));
        self::assertSame($before, Client::query()->count());
        self::assertTrue(hash_equals($original, $client->fresh()->password));
        Notification::assertNothingSent();
        $this->assertGuest('client');
    }

    public static function invalidRegistrations(): iterable
    {
        yield 'invalid email' => [['email' => 'not-an-email'], 'email'];
        yield 'missing name' => [['nom' => ''], 'nom'];
        yield 'short password' => [['password' => 'short', 'password_confirmation' => 'short'], 'password'];
        yield 'mismatched confirmation' => [['password_confirmation' => 'different fictional password'], 'password'];
        yield 'bcrypt byte overflow' => [['password' => str_repeat('é', 40), 'password_confirmation' => str_repeat('é', 40)], 'password'];
    }

    #[DataProvider('invalidRegistrations')]
    public function testInvalidRegistrationCannotCreateIdentity(array $changes, string $field): void
    {
        $before = Client::query()->count();
        $this->postWithCsrf('/registerPost', $this->registration($changes))->assertSessionHasErrors($field);
        self::assertSame($before, Client::query()->count());
        self::assertNull(session()->getOldInput('password'));
        self::assertNull(session()->getOldInput('password_confirmation'));
        Notification::assertNothingSent();
        $this->assertGuest('client');
    }

    public function testCorrectCustomerCredentialsLoadNativeProviderAndRotateSession(): void
    {
        $client = $this->activeClient();
        $this->establishSession();
        $before = session()->getId();
        $this->postWithCsrf('/clientPost', ['email' => ' '.strtoupper($client->email).' ', 'password' => self::SYNTHETIC_PASSWORD])
            ->assertRedirect(route('auth.account'));
        self::assertFalse(hash_equals($before, session()->getId()));
        $this->assertAuthenticatedAs($client, 'client');
        $this->assertGuest('admin');
        $this->get('/account')->assertOk()->assertViewHas('client', fn (Client $resolved): bool => $resolved->is($client));
    }

    public static function wrongCredentials(): iterable
    {
        yield 'incorrect password' => ['wrong', null];
        yield 'unsupported historical hash' => [self::SYNTHETIC_PASSWORD, md5(self::SYNTHETIC_PASSWORD)];
    }

    #[DataProvider('wrongCredentials')]
    public function testWrongOrUnsupportedPasswordCannotAuthenticate(string $password, ?string $storedHash): void
    {
        $client = $this->activeClient($storedHash === null ? [] : ['password' => $storedHash]);
        $this->postWithCsrf('/clientPost', ['email' => $client->email, 'password' => $password])->assertSessionHasErrors('email');
        $this->assertGuest('client');
        $this->assertGuest('admin');
    }

    public function testUnknownCustomerUsesSameGenericCredentialError(): void
    {
        $this->postWithCsrf('/clientPost', ['email' => 'absent.customer@example.test', 'password' => self::SYNTHETIC_PASSWORD])
            ->assertSessionHasErrors(['email' => __('auth.failed')]);
        $this->assertGuest('client');
    }

    public function testAnonymousAndLegacyRowSessionsCannotAuthenticateEitherGuard(): void
    {
        $client = $this->activeClient();
        $this->withSession(['client' => ['id' => $client->getKey(), 'profil' => 'Vendeur'], 'user' => ['id' => $client->getKey(), 'role' => 'admin']]);
        $this->get('/account')->assertRedirect(route('client'));
        $this->get('/admin/account')->assertRedirect(route('Login'));
        self::assertFalse(session()->has('client'));
        self::assertFalse(session()->has('user'));
        $this->assertGuest('client');
        $this->assertGuest('admin');
    }

    public function testCustomerLoginRejectsBcryptTruncationAndRememberMe(): void
    {
        $client = $this->activeClient(['password' => Hash::make(str_repeat('é', 36))]);
        $this->postWithCsrf('/clientPost', ['email' => $client->email, 'password' => str_repeat('é', 37)])
            ->assertSessionHasErrors('password');
        $this->postWithCsrf('/clientPost', ['email' => $client->email, 'password' => str_repeat('é', 36), 'remember' => 1])
            ->assertSessionHasErrors('remember');
        $this->assertGuest('client');
    }

    public function testPendingClientMayReachVerificationButCannotAccessActivatedAccount(): void
    {
        $client = $this->activeClient(['auth_status' => 'pending', 'email_verified_at' => null]);
        $this->postWithCsrf('/clientPost', ['email' => $client->email, 'password' => self::SYNTHETIC_PASSWORD])
            ->assertRedirect(route('verification.notice'));
        $this->assertAuthenticatedAs($client, 'client');
        $this->get('/account')->assertRedirect(route('verification.notice'));
        $this->get('/email/verify')->assertOk();
        $this->postWithCsrf('/email/verification-notification')->assertRedirect(route('verification.notice'));
        Notification::assertSentTo($client, VerifyEmail::class);
        self::assertSame('pending', $client->fresh()->auth_status);
        self::assertNull($client->fresh()->email_verified_at);
    }

    public static function deniedClientStatuses(): iterable
    {
        yield 'suspended verified' => ['suspended', true];
        yield 'suspended pending' => ['suspended', false];
        yield 'active without verification' => ['active', false];
        yield 'pending but already verified' => ['pending', true];
        yield 'unknown legacy status' => ['Actif', true];
    }

    #[DataProvider('deniedClientStatuses')]
    public function testInactiveOrInconsistentCustomerCannotLogin(string $status, bool $verified): void
    {
        $client = $this->activeClient(['auth_status' => $status, 'email_verified_at' => $verified ? now() : null]);
        $this->postWithCsrf('/clientPost', ['email' => $client->email, 'password' => self::SYNTHETIC_PASSWORD])
            ->assertSessionHasErrors('email');
        $this->assertGuest('client');
    }

    public function testSuspensionIsObservedOnNextDatabaseBackedAccountRequest(): void
    {
        $client = $this->activeClient();
        $this->postWithCsrf('/clientPost', ['email' => $client->email, 'password' => self::SYNTHETIC_PASSWORD])->assertRedirect();
        $client->forceFill(['auth_status' => 'suspended'])->save();
        Auth::forgetGuards();
        $this->get('/account')->assertForbidden();
        $this->get('/email/verify')->assertForbidden();
        self::assertSame('suspended', $client->fresh()->auth_status);
    }

    public function testAccountRequestCannotChooseAnotherCustomerByQueryIdentifier(): void
    {
        $first = $this->activeClient();
        $other = $this->activeClient();
        $this->postWithCsrf('/clientPost', ['email' => $first->email, 'password' => self::SYNTHETIC_PASSWORD])->assertRedirect();
        $this->get('/account?id='.$other->getKey())->assertOk()
            ->assertViewHas('client', fn (Client $resolved): bool => $resolved->is($first) && !$resolved->is($other));
        $this->get('/admin/account')->assertRedirect(route('Login'));
        $this->assertGuest('admin');
    }

    public function testEnabledAdministratorUsesIndependentNativeGuard(): void
    {
        $administrator = $this->enabledAdministrator();
        $this->establishSession();
        $before = session()->getId();
        $this->postWithCsrf('/loginPost', ['login' => ' '.$administrator->login.' ', 'password' => self::SYNTHETIC_PASSWORD])
            ->assertRedirect(route('auth.admin-status'));
        self::assertFalse(hash_equals($before, session()->getId()));
        $this->assertAuthenticatedAs($administrator, 'admin');
        $this->assertGuest('client');
        $this->get('/admin/account')->assertOk()->assertViewHas('administrator', fn (Administrator $resolved): bool => $resolved->is($administrator));
        $this->get('/account')->assertRedirect(route('client'));
    }

    public function testDisabledAdministratorAndWrongOrHistoricalPasswordCannotLogin(): void
    {
        $administrator = $this->enabledAdministrator(['auth_enabled' => false]);
        $this->postWithCsrf('/loginPost', ['login' => $administrator->login, 'password' => self::SYNTHETIC_PASSWORD])
            ->assertSessionHasErrors('login');
        $administrator->forceFill(['auth_enabled' => true])->save();
        $this->postWithCsrf('/loginPost', ['login' => $administrator->login, 'password' => 'wrong'])
            ->assertSessionHasErrors('login');
        $administrator->forceFill(['password' => md5(self::SYNTHETIC_PASSWORD)])->save();
        $this->postWithCsrf('/loginPost', ['login' => $administrator->login, 'password' => self::SYNTHETIC_PASSWORD])
            ->assertSessionHasErrors('login');
        $this->assertGuest('admin');
        $this->assertGuest('client');
    }

    public function testAdministratorLoginRejectsBcryptByteOverflow(): void
    {
        $administrator = $this->enabledAdministrator(['password' => Hash::make(str_repeat('é', 36))]);
        $this->postWithCsrf('/loginPost', ['login' => $administrator->login, 'password' => str_repeat('é', 37)])
            ->assertSessionHasErrors('password');
        $this->assertGuest('admin');
    }

    public static function publicAdministratorOperations(): iterable
    {
        foreach (['/admin/register', '/admin/forgot-password', '/admin/reset-password/synthetic'] as $uri) {
            yield $uri => [$uri];
        }
    }

    #[DataProvider('publicAdministratorOperations')]
    public function testAdministratorSelfRegistrationAndRecoveryAreAbsent(string $uri): void
    {
        $before = Administrator::query()->count();
        $this->get($uri)->assertNotFound();
        $this->postWithCsrf($uri, ['login' => 'synthetic-public-admin', 'password' => self::SYNTHETIC_PASSWORD])->assertNotFound();
        self::assertSame($before, Administrator::query()->count());
        Notification::assertNothingSent();
    }

    public function testCustomerAndSellerProfilesCannotReachAdministratorOrLegacySellerCapabilities(): void
    {
        $client = $this->activeClient(['profil' => 'Vendeur']);
        $this->postWithCsrf('/clientPost', ['email' => $client->email, 'password' => self::SYNTHETIC_PASSWORD])->assertRedirect(route('auth.account'));
        $this->get('/admin/account')->assertRedirect(route('Login'));
        $this->postWithCsrf('/nouveau_fouPost', ['profil' => 'Vendeur', 'password' => self::SYNTHETIC_PASSWORD])->assertForbidden();
        $this->get('/mes-publications')->assertForbidden();
        $this->assertGuest('admin');
    }

    public static function logoutUris(): iterable
    {
        yield 'customer logout' => ['/Deconnexion_client', 'client'];
        yield 'administrator logout' => ['/Deconnexion', 'Login'];
    }

    #[DataProvider('logoutUris')]
    public function testLogoutInvalidatesBothGuardsOldSessionAndCsrf(string $uri, string $loginRoute): void
    {
        $client = $this->activeClient();
        $administrator = $this->enabledAdministrator();
        $this->postWithCsrf('/clientPost', ['email' => $client->email, 'password' => self::SYNTHETIC_PASSWORD])->assertRedirect();
        $this->postWithCsrf('/loginPost', ['login' => $administrator->login, 'password' => self::SYNTHETIC_PASSWORD])->assertRedirect();
        $this->assertAuthenticatedAs($client, 'client');
        $this->assertAuthenticatedAs($administrator, 'admin');
        session()->put('synthetic-private-marker', true);
        $before = session()->getId();
        $csrf = session()->token();
        $this->postWithCsrf($uri)->assertRedirect(route($loginRoute));
        self::assertFalse(hash_equals($before, session()->getId()));
        self::assertFalse(hash_equals($csrf, session()->token()));
        self::assertFalse(session()->has('synthetic-private-marker'));
        $this->assertGuest('client');
        $this->assertGuest('admin');
        $this->get('/account')->assertRedirect(route('client'));
        $this->get('/admin/account')->assertRedirect(route('Login'));
    }

    public function testRealCsrfRejectsMissingAndForeignProofBeforeRegistration(): void
    {
        self::assertFalse($this->app->runningUnitTests(), 'Native suite must not enable the Laravel CSRF testing bypass.');
        $this->establishSession();
        $before = Client::query()->count();
        $this->post('/registerPost', $this->registration())->assertStatus(419);
        $this->post('/registerPost', $this->registration(['_token' => 'foreign-synthetic-proof']))->assertStatus(419);
        self::assertSame($before, Client::query()->count());
        $this->assertGuest('client');
    }

    public function testMalformedEncryptedCsrfHeaderCannotBecomeServerError(): void
    {
        $this->establishSession();
        $this->withHeader('X-XSRF-TOKEN', 'not-a-valid-encrypted-synthetic-token')
            ->post('/registerPost', $this->registration())->assertStatus(419);
        Notification::assertNothingSent();
    }

    public function testNativeOriginMismatchKeeps403WithoutRegistrationOrDelivery(): void
    {
        $this->establishSession();
        $before = Client::query()->count();
        $middleware = \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class;
        $previous = (new \ReflectionClass($middleware))->getStaticPropertyValue('originOnly');
        $middleware::useOriginOnly(true);
        try {
            $this->withHeader('Sec-Fetch-Site', 'cross-site')->post('/registerPost', $this->registration())->assertForbidden();
        } finally {
            $middleware::useOriginOnly($previous);
        }
        self::assertSame($before, Client::query()->count());
        Notification::assertNothingSent();
    }

    public function testNormalizedCustomerIdentifierThrottlesLoginAttempts(): void
    {
        $client = $this->activeClient();
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $email = $attempt % 2 === 0 ? strtoupper($client->email) : ' '.$client->email.' ';
            $this->postWithCsrf('/clientPost', ['email' => $email, 'password' => 'incorrect'])->assertSessionHasErrors('email');
        }
        $this->postWithCsrf('/clientPost', ['email' => $client->email, 'password' => self::SYNTHETIC_PASSWORD])->assertStatus(429);
        $this->assertGuest('client');
    }

    public function testChangingUnknownEmailCannotBypassIpLoginLimit(): void
    {
        for ($attempt = 0; $attempt < 20; $attempt++) {
            $this->postWithCsrf('/clientPost', ['email' => 'absent-'.$attempt.'@example.test', 'password' => 'incorrect'])->assertSessionHasErrors('email');
        }
        $this->postWithCsrf('/clientPost', ['email' => 'another.absent@example.test', 'password' => 'incorrect'])->assertStatus(429);
        $this->assertGuest('client');
    }

    public function testAdministratorLoginIsThrottledIndependently(): void
    {
        $administrator = $this->enabledAdministrator();
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postWithCsrf('/loginPost', ['login' => $administrator->login, 'password' => 'incorrect'])->assertSessionHasErrors('login');
        }
        $this->postWithCsrf('/loginPost', ['login' => $administrator->login, 'password' => self::SYNTHETIC_PASSWORD])->assertStatus(429);
        $this->assertGuest('admin');
    }

    public function testLegacyIdResetAndFinancialPermissionMutationsStayDeniedWithValidCsrf(): void
    {
        $client = $this->activeClient();
        $hash = $client->password;
        $this->postWithCsrf('/resetPost/'.$client->getKey(), ['password' => self::SYNTHETIC_PASSWORD])->assertForbidden();
        self::assertTrue(hash_equals($hash, $client->fresh()->password));
        $this->postWithCsrf('/clientPost', ['email' => $client->email, 'password' => self::SYNTHETIC_PASSWORD])->assertRedirect();
        $this->postWithCsrf('/permissionPost/1', ['role' => 'admin'])->assertForbidden();
        $this->postWithCsrf('/create-payment-intent', ['amount' => 1])->assertForbidden();
        $this->get('/payment/payment-stripe/1')->assertForbidden();
        $this->get('/clear-cache')->assertForbidden();
    }

    public function testEnabledAdministratorStillCannotBypassUnapprovedBusinessPolicies(): void
    {
        $administrator = $this->enabledAdministrator();
        $this->postWithCsrf('/loginPost', ['login' => $administrator->login, 'password' => self::SYNTHETIC_PASSWORD])->assertRedirect();
        $this->postWithCsrf('/permissionPost/1', ['role' => 'admin'])->assertForbidden();
        $this->postWithCsrf('/nouveau_fouPost', ['profil' => 'Vendeur'])->assertForbidden();
        $this->postWithCsrf('/create-payment-intent', ['amount' => 1])->assertForbidden();
    }

    public static function collationEquivalentIdentifiers(): iterable
    {
        yield 'customer email accents' => ['client', 'qa.resume@example.test', 'qa.résumé@example.test'];
        yield 'administrator login accents' => ['admin', 'qa-resume-admin', 'qa-résumé-admin'];
        yield 'administrator nonbreaking padding' => ['admin', 'qa-nbsp-admin', "qa-nbsp-admin\u{00A0}"];
        yield 'administrator maximum-length ligature' => ['admin', str_repeat('a', 253).'ss', str_repeat('a', 253).'ß'];
    }

    #[DataProvider('collationEquivalentIdentifiers')]
    public function testDatabaseEquivalentIdentityAliasesCannotMultiplyFiveAttemptLimit(string $guard, string $firstIdentifier, string $secondIdentifier): void
    {
        $identifiers = [$firstIdentifier, $secondIdentifier];
        if ($guard === 'client') {
            $identity = $this->activeClient(['email' => $firstIdentifier]);
            $column = 'email';
            $uri = '/clientPost';
        } else {
            $identity = $this->enabledAdministrator(['login' => $firstIdentifier]);
            $column = 'login';
            $uri = '/loginPost';
        }
        self::assertTrue($identity->is($identity->newQuery()->where($column, $identifiers[1])->sole()), 'COLLATION_ALIASES_RESOLVE_ONE_NATIVE_IDENTITY');
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postWithCsrf($uri, [$column => $identifiers[$attempt % 2], 'password' => 'incorrect'])->assertSessionHasErrors($column);
        }
        // Five is an identity budget, not five per spelling. The independently
        // tested twenty-attempt IP budget must not hide equivalent-identity gaps.
        $this->postWithCsrf($uri, [$column => $identifiers[1], 'password' => self::SYNTHETIC_PASSWORD])->assertStatus(429);
        $this->assertGuest($guard);
    }

    private function useNativeSessionDevice(array $encryptedCookies, array $defaultCookies = []): void
    {
        $this->unencryptedCookies = $encryptedCookies;
        $this->defaultCookies = $defaultCookies;
        $this->app['auth']->forgetGuards();
        $this->app['session']->forgetDrivers();
        $this->app->forgetInstance('session.store');
    }

    public function testIndependentFileSessionsDocumentLogoutScopeAndPasswordRevocation(): void
    {
        $client = $this->activeClient();
        $this->postWithCsrf('/clientPost', ['email' => $client->email, 'password' => self::SYNTHETIC_PASSWORD])->assertRedirect();
        $firstId = session()->getId();
        $firstCookies = $this->unencryptedCookies;
        $firstDefaultCookies = $this->defaultCookies;

        $this->useNativeSessionDevice([]);
        $this->establishSession();
        $this->postWithCsrf('/clientPost', ['email' => $client->email, 'password' => self::SYNTHETIC_PASSWORD])->assertRedirect();
        self::assertFalse(hash_equals($firstId, session()->getId()), 'DISTINCT_NATIVE_FILE_SESSION_IDENTITIES');
        $this->postWithCsrf('/Deconnexion_client')->assertRedirect(route('client'));

        $this->useNativeSessionDevice($firstCookies, $firstDefaultCookies);
        $this->get('/account')->assertOk();
        $this->assertAuthenticatedAs($client, 'client');
        // Logout affects the current browser. A persisted password change must
        // nevertheless revoke another device's existing password snapshot.
        $client->forceFill(['password' => Hash::make('Replacement Stage16 fictional password!')])->save();
        $this->get('/account')->assertRedirect(route('client'));
        $this->assertGuest('client');
    }

    public function testPreRoutingFailureWithDebugOffDoesNotExposePrivateExceptionData(): void
    {
        self::assertFalse(config('app.debug'), 'NATIVE_DEBUG_DISABLED');
        self::assertSame('null', config('logging.default'));
        $kernel = $this->app->make(\Illuminate\Contracts\Http\Kernel::class);
        $kernel->prependMiddleware(new class {
            public function handle($request, \Closure $next): never
            {
                throw new \RuntimeException('synthetic-private-proof-global-error');
            }
        });
        $response = $this->get('/client');
        $response->assertStatus(500);
        self::assertFalse(str_contains($response->getContent(), 'synthetic-private-proof-global-error'), 'PRE_ROUTING_EXCEPTION_REDACTED');
    }
}
