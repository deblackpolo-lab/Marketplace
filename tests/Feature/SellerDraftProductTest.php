<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\DraftProductMedia;
use App\Models\Product;
use App\Models\SellerProduct;
use App\Policies\ProductPolicy;
use App\Services\AdminProductReview;
use App\Services\DraftProductMediaStore;
use App\Services\ProductInventory;
use App\Services\SellerDraftProducts;
use App\Services\SellerProducts;
use App\Support\DraftProductInput;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\DraftProductFixture;

/** Actual isolated SQLite persistence/storage, NOT MariaDB lock or live-browser acceptance. */
final class SellerDraftProductTest extends TestCase
{
    private DraftProductFixture $fx;
    protected function setUp(): void { $this->fx = new DraftProductFixture; }
    protected function tearDown(): void { $this->fx->close(); }
    private function create(array $input = [], int $actor = 11): Product
    {
        return (new SellerDraftProducts)->create($this->fx->client($actor), $this->fx->input($input));
    }

    public function testDraftCreationUsesOnlyVerifiedStoreAndIntegerPriceAndNeverPublishes(): void
    {
        $product = $this->create();
        $row = $product->fresh();
        self::assertSame('Non publié', $row->etat_pub);
        self::assertSame('Non', $row->dispo);
        self::assertNull($row->fou_id); self::assertNull($row->client_id); self::assertNull($row->image_produit);
        self::assertSame('24900', DraftProductInput::price($row->prix));
        self::assertSame('Brouillon fictif', $row->designation_fr);
        $owner = SellerProduct::query()->findOrFail($row->id);
        self::assertSame(11, $owner->seller_store_profile_id); self::assertSame(0, $owner->stock_quantity); self::assertSame(1, $owner->draft_revision);
        self::assertSame(0, DB::table('produit')->where('etat_pub', 'Publié')->count());
        self::assertCount(1, (new SellerProducts)->ownPage($this->fx->client())->items());
        self::assertSame('seller_draft.created', $this->fx->logs[0]['message']);
        self::assertSame(['actor_client_id', 'produit_id', 'revision'], array_keys($this->fx->logs[0]['context']));
    }

    public static function invalidPrices(): iterable
    {
        foreach (['-1', '1.01', '1e3', '01', '+1', '1 ', '10000000000000000', [], true, 12.5, null] as $i => $value) { yield 'price-'.$i => [$value]; }
    }

    #[DataProvider('invalidPrices')]
    public function testInvalidPricesCannotCreateRecords(mixed $price): void
    {
        try { $this->create(['price_fcfa' => $price]); self::fail('Invalid price saved'); }
        catch (ValidationException $error) { self::assertArrayHasKey('price_fcfa', $error->errors()); }
        self::assertSame(0, DB::table('produit')->count());
    }

    public function testUnknownCategoryAndBrowserOwnershipAreRejectedWithoutSideEffects(): void
    {
        foreach ([['categorie_id' => '2'], ['seller_store_profile_id' => 22], ['client_id' => 22], ['etat_pub' => 'Publié'],
            ['stock_quantity' => 999], ['draft_revision' => 9], ['image_produit' => '../unsafe.php']] as $input) {
            try { $this->create($input); self::fail('Unapproved input saved'); }
            catch (ValidationException) { self::assertSame(0, DB::table('produit')->count()); }
        }
        self::assertSame(0, DB::table('seller_product')->count());
    }

    public function testOwnEditPreservesOwnershipAndRejectsAStaleEdit(): void
    {
        $product = $this->create();
        (new SellerDraftProducts)->update($this->fx->client(), $product->id, $this->fx->input(['designation_en' => 'Edited private name', 'price_fcfa' => '0']) + ['revision' => '1']);
        self::assertSame('Edited private name', $product->fresh()->designation_en);
        self::assertSame(11, $product->fresh()->ownership->seller_store_profile_id);
        self::assertSame(2, $product->fresh()->ownership->draft_revision);
        try { (new SellerDraftProducts)->update($this->fx->client(), $product->id, $this->fx->input() + ['revision' => '1']); self::fail('Stale update overwrote the current draft'); }
        catch (HttpException $error) { self::assertSame(409, $error->getStatusCode()); }
        self::assertSame('Edited private name', $product->fresh()->designation_en);
    }

