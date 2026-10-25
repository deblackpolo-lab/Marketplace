<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Legacy order read model; mutation authority is not granted by this model. */
final class Order extends Model
{
    protected $table = 'commande';

    public $timestamps = false;

    protected $guarded = ['*'];
}
