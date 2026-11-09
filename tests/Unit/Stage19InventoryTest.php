<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\ProductInventory;
use App\Support\ProductStockAdjustment;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\Stage19ProductFixtures as Fixtures;

/** Service transactions and failure paths use synthetic rows, not native locking/concurrency. */
final class Stage19InventoryTest extends TestCase
{
    private const KEY = '4d529a56-5f2d-4ec8-b7c4-dc886aac673f';
    private const NEXT_KEY = '4d529a56-5f2d-4ec8-b7c4-dc886aac6740';
    private Fixtures $fixture;

    protected function setUp(): void { $this->fixture = new Fixtures; $this->fixture->enableStock(); }
    protected function tearDown(): void { $this->fixture->close(); }
    private function input(array $replace = []): array
    {
        return array_replace(['delta' => '5', 'reason' => 'Synthetic counted stock correction', 'idempotency_key' => self::KEY], $replace);
    }

    public function testRealServiceCompilesOrderedLocksAndAtomicallyAppendsAttributedMovement(): void
    {
        $otherRows = $this->fixture->rows;
        $movement = (new ProductInventory)->adjust(Fixtures::client(), 101, $this->input());
        self::assertSame(['client', 'seller_application', 'seller_store_profile', 'produit', 'seller_product', 'product_stock_movement'], $this->fixture->locks());
        self::assertSame(['begin', 'commit'], $this->fixture->transactions);
        self::assertSame(['update', 'insert'], array_column($this->fixture->writes(), 'operation'));
        self::assertSame(15, $this->fixture->rows['seller_product'][101]['stock_quantity']);
        self::assertSame(1, count($this->fixture->rows['product_stock_movement']));
        $row = $movement->getAttributes();
        self::assertSame(101, $row['produit_id']); self::assertSame(11, $row['actor_client_id']);
        self::assertSame(10, $row['quantity_before']); self::assertSame(5, $row['delta']); self::assertSame(15, $row['quantity_after']);
        self::assertSame(self::KEY, $row['idempotency_key']); self::assertSame($this->input()['reason'], $row['reason']);
        self::assertArrayNotHasKey('updated_at', $row);
        foreach (['client', 'seller_application', 'seller_store_profile', 'produit'] as $table) {
            self::assertSame($otherRows[$table], $this->fixture->rows[$table]);
        }
        self::assertSame($otherRows['seller_product'][102], $this->fixture->rows['seller_product'][102]);
    }

    public function testPositiveThenNegativeAdjustmentPreservesHistoryAndExactReplayAfterLaterBalanceChanges(): void
    {
        $service = new ProductInventory;
        $first = $service->adjust(Fixtures::client(), 101, $this->input());
        $firstRow = $first->getAttributes();
        $second = $service->adjust(Fixtures::client(), 101, $this->input(['delta' => -3, 'idempotency_key' => self::NEXT_KEY]));
        self::assertSame(12, $this->fixture->rows['seller_product'][101]['stock_quantity']);
        self::assertSame(15, $second->quantity_before); self::assertSame(12, $second->quantity_after);
        $before = $this->fixture->rows; $writes = count($this->fixture->writes());
        $replay = $service->adjust(Fixtures::client(), 101, $this->input());
        self::assertSame($first->getKey(), $replay->getKey()); self::assertSame($before, $this->fixture->rows);
        self::assertCount($writes, $this->fixture->writes()); self::assertCount(2, $this->fixture->rows['product_stock_movement']);
        self::assertSame($firstRow, $this->fixture->rows['product_stock_movement'][$first->getKey()]);
    }

    public static function conflictingReplay(): iterable
    {
        yield 'different delta' => [['delta' => 6], null];
        yield 'different reason' => [['reason' => 'Synthetic conflicting reason'], null];
        yield 'different recorded actor' => [[], ['actor_client_id' => 22]];
        yield 'inconsistent recorded arithmetic' => [[], ['quantity_after' => 16]];
        yield 'invalid recorded balance' => [[], ['quantity_before' => -1]];
    }