    public function testForeignSellerAndIneligibleFreshAccountCannotReadOrEditTheDraft(): void
    {
        $product = $this->create();
        foreach (['read', 'edit'] as $action) {
            try {
                if ($action === 'read') { (new SellerProducts)->own($this->fx->client(22), $product->id); }
                else { (new SellerDraftProducts)->update($this->fx->client(22), $product->id, $this->fx->input() + ['revision' => 1]); }
                self::fail('Cross-store access allowed');
            } catch (ModelNotFoundException) { self::assertSame(1, $product->fresh()->ownership->draft_revision); }
        }
        $stale = $this->fx->client();
        DB::table('client')->where('id', 11)->update(['auth_status' => 'suspended']);
        try { (new SellerDraftProducts)->update($stale, $product->id, $this->fx->input() + ['revision' => 1]); self::fail('Stale eligible account allowed'); }
        catch (HttpException $error) { self::assertSame(403, $error->getStatusCode()); }
    }

    public function testHistoricalOrPublishedProductsAreNotAdoptedByDraftEditing(): void
    {
        $product = $this->create();
        foreach (['historical', 'published'] as $case) {
            DB::table('seller_product')->where('produit_id', $product->id)->update(['draft_revision' => $case === 'historical' ? null : 1]);
            DB::table('produit')->where('id', $product->id)->update(['etat_pub' => $case === 'published' ? 'Publié' : 'Non publié']);
            try { (new SellerDraftProducts)->update($this->fx->client(), $product->id, $this->fx->input() + ['revision' => 1]); self::fail('Non-draft changed'); }
            catch (HttpException $error) { self::assertSame(403, $error->getStatusCode()); }
        }
    }

    private function upload(string $suffix = ''): UploadedFile
    {
        $image = imagecreatetruecolor(24, 16); ob_start(); imagepng($image); $bytes = ob_get_clean(); imagedestroy($image);
        $path = $this->fx->directory.'/upload-'.Str::uuid(); file_put_contents($path, $bytes.$suffix);

        return new UploadedFile($path, '../../untrusted.php', 'application/octet-stream', null, true);
    }

    public function testPrivateImageIsReencodedAndReplacementAndRemovalRevokeOldAccess(): void
    {
        $product = $this->create(); $store = new DraftProductMediaStore;
        $first = $store->add($this->fx->client(), $product->id, ['image' => $this->upload('<?php unsafe(); ?>'), 'revision' => 1]);
        self::assertSame('image/png', $first->mime);
        self::assertMatchesRegularExpression('#\Aproducts/[1-9][0-9]*/[a-f0-9-]{36}\.png\z#D', $first->storage_key);
        self::assertStringNotContainsString('<?php', Storage::disk('draft_products')->get($first->storage_key));
        self::assertStringNotContainsString('untrusted', $first->storage_key);
        $second = $store->add($this->fx->client(), $product->id, ['image' => $this->upload(), 'revision' => 2, 'replace_id' => $first->id]);
        self::assertFalse(Storage::disk('draft_products')->exists($first->storage_key));
        self::assertTrue(Storage::disk('draft_products')->exists($second->storage_key));
        self::assertCount(1, $store->listing($this->fx->client(), $product->id)); self::assertNotNull($first->fresh()->deleted_at);
        try { $store->response($this->fx->client(), $product->id, $first->id); self::fail('Retired image served'); }
        catch (ModelNotFoundException) { self::assertTrue(true); }
        $response = $store->response($this->fx->client(), $product->id, $second->id);
        self::assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        self::assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $store->remove($this->fx->client(), $product->id, $second->id, ['revision' => 3]);
        self::assertFalse(Storage::disk('draft_products')->exists($second->storage_key));
        self::assertSame([], $store->listing($this->fx->client(), $product->id));
    }

    public function testFailedMetadataInsertAndOuterRollbackRemoveOnlyTheirNewFiles(): void
    {
        $product = $this->create(); $store = new DraftProductMediaStore;
        DB::beginTransaction();
        $media = $store->add($this->fx->client(), $product->id, ['image' => $this->upload(), 'revision' => 1]);
        self::assertTrue(Storage::disk('draft_products')->exists($media->storage_key));
        DB::rollBack();
        self::assertFalse(Storage::disk('draft_products')->exists($media->storage_key));
        self::assertSame(0, DraftProductMedia::query()->count());
        self::assertSame(1, $product->fresh()->ownership->draft_revision);
        DraftProductMedia::creating(static fn () => throw new \RuntimeException('Injected metadata failure'));
        try { $store->add($this->fx->client(), $product->id, ['image' => $this->upload(), 'revision' => 1]); self::fail('Injected failure missed'); }
        catch (\RuntimeException $error) { self::assertSame('Injected metadata failure', $error->getMessage()); }
        self::assertSame([], Storage::disk('draft_products')->allFiles('products'));
    }

