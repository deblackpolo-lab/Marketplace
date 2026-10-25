<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

final class DenyLegacyBusinessAccess
{
    /** Existing public reads/searches; all other legacy operations need later policies. */
    public const PUBLIC_ACTIONS = [
        'App\\Http\\Controllers\\AuthentificationController@accueil' => ['GET', 'HEAD'],
        'App\\Http\\Controllers\\AuthentificationController@contact' => ['GET', 'HEAD'],
        'App\\Http\\Controllers\\ProduitController@show' => ['GET', 'HEAD'],
        'App\\Http\\Controllers\\ProduitController@VoirSuppression' => ['GET', 'HEAD'],
        'App\\Http\\Controllers\\ProduitController@boutique' => ['GET', 'HEAD'],
        'App\\Http\\Controllers\\ProduitController@boutique2' => ['POST'],
        'App\\Http\\Controllers\\ProduitController@bouti3' => ['GET', 'HEAD'],
        'App\\Http\\Controllers\\ProduitController@boutique3' => ['GET', 'HEAD'],
        'App\\Http\\Controllers\\ProduitController@search' => ['POST'],
    ];

    public function handle(Request $request, Closure $next): mixed
    {
        $action = $request->route()?->getActionName();
        abort_unless(in_array($request->method(), self::PUBLIC_ACTIONS[$action] ?? [], true), 403, __('authstage16.unavailable'));

        return $next($request);
    }
}
