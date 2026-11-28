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
use Illuminate\Support\Facades\DB;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array
     */
    protected $policies = [
        \App\Models\Client::class => \App\Policies\ClientPolicy::class,
        \App\Models\Order::class => \App\Policies\OrderPolicy::class,
        \App\Models\SellerApplication::class => \App\Policies\SellerApplicationPolicy::class,
        \App\Models\SellerStoreProfile::class => \App\Policies\SellerStoreProfilePolicy::class,
        \App\Models\Product::class => \App\Policies\ProductPolicy::class,
    ];

    public function register()
    {
        parent::register();

        // Laravel merges framework auth defaults; keep only the approved identities.
        foreach (['guards' => ['client', 'admin'], 'providers' => ['clients', 'administrators'], 'passwords' => ['clients']] as $group => $names) {
            $this->app['config']->set('auth.'.$group, array_intersect_key(
                (array) $this->app['config']->get('auth.'.$group, []), array_flip($names),
            ));
        }
    }

    /**
     * Register any authentication / authorization services.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerPolicies();

        Gate::define('review-seller-applications', static fn ($actor): bool =>
            \App\Policies\SellerApplicationPolicy::reviewer($actor)
        );
        Gate::define('review-marketplace-products', static fn ($actor): bool =>
            \App\Policies\ProductPolicy::reviewer($actor)
        );

        // Bounded per-guard request budgets; no account/identity lookup for these keys.
        foreach (['seller.application' => ['client', 10], 'seller.profile' => ['client', 60],
            'seller.review' => ['admin', 30]] as $name => [$guard, $maximum]) {
            RateLimiter::for($name, static fn (Request $request) => Limit::perMinute($maximum)->by(
                $name.':'.hash_hmac('sha256',
                    (string) ($request->user($guard)?->getAuthIdentifier() ?? '').'|'.(string) $request->ip(),
                    (string) config('app.key'))
            ));
        }

        Gate::define('view-own-administrator-status', static fn ($actor): bool =>
            $actor instanceof \App\Models\Administrator && $actor->isEnabled()
            && \App\Policies\ClientPolicy::identifier($actor->getAttributes()['id'] ?? null) !== null
        );
        // Legacy role IDs/labels do not establish any administrator business capability.
        // These operations stay closed until their authority and lifecycle are approved.
        foreach (['manage-marketplace-products', 'manage-marketplace-categories',
            'manage-marketplace-information', 'manage-marketplace-customers',
            'manage-marketplace-orders', 'manage-marketplace-transactions',
            'manage-marketplace-permissions', 'activate-marketplace-sellers',
            'manage-marketplace-uploads'] as $ability) {
            Gate::define($ability, static fn ($actor): bool => false);
        }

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
                $valid = is_string($value) && mb_check_encoding($value, 'UTF-8') && trim($value) !== '' && mb_strlen(trim($value)) <= 255;
                $identifier = $valid ? mb_strtolower(trim($value)) : '';
                if ($field !== null && $valid) {
                    // Match the identity columns' MariaDB collation without looking up an account.
                    $identifier = (string) DB::selectOne(
                        'SELECT HEX(WEIGHT_STRING(CONVERT(? USING utf8mb4) COLLATE utf8mb4_unicode_ci AS CHAR(255))) AS identity_weight',
                        [$identifier],
                    )->identity_weight;
                } elseif ($field !== null) {
                    $identifier = '';
                }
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
