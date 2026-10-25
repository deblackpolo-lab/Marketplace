<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Administrator;
use App\Models\SellerApplication;

final class SellerApplicationPolicy
{
    public static function enabled(): bool
    {
        return config('auth.foundation_enabled', false) === true
            && config('seller.onboarding_enabled', false) === true;
    }

    /** Trusted configuration is the only capability assignment in this source stage. */
    public static function reviewer(mixed $actor): bool
    {
        if (!self::enabled() || !$actor instanceof Administrator || !$actor->isEnabled()) {
            return false;
        }
        $id = ClientPolicy::identifier($actor->getAttributes()['id'] ?? null);
        $configured = config('seller.reviewer_ids', []);
        if ($id === null || !is_array($configured) || !array_is_list($configured)) {
            return false;
        }
        $ids = [];
        foreach ($configured as $value) {
            $canonical = ClientPolicy::identifier($value);
            if ($canonical === null) {
                return false;
            }
            $ids[] = $canonical;
        }

        return in_array($id, $ids, true);
    }

    public function create(mixed $actor): bool
    {
        return self::enabled() && ClientPolicy::eligible($actor);
    }

    public function view(mixed $actor, SellerApplication $application): bool
    {
        return $this->create($actor) && self::validRecord($application)
            && ClientPolicy::identifier($actor->getAttributes()['id'] ?? null)
                === ClientPolicy::identifier($application->getAttributes()['client_id'] ?? null);
    }

    public function viewAny(mixed $actor): bool
    {
        return self::reviewer($actor);
    }

    public function review(mixed $actor, SellerApplication $application): bool
    {
        return self::reviewer($actor) && self::validRecord($application);
    }

    public function decide(mixed $actor, SellerApplication $application): bool
    {
        return $this->review($actor, $application) && self::pristinePending($application);
    }

    public function suspend(mixed $actor, SellerApplication $application): bool
    {
        return $this->review($actor, $application) && self::approved($application);
    }

    public static function validRecord(SellerApplication $application): bool
    {
        $attributes = $application->getAttributes();

        return ClientPolicy::identifier($attributes['id'] ?? null) !== null
            && ClientPolicy::identifier($attributes['client_id'] ?? null) !== null;
    }

    public static function pristinePending(SellerApplication $application): bool
    {
        $attributes = $application->getAttributes();
        if (!self::validRecord($application) || ($attributes['status'] ?? null) !== 'pending') {
            return false;
        }
        foreach (['reviewed_by', 'reviewed_at', 'rejection_reason',
            'suspended_by', 'suspended_at', 'suspension_reason'] as $field) {
            if (($attributes[$field] ?? null) !== null) {
                return false;
            }
        }

        return true;
    }

    public static function approved(SellerApplication $application): bool
    {
        $attributes = $application->getAttributes();
        if (!self::validRecord($application) || ($attributes['status'] ?? null) !== 'approved'
            || ClientPolicy::identifier($attributes['reviewed_by'] ?? null) === null
            || !self::timestamp($attributes['reviewed_at'] ?? null)) {
            return false;
        }
        foreach (['rejection_reason', 'suspended_by', 'suspended_at', 'suspension_reason'] as $field) {
            if (($attributes[$field] ?? null) !== null) {
                return false;
            }
        }

        return true;
    }

    private static function timestamp(mixed $value): bool
    {
        if (!is_string($value)) {
            return false;
        }
        try {
            $time = \DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value);
        } catch (\ValueError) {
            return false;
        }

        return $time !== false && $time->format('Y-m-d H:i:s') === $value;
    }

    public function update(mixed $actor, SellerApplication $application): bool { return false; }
    public function delete(mixed $actor, SellerApplication $application): bool { return false; }
    public function restore(mixed $actor, SellerApplication $application): bool { return false; }
    public function forceDelete(mixed $actor, SellerApplication $application): bool { return false; }
}
