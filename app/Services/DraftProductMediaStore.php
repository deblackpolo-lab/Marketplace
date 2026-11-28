<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Client;
use App\Models\DraftProductMedia;
use App\Support\DraftProductImage;
use App\Support\DraftProductInput;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

final class DraftProductMediaStore
{
    public const MAX_IMAGES = 5;

    public function add(Client $actor, mixed $productId, array $input): DraftProductMedia
    {
        (new SellerDraftProducts)->authorizeCreate($actor);
        DraftProductInput::only($input, ['image', 'revision', 'replace_id']);
        $revision = DraftProductInput::revision($input['revision'] ?? null);
        $replace = $input['replace_id'] ?? null;
        if ($replace !== null) { $replace = $this->identifier($replace); }
        $image = DraftProductImage::fromUpload($input['image'] ?? null);

        return DB::transaction(function () use ($actor, $productId, $revision, $replace, $image): DraftProductMedia {
            $drafts = new SellerDraftProducts;
            $owned = $drafts->editable($actor, $productId, $revision);
            $id = $owned['product']->getKey();
            $old = $replace === null ? null : $this->active($id, $replace, true);
            abort_if($old === null && DraftProductMedia::query()->where('produit_id', $id)->whereNull('deleted_at')->count() >= self::MAX_IMAGES,
                422, __('draftproducts.image_limit'));
            $uuid = strtolower((string) Str::uuid());
            $key = 'products/'.$id.'/'.$uuid.'.'.$image->extension;
            $disk = Storage::disk('draft_products');
            abort_if($disk->exists($key), 409);
            // Registered before writing: a failed INSERT, outer rollback or partial write cleans only this new UUID.
            DB::afterRollBack(fn () => $this->removeBytes($key, $id, $uuid));
            abort_unless($disk->put($key, $image->bytes, ['visibility' => 'private']), 500);
            $media = new DraftProductMedia;
            $media->forceFill(['id' => $uuid, 'produit_id' => $id, 'storage_key' => $key, 'mime' => $image->mime,
                'bytes' => strlen($image->bytes), 'width' => $image->width, 'height' => $image->height,
                'sha256' => hash('sha256', $image->bytes), 'created_at' => now(), 'deleted_at' => null]);
            abort_unless($media->save(), 500);
            if ($old !== null) { $this->retire($old); }
            $drafts->advance($owned['ownership'], $revision);

            return $media;
        }, 1);
    }

    public function remove(Client $actor, mixed $productId, mixed $mediaId, array $input): void
    {
        (new SellerDraftProducts)->authorizeCreate($actor);
        DraftProductInput::only($input, ['revision']);
        $revision = DraftProductInput::revision($input['revision'] ?? null);
        $mediaId = $this->identifier($mediaId);
        DB::transaction(function () use ($actor, $productId, $mediaId, $revision): void {
            $drafts = new SellerDraftProducts;
            $owned = $drafts->editable($actor, $productId, $revision);
            $this->retire($this->active($owned['product']->getKey(), $mediaId, true));
            $drafts->advance($owned['ownership'], $revision);
        }, 1);
    }

    /** The service itself authorizes every read; no public URL is generated. */
    public function listing(mixed $actor, int $productId): array
    {
        $this->authorizeRead($actor, $productId);
        return DraftProductMedia::query()->where('produit_id', $productId)->whereNull('deleted_at')
            ->orderBy('created_at')->orderBy('id')->get(['id', 'width', 'height'])
            ->map(static fn (DraftProductMedia $row): array => ['id' => $row->getKey(),
                'width' => (int) $row->getAttribute('width'), 'height' => (int) $row->getAttribute('height')])->all();
    }

    public function response(mixed $actor, int $productId, mixed $mediaId): StreamedResponse
    {
        $this->authorizeRead($actor, $productId);
        $row = $this->active($productId, $this->identifier($mediaId));
        $key = $this->key($row);
        $disk = Storage::disk('draft_products');
        abort_unless($disk->exists($key), 404);
        $size = $disk->size($key);
        abort_unless($size > 0 && $size <= DraftProductImage::MAX_BYTES && $size === (int) $row->getAttribute('bytes'), 404);
        $bytes = $disk->get($key);
        abort_unless(is_string($bytes) && hash_equals((string) $row->getAttribute('sha256'), hash('sha256', $bytes)), 404);

        return response()->stream(static function () use ($bytes): void {
            echo $bytes;
        }, 200, ['Content-Type' => $row->getAttribute('mime'), 'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff', 'Content-Security-Policy' => "default-src 'none'; sandbox",
            'Content-Disposition' => 'inline; filename="'.$row->getKey().'.'.pathinfo($key, PATHINFO_EXTENSION).'"']);
    }

    private function active(mixed $productId, string $mediaId, bool $lock = false): DraftProductMedia
    {
        $query = DraftProductMedia::query()->whereKey($mediaId)->where('produit_id', $productId)->whereNull('deleted_at');

        return ($lock ? $query->lockForUpdate() : $query)->firstOrFail();
    }

    private function authorizeRead(mixed $actor, int $id): void
    {
        if ($actor instanceof Client) {
            (new SellerDraftProducts)->authorizeCreate($actor);
            (new SellerProducts)->own($actor, $id);
        } else {
            (new AdminProductReview)->product($actor, $id);
        }
    }

    private function identifier(mixed $id): string
    {
        abort_unless(is_string($id) && strlen($id) === 36 && Str::isUuid($id) && strtolower($id) === $id, 404);

        return $id;
    }

    private function key(DraftProductMedia $row): string
    {
        $key = $row->getAttribute('storage_key');
        $prefix = 'products/'.$row->getAttribute('produit_id').'/'.$this->identifier($row->getKey());
        $mimeExtensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $extension = $mimeExtensions[$row->getAttribute('mime')] ?? null;
        abort_unless($extension !== null && $key === $prefix.'.'.$extension, 404);

        return $key;
    }

    private function retire(DraftProductMedia $row): void
    {
        $key = $this->key($row);
        $row->forceFill(['deleted_at' => now()]);
        abort_unless($row->save(), 500);
        // Tombstone revokes access immediately and retains an accountable path if deletion fails.
        DB::afterCommit(fn () => $this->removeBytes($key, (int) $row->getAttribute('produit_id'), $row->getKey()));
    }

    private function removeBytes(string $key, int $productId, string $mediaId): void
    {
        try {
            if (!Storage::disk('draft_products')->delete($key)) { throw new \RuntimeException('Private deletion failed'); }
        } catch (Throwable) {
            // Keep a tombstone/evidence; never sweep folders or delete another product's files.
            Log::critical('seller_draft.media_cleanup_required', ['produit_id' => $productId, 'media_id' => $mediaId]);
        }
    }
}
