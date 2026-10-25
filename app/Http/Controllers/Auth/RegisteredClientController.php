<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Client;
use Closure;
use Illuminate\Auth\Events\Registered;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisteredClientController extends Controller
{
    public function create(): View
    {
        return view('auth.stage16.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $email = $request->input('email');
        $request->merge(['email' => is_string($email) ? mb_strtolower(trim($email)) : $email]);
        $values = $request->validate([
            'nom' => ['required', 'string', 'max:255'],
            'prenom' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'tel' => ['nullable', 'string', 'max:100'],
            'adresse' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'string', 'confirmed', 'max:72', Password::min(12),
                static function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_string($value) && strlen($value) > 72) {
                        $fail(__('authstage16.password_max_bytes'));
                    }
                },
            ],
        ]);

        // Both new and duplicate valid requests perform the same password work.
        $password = Hash::make($values['password']);
        if (!Client::query()->where('email', $values['email'])->exists()) {
            $client = new Client;
            $client->forceFill([
                'nom' => $values['nom'],
                'prenom' => $values['prenom'],
                'email' => $values['email'],
                'tel' => $values['tel'] ?? null,
                'adresse' => $values['adresse'] ?? null,
                'password' => $password,
                'profil' => 'Client',
                'roles' => 1,
                'auth_status' => 'pending',
                'email_verified_at' => null,
            ]);

            try {
                $client->save();
            } catch (UniqueConstraintViolationException) {
                return $this->received();
            }

            event(new Registered($client));
        }

        return $this->received();
    }

    private function received(): RedirectResponse
    {
        return redirect()->route('client')->with('status', __('authstage16.registration_received'));
    }
}
