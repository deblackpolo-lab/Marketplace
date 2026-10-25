<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Order;

final class OrderPolicy
{
    public function viewAny(mixed $actor): bool
    {
        return ClientPolicy::eligible($actor);
    }

    public function view(mixed $actor, Order $order): bool
    {
        return ClientPolicy::eligible($actor)
            && ClientPolicy::identifier($order->getAttributes()['id'] ?? null) !== null
            && ClientPolicy::identifier($actor->getAttributes()['id'] ?? null)
                === ClientPolicy::identifier($order->getAttributes()['client_id'] ?? null);
    }

    public function create(mixed $actor): bool
    {
        return false;
    }

    public function update(mixed $actor, Order $order): bool
    {
        return false;
    }

    public function delete(mixed $actor, Order $order): bool
    {
        return false;
    }

    public function restore(mixed $actor, Order $order): bool
    {
        return false;
    }

    public function forceDelete(mixed $actor, Order $order): bool
    {
        return false;
    }
}
