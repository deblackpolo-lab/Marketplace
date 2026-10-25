<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Client;

final class ClientPolicy
{
    /** The legacy business keys are positive signed INTs, without coercion. */
    public static function identifier(mixed $value): ?string
    {
        if (is_int($value)) {
            $value = (string) $value;
        }

        if (!is_string($value) || preg_match('/\A[1-9][0-9]{0,9}\z/D', $value) !== 1) {
            return null;
        }

        if (strlen($value) === 10 && strcmp($value, '2147483647') > 0) {
            return null;
        }

        return $value;
    }

    public static function eligible(mixed $actor): bool
    {
        return $actor instanceof Client
            && self::identifier($actor->getAttributes()['id'] ?? null) !== null
            && $actor->hasAccountAccess();
    }

    public function viewAny(mixed $actor): bool
    {
        return false;
    }

    public function view(mixed $actor, Client $client): bool
    {
        return self::eligible($actor)
            && self::identifier($actor->getAttributes()['id'] ?? null)
                === self::identifier($client->getAttributes()['id'] ?? null);
    }

    public function create(mixed $actor): bool
    {
        return false;
    }

    public function update(mixed $actor, Client $client): bool
    {
        return false;
    }

    public function delete(mixed $actor, Client $client): bool
    {
        return false;
    }

    public function restore(mixed $actor, Client $client): bool
    {
        return false;
    }

    public function forceDelete(mixed $actor, Client $client): bool
    {
        return false;
    }
}
