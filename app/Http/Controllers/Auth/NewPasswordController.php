<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Client;
use Closure;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class NewPasswordController extends Controller
{
    public function create(Request $request, string $token): View
    {
        $email = $request->query('email', '');

        return view('auth.stage16.reset-password', [
            'token' => $token,
            'email' => is_string($email) ? $email : '',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $email = $request->input('email');
        $request->merge(['email' => is_string($email) ? mb_strtolower(trim($email)) : $email]);
        $values = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'token' => ['required', 'string', 'size:64', 'regex:/\A[0-9a-f]{64}\z/'],
            'password' => ['required', 'string', 'confirmed', 'max:72', PasswordRule::min(12),
                static function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_string($value) && strlen($value) > 72) {
                        $fail(__('authstage16.password_max_bytes'));
                    }
                },
            ],
        ]);

        $broker = Password::broker('clients');
        $connection = $broker->getRepository()->getConnection();
        $status = $connection->transaction(static function () use ($broker, $connection, $values): string {
            // Serialize native broker validation, password storage and token deletion for this identity.
            (new Client)->setConnection($connection->getName())->newQuery()
                ->where('email', $values['email'])->lockForUpdate()->first();

            // Preserve the broker's generic/timeboxed path even when the identity is absent or ineligible.
            return $broker->reset([
                'email' => $values['email'],
                'token' => $values['token'],
                'password' => $values['password'],
                'auth_status' => ['pending', 'active'],
            ], static function (Client $client, #[\SensitiveParameter] string $password): void {
                $client->forceFill(['password' => Hash::make($password)])->save();
                event(new PasswordReset($client));
            });
        });

        if ($status !== Password::PASSWORD_RESET) {
            // Invalid, expired, consumed and foreign tokens share one response.
            return redirect()->route('password.request')->with('status', __('authstage16.reset_invalid'));
        }

        $request->session()->forget(['client', 'user', 'url.intended']);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('client')->with('status', __('authstage16.reset_completed'));
    }
}
