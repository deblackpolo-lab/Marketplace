<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Client;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Tests\Support\Stage16NativeTestCase;
use Tests\Support\Stage16NativeEnvironment;

/**
 * Real Eloquent/broker/HTTP acceptance, permitted only by the isolated native
 * environment bootstrap. The base class owns connection checks and transactions.
 * Notification proofs stay in memory and must never appear in test output.
 */
final class Stage16NativeRecoveryTest extends Stage16NativeTestCase
{
    private const REPLACEMENT = 'Fictional-Replacement-Password-482!';

    protected function setUp(): void
    {
        parent::setUp();
        config(['auth.notifications_enabled' => true]);
        Notification::fake();
    }

    public function test_native_broker_persists_only_a_hash_and_uses_the_client_token_table(): void
    {
        $client = $this->identity();
        $token = Password::broker('clients')->createToken($client);
        $record = DB::table('client_password_reset_tokens')->where('email', $client->email)->first();

        self::assertNotNull($record);
        self::assertTrue(is_string($record->token) && $record->token !== $token);
        self::assertTrue(Hash::check($token, $record->token));
        self::assertTrue(Password::broker('clients')->tokenExists($client, $token));
        self::assertSame(1, DB::table('client_password_reset_tokens')->count());
        self::assertSame(['clients'], array_keys(config('auth.passwords')));
    }

    public function test_valid_token_changes_the_hash_without_activation_or_automatic_login(): void
    {
        $client = $this->identity();
        $originalHash = $client->password;
        $token = Password::broker('clients')->createToken($client);

        $this->submitReset($client->email, $token)->assertRedirect(route('client'))
            ->assertSessionHas('status', __('authstage16.reset_completed'));

        $client->refresh();
        self::assertTrue($client->password !== $originalHash);
        self::assertTrue(Hash::check(self::REPLACEMENT, $client->password));
        self::assertFalse(Hash::check(self::PASSWORD, $client->password));
        self::assertSame('pending', $client->auth_status);
        self::assertNull($client->email_verified_at);
        self::assertFalse(Password::broker('clients')->tokenExists($client, $token));
        self::assertSame(0, DB::table('client_password_reset_tokens')->count());
        $this->assertGuest('client');
        $this->assertGuest('admin');
    }

    public function test_password_changed_by_recovery_is_accepted_and_the_old_password_is_rejected(): void
    {
        $client = $this->identity(['auth_status' => 'active', 'email_verified_at' => now()]);
        $token = Password::broker('clients')->createToken($client);
        $this->submitReset($client->email, $token)->assertRedirect(route('client'));

        $this->postWithCsrf(route('clientPost'), ['email' => $client->email, 'password' => self::PASSWORD])
            ->assertSessionHasErrors('email');
        $this->assertGuest('client');
        $this->postWithCsrf(route('clientPost'), ['email' => $client->email, 'password' => self::REPLACEMENT])
            ->assertRedirect(route('auth.account'));
        $this->assertAuthenticatedAs($client->fresh(), 'client');
    }

    public function test_a_successfully_consumed_token_cannot_be_reused_sequentially(): void
    {
        $client = $this->identity();
        $token = Password::broker('clients')->createToken($client);
        $this->submitReset($client->email, $token)->assertRedirect(route('client'));
        $acceptedHash = $client->fresh()->password;

        $this->submitReset($client->email, $token)->assertRedirect(route('password.request'))
            ->assertSessionHas('status', __('authstage16.reset_invalid'));
        self::assertTrue($client->fresh()->password === $acceptedHash);
    }

    public function test_an_invalid_token_does_not_change_password_or_consume_the_valid_proof(): void
    {
        $client = $this->identity();
        $originalHash = $client->password;
        $validToken = Password::broker('clients')->createToken($client);

        $this->submitReset($client->email, str_repeat('0', 64))->assertRedirect(route('password.request'))
            ->assertSessionHas('status', __('authstage16.reset_invalid'));

        self::assertTrue($client->fresh()->password === $originalHash);
        self::assertTrue(Password::broker('clients')->tokenExists($client, $validToken));
    }

    public function test_an_expired_token_is_rejected_using_the_native_timestamp_repository(): void
    {
        $client = $this->identity();
        $originalHash = $client->password;
        $token = Password::broker('clients')->createToken($client);
        DB::table('client_password_reset_tokens')->where('email', $client->email)
            ->update(['created_at' => now()->subMinutes(61)]);

        $this->submitReset($client->email, $token)->assertRedirect(route('password.request'))
            ->assertSessionHas('status', __('authstage16.reset_invalid'));
        self::assertTrue($client->fresh()->password === $originalHash);
        self::assertFalse(Password::broker('clients')->tokenExists($client, $token));
    }

