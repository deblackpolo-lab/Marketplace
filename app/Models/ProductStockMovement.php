<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** Append-only via model API; query-builder/SQL protection additionally needs runtime grants. */
final class ProductStockMovement extends Model
{
    protected $table = 'product_stock_movement';

    public $timestamps = false;

    protected $guarded = ['*'];

    protected static function booted(): void
    {
        static::updating(static fn () => throw new LogicException('Stock history is immutable.'));
        static::deleting(static fn () => throw new LogicException('Stock history deletion is unavailable.'));
    }

    public function ownership(): BelongsTo
    {
        return $this->belongsTo(SellerProduct::class, 'produit_id', 'produit_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'actor_client_id', 'id');
    }
}
