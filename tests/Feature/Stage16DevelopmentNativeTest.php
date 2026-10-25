<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Administrator;
use App\Models\Client;
use App\Support\Stage16DevelopmentProfile;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Testing\Fakes\NotificationFake;
use Illuminate\Testing\TestResponse;
use LogicException;

/**
 * One approved, sequential development acceptance run. It retains its two
 * registered fictional customers and uses the one separately provisioned admin.
 * No migration, seeder, fixture deletion, rollback or historical harness reuse.
 * The coordinator owns the private bootstrap, credentials and execution gate.
 */
final class Stage16DevelopmentNativeTest extends TestCase
{
    private Stage16DevelopmentProfile $profile;
    private array $privateSettings;

    public function createApplication()
    {
        $context = $GLOBALS['stage16c_native'] ?? null;
        if (!is_array($context) || !($context['profile'] ?? null) instanceof Stage16DevelopmentProfile
            || !is_array($context['settings'] ?? null)) {
            throw new LogicException('An approved private Stage16C context is required.');
        }
        $this->profile = $context['profile'];
        $this->privateSettings = $context['settings'];
        foreach (['fictional_password', 'replacement_password', 'administrator_login', 'administrator_password'] as $name) {
            if (!is_string($this->privateSettings[$name] ?? null) || $this->privateSettings[$name] === '') {
                throw new LogicException('Private fictional acceptance settings are incomplete.');
            }
        }
        $emails = $this->privateSettings['customer_emails'] ?? null;
        if (!is_array($emails) || !array_is_list($emails) || count($emails) !== 2 || $emails[0] === $emails[1]) {
            throw new LogicException('Exactly two distinct fictional acceptance identities are required.');
        }
        foreach ($emails as $email) {
            if (!is_string($email) || !preg_match('/\A[a-z0-9][a-z0-9._+-]*@example\.test\z/D', $email)) {
                throw new LogicException('Only normalized fictional identities are permitted.');
            }
        }
        $app = $this->profile->application();
        $app->make(Kernel::class)->bootstrap();
        $connection = $app['db']->connection('mysql');
        $this->profile->verifyConnection($connection->getPdo());
        // A lost connection stops this one-shot acceptance; never reconnect/retry a write.
        $connection->setReconnector(static function (): never {
            throw new LogicException('Stage16C native acceptance stopped after connection loss.');
        });

        return $app;
    }

    protected function tearDown(): void
    {
        // Disconnect only. Approved records, counters and diagnostics are retained.
        try {
            if (isset($this->app) && $this->app->bound('db')) {
                foreach ($this->app['db']->getConnections() as $connection) {
                    $connection->disconnect();
                }
            }
        } finally {
            if (isset($this->profile)) { $this->profile->restoreEnvironment(); }
            parent::tearDown();
        }
    }