    public function test_one_customers_token_cannot_reset_a_different_customers_password(): void
    {
        $owner = $this->identity();
        $other = $this->identity();
        $originalHash = $other->password;
        $token = Password::broker('clients')->createToken($owner);

        $this->submitReset($other->email, $token)->assertRedirect(route('password.request'))
            ->assertSessionHas('status', __('authstage16.reset_invalid'));

        self::assertTrue($other->fresh()->password === $originalHash);
        self::assertTrue(Password::broker('clients')->tokenExists($owner, $token));
    }

    public function test_suspension_after_token_issue_prevents_password_reset(): void
    {
        $client = $this->identity();
        $originalHash = $client->password;
        $token = Password::broker('clients')->createToken($client);
        $client->forceFill(['auth_status' => 'suspended'])->save();

        $this->submitReset($client->email, $token)->assertRedirect(route('password.request'))
            ->assertSessionHas('status', __('authstage16.reset_invalid'));
        self::assertTrue($client->fresh()->password === $originalHash);
        self::assertSame('suspended', $client->fresh()->auth_status);
    }

    public function test_unknown_suspended_and_eligible_recovery_requests_share_the_same_public_response(): void
    {
        $eligible = $this->identity();
        $suspended = $this->identity(['auth_status' => 'suspended']);

        foreach ([$eligible->email, 'unregistered-recovery@example.test', $suspended->email] as $email) {
            $this->postWithCsrf(route('password.email'), ['email' => $email])
                ->assertRedirect(route('password.request'))
                ->assertSessionHas('status', __('authstage16.recovery_received'))
                ->assertSessionHasNoErrors();
        }

        Notification::assertSentTo($eligible, ResetPassword::class);
        Notification::assertNotSentTo($suspended, ResetPassword::class);
        self::assertSame(1, DB::table('client_password_reset_tokens')->count());
    }

    public function test_native_broker_resend_throttle_does_not_replace_the_first_token(): void
    {
        $client = $this->identity();
        $this->postWithCsrf(route('password.email'), ['email' => $client->email])
            ->assertRedirect(route('password.request'));
        $firstRecord = DB::table('client_password_reset_tokens')->where('email', $client->email)->first();

        $this->postWithCsrf(route('password.email'), ['email' => $client->email])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status', __('authstage16.recovery_received'));

        $secondRecord = DB::table('client_password_reset_tokens')->where('email', $client->email)->first();
        self::assertTrue($firstRecord->token === $secondRecord->token);
        self::assertTrue($firstRecord->created_at === $secondRecord->created_at);
        Notification::assertSentToTimes($client, ResetPassword::class, 1);
    }

    public function test_recovery_route_enforces_the_identifier_limit_even_for_unknown_accounts(): void
    {
        for ($attempt = 0; $attempt < 3; $attempt++) {
            $this->postWithCsrf(route('password.email'), ['email' => 'unknown-throttled@example.test'])
                ->assertRedirect(route('password.request'));
        }

        $this->postWithCsrf(route('password.email'), ['email' => 'unknown-throttled@example.test'])
            ->assertStatus(429)->assertHeader('Cache-Control', 'no-store, private');
        self::assertSame(0, DB::table('client_password_reset_tokens')->count());
    }

    public function test_legacy_id_only_reset_and_activation_routes_cannot_change_a_customer(): void
    {
        $client = $this->identity();
        $originalHash = $client->password;

        $this->get(route('reset', ['id' => $client->getKey()]))->assertForbidden();
        $this->postWithCsrf(route('resetPost', ['id' => $client->getKey()]), [
            'password' => self::REPLACEMENT, 'password_confirmation' => self::REPLACEMENT,
        ])->assertForbidden();
        $this->get(route('confirmation-de-compte', ['id' => $client->getKey()]))->assertForbidden();
        self::assertTrue($client->fresh()->password === $originalHash);
        self::assertSame('pending', $client->fresh()->auth_status);
        self::assertNull($client->fresh()->email_verified_at);
    }

    public function test_pending_customer_can_view_verification_but_not_the_activated_account(): void
    {
        $client = $this->identity();
        $this->signIn($client);

        $this->get(route('verification.notice'))->assertOk()->assertSee(__('authstage16.verify_email'));
        $this->get(route('auth.account'))->assertRedirect(route('verification.notice'));
        self::assertFalse($client->fresh()->hasAccountAccess());
    }

