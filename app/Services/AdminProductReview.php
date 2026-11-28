<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Administrator;
use App\Models\Product;
use App\Models\ProductStockMovement;
use App\Models\SellerProduct;
use App\Policies\ClientPolicy;
use App\Policies\ProductPolicy;
use Illuminate\Support\Facades\DB;

/** Read-only capability. No permission/role-label inheritance or mutation methods. */
final class AdminProductReview
{
    public function authorize(mixed $actor): Administrator
    {
        abort_unless(ProductPolicy::reviewer($actor), 403);
        $fresh = Administrator::query()->whereKey($actor->getKey())->firstOrFail();
        abort_unless(ProductPolicy::reviewer($fresh), 403);

        return $fresh;
    }

    public function page(mixed $actor, mixed $page = 1): \Illuminate\Contracts\Pagination\Paginator
    {
        $this->authorize($actor);
        $page = ClientPolicy::identifier($page);
        abort_unless($page !== null && (int) $page <= 10000, 404);

        return Product::query()->join('seller_product', 'produit.id', '=', 'seller_product.produit_id')
            ->join('seller_store_profile', 'seller_product.seller_store_profile_id', '=', 'seller_store_profile.id')
            ->join('seller_application', 'seller_store_profile.seller_application_id', '=', 'seller_application.id')
            ->orderBy('produit.id')->simplePaginate(20, ['produit.id', 'produit.designation_en', 'produit.designation_fr',
                'produit.etat_pub', 'produit.prix', 'seller_product.stock_quantity', 'seller_product.seller_store_profile_id',
                'seller_store_profile.store_name', 'seller_application.client_id'], 'page', (int) $page);
    }

    public function product(mixed $actor, mixed $id): array
    {
        $this->authorize($actor);
        $id = ClientPolicy::identifier($id);
        abort_if($id === null, 404);
        $ownership = SellerProduct::query()->whereKey($id)->firstOrFail();
        $product = Product::query()->whereKey($id)->firstOrFail();
        $owner = DB::table('seller_store_profile')->join('seller_application', 'seller_store_profile.seller_application_id', '=', 'seller_application.id')
            ->where('seller_store_profile.id', $ownership->getAttribute('seller_store_profile_id'))
            ->first(['seller_store_profile.id', 'seller_store_profile.store_name', 'seller_application.client_id', 'seller_application.status']);
        abort_if($owner === null, 404);

        return compact('product', 'ownership', 'owner');
    }

    public function history(mixed $actor, mixed $id, mixed $page = 1): \Illuminate\Contracts\Pagination\Paginator
    {
        // Shared rendering helper still authorizes every history query itself.
        if ($actor instanceof \App\Models\Client) { (new SellerProducts)->own($actor, $id); }
        else { $this->product($actor, $id); }
        $id = ClientPolicy::identifier($id);
        abort_if($id === null, 404);
        $page = ClientPolicy::identifier($page);
        abort_unless($page !== null && (int) $page <= 10000, 404);

        return ProductStockMovement::query()->where('produit_id', $id)->orderByDesc('id')
            ->simplePaginate(20, ['id', 'actor_client_id', 'quantity_before', 'delta', 'quantity_after', 'reason', 'created_at'], 'history_page', (int) $page);
    }
}
