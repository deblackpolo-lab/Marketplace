<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Administrator;
use App\Services\SellerOnboarding;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class SellerReviewController extends Controller
{
    public function __construct(private readonly SellerOnboarding $onboarding) {}

    public function index(Request $request): View
    {
        return view('seller.stage18.admin-index', ['applications' => $this->onboarding->reviewApplications($this->administrator($request))]);
    }

    public function show(Request $request, mixed $id): View
    {
        return view('seller.stage18.admin-show', ['application' => $this->onboarding->reviewApplication($this->administrator($request), $id)]);
    }

    public function decision(Request $request, mixed $id): RedirectResponse
    {
        $values = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'reason' => ['nullable', 'required_if:decision,rejected', 'prohibited_if:decision,approved',
                'string', 'max:1000', 'not_regex:/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u'],
        ] + $this->protectedFields());
        $application = $this->onboarding->decide($this->administrator($request), $id, $values['decision'], $values['reason'] ?? null);

        return redirect()->route('admin.seller-applications.show', ['id' => $application->getKey()])
            ->with('status', __('sellerstage18.review_saved'));
    }

    public function suspend(Request $request, mixed $id): RedirectResponse
    {
        $values = $request->validate([
            'reason' => ['required', 'string', 'max:1000', 'not_regex:/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u'],
        ] + $this->protectedFields());
        $application = $this->onboarding->suspend($this->administrator($request), $id, $values['reason']);

        return redirect()->route('admin.seller-applications.show', ['id' => $application->getKey()])
            ->with('status', __('sellerstage18.suspended'));
    }

    private function administrator(Request $request): Administrator
    {
        $administrator = $request->user('admin');
        abort_unless($administrator instanceof Administrator, 403);

        return $administrator;
    }

    private function protectedFields(): array
    {
        return array_fill_keys(['id', 'client_id', 'seller_application_id', 'status', 'reviewed_by',
            'reviewed_at', 'rejection_reason', 'suspended_by', 'suspended_at', 'suspension_reason',
            'roles', 'role', 'auth_enabled', 'reviewer_ids', 'activation_enabled'], ['prohibited']);
    }
}
