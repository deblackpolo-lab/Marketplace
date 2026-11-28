<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Console\Commands\ImportDemoCatalogue;
use App\Support\DemoCatalogue;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use RuntimeException;

final class DemoCatalogueTest extends TestCase
{
    private const ASSETS = __DIR__.'/../../fixtures/catalogue/samass-demo-v1';

    public function test_repository_package_matches_all_manifest_checksums_without_environment_or_database(): void
    {
        require_once dirname(__DIR__, 2).'/tools/catalogue/verify-demo.php';
        self::assertSame(realpath(self::ASSETS), realpath(DemoCatalogue::sourceDirectory()));
        $report = samassVerifyDemoPackage();
        self::assertTrue($report['passed']);
        self::assertSame(129, $report['verified_files']);
        self::assertSame(126, $report['media']);
        self::assertSame(0, $report['database_connections']);
    }

    public function test_actual_csv_batch_has_complete_images_relationships_and_no_login_credentials(): void
    {
        $batch = DemoCatalogue::load(self::ASSETS);
        self::assertCount(99, $batch['rows']['produit']);
        self::assertCount(22, $batch['rows']['categorie']);
        self::assertCount(4, $batch['rows']['client']);
        self::assertCount(126, $batch['files']);
        $categories = array_column($batch['rows']['categorie'], null, 'id');
        $shops = array_column($batch['rows']['client'], null, 'id');
        foreach ($batch['rows']['produit'] as $product) {
            self::assertArrayHasKey($product['categorie_id'], $categories);
            self::assertArrayHasKey($product['fou_id'], $shops);
            self::assertArrayHasKey($product['image_produit'], $batch['files']);
            self::assertMatchesRegularExpression('/^[0-9]+\.00$/', $product['prix']);
        }
        foreach ($shops as $shop) {
            self::assertNull($shop['password']);
            self::assertNull($shop['email']);
            self::assertNull($shop['code']);
            self::assertSame('Inactif', $shop['etat']);
            self::assertSame(0, $shop['roles']);
        }
        self::assertSame($batch, DemoCatalogue::load(self::ASSETS), 'Same source batch must produce identical IDs, data and destinations.');
    }

    public static function invalidPrices(): array
    {
        return array_map(static fn ($v) => [$v], ['0', '-1', '12.50', '1e4', ' 500', '500 ', '1,000', '10000000000000000']);
    }

    #[DataProvider('invalidPrices')]
    public function test_invalid_money_is_rejected_without_float_coercion(string $value): void
    {
        $this->expectException(RuntimeException::class);
        DemoCatalogue::price($value);
    }

    public static function unsafePaths(): array
    {
        return array_map(static fn ($v) => [$v], ['../.env', 'products/../../.env', 'C:/Windows/file.png', 'https://example.test/image.png', 'shops/no-image.php']);
    }

    #[DataProvider('unsafePaths')]
    public function test_asset_escape_or_executable_paths_are_rejected(string $path): void
    {
        $this->expectException(RuntimeException::class);
        DemoCatalogue::image(self::ASSETS, $path);
    }

    public function test_identifier_bounds_cannot_overlap_old_sample_rows(): void
    {
        self::assertSame(10001, DemoCatalogue::identifier('SMP-001', 'SMP', 99));
        self::assertSame(10099, DemoCatalogue::identifier('SMP-099', 'SMP', 99));
        $this->expectException(RuntimeException::class);
        DemoCatalogue::identifier('SMP-100', 'SMP', 99);
    }

    public function test_independent_sql_readback_preserves_escapes_null_and_decimal_values(): void
    {
        $ddl = "CREATE TABLE `sample` (\n `id` int, `label` text, `amount` decimal(18,2), `optional` text\n)";
        $sql = $ddl.";\nINSERT INTO `sample` (`id`, `label`, `amount`, `optional`) VALUES (1,'L\\'article\\nÉcran',42.00,NULL);\n"
            ."INSERT INTO `sample` (`id`, `label`, `amount`, `optional`) VALUES (2,'NULL',12.00,'NULL');\n";
        $tables = ['sample' => ['ddl' => $ddl, 'rows' => [
            ['id' => 1, 'label' => "L'article\nÉcran", 'amount' => '42.00', 'optional' => null],
            ['id' => 2, 'label' => 'NULL', 'amount' => '12.00', 'optional' => 'NULL'],
        ]]];
        $method = new ReflectionMethod(ImportDemoCatalogue::class, 'verifyDump');
        $method->invoke(new ImportDemoCatalogue(), $sql, $tables);
        $method->invoke(new ImportDemoCatalogue(), str_replace("\n", "\r\n", $sql), $tables);
        $this->addToAssertionCount(2);
        $this->expectException(RuntimeException::class);
        $method->invoke(new ImportDemoCatalogue(), str_replace('42.00', '43.00', $sql), $tables);
    }
}
