<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

final class EnsureAuthenticationFoundationAvailable
{
    public function handle(Request $request, Closure $next): mixed
    {
        abort_unless(config('auth.foundation_enabled') === true, 503, __('authstage16.unavailable'));

        return $next($request);
    }
}
