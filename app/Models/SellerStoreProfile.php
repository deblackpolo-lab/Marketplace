<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Ownership is derived only from the linked seller application. */
final class SellerStoreProfile extends Model
{
    protected $table = 'seller_store_profile';

    protected $guarded = ['*'];

    public function application(): BelongsTo
    {
        return $this->belongsTo(SellerApplication::class, 'seller_application_id');
    }
}
