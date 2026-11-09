<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Client;
use App\Models\Product;
use App\Models\SellerApplication;
use App\Models\SellerProduct;
use App\Models\SellerStoreProfile;
use App\Policies\ClientPolicy;
use App\Policies\ProductPolicy;
use App\Policies\SellerStoreProfilePolicy;

/** Read-only ownership resolution. No create, legacy claim, edit or lifecycle API. */
final class SellerProducts
{
    /** The lock form is used inside ProductInventory's transaction, never as a mutation API. */
    public function own(mixed $actor, mixed $productId, bool $lock = false): array
    {
        abort_unless(ProductPolicy::enabled() && $actor instanceof Client && ClientPolicy::eligible($actor), 403);
        $id = ClientPolicy::identifier($productId);
        abort_if($id === null, 404);
        $clientId = ClientPolicy::identifier($actor->getAttributes()['id'] ?? null);

        $query = Client::query()->whereKey($clientId);
        $client = ($lock ? $query->lockForUpdate() : $query)->firstOrFail();
        abort_unless(ClientPolicy::eligible($client), 403);

        $query = SellerApplication::query()->where('client_id', $clientId);
        $application = ($lock ? $query->lockForUpdate() : $query)->firstOrFail();
        $query = SellerStoreProfile::query()->where('seller_application_id', $application->getKey());
        $profile = ($lock ? $query->lockForUpdate() : $query)->firstOrFail();
        abort_unless((new SellerStoreProfilePolicy)->view($client, $profile, $application), 403);

        $query = Product::query()->whereKey($id);
        $product = ($lock ? $query->lockForUpdate() : $query)->firstOrFail();
        $query = SellerProduct::query()->where('produit_id', $id)->where('seller_store_profile_id', $profile->getKey());
        $ownership = ($lock ? $query->lockForUpdate() : $query)->firstOrFail();
        abort_unless((new ProductPolicy)->view($client, $product, $ownership, $profile, $application), 403);

        return compact('client', 'application', 'profile', 'product', 'ownership');
    }
}
