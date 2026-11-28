<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Client;
use App\Models\Product;
use App\Models\SellerProduct;
use App\Policies\ProductPolicy;
use App\Support\DraftProductInput;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/** Own drafts only. Never claims, publishes or edits any pre-existing legacy row. */
final class SellerDraftProducts
{
    public function categories(Client $actor): array
    {
        $this->authorizeCreate($actor);
        (new SellerProducts)->storeContext($actor);
        $locale = app()->getLocale() === 'fr' ? 'fr' : 'en';

        return DB::table('categorie')->orderBy('id')->get(['id', 'libelle_'.$locale])
            ->map(static fn (object $row): array => ['id' => (int) $row->id, 'name' => (string) $row->{'libelle_'.$locale}])->all();
    }

    public function create(Client $actor, array $input): Product
    {
        $this->authorizeCreate($actor);
        $values = DraftProductInput::content($input, false);

        return DB::transaction(function () use ($actor, $values): Product {
            $context = (new SellerProducts)->storeContext($actor, true);
            $this->authorizeCreate($context['client']);
            $this->category($values['categorie_id']);
            $product = new Product;
            $product->forceFill($values + ['etat_pub' => 'Non publié', 'dispo' => 'Non', 'etat_dispo' => null,
                'fou_id' => null, 'client_id' => null, 'image_produit' => null, 'nom_image_produit' => null]);
            abort_unless($product->save(), 500);
            $ownership = new SellerProduct;
            $ownership->forceFill(['produit_id' => $product->getKey(), 'seller_store_profile_id' => $context['profile']->getKey(),
                'stock_quantity' => 0, 'draft_revision' => 1]);
            abort_unless($ownership->save(), 500);
            $this->audit('created', $context['client'], $product, 1);

            return $product;
        }, 1);
    }

    public function update(Client $actor, mixed $id, array $input): Product
    {
        $this->authorizeCreate($actor);
        $values = DraftProductInput::content($input, true);
        $revision = $values['revision'];
        unset($values['revision']);

        return DB::transaction(function () use ($actor, $id, $values, $revision): Product {
            $owned = $this->editable($actor, $id, $revision);
            $this->category($values['categorie_id']);
            $owned['product']->forceFill($values);
            abort_unless($owned['product']->save(), 500);
            $this->advance($owned['ownership'], $revision);
            $this->audit('updated', $owned['client'], $owned['product'], $revision + 1);

            return $owned['product'];
        }, 1);
    }

    /** Called only inside a transaction; client/application/store/product/sidecar order is stable. */
    public function editable(Client $actor, mixed $id, int $revision): array
    {
        $this->authorizeCreate($actor);
        $owned = (new SellerProducts)->own($actor, $id, true);
        abort_unless((new ProductPolicy)->update($owned['client'], $owned['product'], $owned['ownership'], $owned['profile'], $owned['application']), 403);
        abort_unless((string) $owned['ownership']->getAttribute('draft_revision') === (string) $revision
            && $revision < 2147483647, 409, __('draftproducts.conflict'));

        return $owned;
    }

    public function advance(SellerProduct $ownership, int $revision): void
    {
        abort_unless($revision > 0 && $revision < 2147483647, 409, __('draftproducts.conflict'));
        $changed = DB::table('seller_product')->where('produit_id', $ownership->getKey())
            ->where('seller_store_profile_id', $ownership->getAttribute('seller_store_profile_id'))
            ->where('draft_revision', $revision)->update(['draft_revision' => $revision + 1, 'updated_at' => $ownership->freshTimestampString()]);
        abort_unless($changed === 1, 409, __('draftproducts.conflict'));
    }

    public function authorizeCreate(mixed $actor): void
    {
        abort_unless((new ProductPolicy)->create($actor), 403, __('draftproducts.unavailable'));
        $connection = DB::connection();
        $settings = $connection->getConfig();
        // Never let an accidentally enabled flag target the original database or a hidden writer override.
        abort_if($connection->getDatabaseName() === 'samassmarketdb' || !empty($settings['url'])
            || !empty($settings['read']) || !empty($settings['write']), 403, __('draftproducts.unavailable'));
    }

    private function category(int $id): void
    {
        if (!DB::table('categorie')->where('id', $id)->sharedLock()->exists()) {
            throw ValidationException::withMessages(['categorie_id' => __('draftproducts.invalid_category')]);
        }
    }

    private function audit(string $event, Client $actor, Product $product, int $revision): void
    {
        // IDs only: never product text, uploads, identities, credentials or submitted payloads.
        $context = ['actor_client_id' => $actor->getKey(), 'produit_id' => $product->getKey(), 'revision' => $revision];
        DB::afterCommit(static fn () => Log::info('seller_draft.'.$event, $context));
    }
}