    #[DataProvider('conflictingReplay')]
    public function testConflictingOrCorruptIdempotentHistoryCannotAuthorizeAnotherAdjustment(array $input, ?array $corruption): void
    {
        $service = new ProductInventory; $first = $service->adjust(Fixtures::client(), 101, $this->input());
        if ($corruption !== null) {
            $this->fixture->rows['product_stock_movement'][$first->getKey()] = array_replace($first->getAttributes(), $corruption);
        }
        $before = $this->fixture->rows; $writes = count($this->fixture->writes());
        try { $service->adjust(Fixtures::client(), 101, $this->input($input)); self::fail('Conflicting history accepted.'); }
        catch (HttpException $error) { self::assertSame(409, $error->getStatusCode()); }
        self::assertSame($before, $this->fixture->rows); self::assertCount($writes, $this->fixture->writes());
        self::assertSame('rollback', array_slice($this->fixture->transactions, -1)[0]);
    }

    public static function invalidInputs(): iterable
    {
        foreach ([0, '0', '-0', '+1', '01', '-01', '1.0', 1.5, true, null, '1e3', ' 1', '2147483648', '-2147483648', [], '999999999999999999999'] as $index => $value) {
            yield 'invalid delta '.$index => [['delta' => $value], 'delta'];
        }
        foreach (['', ' ', "line\nbreak", "tab\treason", "\xff", str_repeat('x', 501), null, []] as $index => $value) {
            yield 'invalid reason '.$index => [['reason' => $value], 'reason'];
        }
        foreach (['', 'not-a-uuid', self::KEY.'x', null, []] as $index => $value) {
            yield 'invalid key '.$index => [['idempotency_key' => $value], 'idempotency_key'];
        }
        foreach (['stock_quantity', 'quantity_before', 'quantity_after', 'actor_client_id', 'seller_store_profile_id', 'produit_id', 'status', 'created_at'] as $field) {
            yield 'forged '.$field => [[$field => 22], $field];
        }
    }

    #[DataProvider('invalidInputs')]
    public function testInvalidAdjustmentIsRejectedBeforeTransactionOrAnyQuery(array $input, string $field): void
    {
        $before = $this->fixture->rows;
        try { (new ProductInventory)->adjust(Fixtures::client(), 101, $this->input($input)); self::fail('Invalid adjustment accepted.'); }
        catch (ValidationException $error) { self::assertArrayHasKey($field, $error->errors()); }
        self::assertSame([], $this->fixture->queries); self::assertSame([], $this->fixture->transactions);
        self::assertSame($before, $this->fixture->rows);
    }

    public function testCanonicalInputNormalizesReasonAndUuidWithoutPermanentlyChoosingUnits(): void
    {
        $value = ProductStockAdjustment::fromInput($this->input(['delta' => -4, 'reason' => '  Synthetic correction  ', 'idempotency_key' => strtoupper(self::KEY)]));
        self::assertSame(-4, $value->delta); self::assertSame('Synthetic correction', $value->reason);
        self::assertSame(self::KEY, $value->idempotencyKey);
        self::assertSame(500, mb_strlen(ProductStockAdjustment::fromInput($this->input(['reason' => str_repeat('é', 500)]))->reason));
        self::assertNull((require dirname(__DIR__, 2).'/config/seller_products.php')['stock_unit']);
    }

    public static function invalidBalance(): iterable
    {
        foreach ([null, -1, '01', '1.0', 1.5, true, '2147483648', '1e3'] as $index => $value) { yield (string) $index => [$value]; }
    }

    #[DataProvider('invalidBalance')]
    public function testInvalidStoredBalanceFailsClosedWithoutMovement(mixed $value): void
    {
        $this->fixture->rows['seller_product'][101]['stock_quantity'] = $value; $before = $this->fixture->rows;
        try { (new ProductInventory)->adjust(Fixtures::client(), 101, $this->input()); self::fail('Invalid stored balance accepted.'); }
        catch (HttpException $error) { self::assertSame(409, $error->getStatusCode()); }
        self::assertSame($before, $this->fixture->rows); self::assertSame([], $this->fixture->writes());
        self::assertSame(['begin', 'rollback'], $this->fixture->transactions);
    }

    public function testUnderflowOverflowAndZeroStockBoundary(): void
    {
        $service = new ProductInventory; $before = $this->fixture->rows;
        try { $service->adjust(Fixtures::client(), 101, $this->input(['delta' => -11])); self::fail('Negative balance accepted.'); }
        catch (HttpException $error) { self::assertSame(409, $error->getStatusCode()); }
        self::assertSame($before, $this->fixture->rows); self::assertSame([], $this->fixture->writes());
        $zero = $service->adjust(Fixtures::client(), 101, $this->input(['delta' => -10]));
        self::assertSame(0, $zero->quantity_after); self::assertSame(0, $this->fixture->rows['seller_product'][101]['stock_quantity']);
        $this->fixture->rows['seller_product'][101]['stock_quantity'] = 2147483647; $before = $this->fixture->rows;
        try { $service->adjust(Fixtures::client(), 101, $this->input(['delta' => 1, 'idempotency_key' => self::NEXT_KEY])); self::fail('Balance overflow accepted.'); }
        catch (HttpException $error) { self::assertSame(409, $error->getStatusCode()); }
        self::assertSame($before, $this->fixture->rows);
        self::assertSame(2147483647, ProductStockAdjustment::balance('2147483647'));
    }

