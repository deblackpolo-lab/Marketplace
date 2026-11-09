<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

/** One immutable store assignment per product; no legacy claiming API exists. */
final class SellerProduct extends Model
{
    protected $table = 'seller_product';

    protected $primaryKey = 'produit_id';

    public $incrementing = false;

    protected $guarded = ['*'];

    protected static function booted(): void
    {
        static::updating(static function (self $record): void {
            if ($record->isDirty(['produit_id', 'seller_store_profile_id'])) {
                throw new LogicException('Product ownership is immutable.');
            }
        });
        static::deleting(static fn () => throw new LogicException('Product ownership deletion is unavailable.'));
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'produit_id', 'id');
    }

    public function storeProfile(): BelongsTo
    {
        return $this->belongsTo(SellerStoreProfile::class, 'seller_store_profile_id', 'id');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(ProductStockMovement::class, 'produit_id', 'produit_id');
    }
}
