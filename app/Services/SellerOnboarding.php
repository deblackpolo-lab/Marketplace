<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Administrator;
use App\Models\Client;
use App\Models\SellerApplication;
use App\Models\SellerStoreProfile;
use App\Policies\ClientPolicy;
use App\Policies\SellerApplicationPolicy;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

/** All writes are confined to the two additive onboarding tables. */
final class SellerOnboarding
{
    public static function profileRules(): array
    {
        $rules = [
            'store_name' => ['required', 'string', 'max:150', 'not_regex:/[\x00-\x1F\x7F]/u'],
            'description' => ['nullable', 'string', 'max:2000', 'not_regex:/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u'],
        ];
        foreach (['id', 'client_id', 'seller_application_id', 'application_id', 'status',
            'reviewed_by', 'reviewed_at', 'rejection_reason', 'suspended_by', 'suspended_at',
            'suspension_reason', 'created_at', 'updated_at', 'roles', 'role', 'profil', 'profile',
            'auth_status', 'auth_enabled', 'email_verified_at', 'reviewer_ids', 'decision', 'reason',
            'onboarding_enabled', 'activation_enabled'] as $field) {
            $rules[$field] = ['prohibited'];
        }

        return $rules;
    }

    public function ownApplication(Client $actor): ?SellerApplication
    {
        $client = $this->freshClient($actor);
        $application = SellerApplication::query()->where('client_id', $client->getKey())->first();
        if ($application !== null) {
            Gate::forUser($client)->authorize('view', $application);
            $application->load('profile');
        }

        return $application;
    }

    public function submit(Client $actor, array $input): SellerApplication
    {
        Gate::forUser($actor)->authorize('create', SellerApplication::class);
        $values = $this->profileValues($input);
        try {
            return DB::transaction(function () use ($actor, $values): SellerApplication {
                $client = $this->freshClient($actor, true);
                abort_if(SellerApplication::query()->where('client_id', $client->getKey())->lockForUpdate()->exists(), 409);
                $application = new SellerApplication;
                $application->forceFill([
                    'client_id' => $client->getKey(), 'status' => 'pending',
                    'reviewed_by' => null, 'reviewed_at' => null, 'rejection_reason' => null,
                    'suspended_by' => null, 'suspended_at' => null, 'suspension_reason' => null,
                ]);
                abort_unless($application->save(), 500);
                $profile = new SellerStoreProfile;
                $profile->forceFill(['seller_application_id' => $application->getKey()] + $values);
                abort_unless($profile->save(), 500);

                return $application->setRelation('profile', $profile);
            }, 1);
        } catch (UniqueConstraintViolationException) {
            abort(409);
        }
    }

    public function ownProfile(Client $actor): SellerStoreProfile
    {
        // Disabled seller operations must refuse before their first database read.
        abort_unless(config('seller.activation_enabled', false) === true, 403);
        $client = $this->freshClient($actor);
        $application = SellerApplication::query()->where('client_id', $client->getKey())->firstOrFail();
        Gate::forUser($client)->authorize('view', $application);
        $profile = SellerStoreProfile::query()->where('seller_application_id', $application->getKey())->firstOrFail();
        Gate::forUser($client)->authorize('view', [$profile, $application]);

        return $profile;
    }

    public function updateProfile(Client $actor, array $input): SellerStoreProfile
    {
        abort_unless(config('seller.activation_enabled', false) === true, 403);
        Gate::forUser($actor)->authorize('create', SellerApplication::class);
        $values = $this->profileValues($input);

        return DB::transaction(function () use ($actor, $values): SellerStoreProfile {
            $client = $this->freshClient($actor, true);
            $application = SellerApplication::query()->where('client_id', $client->getKey())->lockForUpdate()->firstOrFail();
            Gate::forUser($client)->authorize('view', $application);
            $profile = SellerStoreProfile::query()->where('seller_application_id', $application->getKey())->lockForUpdate()->firstOrFail();
            Gate::forUser($client)->authorize('update', [$profile, $application]);
            $profile->forceFill($values);
            abort_unless($profile->save(), 500);

            return $profile;
        }, 1);
    }

    public function reviewApplications(Administrator $actor): LengthAwarePaginator
    {
        $administrator = $this->freshAdministrator($actor);
        Gate::forUser($administrator)->authorize('viewAny', SellerApplication::class);

        return SellerApplication::query()->with('profile')->orderByDesc('id')->paginate(20);
    }

    public function reviewApplication(Administrator $actor, mixed $id): SellerApplication
    {
        $administrator = $this->freshAdministrator($actor);
        $application = SellerApplication::query()->whereKey($this->identifier($id))->firstOrFail();
        Gate::forUser($administrator)->authorize('review', $application);

        return $application->load('profile');
    }

