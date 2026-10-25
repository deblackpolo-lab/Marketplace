<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Routing\UrlGenerator;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array
     */
    protected $policies = [
        // 'App\Model' => 'App\Policies\ModelPolicy',
    ];

    /**
     * Register any authentication / authorization services.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerPolicies();

        // Notification secrets must use the configured application root, never the incoming Host.
        ResetPassword::createUrlUsing(static fn ($client, string $token): string => self::notificationUrls()->route(
            'password.reset', ['token' => $token, 'email' => $client->getEmailForPasswordReset()],
        ));
        VerifyEmail::createUrlUsing(static fn ($client): string => self::notificationUrls()->temporarySignedRoute(
            'verification.verify', now()->addMinutes((int) config('auth.verification.expire', 60)),
            ['id' => $client->getKey(), 'hash' => sha1($client->getEmailForVerification())],
        ));

        foreach ([
            'auth.client-login' => ['email', 5, 20],
            'auth.admin-login' => ['login', 5, 20],
            'auth.register' => ['email', 3, 5],
            'auth.recovery' => ['email', 3, 10],
            'auth.reset' => ['email', 5, 10],
            'auth.verify' => [null, 6, 10],
        ] as $name => [$field, $identityLimit, $ipLimit]) {
            RateLimiter::for($name, static function (Request $request) use ($name, $field, $identityLimit, $ipLimit): array {
                $value = $field === null ? (string) ($request->user('client')?->getAuthIdentifier() ?? '') : $request->input($field, '');
                $identifier = is_string($value) ? mb_strtolower(trim($value)) : '';
                $identityKey = hash_hmac('sha256', $identifier, (string) config('app.key'));

                return [
                    Limit::perMinute($ipLimit)->by($name.':ip:'.hash('sha256', (string) $request->ip())),
                    Limit::perMinute($identityLimit)->by($name.':identity:'.$identityKey),
                ];
            });
        }
    }

    private static function notificationUrls(): UrlGenerator
    {
        $root = config('app.url');
        $parts = is_string($root) ? parse_url($root) : false;
        if (!is_array($parts) || !in_array($parts['scheme'] ?? null, ['http', 'https'], true)
            || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])
            || isset($parts['query']) || isset($parts['fragment'])
            || (config('app.env') === 'production' && $parts['scheme'] !== 'https')) {
            throw new \LogicException('Authentication notification root is unavailable.');
        }

        $urls = clone app('url');
        // Rebuild the native route helper: a shallow clone can retain its original generator.
        $urls->setRequest($urls->getRequest());
        $urls->forceRootUrl(rtrim($root, '/'));
        $urls->forceScheme($parts['scheme']);

        return $urls;
    }
}