    public function testUnsafeUploadAndForeignImageIdentifiersAreRejected(): void
    {
        $product = $this->create(); $other = $this->create([], 22); $store = new DraftProductMediaStore;
        $media = $store->add($this->fx->client(22), $other->id, ['image' => $this->upload(), 'revision' => 1]);
        try { $store->remove($this->fx->client(), $product->id, $media->id, ['revision' => 1]); self::fail('Foreign image removed'); }
        catch (ModelNotFoundException) { self::assertTrue(Storage::disk('draft_products')->exists($media->storage_key)); }
        $file = $this->fx->directory.'/executable'; file_put_contents($file, '<?php echo "unsafe";');
        try { $store->add($this->fx->client(), $product->id, ['image' => new UploadedFile($file, 'photo.jpg', 'image/jpeg', null, true), 'revision' => 1]); self::fail('Executable upload accepted'); }
        catch (ValidationException $error) { self::assertArrayHasKey('image', $error->errors()); }
        self::assertSame(1, DraftProductMedia::query()->count());
    }

    public function testAuditedStockIsAtomicNonnegativeAndIdempotentForExactRetries(): void
    {
        $product = $this->create(); $service = new ProductInventory;
        $input = ['delta' => '5', 'reason' => 'Fictional physical count', 'idempotency_key' => (string) Str::uuid()];
        $movement = $service->adjust($this->fx->client(), $product->id, $input, true);
        self::assertSame(0, $movement->quantity_before); self::assertSame(5, $movement->quantity_after); self::assertSame(11, $movement->actor_client_id);
        self::assertNotNull($movement->created_at);
        self::assertSame($movement->id, $service->adjust($this->fx->client(), $product->id, $input, true)->id);
        foreach ([array_replace($input, ['delta' => '6']), ['delta' => '-6', 'reason' => 'Fictional correction', 'idempotency_key' => (string) Str::uuid()]] as $bad) {
            try { $service->adjust($this->fx->client(), $product->id, $bad, true); self::fail('Stock conflict accepted'); }
            catch (HttpException $error) { self::assertSame(409, $error->getStatusCode()); }
        }
        self::assertSame(5, $product->fresh()->ownership->stock_quantity);
        self::assertSame(1, DB::table('product_stock_movement')->count());
    }

    public function testAdminReviewIsExplicitReadOnlyAuthorityAndCannotBecomeSellerAuthority(): void
    {
        $product = $this->create(); $review = new AdminProductReview;
        self::assertCount(1, $review->page($this->fx->administrator())->items());
        self::assertSame(11, $review->product($this->fx->administrator(), $product->id)['owner']->client_id);
        self::assertFalse((new ProductPolicy)->create($this->fx->administrator()));
        foreach ([$this->fx->client(), null, (object) ['id' => 31, 'role' => 'Super Admin']] as $actor) {
            try { $review->product($actor, $product->id); self::fail('Unassigned reviewer allowed'); }
            catch (HttpException $error) { self::assertSame(403, $error->getStatusCode()); }
        }
        DB::table('user')->where('id', 31)->update(['auth_enabled' => 0]);
        self::assertFalse(ProductPolicy::reviewer($this->fx->administrator()));
    }

    public function testSourceDefaultsAndReadOnlyModeDenyDraftsBeforeQueries(): void
    {
        $actor = $this->fx->client();
        foreach (['seller_products.drafts_enabled', 'seller_products.enabled', 'seller.activation_enabled', 'auth.foundation_enabled'] as $key) {
            $this->fx->base->app['config']->set($key, false);
            try { (new SellerDraftProducts)->create($actor, $this->fx->input()); self::fail('Disabled draft mutation accepted'); }
            catch (HttpException $error) { self::assertSame(403, $error->getStatusCode()); }
            $this->fx->base->app['config']->set($key, true);
        }
        $this->fx->base->app['config']->set('seller_products.development_read_only', true);
        self::assertFalse(ProductPolicy::draftsEnabled()); self::assertFalse(ProductPolicy::stockAuthority($actor));
        self::assertFalse(ProductPolicy::reviewer($this->fx->administrator()));
        self::assertSame(0, DB::table('produit')->count());
    }

