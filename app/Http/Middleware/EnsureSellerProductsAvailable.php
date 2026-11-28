<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Policies\ProductPolicy;
use Closure;
use Illuminate\Http\Request;

final class EnsureSellerProductsAvailable
{
    public function handle(Request $request, Closure $next): mixed
    {
        abort_unless(ProductPolicy::enabled(), 503, __('sellerstage19.unavailable'));

        return $next($request);
    }
}
