<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;

/** Unreviewed HTTP actions never inherit access from a session or route location. */
final class EnforceMarketplaceRouteBoundary
{
    public function __construct(private readonly Router $router) {}

    public const AUTH_ACTIONS = [
        'App\\Http\\Controllers\\Auth\\ClientSessionController@create' => ['GET', 'HEAD'],
        'App\\Http\\Controllers\\Auth\\ClientSessionController@store' => ['POST'],
        'App\\Http\\Controllers\\Auth\\ClientSessionController@destroy' => ['POST'],
        'App\\Http\\Controllers\\Auth\\ClientSessionController@account' => ['GET', 'HEAD'],
        'App\\Http\\Controllers\\Auth\\AdminSessionController@create' => ['GET', 'HEAD'],
        'App\\Http\\Controllers\\Auth\\AdminSessionController@store' => ['POST'],
        'App\\Http\\Controllers\\Auth\\AdminSessionController@destroy' => ['POST'],
        'App\\Http\\Controllers\\Auth\\AdminSessionController@account' => ['GET', 'HEAD'],
        'App\\Http\\Controllers\\Auth\\RegisteredClientController@create' => ['GET', 'HEAD'],
        'App\\Http\\Controllers\\Auth\\RegisteredClientController@store' => ['POST'],
        'App\\Http\\Controllers\\Auth\\PasswordResetLinkController@create' => ['GET', 'HEAD'],
        'App\\Http\\Controllers\\Auth\\PasswordResetLinkController@store' => ['POST'],
        'App\\Http\\Controllers\\Auth\\NewPasswordController@create' => ['GET', 'HEAD'],
        'App\\Http\\Controllers\\Auth\\NewPasswordController@store' => ['POST'],
        'App\\Http\\Controllers\\Auth\\EmailVerificationController@notice' => ['GET', 'HEAD'],
        'App\\Http\\Controllers\\Auth\\EmailVerificationController@send' => ['POST'],
        'App\\Http\\Controllers\\Auth\\EmailVerificationController@verify' => ['GET', 'HEAD'],
        'App\\Http\\Controllers\\Auth\\ClientRecordController@profile' => ['GET', 'HEAD'],
        'App\\Http\\Controllers\\Auth\\ClientRecordController@page' => ['GET', 'HEAD'],
        'App\\Http\\Controllers\\Auth\\ClientRecordController@orders' => ['GET', 'HEAD'],
        'App\\Http\\Controllers\\Auth\\ClientRecordController@order' => ['GET', 'HEAD'],
    ];

    public const SELLER_ACTIONS = [
        'App\\Http\\Controllers\\Seller\\ApplicationController@show' => ['GET', 'HEAD'],
        'App\\Http\\Controllers\\Seller\\ApplicationController@store' => ['POST'],
        'App\\Http\\Controllers\\Seller\\StoreProfileController@show' => ['GET', 'HEAD'],
        'App\\Http\\Controllers\\Seller\\StoreProfileController@update' => ['POST'],
        'App\\Http\\Controllers\\Admin\\SellerReviewController@index' => ['GET', 'HEAD'],
        'App\\Http\\Controllers\\Admin\\SellerReviewController@show' => ['GET', 'HEAD'],
        'App\\Http\\Controllers\\Admin\\SellerReviewController@decision' => ['POST'],
        'App\\Http\\Controllers\\Admin\\SellerReviewController@suspend' => ['POST'],
    ];

    public const PRODUCT_ACTIONS = [
        'App\\Http\\Controllers\\Seller\\ProductController@index' => ['GET', 'HEAD'],
        'App\\Http\\Controllers\\Seller\\ProductController@show' => ['GET', 'HEAD'],
    ];

    // Kept separate: the existing Stage19C1 read-only runtime must never inherit these actions.
    public const DRAFT_ACTIONS = [
        'App\\Http\\Controllers\\Seller\\ProductController@create' => ['GET', 'HEAD'],
        'App\\Http\\Controllers\\Seller\\ProductController@store' => ['POST'],
        'App\\Http\\Controllers\\Seller\\ProductController@edit' => ['GET', 'HEAD'],
        'App\\Http\\Controllers\\Seller\\ProductController@update' => ['POST'],
        'App\\Http\\Controllers\\Seller\\ProductController@upload' => ['POST'],
        'App\\Http\\Controllers\\Seller\\ProductController@removeImage' => ['POST'],
        'App\\Http\\Controllers\\Seller\\ProductController@image' => ['GET', 'HEAD'],
        'App\\Http\\Controllers\\Seller\\ProductController@stock' => ['POST'],
        'App\\Http\\Controllers\\Admin\\ProductReviewController@index' => ['GET', 'HEAD'],
        'App\\Http\\Controllers\\Admin\\ProductReviewController@show' => ['GET', 'HEAD'],
        'App\\Http\\Controllers\\Admin\\ProductReviewController@image' => ['GET', 'HEAD'],
    ];

    private const PRODUCT_READ_AUTH_ACTIONS = [
        'App\\Http\\Controllers\\Auth\\ClientSessionController@create',
        'App\\Http\\Controllers\\Auth\\ClientSessionController@store',
        'App\\Http\\Controllers\\Auth\\ClientSessionController@destroy',
        'App\\Http\\Controllers\\Auth\\ClientSessionController@account',
    ];

