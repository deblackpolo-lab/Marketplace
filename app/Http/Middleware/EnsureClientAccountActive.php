<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Client;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureClientAccountActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $client = $request->user('client');
        abort_unless($client instanceof Client && $client->canAuthenticate(), 403);

        if (!$client->hasAccountAccess()) {
            return redirect()->route('verification.notice');
        }

        return $next($request);
    }
}