    public function test_signed_authenticated_verification_activates_only_once_and_changes_the_session_id(): void
    {
        Event::fake([Verified::class]);
        $client = $this->identity();
        $this->signIn($client);
        $previousSession = session()->getId();
        $url = $this->verificationUrl($client);

        $this->get($url)->assertRedirect(route('auth.account'));
        self::assertSame('active', $client->fresh()->auth_status);
        self::assertNotNull($client->fresh()->email_verified_at);
        self::assertTrue(session()->getId() !== $previousSession);
        Event::assertDispatchedTimes(Verified::class, 1);

        $this->get($url)->assertRedirect(route('auth.account'));
        Event::assertDispatchedTimes(Verified::class, 1);
        $this->get(route('auth.account'))->assertOk();
    }

    public function test_signed_verification_requires_the_authenticated_owner(): void
    {
        $owner = $this->identity();
        $other = $this->identity();
        $this->signIn($other);

        $this->get($this->verificationUrl($owner))->assertForbidden();
        self::assertSame('pending', $owner->fresh()->auth_status);
        self::assertNull($owner->fresh()->email_verified_at);
        self::assertSame('pending', $other->fresh()->auth_status);
    }

    public function test_expired_verification_url_is_rejected_without_activation(): void
    {
        $client = $this->identity();
        $this->signIn($client);
        $url = URL::temporarySignedRoute('verification.verify', now()->subMinute(), [
            'id' => $client->getKey(), 'hash' => sha1($client->email),
        ]);

        $this->get($url)->assertForbidden();
        self::assertSame('pending', $client->fresh()->auth_status);
        self::assertNull($client->fresh()->email_verified_at);
    }

    public function test_a_valid_signature_for_the_wrong_email_hash_cannot_activate_the_account(): void
    {
        $client = $this->identity();
        $this->signIn($client);
        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(5), [
            'id' => $client->getKey(), 'hash' => sha1('different-identity@example.test'),
        ]);

