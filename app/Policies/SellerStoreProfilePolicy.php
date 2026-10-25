<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\SellerApplication;
use App\Models\SellerStoreProfile;

final class SellerStoreProfilePolicy
{
    /** The service supplies a freshly read application, never a session seller label. */
    public function view(mixed $actor, SellerStoreProfile $profile, ?SellerApplication $application = null): bool
    {
        return config('seller.activation_enabled', false) === true
            && $application !== null
            && (new SellerApplicationPolicy)->view($actor, $application)
            && SellerApplicationPolicy::approved($application)
            && ClientPolicy::identifier($profile->getAttributes()['id'] ?? null) !== null
            && ClientPolicy::identifier($profile->getAttributes()['seller_application_id'] ?? null)
                === ClientPolicy::identifier($application->getAttributes()['id'] ?? null);
    }

    public function update(mixed $actor, SellerStoreProfile $profile, ?SellerApplication $application = null): bool
    {
        return $this->view($actor, $profile, $application);
    }

    public function viewAny(mixed $actor): bool { return false; }
    public function create(mixed $actor): bool { return false; }
    public function delete(mixed $actor, SellerStoreProfile $profile): bool { return false; }
    public function restore(mixed $actor, SellerStoreProfile $profile): bool { return false; }
    public function forceDelete(mixed $actor, SellerStoreProfile $profile): bool { return false; }
}