    public static function unavailableOwner(): iterable
    {
        yield 'pending application' => ['seller_application', 71, ['status' => 'pending']];
        yield 'rejected application' => ['seller_application', 71, ['status' => 'rejected']];
        yield 'suspended application' => ['seller_application', 71, ['status' => 'suspended']];
        yield 'fresh inactive owner' => ['client', 11, ['auth_status' => 'suspended']];
        yield 'fresh unverified owner' => ['client', 11, ['email_verified_at' => null]];
        yield 'inconsistent profile relationship' => ['seller_store_profile', 81, ['seller_application_id' => 72]];
    }

    #[DataProvider('unavailableOwner')]
    public function testFreshDatabaseStateRatherThanStaleActorDeterminesAuthority(string $table, int $id, array $change): void
    {
        $this->fixture->rows[$table][$id] = array_replace($this->fixture->rows[$table][$id], $change);
        $before = $this->fixture->rows;
        try { (new ProductInventory)->adjust(Fixtures::client(), 101, $this->input()); self::fail('Stale actor authority accepted.'); }
        catch (HttpException $error) { self::assertSame(403, $error->getStatusCode()); }
        catch (ModelNotFoundException $error) { self::assertNotSame('', $error->getModel()); }
        self::assertSame($before, $this->fixture->rows); self::assertSame([], $this->fixture->writes());
        self::assertSame(['begin', 'rollback'], $this->fixture->transactions);
    }

    public function testCrossSellerAndUnknownLegacyReferencesNeverAuthorizeStock(): void
    {
        foreach ([102, 103] as $id) {
            $before = $this->fixture->rows;
            try { (new ProductInventory)->adjust(Fixtures::client(), $id, $this->input()); self::fail('Unowned product accepted.'); }
            catch (ModelNotFoundException $error) { self::assertNotSame('', $error->getModel()); }
            self::assertSame($before, $this->fixture->rows); self::assertSame([], $this->fixture->writes());
        }
    }

    public static function injectedFailure(): iterable
    {
        yield 'balance exception' => ['failBalanceUpdate', RuntimeException::class];
        yield 'conditional balance conflict' => ['zeroBalanceUpdate', HttpException::class];
        yield 'movement fails after balance update' => ['failMovementInsert', RuntimeException::class];
    }

    #[DataProvider('injectedFailure')]
    public function testFailuresRestoreExactRowsWithoutRetriedTransaction(string $flag, string $errorClass): void
    {
        $this->fixture->{$flag} = true; $before = $this->fixture->rows;
        try { (new ProductInventory)->adjust(Fixtures::client(), 101, $this->input()); self::fail('Injected failure was ignored.'); }
        catch (RuntimeException $error) { self::assertInstanceOf($errorClass, $error); }
        self::assertSame($before, $this->fixture->rows); self::assertSame(['begin', 'rollback'], $this->fixture->transactions);
        self::assertSame([], $this->fixture->rows['product_stock_movement']);
        self::assertCount(1, array_filter($this->fixture->queries, static fn (array $query): bool => $query['operation'] === 'update'));
    }

    public function testHistoryCannotBeUpdatedOrDeletedThroughEloquent(): void
    {
        $movement = (new ProductInventory)->adjust(Fixtures::client(), 101, $this->input());
        $before = $this->fixture->rows; $writes = count($this->fixture->writes());
        try { $movement->forceFill(['reason' => 'Attempted replacement'])->save(); self::fail('History update accepted.'); }
        catch (LogicException $error) { self::assertNotSame('', $error->getMessage()); }
        try { $movement->delete(); self::fail('History deletion accepted.'); }
        catch (LogicException $error) { self::assertNotSame('', $error->getMessage()); }
        self::assertSame($before, $this->fixture->rows); self::assertCount($writes, $this->fixture->writes());
    }
}
