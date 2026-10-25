<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Client;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class ClientSessionController extends Controller
{
    public function create(Request $request, mixed $id = null): View
    {
        return view('auth.stage16.client-login');
    }

    public function store(Request $request): RedirectResponse
    {
        $email = $request->input('email');
        $request->merge(['email' => is_string($email) ? mb_strtolower(trim($email)) : $email]);
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:72',
                static function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_string($value) && strlen($value) > 72) {
                        $fail(__('authstage16.password_max_bytes'));
                    }
                },
            ],
            'remember' => ['prohibited'],
        ]);
        unset($credentials['remember']);

        $guard = Auth::guard('client');
        try {
            $authenticated = $guard->attemptWhen(
                $credentials,
                static fn ($user): bool => $user instanceof Client && $user->canAuthenticate(),
                false,
            );
        } catch (RuntimeException) {
            // Unsupported historical password hashes never receive a fallback.
            $authenticated = false;
        }

        if (!$authenticated) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        $request->session()->forget(['client', 'user', 'url.intended']);
        $request->session()->regenerate();
        $request->session()->put('password_hash_client', $guard->hashPasswordForCookie($guard->user()->getAuthPassword()));

        return redirect()->route($guard->user()->hasAccountAccess() ? 'auth.account' : 'verification.notice');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('client')->logout();
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('client');
    }

    public function account(Request $request): View
    {
        $client = $request->user('client');
        abort_unless($client instanceof Client, 403);
        Gate::forUser($client)->authorize('view', $client);

        return view('auth.stage16.account', compact('client'));
    }
}
