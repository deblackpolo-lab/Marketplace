<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Policies\SellerApplicationPolicy;
use Closure;
use Illuminate\Http\Request;

final class EnsureSellerOnboardingAvailable
{
    public function handle(Request $request, Closure $next): mixed
    {
        abort_unless(SellerApplicationPolicy::enabled(), 503, __('sellerstage18.unavailable'));

        return $next($request);
    }
}
