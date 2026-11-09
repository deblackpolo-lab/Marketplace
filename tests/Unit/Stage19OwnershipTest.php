<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Product;
use App\Models\ProductStockMovement;
use App\Models\SellerProduct;
use App\Policies\ProductPolicy;
use App\Services\ProductInventory;
use App\Services\SellerProducts;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Database\Eloquent\Model;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\Stage18SellerFixtures as Fixtures;

/** Policies/models over synthetic attributes; no application bootstrap, SQL or native seller. */
final class Stage19OwnershipTest extends TestCase
{
    private Fixtures $fx;
    private mixed $oldDispatcher;

    protected function setUp(): void
    {
        $this->fx = new Fixtures;
        $this->oldDispatcher = Model::getEventDispatcher();
        Model::setEventDispatcher($this->fx->base->app['events']);
        Model::clearBootedModels();
        $this->fx->base->app['config']->set('seller.activation_enabled', true);
        $this->fx->base->app['config']->set('seller_products', [
            'enabled' => true, 'stock_adjustments_enabled' => true,
            'stock_adjuster_client_ids' => [11], 'stock_unit' => 'whole_units',
        ]); // Proposed contract enabled only inside this database-disabled test container.
    }

    protected function tearDown(): void
    {
        if ($this->oldDispatcher === null) { Model::unsetEventDispatcher(); }
        else { Model::setEventDispatcher($this->oldDispatcher); }
        Model::clearBootedModels();
        $this->fx->close();
    }

    private function product(array $attributes = []): Product
    {
        return (new Product)->setRawAttributes(array_replace(['id' => 101, 'fou_id' => 11, 'client_id' => 11], $attributes));
    }

    private function ownership(array $attributes = []): SellerProduct
    {
        return (new SellerProduct)->setRawAttributes(array_replace([
            'produit_id' => 101, 'seller_store_profile_id' => 81, 'stock_quantity' => 4,
        ], $attributes));
    }

    private function application(array $attributes = []): \App\Models\SellerApplication
    {
        return Fixtures::application(array_replace(['status' => 'approved', 'reviewed_by' => 31,
            'reviewed_at' => '2026-11-09 01:00:00'], $attributes));
    }

    public function testCompleteApprovedOwnStoreGraphAllowsOnlyScopedSourceAbilities(): void
    {
        $policy = new ProductPolicy;
        $args = [Fixtures::client(), $this->product(), $this->ownership(), Fixtures::profile(), $this->application()];
        self::assertTrue($policy->view(...$args));
        self::assertTrue($policy->manage(...$args));
        self::assertTrue($policy->adjustStock(...$args));
        self::assertSame([], $this->fx->queries);
        foreach (['create', 'viewAny'] as $ability) { self::assertFalse($policy->$ability(Fixtures::client())); }
        foreach (['update', 'delete', 'restore', 'forceDelete', 'transfer', 'publish'] as $ability) {
            self::assertFalse($policy->$ability(Fixtures::client(), $this->product()));
        }
    }

    public static function deniedActors(): iterable
    {
        yield 'anonymous' => [null];
        yield 'legacy object' => [(object) ['id' => 11, 'profil' => 'Vendeur']];
        yield 'other client' => [Fixtures::client(['id' => 22])];
        yield 'inactive' => [Fixtures::client(['auth_status' => 'suspended'])];
        yield 'pending identity' => [Fixtures::client(['auth_status' => 'pending'])];
        yield 'unverified' => [Fixtures::client(['email_verified_at' => null])];
        yield 'administrator reviewer' => [Fixtures::administrator(['id' => 11])];
    }

    #[DataProvider('deniedActors')]
    public function testForeignOrIneligibleIdentityCannotManage(mixed $actor): void
    {
        $policy = new ProductPolicy;
        self::assertFalse($policy->view($actor, $this->product(), $this->ownership(), Fixtures::profile(), $this->application()));
        self::assertFalse($policy->adjustStock($actor, $this->product(), $this->ownership(), Fixtures::profile(), $this->application()));
        self::assertSame([], $this->fx->queries);
    }

    public static function deniedApplicationStates(): iterable
    {
        foreach (['pending', 'rejected', 'suspended', 'Approved', 'unknown'] as $state) { yield $state => [$state]; }
    }

    #[DataProvider('deniedApplicationStates')]
    public function testOnlyCurrentApprovedApplicationPermitsManagement(string $state): void
    {
        self::assertFalse((new ProductPolicy)->view(Fixtures::client(), $this->product(), $this->ownership(),
            Fixtures::profile(), $this->application(['status' => $state])));
        self::assertSame([], $this->fx->queries);
    }

    public function testMissingOrSubstitutedGraphAndLegacyOwnerMatchesNeverGrantAccess(): void
    {
        $policy = new ProductPolicy;
        self::assertFalse($policy->view(Fixtures::client(), $this->product()));
        self::assertFalse($policy->view(Fixtures::client(), $this->product(), null, Fixtures::profile(), $this->application()));
        self::assertFalse($policy->view(Fixtures::client(), $this->product(), $this->ownership()));
        foreach ([['produit_id' => 102], ['produit_id' => '0101'], ['seller_store_profile_id' => 82],
            ['seller_store_profile_id' => null]] as $attributes) {
            self::assertFalse($policy->view(Fixtures::client(), $this->product(), $this->ownership($attributes), Fixtures::profile(), $this->application()));
        }
        self::assertFalse($policy->view(Fixtures::client(), $this->product(), $this->ownership(),
            Fixtures::profile(['seller_application_id' => 72]), $this->application()));
        foreach ([['reviewed_by' => null], ['reviewed_at' => null], ['suspension_reason' => 'blocked'], ['client_id' => 22]] as $attributes) {
            self::assertFalse($policy->view(Fixtures::client(), $this->product(), $this->ownership(), Fixtures::profile(), $this->application($attributes)));
        }
        self::assertSame([], $this->fx->queries);
    }