    public function testApprovedDevelopmentAuthenticationLifecycle(): void
    {
        self::assertFalse($this->app->runningUnitTests(), 'Native CSRF bypass must remain disabled.');
        self::assertTrue(config('auth.foundation_enabled') === true && config('auth.notifications_enabled') === true);
        self::assertTrue(config('database.connections.mysql.database') === Stage16DevelopmentProfile::DATABASE);
        self::assertTrue(config('cache.default') === 'file' && config('session.driver') === 'file');
        self::assertTrue(Notification::getFacadeRoot() instanceof NotificationFake);
        self::assertTrue(Client::query()->count() === 0, 'Preflight identities must still be absent.');
        self::assertTrue(Administrator::query()->count() === 1, 'Only the separately approved administrator may exist.');
        $admin = Administrator::query()->sole();
        self::assertTrue($admin->login === $this->privateSettings['administrator_login'] && $admin->isEnabled());
        self::assertTrue(Hash::check($this->privateSettings['administrator_password'], $admin->password));
        [$emailA, $emailB] = $this->privateSettings['customer_emails'];
        $password = $this->privateSettings['fictional_password'];
        $replacement = $this->privateSettings['replacement_password'];

        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.61']);
        $this->establishSession();
        $this->assertHttpStatus($this->post('/registerPost', $this->registration($emailA)), 419, 'Missing CSRF proof must be rejected.');
        $this->assertHttpStatus($this->post('/registerPost', ['_token' => 'foreign-synthetic-proof'] + $this->registration($emailA)), 419, 'Foreign CSRF proof must be rejected.');
        self::assertTrue(Client::query()->count() === 0);

        $this->withHeader('Referer', Stage16DevelopmentProfile::URL.'/register');
        $this->redirect($this->postCsrf('/registerPost', $this->registration($emailA, ['nom' => ''])), '/register');
        self::assertTrue(Client::query()->count() === 0, 'Invalid input must not create an identity.');
        foreach ([$emailA, $emailB] as $email) {
            $this->redirect($this->postCsrf('/registerPost', $this->registration($email, [
                'profil' => 'Vendeur', 'profile' => 'admin', 'roles' => 999,
                'auth_status' => 'active', 'auth_enabled' => 1,
            ])), '/client');
            $created = Client::query()->where('email', $email)->sole();
            self::assertTrue(Hash::check($password, $created->password));
            self::assertTrue(password_get_info($created->password)['algo'] !== null);
            self::assertTrue($created->profil === 'Client' && (int) $created->roles === 1);
            self::assertTrue($created->profile === null && $created->etat === null);
            self::assertTrue($created->auth_status === 'pending' && $created->email_verified_at === null);
        }
        self::assertTrue(Client::query()->count() === 2);
        $a = Client::query()->where('email', $emailA)->sole();
        $b = Client::query()->where('email', $emailB)->sole();
        $originalHash = $a->password;
        $this->redirect($this->postCsrf('/registerPost', $this->registration(' '.strtoupper($emailA).' ')), '/client');
        self::assertTrue(Client::query()->count() === 2 && hash_equals($originalHash, $a->fresh()->password));

        // B cannot consume A's signed verification; B is then activated normally.
        $this->redirect($this->login($emailB, $password), '/email/verify');
        $this->redirect($this->get('/account'), '/email/verify');
        $this->assertHttpStatus($this->get($this->verificationUrl($a)), 403, 'Verification must bind the authenticated identity.');
        $this->redirect($this->get($this->verificationUrl($b)), '/account');
        self::assertTrue($b->fresh()->hasAccountAccess());
        $this->logout('/Deconnexion_client', '/client');

        $beforeLogin = session()->getId();
        $this->redirect($this->login($emailA, $password), '/email/verify');
        self::assertTrue(!hash_equals($beforeLogin, session()->getId()), 'Login must rotate the private session.');
        $this->assertHttpStatus($this->get('/email/verify'), 200);
        $this->redirect($this->get('/account'), '/email/verify');
        $this->assertHttpStatus($this->get($this->verificationUrl($a, true)), 403, 'Expired verification must be rejected.');
        $validVerification = $this->verificationUrl($a);
        $tampered = preg_replace('/signature=[a-f0-9]{64}/', 'signature='.str_repeat('0', 64), $validVerification);
        self::assertTrue(is_string($tampered) && $tampered !== $validVerification);
        $this->assertHttpStatus($this->get($tampered), 403, 'Tampered verification must be rejected.');
        self::assertTrue($a->fresh()->auth_status === 'pending');
        $beforeVerification = session()->getId();
        $this->redirect($this->get($validVerification), '/account');
        self::assertTrue($a->fresh()->hasAccountAccess());
        self::assertTrue(!hash_equals($beforeVerification, session()->getId()));
        $this->redirect($this->get($validVerification), '/account');
        $this->assertHttpStatus($this->get('/account'), 200);
        $this->redirect($this->get('/admin/account'), '/admin');
        self::assertTrue(auth('client')->id() === $a->id && auth('admin')->guest());
        $this->assertHttpStatus($this->postCsrf('/nouveau_fouPost', ['profil' => 'Vendeur']), 403);
        $this->assertHttpStatus($this->get('/mes-publications'), 403);
        $this->assertHttpStatus($this->postCsrf('/resetPost/'.$a->id, ['password' => $replacement]), 403);
        self::assertTrue(hash_equals($originalHash, $a->fresh()->password));
        $this->logout('/Deconnexion_client', '/client');

        // Real provider login after activation, independent of the registration session.
        $this->redirect($this->login($emailA, $password), '/account');
        $this->assertHttpStatus($this->get('/account'), 200);
        $this->logout('/Deconnexion_client', '/client');

        Notification::fake();
        $this->redirect($this->postCsrf('/forgot-password', ['email' => $emailA]), '/forgot-password');
        $notification = Notification::sent($a, ResetPassword::class)->last();
        self::assertTrue($notification instanceof ResetPassword && is_string($notification->token));
        $token = $notification->token;
        $record = $this->app['db']->table('client_password_reset_tokens')->where('email', $emailA)->sole();
        self::assertTrue(!hash_equals($token, $record->token) && Hash::check($token, $record->token));
        $captures = $this->profile->captureNotifications();
        self::assertTrue(count($captures) === 1 && $captures[0]['kind'] === 'reset');
        self::assertTrue(str_starts_with($captures[0]['url'], Stage16DevelopmentProfile::URL.'/reset-password/'));

        $this->redirect($this->reset($emailA, str_repeat('0', 64), $replacement), '/forgot-password');
        self::assertTrue(hash_equals($originalHash, $a->fresh()->password));
        $foreignHash = $b->fresh()->password;
        $this->redirect($this->reset($emailB, $token, $replacement), '/forgot-password');
        self::assertTrue(hash_equals($foreignHash, $b->fresh()->password));
        $oldNow = Carbon::getTestNow();
        try {
            Carbon::setTestNow(now()->addMinutes(61));
            $this->redirect($this->reset($emailA, $token, $replacement), '/forgot-password');
            self::assertTrue(hash_equals($originalHash, $a->fresh()->password));
        } finally {
            Carbon::setTestNow($oldNow);
        }
        $this->redirect($this->reset($emailA, $token, $replacement), '/client');
        $acceptedHash = $a->fresh()->password;
        self::assertTrue(Hash::check($replacement, $acceptedHash) && !Hash::check($password, $acceptedHash));
        self::assertTrue($this->app['db']->table('client_password_reset_tokens')->where('email', $emailA)->count() === 0);
        self::assertTrue(auth('client')->guest() && auth('admin')->guest());
        $this->redirect($this->reset($emailA, $token, $replacement), '/forgot-password');
        self::assertTrue(hash_equals($acceptedHash, $a->fresh()->password));
        $this->redirect($this->login($emailA, $password), '/client');
        self::assertTrue(auth('client')->guest(), 'The replaced password must no longer authenticate.');
        $this->redirect($this->login($emailA, $replacement), '/account');

        // Only the owned A identity's explicitly allowed status column changes.
        self::assertTrue(Client::query()->whereKey($a->id)->where('email', $emailA)->update(['auth_status' => 'suspended']) === 1);
        $this->assertHttpStatus($this->get('/account'), 403);
        $this->logout('/Deconnexion_client', '/client');
        $this->redirect($this->login($emailA, $replacement), '/client');
        self::assertTrue(auth('client')->guest());
        self::assertTrue($a->fresh()->auth_status === 'suspended' && $b->fresh()->hasAccountAccess());

        $this->redirect($this->postCsrf('/loginPost', [
            'login' => $this->privateSettings['administrator_login'],
            'password' => $this->privateSettings['administrator_password'],
        ]), '/admin/account');
        self::assertTrue(auth('admin')->id() === $admin->id && auth('client')->guest());
        $this->assertHttpStatus($this->get('/admin/account'), 200);
        $this->redirect($this->get('/account'), '/client');
        $this->assertHttpStatus($this->postCsrf('/permissionPost/1', ['role' => 'admin']), 403);
        $this->assertHttpStatus($this->postCsrf('/nouveau_fouPost', ['profil' => 'Vendeur']), 403);
        $this->logout('/Deconnexion', '/admin');
        foreach (['/admin/register', '/admin/forgot-password', '/admin/reset-password/synthetic'] as $path) {
            $this->assertHttpStatus($this->get($path), 404);
            $this->assertHttpStatus($this->postCsrf($path), 404);
        }

        // A separate nonexistent identity avoids poisoning the retained browser fixture.
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.62']);
        for ($attempt = 0; $attempt < 5; ++$attempt) {
            $this->redirect($this->login('stage16c-absent-throttle@example.test', $password), '/client');
        }
        $this->assertHttpStatus($this->login('stage16c-absent-throttle@example.test', $password), 429);
        self::assertTrue(Client::query()->count() === 2 && Administrator::query()->count() === 1);
        self::assertTrue($this->app['db']->table('client_password_reset_tokens')->count() === 0);
        Mail::assertNothingOutgoing();
    }