    public function handle(Request $request, Closure $next): mixed
    {
        abort_if(app()->bound('middleware.disable') && app('middleware.disable') === true,
            403, __('authstage16.unavailable'));
        $action = $request->route()?->getActionName();
        if (config('seller_products.development_read_only', false) === true) {
            // RouteMatched invokes this before authentication, model binding or queries.
            // Verification GET and every onboarding/reviewer action are excluded too.
            abort_unless(isset(DenyLegacyBusinessAccess::PUBLIC_ACTIONS[$action])
                || isset(self::PRODUCT_ACTIONS[$action]) || in_array($action, self::PRODUCT_READ_AUTH_ACTIONS, true),
                403, __('authstage16.unavailable'));
        }
        $methods = DenyLegacyBusinessAccess::PUBLIC_ACTIONS[$action] ?? self::AUTH_ACTIONS[$action] ?? self::SELLER_ACTIONS[$action] ?? self::PRODUCT_ACTIONS[$action] ?? self::DRAFT_ACTIONS[$action] ?? [];
        abort_unless(in_array($request->method(), $methods, true), 403, __('authstage16.unavailable'));

        // Resolve aliases/groups AND exclusions, exactly as the native router will.
        // A known controller re-registered without its protections must also deny.
        $effective = $this->router->gatherRouteMiddleware($request->route());
        $required = [\Illuminate\Session\Middleware\StartSession::class,
            VerifyCsrfToken::class, ForgetLegacyAuthentication::class];
        if (isset(DenyLegacyBusinessAccess::PUBLIC_ACTIONS[$action])) {
            $required[] = DenyLegacyBusinessAccess::class;
        } else {
            $required[] = AuthenticationResponseHeaders::class;
            if (!str_ends_with($action, '@create')) {
                $required[] = EnsureAuthenticationFoundationAvailable::class;
            }
            if (isset(self::SELLER_ACTIONS[$action]) || isset(self::PRODUCT_ACTIONS[$action]) || isset(self::DRAFT_ACTIONS[$action])) {
                array_push($required, EnsureAuthenticationFoundationAvailable::class, EnsureSellerOnboardingAvailable::class,
                    \Illuminate\Session\Middleware\AuthenticateSession::class);
                if (isset(self::PRODUCT_ACTIONS[$action]) || isset(self::DRAFT_ACTIONS[$action])) {
                    $required[] = EnsureSellerProductsAvailable::class;
                }
                if (str_starts_with($action, 'App\\Http\\Controllers\\Admin\\ProductReviewController@')) {
                    array_push($required, Authenticate::class.':admin', EnsureAdministratorActive::class,
                        \Illuminate\Auth\Middleware\Authorize::class.':review-marketplace-products',
                        \Illuminate\Routing\Middleware\ThrottleRequests::class.':seller.review');
                } elseif (str_starts_with($action, 'App\\Http\\Controllers\\Admin\\SellerReviewController@')) {
                    array_push($required, Authenticate::class.':admin', EnsureAdministratorActive::class,
                        \Illuminate\Auth\Middleware\Authorize::class.':review-seller-applications',
                        \Illuminate\Routing\Middleware\ThrottleRequests::class.':seller.review');
                } else {
                    array_push($required, Authenticate::class.':client', EnsureClientAccountActive::class,
                        \Illuminate\Routing\Middleware\ThrottleRequests::class.':'.(
                            str_starts_with($action, 'App\\Http\\Controllers\\Seller\\ApplicationController@')
                                ? 'seller.application' : 'seller.profile'));
                }
            }
            if (str_starts_with($action, 'App\\Http\\Controllers\\Auth\\ClientRecordController@')
                || $action === 'App\\Http\\Controllers\\Auth\\ClientSessionController@account') {
                array_push($required, Authenticate::class.':client',
                    \Illuminate\Session\Middleware\AuthenticateSession::class, EnsureClientAccountActive::class);
            } elseif ($action === 'App\\Http\\Controllers\\Auth\\AdminSessionController@account') {
                array_push($required, Authenticate::class.':admin',
                    \Illuminate\Session\Middleware\AuthenticateSession::class, EnsureAdministratorActive::class);
            } elseif (str_starts_with($action, 'App\\Http\\Controllers\\Auth\\EmailVerificationController@')) {
                array_push($required, Authenticate::class.':client',
                    \Illuminate\Session\Middleware\AuthenticateSession::class, EnsureClientVerificationEligible::class);
                if (str_ends_with($action, '@verify')) {
                    $required[] = \Illuminate\Routing\Middleware\ValidateSignature::class;
                }
            }
            $throttle = [
                'App\\Http\\Controllers\\Auth\\ClientSessionController@store' => 'auth.client-login',
                'App\\Http\\Controllers\\Auth\\AdminSessionController@store' => 'auth.admin-login',
                'App\\Http\\Controllers\\Auth\\RegisteredClientController@store' => 'auth.register',
                'App\\Http\\Controllers\\Auth\\PasswordResetLinkController@store' => 'auth.recovery',
                'App\\Http\\Controllers\\Auth\\NewPasswordController@store' => 'auth.reset',
                'App\\Http\\Controllers\\Auth\\EmailVerificationController@send' => 'auth.verify',
                'App\\Http\\Controllers\\Auth\\EmailVerificationController@verify' => 'auth.verify',
            ][$action] ?? null;
            if ($throttle !== null) {
                $required[] = \Illuminate\Routing\Middleware\ThrottleRequests::class.':'.$throttle;
            }
        }
        abort_unless(array_diff($required, $effective) === [], 403, __('authstage16.unavailable'));

        return $next($request);
    }
}
