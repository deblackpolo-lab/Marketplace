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
use Illuminate\Contracts\Pagination\Paginator;

/** Read-only ownership resolution. No create, legacy claim, edit or lifecycle API. */
final class SellerProducts
{
    /** A bounded private collection; this never grants the denied global viewAny ability. */
    public function ownPage(mixed $actor, mixed $page = 1): Paginator
    {
        abort_unless(ProductPolicy::enabled() && $actor instanceof Client && ClientPolicy::eligible($actor), 403);
        $page = ClientPolicy::identifier($page);
        abort_if($page === null || (int) $page > 10000, 404);
        // Resolve current account, application and approved store rather than trusting session labels.
        $profile = (new SellerOnboarding)->ownProfile($actor);

        $columns = [
            'produit.id', 'produit.designation_en', 'produit.designation_fr',
            'produit.description_en', 'produit.description_fr', 'seller_product.stock_quantity',
        ];
        if (ProductPolicy::draftsEnabled()) {
            array_push($columns, 'produit.prix', 'produit.categorie_id', 'produit.etat_pub',
                'produit.dispo', 'produit.image_produit', 'seller_product.draft_revision');
        }

        return Product::query()
            ->join('seller_product', 'produit.id', '=', 'seller_product.produit_id')
            ->where('seller_product.seller_store_profile_id', $profile->getKey())
            ->orderBy('produit.id')
            ->simplePaginate(20, $columns, 'page', (int) $page);
    }

    /** The lock form is used inside ProductInventory's transaction, never as a mutation API. */
    public function own(mixed $actor, mixed $productId, bool $lock = false): array
    {
        abort_unless(ProductPolicy::enabled() && $actor instanceof Client && ClientPolicy::eligible($actor), 403);
        $id = ClientPolicy::identifier($productId);
        abort_if($id === null, 404);
        ['client' => $client, 'application' => $application, 'profile' => $profile] = $this->storeContext($actor, $lock);

        $query = Product::query()->whereKey($id);
        $product = ($lock ? $query->lockForUpdate() : $query)->firstOrFail();
        $query = SellerProduct::query()->where('produit_id', $id)->where('seller_store_profile_id', $profile->getKey());
        $ownership = ($lock ? $query->lockForUpdate() : $query)->firstOrFail();
        abort_unless((new ProductPolicy)->view($client, $product, $ownership, $profile, $application), 403);

        return compact('client', 'application', 'profile', 'product', 'ownership');
    }

    /** Same fresh lock order as suspension/inventory; no browser-supplied store identity. */
    public function storeContext(mixed $actor, bool $lock = false): array
    {
        abort_unless(ProductPolicy::enabled() && $actor instanceof Client && ClientPolicy::eligible($actor), 403);
        $clientId = ClientPolicy::identifier($actor->getAttributes()['id'] ?? null);

        $query = Client::query()->whereKey($clientId);
        $client = ($lock ? $query->lockForUpdate() : $query)->firstOrFail();
        abort_unless(ClientPolicy::eligible($client), 403);

        $query = SellerApplication::query()->where('client_id', $clientId);
        $application = ($lock ? $query->lockForUpdate() : $query)->firstOrFail();
        $query = SellerStoreProfile::query()->where('seller_application_id', $application->getKey());
        $profile = ($lock ? $query->lockForUpdate() : $query)->firstOrFail();
        abort_unless((new SellerStoreProfilePolicy)->view($client, $profile, $application), 403);

        return compact('client', 'application', 'profile');
    }
}