    /** Preserve native encrypted cookies between ordinary Kernel requests. */
    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        if (!is_string($uri) || !(str_starts_with($uri, '/') && !str_starts_with($uri, '//'))
            && !str_starts_with($uri, Stage16DevelopmentProfile::URL.'/')) {
            throw new LogicException('Only the fixed local acceptance origin is permitted.');
        }
        if ($this->app->resolved('auth')) { $this->app['auth']->forgetGuards(); }
        $response = parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
        foreach ($response->headers->getCookies() as $cookie) {
            $this->withUnencryptedCookie($cookie->getName(), (string) $cookie->getValue());
        }
        self::assertTrue($response->getStatusCode() < 500, 'Unexpected server failure: retain native evidence and stop.');

        return $response;
    }

    private function establishSession(): void
    {
        $this->withSession(['_token' => bin2hex(random_bytes(20))]);
        $this->withCookie(config('session.cookie'), $this->app['session']->getId());
    }

    private function registration(string $email, array $changes = []): array
    {
        return array_replace([
            'nom' => 'Fictional', 'prenom' => 'Stage16C Customer', 'email' => $email,
            'password' => $this->privateSettings['fictional_password'],
            'password_confirmation' => $this->privateSettings['fictional_password'],
        ], $changes);
    }

    private function postCsrf(string $uri, array $data = []): TestResponse
    {
        return $this->post($uri, ['_token' => session()->token()] + $data);
    }

    private function login(string $email, #[\SensitiveParameter] string $password): TestResponse
    {
        $this->withHeader('Referer', Stage16DevelopmentProfile::URL.'/client');

        return $this->postCsrf('/clientPost', ['email' => $email, 'password' => $password]);
    }

    private function reset(string $email, #[\SensitiveParameter] string $token, #[\SensitiveParameter] string $password): TestResponse
    {
        return $this->postCsrf('/reset-password', [
            'email' => $email, 'token' => $token, 'password' => $password, 'password_confirmation' => $password,
        ]);
    }

    private function verificationUrl(Client $client, bool $expired = false): string
    {
        $url = URL::temporarySignedRoute('verification.verify', $expired ? now()->subMinute() : now()->addMinutes(10), [
            'id' => $client->id, 'hash' => sha1($client->email),
        ]);
        self::assertTrue(str_starts_with($url, Stage16DevelopmentProfile::URL.'/'), 'Signed verification must retain the trusted local origin.');

        return $url;
    }

    private function logout(string $uri, string $destination): void
    {
        $session = session()->getId();
        $csrf = session()->token();
        $this->redirect($this->postCsrf($uri), $destination);
        self::assertTrue(!hash_equals($session, session()->getId()) && !hash_equals($csrf, session()->token()));
        self::assertTrue(auth('client')->guest() && auth('admin')->guest());
    }

    private function assertHttpStatus(TestResponse $response, int $status, string $message = 'Expected bounded authentication response.'): void
    {
        self::assertTrue($response->getStatusCode() === $status, $message);
    }

    private function redirect(TestResponse $response, string $path): void
    {
        $location = $response->headers->get('Location');
        self::assertTrue($response->getStatusCode() === 302 && is_string($location)
            && str_starts_with($location, Stage16DevelopmentProfile::URL.'/')
            && parse_url($location, PHP_URL_PATH) === $path, 'Expected local authentication redirect.');
    }
}
