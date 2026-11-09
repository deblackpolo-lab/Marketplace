<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Product;
use App\Models\SellerApplication;
use App\Models\SellerProduct;
use App\Models\SellerStoreProfile;

final class ProductPolicy
{
    public static function enabled(): bool
    {
        return config('seller_products.enabled', false) === true
            && config('seller.activation_enabled', false) === true
            && SellerApplicationPolicy::enabled();
    }

    /** Configuration is capability assignment, never a legacy role or request field. */
    public static function stockAuthority(mixed $actor): bool
    {
        if (!self::enabled() || !ClientPolicy::eligible($actor)
            || config('seller_products.stock_adjustments_enabled', false) !== true
            || config('seller_products.stock_unit') !== 'whole_units') {
            return false;
        }

        $assigned = config('seller_products.stock_adjuster_client_ids', []);
        if (!is_array($assigned) || !array_is_list($assigned)) {
            return false;
        }
        $ids = [];
        foreach ($assigned as $value) {
            $id = ClientPolicy::identifier($value);
            if ($id === null || in_array($id, $ids, true)) {
                return false;
            }
            $ids[] = $id;
        }

        return in_array(ClientPolicy::identifier($actor->getAttributes()['id'] ?? null), $ids, true);
    }

    /** Services supply freshly read records, not request models or loaded session relations. */
    public function view(mixed $actor, Product $product, ?SellerProduct $ownership = null,
        ?SellerStoreProfile $profile = null, ?SellerApplication $application = null): bool
    {
        if (!self::enabled() || $ownership === null || $profile === null || $application === null
            || !(new SellerStoreProfilePolicy)->view($actor, $profile, $application)) {
            return false;
        }
        $id = ClientPolicy::identifier($product->getAttributes()['id'] ?? null);
        $storeId = ClientPolicy::identifier($profile->getAttributes()['id'] ?? null);

        return $id !== null && $storeId !== null
            && $id === ClientPolicy::identifier($ownership->getAttributes()['produit_id'] ?? null)
            && $storeId === ClientPolicy::identifier($ownership->getAttributes()['seller_store_profile_id'] ?? null);
    }

    public function manage(mixed $actor, Product $product, ?SellerProduct $ownership = null,
        ?SellerStoreProfile $profile = null, ?SellerApplication $application = null): bool
    {
        return $this->view($actor, $product, $ownership, $profile, $application);
    }

    public function adjustStock(mixed $actor, Product $product, ?SellerProduct $ownership = null,
        ?SellerStoreProfile $profile = null, ?SellerApplication $application = null): bool
    {
        return self::stockAuthority($actor) && $this->view($actor, $product, $ownership, $profile, $application);
    }

    // Publication, content/category/price changes and lifecycle operations remain unapproved.
    public function viewAny(mixed $actor): bool { return false; }
    public function create(mixed $actor): bool { return false; }
    public function update(mixed $actor, Product $product): bool { return false; }
    public function delete(mixed $actor, Product $product): bool { return false; }
    public function restore(mixed $actor, Product $product): bool { return false; }
    public function forceDelete(mixed $actor, Product $product): bool { return false; }
    public function transfer(mixed $actor, Product $product): bool { return false; }
    public function publish(mixed $actor, Product $product): bool { return false; }
}
