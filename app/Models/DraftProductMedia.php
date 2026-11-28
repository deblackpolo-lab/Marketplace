<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Private storage metadata, including tombstones for accountable file deletion. */
final class DraftProductMedia extends Model
{
    protected $table = 'draft_product_media';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;
    protected $guarded = ['*'];
    protected $hidden = ['storage_key', 'sha256'];

    protected static function booted(): void
    {
        static::updating(static function (self $row): void {
            if ($row->isDirty(['id', 'produit_id', 'storage_key', 'mime', 'bytes', 'width', 'height', 'sha256', 'created_at'])) {
                throw new \LogicException('Media ownership and content metadata are immutable; replace the image instead.');
            }
        });
        static::deleting(static fn () => throw new \LogicException('Retain private-media audit tombstones.'));
    }
}