    public static function offFlags(): iterable
    {
        foreach ([false, null, 0, 1, 'true', 'false', []] as $i => $value) {
            foreach (['seller_products.enabled', 'seller.activation_enabled', 'seller.onboarding_enabled', 'auth.foundation_enabled'] as $path) {
                yield $path.'-'.$i => [$path, $value];
            }
        }
    }

    #[DataProvider('offFlags')]
    public function testStrictFeaturePrerequisitesDenyBeforeAnyOwnershipQuery(string $path, mixed $value): void
    {
        $this->fx->base->app['config']->set($path, $value);
        self::assertFalse(ProductPolicy::enabled());
        self::assertFalse((new ProductPolicy)->view(Fixtures::client(), $this->product(), $this->ownership(), Fixtures::profile(), $this->application()));
        try { (new SellerProducts)->own(Fixtures::client(), 101); self::fail('Disabled ownership queried.'); }
        catch (HttpException $error) { self::assertSame(403, $error->getStatusCode()); }
        try { (new ProductInventory)->adjust(Fixtures::client(), 101, []); self::fail('Disabled adjustment queried.'); }
        catch (HttpException $error) { self::assertSame(403, $error->getStatusCode()); }
        self::assertSame([], $this->fx->queries);
        self::assertSame([], $this->fx->transactions);
    }

    public static function unassignedAuthority(): iterable
    {
        foreach ([[], [22], [11, '11'], [11, 'bad'], ['011'], '11', true, [true]] as $i => $value) { yield 'allowlist-'.$i => ['stock_adjuster_client_ids', $value]; }
        foreach ([false, null, 1, 'true'] as $i => $value) { yield 'adjustment-'.$i => ['stock_adjustments_enabled', $value]; }
        foreach ([null, false, '', 'whole', 'fractional', 1] as $i => $value) { yield 'units-'.$i => ['stock_unit', $value]; }
    }

    #[DataProvider('unassignedAuthority')]
    public function testStockAuthorityAndPendingUnitGateDenyBeforeTransactions(string $field, mixed $value): void
    {
        $this->fx->base->app['config']->set('seller_products.'.$field, $value);
        self::assertFalse(ProductPolicy::stockAuthority(Fixtures::client()));
        self::assertTrue((new ProductPolicy)->view(Fixtures::client(), $this->product(), $this->ownership(), Fixtures::profile(), $this->application()));
        try { (new ProductInventory)->adjust(Fixtures::client(), 101, []); self::fail('Unassigned stock authority permitted.'); }
        catch (HttpException $error) { self::assertSame(403, $error->getStatusCode()); }
        self::assertSame([], $this->fx->queries);
        self::assertSame([], $this->fx->transactions);
    }

    public function testModelKeysRelationsAndMassAssignmentCannotCreateDuplicateOwnership(): void
    {
        $product = $this->product(); $ownership = $this->ownership(); $movement = new ProductStockMovement;
        self::assertSame('produit', $product->getTable()); self::assertFalse($product->usesTimestamps());
        self::assertSame('seller_product', $ownership->getTable()); self::assertSame('produit_id', $ownership->getKeyName());
        self::assertFalse($ownership->getIncrementing()); self::assertFalse($movement->usesTimestamps());
        self::assertSame('produit_id', $product->ownership()->getForeignKeyName());
        self::assertSame('id', $ownership->product()->getOwnerKeyName());
        self::assertSame('seller_store_profile_id', $ownership->storeProfile()->getForeignKeyName());
        self::assertSame('produit_id', $movement->ownership()->getOwnerKeyName());
        foreach ([$product, $ownership, $movement] as $model) {
            self::assertSame(['*'], $model->getGuarded());
            try { $model->fill(['produit_id' => 222, 'seller_store_profile_id' => 999]); self::fail('Mass assignment permitted.'); }
            catch (MassAssignmentException) { self::assertTrue(true); }
        }
        foreach (['create', 'attach', 'claim', 'transfer', 'delete', 'update'] as $method) {
            self::assertFalse(method_exists(SellerProducts::class, $method));
        }
        self::assertSame([], $this->fx->queries);
        // Native duplicate prevention is the reviewed migration's PK, separately compiled/tested.
    }

    public function testModelUpdateDeleteGuardsProtectHistoryAndOwnershipBeforeSql(): void
    {
        foreach (['update', 'delete'] as $operation) {
            $movement = (new ProductStockMovement)->setRawAttributes(['id' => 1, 'delta' => 2], true);
            $movement->exists = true;
            try {
                if ($operation === 'update') { $movement->forceFill(['delta' => 3])->save(); }
                else { $movement->delete(); }
                self::fail('History mutation permitted.');
            } catch (LogicException $error) { self::assertStringContainsString('history', strtolower($error->getMessage())); }
        }
        foreach (['update', 'delete'] as $operation) {
            $ownership = $this->ownership(); $ownership->syncOriginal(); $ownership->exists = true;
            try {
                if ($operation === 'update') { $ownership->forceFill(['seller_store_profile_id' => 82])->save(); }
                else { $ownership->delete(); }
                self::fail('Ownership lifecycle mutation permitted.');
            } catch (LogicException $error) { self::assertStringContainsString('ownership', strtolower($error->getMessage())); }
        }
        self::assertSame([], $this->fx->queries);
    }
}
