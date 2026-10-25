<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Client;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmailVerificationController extends Controller
{
    public function notice(Request $request): View|RedirectResponse
    {
        $client = $request->user('client');
        abort_unless($client instanceof Client && $client->canAuthenticate(), 403);

        if ($client->hasAccountAccess()) {
            return redirect()->route('auth.account');
        }

        return view('auth.stage16.verify-email');
    }

    public function send(Request $request): RedirectResponse
    {
        $client = $request->user('client');
        abort_unless($client instanceof Client && $client->canAuthenticate(), 403);

        if (!$client->hasVerifiedEmail()) {
            $client->sendEmailVerificationNotification();
        }

        return redirect()->route('verification.notice')->with('status', __('authstage16.verification_sent'));
    }

    public function verify(EmailVerificationRequest $request): RedirectResponse
    {
        $client = $request->user('client');
        abort_unless($client instanceof Client && $client->canAuthenticate(), 403);

        // FormRequest verifies authenticated ownership; signed middleware verifies expiry/signature.
        // Unlike fulfill(), dispatch Verified only when the guarded status transition succeeded.
        if (!$client->hasVerifiedEmail() && $client->markEmailAsVerified()) {
            event(new Verified($client));
        }

        abort_unless($client->hasAccountAccess(), 403);
        $request->session()->regenerate();

        return redirect()->route('auth.account')->with('status', __('authstage16.verified'));
    }
}