    public function decide(Administrator $actor, mixed $id, string $decision, ?string $reason): SellerApplication
    {
        Gate::forUser($actor)->authorize('viewAny', SellerApplication::class);
        $validated = Validator::make(['decision' => $decision, 'reason' => $reason], [
            'decision' => ['required', 'in:approved,rejected'],
            'reason' => ['nullable', 'required_if:decision,rejected', 'prohibited_if:decision,approved',
                'string', 'max:1000', 'not_regex:/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u'],
        ])->validate();

        return $this->transition($actor, $id, function (Administrator $administrator, Client $client, SellerApplication $application) use ($validated): void {
            abort_unless(SellerApplicationPolicy::pristinePending($application), 409);
            Gate::forUser($administrator)->authorize('decide', $application);
            if ($validated['decision'] === 'approved') {
                // Customer eligibility must still hold at the actual approval lock.
                Gate::forUser($client)->authorize('create', SellerApplication::class);
            }
            $application->forceFill([
                'status' => $validated['decision'], 'reviewed_by' => $administrator->getKey(),
                'reviewed_at' => $application->freshTimestamp(),
                'rejection_reason' => $validated['decision'] === 'rejected' ? trim($validated['reason']) : null,
            ]);
        });
    }

    public function suspend(Administrator $actor, mixed $id, string $reason): SellerApplication
    {
        Gate::forUser($actor)->authorize('viewAny', SellerApplication::class);
        $validated = Validator::make(['reason' => $reason], [
            'reason' => ['required', 'string', 'max:1000', 'not_regex:/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u'],
        ])->validate();

        return $this->transition($actor, $id, function (Administrator $administrator, Client $client, SellerApplication $application) use ($validated): void {
            abort_unless(SellerApplicationPolicy::approved($application), 409);
            Gate::forUser($administrator)->authorize('suspend', $application);
            $application->forceFill([
                'status' => 'suspended', 'suspended_by' => $administrator->getKey(),
                'suspended_at' => $application->freshTimestamp(), 'suspension_reason' => trim($validated['reason']),
            ]);
        });
    }

    private function transition(Administrator $actor, mixed $id, callable $change): SellerApplication
    {
        $id = $this->identifier($id);
        // Only an authorized reviewer may identify the target owner before locking.
        $this->freshAdministrator($actor);
        $observed = SellerApplication::query()->whereKey($id)->firstOrFail();
        $clientId = $this->identifier($observed->getAttributes()['client_id'] ?? null);

        return DB::transaction(function () use ($actor, $id, $clientId, $change): SellerApplication {
            // Every mutation uses the same order: administrator (review only), client,
            // application, profile. Suspension and profile edits serialize on the client.
            $administrator = $this->freshAdministrator($actor, true);
            $client = Client::query()->whereKey($clientId)->lockForUpdate()->firstOrFail();
            abort_unless(ClientPolicy::identifier($client->getAttributes()['id'] ?? null) === $clientId, 409);
            $application = SellerApplication::query()->where('client_id', $clientId)->whereKey($id)->lockForUpdate()->firstOrFail();
            Gate::forUser($administrator)->authorize('review', $application);
            $profile = SellerStoreProfile::query()->where('seller_application_id', $id)->lockForUpdate()->firstOrFail();
            abort_unless(ClientPolicy::identifier($profile->getAttributes()['id'] ?? null) !== null, 409);
            $change($administrator, $client, $application);
            abort_unless($application->save(), 500);

            return $application->setRelation('profile', $profile);
        }, 1);
    }

    private function freshClient(Client $actor, bool $lock = false): Client
    {
        Gate::forUser($actor)->authorize('create', SellerApplication::class);
        $query = Client::query()->whereKey($this->identifier($actor->getAttributes()['id'] ?? null));
        $client = ($lock ? $query->lockForUpdate() : $query)->firstOrFail();
        Gate::forUser($client)->authorize('create', SellerApplication::class);

        return $client;
    }

    private function freshAdministrator(Administrator $actor, bool $lock = false): Administrator
    {
        Gate::forUser($actor)->authorize('viewAny', SellerApplication::class);
        $query = Administrator::query()->whereKey($this->identifier($actor->getAttributes()['id'] ?? null));
        $administrator = ($lock ? $query->lockForUpdate() : $query)->firstOrFail();
        Gate::forUser($administrator)->authorize('viewAny', SellerApplication::class);

        return $administrator;
    }

    private function profileValues(array $input): array
    {
        $values = Validator::make($input, self::profileRules())->validate();

        return [
            'store_name' => trim($values['store_name']),
            'description' => isset($values['description']) ? trim($values['description']) : null,
        ];
    }

    private function identifier(mixed $value): string
    {
        $id = ClientPolicy::identifier($value);
        abort_if($id === null, 404);

        return $id;
    }
}
