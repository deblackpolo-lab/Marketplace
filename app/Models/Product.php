<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Legacy content storage; modern ownership is exclusively the additive relation. */
final class Product extends Model
{
    protected $table = 'produit';

    public $timestamps = false;

    protected $guarded = ['*'];

    public function ownership(): HasOne
    {
        return $this->hasOne(SellerProduct::class, 'produit_id', 'id');
    }
}
