<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** New onboarding authority; unrelated to legacy profile labels and sales counters. */
final class SellerApplication extends Model
{
    protected $table = 'seller_application';

    protected $guarded = ['*'];

    protected $hidden = ['reviewed_by', 'reviewed_at', 'rejection_reason',
        'suspended_by', 'suspended_at', 'suspension_reason'];

    protected $casts = ['reviewed_at' => 'datetime', 'suspended_at' => 'datetime'];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    public function profile(): HasOne
    {
        return $this->hasOne(SellerStoreProfile::class, 'seller_application_id');
    }
}
