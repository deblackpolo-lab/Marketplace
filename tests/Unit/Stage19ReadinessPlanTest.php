<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\Stage19DatabaseManifest as Manifest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/** Fixed metadata/source contracts only. No database, migrator or runtime profile. */
final class Stage19ReadinessPlanTest extends TestCase
{
    public function testPreAndPostContractsHaveExactAdditiveInventories(): void
    {
        $pre = Manifest::tables(Manifest::PRE); $post = Manifest::tables(Manifest::POST);
        self::assertCount(19, $pre); self::assertCount(21, $post);
        $sorted = $post; sort($sorted, SORT_STRING); self::assertSame($sorted, $post);
        self::assertSame(['product_stock_movement', 'seller_product'], array_values(array_diff($post, $pre)));
        foreach (['offre', 'users', 'password_resets', 'failed_jobs'] as $unapproved) { self::assertNotContains($unapproved, $post); }
        self::assertSame(['tables' => 19, 'columns' => 135, 'primary_indexes' => 19,
            'secondary_indexes' => 35, 'foreign_keys' => 4, 'migrations' => 20], Manifest::totals(Manifest::PRE));
        self::assertSame(['tables' => 21, 'columns' => 149, 'primary_indexes' => 21,
            'secondary_indexes' => 39, 'foreign_keys' => 8, 'migrations' => 22], Manifest::totals(Manifest::POST));
        $before = Manifest::columns(Manifest::PRE); $after = Manifest::columns(Manifest::POST);
        self::assertSame(135, array_sum(array_map('count', $before)));
        self::assertSame(149, array_sum(array_map('count', $after)));
        foreach ($before as $table => $columns) { self::assertSame($columns, $after[$table], $table); }
    }

    public function testPrimaryKeysAndUnsignedHistoryIdentityDoNotReinterpretLegacyBusinessIds(): void
    {
        $keys = Manifest::primaryKeys(Manifest::POST); $columns = Manifest::columns(Manifest::POST);
        self::assertSame('email', $keys['client_password_reset_tokens']);
        self::assertSame('produit_id', $keys['seller_product']); self::assertSame('id', $keys['product_stock_movement']);
        self::assertSame(['produit_id', 'seller_store_profile_id', 'stock_quantity', 'created_at', 'updated_at'], array_keys($columns['seller_product']));
        self::assertSame(['type' => 'int(11)', 'nullable' => false], $columns['seller_product']['produit_id']);
        self::assertSame(['type' => 'int(11)', 'nullable' => false], $columns['seller_product']['seller_store_profile_id']);
        self::assertSame(['type' => 'int(10) unsigned', 'nullable' => false], $columns['seller_product']['stock_quantity']);
        self::assertSame(['type' => 'bigint(20) unsigned', 'nullable' => false], $columns['product_stock_movement']['id']);
        self::assertSame('int(11)', $columns['product_stock_movement']['produit_id']['type']);
        self::assertSame('int(11)', $columns['product_stock_movement']['actor_client_id']['type']);
        self::assertSame('char(36)', $columns['product_stock_movement']['idempotency_key']['type']);
        self::assertSame('decimal(18,2)', $columns['produit']['prix']['type']);
        self::assertTrue($columns['produit']['fou_id']['nullable']); self::assertTrue($columns['produit']['client_id']['nullable']);
        self::assertCount(9, $columns['product_stock_movement']);
        self::assertArrayNotHasKey('updated_at', $columns['product_stock_movement']);
    }

    public function testMigrationNamesAndHashesPinTwentyExistingAndOnlyTwoNewDefinitions(): void
    {
        $before = Manifest::migrations(Manifest::PRE); $after = Manifest::migrations(Manifest::POST);
        self::assertCount(20, $before); self::assertCount(22, $after);
        self::assertSame($before, array_slice($after, 0, 20));
        self::assertSame(['2026_11_09_000021_create_seller_product_table',
            '2026_11_09_000022_create_product_stock_movement_table'], array_slice($after, 20));
        self::assertSame(Manifest::migrationHashes(Manifest::PRE), array_slice(Manifest::migrationHashes(Manifest::POST), 0, 20, true));
        foreach (Manifest::migrationHashes(Manifest::POST) as $file => $hash) {
            self::assertSame($hash, hash_file('sha256', dirname(__DIR__, 2).'/database/migrations/'.$file), $file);
        }
    }

    public static function approvedTargets(): iterable
    {
        yield 'existing isolated test target' => [Manifest::TEST_DATABASE];
        yield 'later separately approved development target' => [Manifest::DEVELOPMENT_DATABASE];
    }

    #[DataProvider('approvedTargets')]
    public function testOnlyExactDeclaredTargetsCanBeDescribedWithoutGivingExecutionAuthority(string $database): void
    {
        Manifest::assertTarget($database); self::assertContains($database, ['samass_stage16_auth_test', 'samassmarket_dev_v2']);
        self::assertFalse((require dirname(__DIR__, 2).'/config/seller_products.php')['enabled']);
        self::assertNull((require dirname(__DIR__, 2).'/config/seller_products.php')['stock_unit']);
    }

    public static function forbiddenTargets(): iterable
    {
        foreach (['samassmarketdb', 'mysql', 'information_schema', 'samass_stage15_rehearsal',
            'samass_stage16_auth_test_extra', 'SAMASS_STAGE16_AUTH_TEST', 'samass_stage16_auth_test ',
            'samass_stage16_auth_test; DROP DATABASE mysql', '--all-databases', '', "samassmarket_dev_v2\0"] as $value) {
            yield hash('sha256', $value) => [$value];
        }
    }

    #[DataProvider('forbiddenTargets')]
    public function testProtectedUnrelatedAndAmbiguousTargetsAreRejected(string $database): void
    {
        $this->expectException(RuntimeException::class); Manifest::assertTarget($database);
    }

    public static function invalidStages(): iterable
    {
        foreach (['pre18', 'post20', '20', '19', '21', 'post22', 'POST21', '', 'post21 '] as $stage) { yield $stage ?: 'empty' => [$stage]; }
    }

    #[DataProvider('invalidStages')]
    public function testPartialOrInventedSchemaStagesNeverGetAnAcceptedContract(string $stage): void
    {
        $this->expectException(RuntimeException::class); Manifest::columns($stage);
    }
}