    public function testOriginalDatabaseNameIsRejectedEvenIfFeatureFlagsWereEnabled(): void
    {
        // Rename only the SQLite connection's metadata; never opens or accesses the actual protected database.
        $connection = DB::connection(); $connection->setDatabaseName('samassmarketdb');
        try { $this->create(); self::fail('Protected name accepted'); }
        catch (HttpException $error) { self::assertSame(403, $error->getStatusCode()); }
        finally { $connection->setDatabaseName(':memory:'); }
        self::assertSame(0, DB::table('produit')->count());
    }

    public function testImageLimitsAndMetadataOwnershipImmutability(): void
    {
        $product = $this->create(); $store = new DraftProductMediaStore;
        $first = null;
        for ($revision = 1; $revision <= 5; $revision++) {
            $media = $store->add($this->fx->client(), $product->id, ['image' => $this->upload(), 'revision' => $revision]);
            $first ??= $media;
        }
        try { $store->add($this->fx->client(), $product->id, ['image' => $this->upload(), 'revision' => 6]); self::fail('Image cap bypassed'); }
        catch (HttpException $error) { self::assertSame(422, $error->getStatusCode()); }
        self::assertCount(5, $store->listing($this->fx->client(), $product->id));
        try { $first->forceFill(['produit_id' => $product->id + 1])->save(); self::fail('Media ownership changed'); }
        catch (\LogicException) { self::assertSame($product->id, $first->fresh()->produit_id); }
        $path = $this->fx->directory.'/oversized'; file_put_contents($path, str_repeat('x', 5 * 1024 * 1024 + 1));
        try { $store->add($this->fx->client(), $product->id, ['image' => new UploadedFile($path, 'photo.png', null, null, true), 'revision' => 6]); self::fail('Oversized file accepted'); }
        catch (ValidationException $error) { self::assertArrayHasKey('image', $error->errors()); }
    }

    public function testStockFailureRollsBackBalanceAndCrossSellerOrUnassignedAdjustmentCannotWrite(): void
    {
        $product = $this->create();
        $input = ['delta' => '4', 'reason' => 'Fictional count', 'idempotency_key' => (string) Str::uuid()];
        try { (new ProductInventory)->adjust($this->fx->client(22), $product->id, $input, true); self::fail('Foreign stock changed'); }
        catch (ModelNotFoundException) { self::assertSame(0, $product->fresh()->ownership->stock_quantity); }
        $this->fx->base->app['config']->set('seller_products.stock_adjuster_client_ids', [22]);
        try { (new ProductInventory)->adjust($this->fx->client(), $product->id, $input, true); self::fail('Unassigned stock changed'); }
        catch (HttpException $error) { self::assertSame(403, $error->getStatusCode()); }
        $this->fx->base->app['config']->set('seller_products.stock_adjuster_client_ids', [11]);
        \App\Models\ProductStockMovement::creating(static fn () => throw new \RuntimeException('Injected audit failure'));
        try { (new ProductInventory)->adjust($this->fx->client(), $product->id, $input, true); self::fail('Audit failure missed'); }
        catch (\RuntimeException $error) { self::assertSame('Injected audit failure', $error->getMessage()); }
        self::assertSame(0, $product->fresh()->ownership->stock_quantity);
        self::assertSame(0, DB::table('product_stock_movement')->count());
    }

    public function testPublicProductDetailRejectsAnActualSavedDraft(): void
    {
        $product = $this->create();
        if (!class_exists('DB', false)) { class_alias(\Illuminate\Support\Facades\DB::class, 'DB'); }
        try { (new \App\Http\Controllers\ProduitController)->show((string) $product->id); self::fail('Public detail exposed draft'); }
        catch (HttpException $error) { self::assertSame(404, $error->getStatusCode()); }
    }

    public function testPrivateMediaReadRejectsAnonymousForeignAndTamperedFiles(): void
    {
        $product = $this->create(); $store = new DraftProductMediaStore;
        $media = $store->add($this->fx->client(), $product->id, ['image' => $this->upload(), 'revision' => 1]);
        try { $store->response(null, $product->id, $media->id); self::fail('Anonymous media read allowed'); }
        catch (HttpException $error) { self::assertSame(403, $error->getStatusCode()); }
        try { $store->listing($this->fx->client(22), $product->id); self::fail('Foreign media list allowed'); }
        catch (ModelNotFoundException) { self::assertTrue(true); }
        self::assertSame('image/png', $store->response($this->fx->administrator(), $product->id, $media->id)->headers->get('Content-Type'));
        $bytes = Storage::disk('draft_products')->get($media->storage_key);
        Storage::disk('draft_products')->put($media->storage_key, str_repeat('x', strlen($bytes)));
        try { $store->response($this->fx->client(), $product->id, $media->id); self::fail('Tampered media served'); }
        catch (HttpException $error) { self::assertSame(404, $error->getStatusCode()); }
    }

