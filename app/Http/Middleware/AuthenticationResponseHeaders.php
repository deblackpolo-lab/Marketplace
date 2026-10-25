<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Throwable;

final class AuthenticationResponseHeaders
{
    public function handle(Request $request, Closure $next): mixed
    {
        $action = $request->route()?->getActionName() ?? '';
        if (!str_starts_with($action, 'App\\Http\\Controllers\\Auth\\')
            && !in_array('auth.headers', $request->route()?->gatherMiddleware() ?? [], true)) {
            return $next($request);
        }

        try {
            $response = $next($request);
        } catch (Throwable $error) {
            // Native routing normally renders inside each slice; direct use shares that handler.
            $response = app(\Illuminate\Contracts\Debug\ExceptionHandler::class)->render($request, $error);
        }

        return self::protect($response);
    }

    public static function protect(mixed $response): mixed
    {
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Content-Security-Policy', "default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self' data:; connect-src 'self'; frame-ancestors 'none'; object-src 'none'; base-uri 'self'; form-action 'self'");

        return $response;
    }
}
