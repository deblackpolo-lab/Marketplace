<?php

declare(strict_types=1);

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Services\SellerOnboarding;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class StoreProfileController extends Controller
{
    public function __construct(private readonly SellerOnboarding $onboarding) {}

    public function show(Request $request): View
    {
        $profile = $this->onboarding->ownProfile($this->client($request));

        return view('seller.stage18.profile', ['profile' => $profile->only(['id', 'store_name', 'description'])]);
    }

    public function update(Request $request): RedirectResponse
    {
        $this->onboarding->updateProfile($this->client($request), $request->validate(SellerOnboarding::profileRules()));

        return redirect()->route('seller.profile.show')->with('status', __('sellerstage18.profile_saved'));
    }

    private function client(Request $request): Client
    {
        $client = $request->user('client');
        abort_unless($client instanceof Client, 403);

        return $client;
    }
}