    public function testReplacementRollbackPreservesOriginalFileAndMetadata(): void
    {
        $product = $this->create(); $store = new DraftProductMediaStore;
        $first = $store->add($this->fx->client(), $product->id, ['image' => $this->upload(), 'revision' => 1]);
        DB::beginTransaction();
        $replacement = $store->add($this->fx->client(), $product->id, ['image' => $this->upload(), 'revision' => 2, 'replace_id' => $first->id]);
        self::assertTrue(Storage::disk('draft_products')->exists($first->storage_key));
        DB::rollBack();
        self::assertTrue(Storage::disk('draft_products')->exists($first->storage_key));
        self::assertFalse(Storage::disk('draft_products')->exists($replacement->storage_key));
        self::assertNull($first->fresh()->deleted_at);
        self::assertSame(2, $product->fresh()->ownership->draft_revision);
    }

    public function testExistingPublicCatalogueCategorySearchAndHomeQueriesExcludeSavedDrafts(): void
    {
        $product = $this->create();
        if (!class_exists('DB', false)) { class_alias(\Illuminate\Support\Facades\DB::class, 'DB'); }
        $data = [];
        $factory = \Mockery::mock(\Illuminate\Contracts\View\Factory::class);
        $view = \Mockery::mock(\Illuminate\Contracts\View\View::class);
        $factory->shouldReceive('make')->andReturnUsing(function ($name, $values, $merge) use (&$data, $view) {
            $data = $values;
            return $view;
        });
        $this->fx->base->app->instance(\Illuminate\Contracts\View\Factory::class, $factory);
        $this->fx->base->request(['categ' => '1', 'id' => '1', 'rech' => 'Fictional draft'], 'GET');
        $controller = new \App\Http\Controllers\ProduitController;
        foreach (['boutique', 'boutique2', 'boutique3'] as $method) {
            $controller->$method('1');
            self::assertSame([], $data['prod']->items(), $method);
        }
        $controller->search();
        self::assertSame(0, $data['prodc']);
        (new \App\Http\Controllers\AuthentificationController)->accueil();
        foreach (['produit', 'produito', 'produitoo', 'best'] as $key) { self::assertCount(0, $data[$key]); }
        self::assertSame('Non publié', $product->fresh()->etat_pub);
    }

    public function testImageDimensionsAndPixelBudgetAreEnforcedBeforeDecode(): void
    {
        $upload = $this->upload(); $path = $upload->getRealPath();
        $bytes = file_get_contents($path);
        // Mutate a test PNG's IHDR dimensions. Budget rejection precedes pixel allocation.
        $bytes = substr_replace($bytes, pack('NN', 4096, 4096), 16, 8);
        file_put_contents($path, $bytes);
        try { \App\Support\DraftProductImage::fromUpload($upload); self::fail('Image pixel budget bypassed'); }
        catch (ValidationException $error) { self::assertArrayHasKey('image', $error->errors()); }
    }

    public function testEveryAdvertisedRasterTypeCanBeStoredAndReadPrivately(): void
    {
        $product = $this->create(); $store = new DraftProductMediaStore;
        foreach (['jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'] as $index => $mime) {
            $image = imagecreatetruecolor(16, 12); ob_start();
            match ($index) { 'jpeg' => imagejpeg($image), 'png' => imagepng($image), 'webp' => imagewebp($image) };
            $bytes = ob_get_clean(); imagedestroy($image);
            $path = $this->fx->directory.'/raster-'.$index; file_put_contents($path, $bytes);
            $revision = (int) $product->fresh()->ownership->draft_revision;
            $media = $store->add($this->fx->client(), $product->id, ['image' => new UploadedFile($path, 'untrusted.bin', null, null, true), 'revision' => $revision]);
            self::assertSame($mime, $media->mime);
            self::assertSame($mime, $store->response($this->fx->client(), $product->id, $media->id)->headers->get('Content-Type'));
            self::assertSame($media->sha256, hash('sha256', Storage::disk('draft_products')->get($media->storage_key)));
        }
    }
}
