<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

final class ForgetLegacyAuthentication
{
    public function handle(Request $request, Closure $next): mixed
    {
        // Whole database rows are no longer an authentication authority.
        $request->session()->forget(['client', 'user']);

        return $next($request);
    }
}
