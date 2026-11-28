<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ProductStockMovement;
use App\Policies\ClientPolicy;
use App\Policies\ProductPolicy;
use App\Support\ProductStockAdjustment;
use DomainException;
use Illuminate\Support\Facades\DB;

/** Existing audited stock core. New draft HTTP integration remains default-off pending native acceptance. */
final class ProductInventory
{
    public function adjust(mixed $actor, mixed $productId, array $input, bool $draftOnly = false): ProductStockMovement
    {
        // Explicit authority and the unresolved unit contract deny before any query/transaction.
        abort_unless(ProductPolicy::stockAuthority($actor), 403);
        abort_if($draftOnly && !ProductPolicy::draftsEnabled(), 403);
        if ($draftOnly) { (new SellerDraftProducts)->authorizeCreate($actor); }
        $adjustment = ProductStockAdjustment::fromInput($input);

        return DB::transaction(function () use ($actor, $productId, $adjustment, $draftOnly): ProductStockMovement {
            $owned = (new SellerProducts)->own($actor, $productId, true);
            ['client' => $client, 'application' => $application, 'profile' => $profile,
                'product' => $product, 'ownership' => $ownership] = $owned;
            abort_unless((new ProductPolicy)->adjustStock($client, $product, $ownership, $profile, $application), 403);
            abort_if($draftOnly && !(new ProductPolicy)->update($client, $product, $ownership, $profile, $application), 403);

            $previous = ProductStockMovement::query()->where('produit_id', $product->getKey())
                ->where('idempotency_key', $adjustment->idempotencyKey)->lockForUpdate()->first();
            if ($previous !== null) {
                $row = $previous->getAttributes();
                abort_unless(ClientPolicy::identifier($row['actor_client_id'] ?? null)
                    === ClientPolicy::identifier($client->getKey())
                    && (is_int($row['delta'] ?? null) || is_string($row['delta'] ?? null))
                    && (string) $row['delta'] === (string) $adjustment->delta
                    && ($row['reason'] ?? null) === $adjustment->reason, 409);
                try {
                    $recordedBefore = ProductStockAdjustment::balance($row['quantity_before'] ?? null);
                    $recordedAfter = ProductStockAdjustment::balance($row['quantity_after'] ?? null);
                } catch (DomainException) { abort(409); }
                abort_unless($recordedBefore + $adjustment->delta === $recordedAfter, 409);

                return $previous;
            }
            try { $before = ProductStockAdjustment::balance($ownership->getAttributes()['stock_quantity'] ?? null); }
            catch (DomainException) { abort(409); }
            $after = $before + $adjustment->delta;
            abort_if($after < 0 || $after > ProductStockAdjustment::MAX_QUANTITY, 409);

            $time = $ownership->freshTimestampString();
            $changed = DB::table('seller_product')->where('produit_id', $product->getKey())
                ->where('seller_store_profile_id', $profile->getKey())->where('stock_quantity', $before)
                ->update(['stock_quantity' => $after, 'updated_at' => $time]);
            abort_unless($changed === 1, 409);

            $movement = new ProductStockMovement;
            $movement->forceFill([
                'produit_id' => $product->getKey(), 'actor_client_id' => $client->getKey(),
                'quantity_before' => $before, 'delta' => $adjustment->delta, 'quantity_after' => $after,
                'reason' => $adjustment->reason, 'idempotency_key' => $adjustment->idempotencyKey, 'created_at' => $time,
            ]);
            abort_unless($movement->save(), 500);

            return $movement;
        }, 1);
    }
}