        $this->get($url)->assertForbidden();
        self::assertNull($client->fresh()->email_verified_at);
    }

    public function test_a_tampered_signature_is_rejected_before_the_status_transition(): void
    {
        $client = $this->identity();
        $this->signIn($client);
        $url = $this->verificationUrl($client);
        $url = preg_replace('/signature=[0-9a-f]+/', 'signature='.str_repeat('0', 64), $url);

        $this->get($url)->assertForbidden();
        self::assertNull($client->fresh()->email_verified_at);
    }

    public function test_an_unauthenticated_signed_link_does_not_activate_an_account(): void
    {
        $client = $this->identity();
        $this->get($this->verificationUrl($client))->assertRedirect(route('client'));
        self::assertSame('pending', $client->fresh()->auth_status);
        self::assertNull($client->fresh()->email_verified_at);
    }

    public function test_suspension_after_login_blocks_an_existing_verification_session(): void
    {
        $client = $this->identity();
        $this->signIn($client);
        $url = $this->verificationUrl($client);
        $client->forceFill(['auth_status' => 'suspended'])->save();

        $this->get($url)->assertForbidden();
        $this->get(route('verification.notice'))->assertForbidden();
        self::assertSame('suspended', $client->fresh()->auth_status);
        self::assertNull($client->fresh()->email_verified_at);
    }

    public function test_conditional_native_verification_cannot_reactivate_a_concurrently_suspended_row(): void
    {
        $client = $this->identity();
        $stale = $client->fresh();
        DB::table('client')->where('id', $client->getKey())->update(['auth_status' => 'suspended']);

        self::assertFalse($stale->markEmailAsVerified());
        self::assertSame('suspended', $stale->auth_status);
        self::assertNull($stale->email_verified_at);
    }

    public function test_conditional_native_verification_rejects_a_different_email_changed_after_lookup(): void
    {
        $client = $this->identity();
        $stale = $client->fresh();
        DB::table('client')->where('id', $client->getKey())->update(['email' => 'changed-after-lookup@example.test']);

        self::assertFalse($stale->markEmailAsVerified());
        self::assertSame('pending', $stale->auth_status);
        self::assertNull($stale->email_verified_at);
    }

    public function test_native_verification_does_not_verify_a_collation_equivalent_changed_address(): void
    {
        $suffix = bin2hex(random_bytes(8));
        $client = $this->identity(['email' => 'resume-'.$suffix.'@example.test']);
        $stale = $client->fresh();
        $changedAddress = 'résumé-'.$suffix.'@example.test';
        DB::table('client')->where('id', $client->getKey())->update(['email' => $changedAddress]);

        // Prove the real database regards these different byte strings as equivalent.
        self::assertTrue(DB::table('client')->where('email', $stale->email)->where('id', $client->getKey())->exists());
        self::assertFalse($stale->markEmailAsVerified(), 'changed-address-must-require-its-own-proof');
        self::assertSame('pending', $client->fresh()->auth_status);
        self::assertNull($client->fresh()->email_verified_at);
    }

    public function test_parallel_native_reset_attempts_consume_the_proof_at_most_once(): void
    {
        $connection = DB::connection();
        self::assertSame(1, $connection->transactionLevel());
        $case = 'parallel-reset-'.bin2hex(random_bytes(8));
        $directory = Stage16NativeEnvironment::runtime().'/'.$case;
        self::assertTrue(mkdir($directory, 0700));
        $client = $this->identity(['email' => $case.'@example.test']);
        $token = Password::broker('clients')->createToken($client);
        // Independent PHP connections must see this one explicitly bounded fictional fixture.
        $connection->commit();
        $workers = [];
        $results = [];
        $stopped = true;
        try {
            foreach ([1, 2] as $slot) {
                $environment = [];
                foreach (['SystemRoot', 'WINDIR', 'SystemDrive', 'TEMP', 'TMP'] as $name) {
                    $value = getenv($name);
                    if (is_string($value) && $value !== '') { $environment[$name] = $value; }
                }
                $process = proc_open([
                    PHP_BINARY, '-d', 'zend.exception_ignore_args=1', '-d', 'display_errors=0',
                    '-d', 'log_errors=0', dirname(__DIR__).'/Support/Stage16ResetWorker.php',
                ], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes,
                    Stage16NativeEnvironment::ROOT, $environment, ['bypass_shell' => true]);
                self::assertTrue(is_resource($process), 'parallel-worker-start');
                $workers[$slot] = ['process' => $process, 'pipes' => $pipes];
                $payload = json_encode([
                    'evidence' => dirname(Stage16NativeEnvironment::runtime()),
                    'password' => config('database.connections.mysql.password'),
                    'case' => $case, 'slot' => $slot, 'email' => $client->email, 'token' => $token,
                    'replacement' => self::REPLACEMENT.'-'.$slot,
                ], JSON_THROW_ON_ERROR);
                $written = fwrite($pipes[0], $payload);
                fclose($pipes[0]);
                self::assertTrue($written === strlen($payload), 'parallel-private-input');
                unset($payload);
            }
            $deadline = microtime(true) + 15;
            while (!is_file($directory.'/ready-1.json') || !is_file($directory.'/ready-2.json')) {
                self::assertTrue(microtime(true) < $deadline, 'parallel-readiness-deadline');
                foreach ($workers as $worker) {
                    self::assertTrue(proc_get_status($worker['process'])['running'], 'parallel-worker-ready');
                }
                usleep(10000);
            }
            self::assertSame(14, file_put_contents($directory.'/start.json', '{"start":true}', LOCK_EX));
            foreach ($workers as $slot => $worker) {
                do {
                    $status = proc_get_status($worker['process']);
                    if (!$status['running']) { break; }
                    self::assertTrue(microtime(true) < $deadline, 'parallel-completion-deadline');
                    usleep(10000);
                } while (true);
                $stdout = stream_get_contents($worker['pipes'][1]);
                $stderr = stream_get_contents($worker['pipes'][2]);
                fclose($worker['pipes'][1]);
                fclose($worker['pipes'][2]);
                $closed = proc_close($worker['process']);
                $workers[$slot]['process'] = null;
                $decoded = json_decode($stdout, true);
                self::assertTrue(($status['exitcode'] === 0 || $closed === 0) && $stderr === '', 'parallel-worker-clean-exit');
                self::assertTrue(is_array($decoded) && ($decoded['ok'] ?? null) === true, 'parallel-worker-result');
                $results[$slot] = ['accepted' => $decoded['accepted'] === true, 'delayed' => $decoded['delayed'] === true];
            }
            file_put_contents($directory.'/result.json', json_encode(['workers' => $results], JSON_THROW_ON_ERROR), LOCK_EX);
            self::assertSame(1, count(array_filter($results, static fn (array $result): bool => $result['accepted'])), 'parallel-proof-single-consumption');
            $hash = $client->fresh()->password;
            $winnerCount = (int) Hash::check(self::REPLACEMENT.'-1', $hash) + (int) Hash::check(self::REPLACEMENT.'-2', $hash);
            self::assertSame(1, $winnerCount);
            self::assertSame(0, DB::table('client_password_reset_tokens')->where('email', $client->email)->count());
            self::assertSame('pending', $client->fresh()->auth_status);
            self::assertNull($client->fresh()->email_verified_at);
        } finally {
            foreach ($workers as $worker) {
                if (!is_resource($worker['process'])) { continue; }
                if (proc_get_status($worker['process'])['running']) { proc_terminate($worker['process']); }
                $deadline = microtime(true) + 3;
                while (proc_get_status($worker['process'])['running'] && microtime(true) < $deadline) { usleep(10000); }
                if (proc_get_status($worker['process'])['running']) { $stopped = false; continue; }
                foreach ([1, 2] as $pipe) { if (is_resource($worker['pipes'][$pipe])) { fclose($worker['pipes'][$pipe]); } }
                proc_close($worker['process']);
            }
            // Never clean a fixture while an unconfirmed worker could still modify it.
            if ($stopped) {
                DB::transaction(static function () use ($client): void {
                    DB::table('client_password_reset_tokens')->where('email', $client->email)->delete();
                    DB::table('client')->where('id', $client->getKey())->where('email', $client->email)->delete();
                });
            }
            self::assertTrue($stopped, 'parallel-workers-stopped-before-fixture-cleanup');
        }
    }

    public function test_verification_resend_uses_faked_notifications_and_enforces_six_per_minute(): void
    {
        $client = $this->identity();
        $this->signIn($client);
        for ($attempt = 0; $attempt < 6; $attempt++) {
            $this->postWithCsrf(route('verification.send'))->assertRedirect(route('verification.notice'));
        }
        $this->postWithCsrf(route('verification.send'))->assertStatus(429);
        Notification::assertSentToTimes($client, VerifyEmail::class, 6);
        self::assertNull($client->fresh()->email_verified_at);
    }

    public function test_trusted_local_notification_origins_ignore_a_poisoned_warm_request_generator(): void
    {
        $client = $this->identity();
        $generator = app('url');
        $originalRequest = $generator->getRequest();
        $trustedRoot = config('app.url');
        $trusted = parse_url($trustedRoot);
        self::assertContains($trusted['host'] ?? null, ['127.0.0.1', 'localhost']);
        $generator->setRequest(Request::create('https://poisoned-host.example.test/client', 'GET', [], [], [], [
            'HTTP_X_FORWARDED_HOST' => 'forwarded-host.example.test', 'HTTP_X_FORWARDED_PROTO' => 'https',
        ]));
        // Warming this helper exercises the cached RouteUrlGenerator clone boundary.
        $generator->route('client');

        try {
            $resetUrl = (new ResetPassword(str_repeat('1', 64)))->toMail($client)->actionUrl;
            $verificationUrl = (new VerifyEmail)->toMail($client)->actionUrl;
            foreach ([$resetUrl, $verificationUrl] as $url) {
                $actual = parse_url($url);
                self::assertTrue(($actual['scheme'] ?? null) === ($trusted['scheme'] ?? null));
                self::assertTrue(($actual['host'] ?? null) === ($trusted['host'] ?? null));
                self::assertTrue(($actual['port'] ?? null) === ($trusted['port'] ?? null));
                self::assertFalse(str_contains($url, 'poisoned-host.example.test'));
                self::assertFalse(str_contains($url, 'forwarded-host.example.test'));
            }
            self::assertTrue($generator->hasValidSignature(Request::create($verificationUrl)));
            self::assertFalse($generator->hasValidSignature(Request::create(str_replace(
                $trusted['host'], 'foreign-host.example.test', $verificationUrl,
            ))));
            self::assertSame('poisoned-host.example.test', $generator->getRequest()->getHost());
        } finally {
            $generator->setRequest($originalRequest);
        }
    }

    private function identity(array $attributes = []): Client
    {
        return $this->client(array_replace([
            'password' => Hash::make(self::PASSWORD),
            'auth_status' => 'pending', 'email_verified_at' => null,
        ], $attributes));
    }

    private function submitReset(string $email, #[\SensitiveParameter] string $token): \Illuminate\Testing\TestResponse
    {
        return $this->postWithCsrf(route('password.store'), [
            'email' => $email, 'token' => $token,
            'password' => self::REPLACEMENT, 'password_confirmation' => self::REPLACEMENT,
        ]);
    }

    private function signIn(Client $client): void
    {
        $this->postWithCsrf(route('clientPost'), ['email' => $client->email, 'password' => self::PASSWORD])
            ->assertRedirect(route($client->hasAccountAccess() ? 'auth.account' : 'verification.notice'));
        $this->assertAuthenticatedAs($client, 'client');
    }

    private function verificationUrl(Client $client): string
    {
        return URL::temporarySignedRoute('verification.verify', now()->addMinutes(5), [
            'id' => $client->getKey(), 'hash' => sha1($client->getEmailForVerification()),
        ]);
    }
}
