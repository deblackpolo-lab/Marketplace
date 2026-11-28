<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Administrator;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class AdminSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.stage16.admin-login');
    }

    public function store(Request $request): RedirectResponse
    {
        $login = $request->input('login');
        $request->merge(['login' => is_string($login) ? trim($login) : $login]);
        $credentials = $request->validate([
            'login' => ['required', 'string', 'max:255'],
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

        $guard = Auth::guard('admin');
        try {
            $authenticated = $guard->attemptWhen(
                $credentials,
                static fn ($user): bool => $user instanceof Administrator && $user->isEnabled(),
                false,
            );
        } catch (RuntimeException) {
            $authenticated = false;
        }

        if (!$authenticated) {
            throw ValidationException::withMessages(['login' => __('auth.failed')]);
        }

        $request->session()->forget(['client', 'user', 'url.intended']);
        $request->session()->regenerate();
        $request->session()->put('password_hash_admin', $guard->hashPasswordForCookie($guard->user()->getAuthPassword()));

        return redirect()->route('auth.admin-status');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('client')->logout();
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('Login');
    }

    public function account(Request $request): View
    {
        $administrator = $request->user('admin');
        Gate::forUser($administrator)->authorize('view-own-administrator-status');
        if ($request->query('view') === 'products' && \App\Policies\ProductPolicy::reviewer($administrator)) {
            return app(\App\Http\Controllers\Admin\ProductReviewController::class)->index($request);
        }

        return view('auth.stage16.admin-status', compact('administrator'));
    }
}
