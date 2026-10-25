<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Administrator;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdministratorActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $administrator = $request->user('admin');
        abort_unless($administrator instanceof Administrator && $administrator->isEnabled(), 403);

        return $next($request);
    }
}
