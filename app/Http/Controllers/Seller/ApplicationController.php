<?php

declare(strict_types=1);

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Services\SellerOnboarding;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class ApplicationController extends Controller
{
    public function __construct(private readonly SellerOnboarding $onboarding) {}

    public function show(Request $request): View
    {
        $application = $this->onboarding->ownApplication($this->client($request));

        return view('seller.stage18.application', [
            'application' => $application === null ? null : $application->only(['id', 'status']),
            'profile' => $application?->profile?->only(['id', 'store_name', 'description']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->onboarding->submit($this->client($request), $request->validate(SellerOnboarding::profileRules()));

        return redirect()->route('seller.application.show')->with('status', __('sellerstage18.submitted'));
    }

    private function client(Request $request): Client
    {
        $client = $request->user('client');
        abort_unless($client instanceof Client, 403);

        return $client;
    }
}
