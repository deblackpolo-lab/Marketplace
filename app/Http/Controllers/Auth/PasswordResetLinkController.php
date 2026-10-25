<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    public function create(): View
    {
        return view('auth.stage16.forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $email = $request->input('email');
        $request->merge(['email' => is_string($email) ? mb_strtolower(trim($email)) : $email]);
        $values = $request->validate(['email' => ['required', 'string', 'email', 'max:255']]);

        Password::broker('clients')->sendResetLink([
            'email' => $values['email'],
            'auth_status' => ['pending', 'active'],
        ]);

        // Never expose INVALID_USER, throttling or a reset token to the requester.
        return redirect()->route('password.request')->with('status', __('authstage16.recovery_received'));
    }
}
