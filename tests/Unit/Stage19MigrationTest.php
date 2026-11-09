<?php

declare(strict_types=1);

namespace Tests\Unit;

use Illuminate\Database\MySqlConnection;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Support\Stage16AuthFixtures;

/** Schema callbacks are recorded and compiled only. There is no database or migrator. */
final class Stage19MigrationTest extends TestCase
{
    private Stage16AuthFixtures $base;

    protected function setUp(): void { $this->base = new Stage16AuthFixtures; }
    protected function tearDown(): void { $this->base->close(); }

    public static function definitions(): iterable
    {
        yield 'ownership balance' => ['2026_11_09_000021_create_seller_product_table.php', 'seller_product', [
            'produit_id', 'seller_store_profile_id', 'stock_quantity', 'created_at', 'updated_at',
        ]];
        yield 'movement history' => ['2026_11_09_000022_create_product_stock_movement_table.php', 'product_stock_movement', [
            'id', 'produit_id', 'actor_client_id', 'quantity_before', 'delta', 'quantity_after',
            'reason', 'idempotency_key', 'created_at',
        ]];
    }

    #[DataProvider('definitions')]
    public function testDefinitionsRecordExactAdditiveMariaDbSchemaWithoutExecutingSql(string $file, string $table, array $columns): void
    {
        $path = dirname(__DIR__, 2).'/database/migrations/'.$file;
        $source = file_get_contents($path);
        self::assertIsString($source);
        $code = '';
        foreach (token_get_all($source, TOKEN_PARSE) as $token) {
            if (is_array($token)) {
                self::assertNotContains($token[0], [T_EVAL, T_INCLUDE, T_INCLUDE_ONCE, T_REQUIRE, T_REQUIRE_ONCE, T_EXIT]);
                if (!in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true)) { $code .= $token[1]; }
            } else { $code .= $token; }
        }
        self::assertDoesNotMatchRegularExpression('/(?:DB::|PDO|env\s*\(|Schema::(?:table|connection|hasTable)|->(?:insert|update|delete|truncate|change|rename|cascadeOnDelete)\s*\()/i', $code);
        self::assertStringContainsString("Schema::dropIfExists('".$table."')", $source);
        self::assertStringContainsString('separate', $source);

        $connection = new class extends MySqlConnection {
            public function __construct()
            {
                parent::__construct(static fn () => throw new \RuntimeException('Native PDO forbidden.'), 'stage19_recording', '', [
                    'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci', 'engine' => 'InnoDB',
                ]);
                $this->useDefaultSchemaGrammar();
            }
            public function getPdo() { throw new \RuntimeException('Native PDO forbidden.'); }
            public function getReadPdo() { throw new \RuntimeException('Native read PDO forbidden.'); }
            public function statement($query, $bindings = []) { throw new \RuntimeException('SQL execution forbidden.'); }
        };
        $recording = new class($connection) {
            public array $blueprints = [];
            public function __construct(private MySqlConnection $connection) {}
            public function create(string $table, \Closure $callback): void
            {
                if (isset($this->blueprints[$table])) { throw new \RuntimeException('Duplicate schema definition.'); }
                $blueprint = new Blueprint($this->connection, $table);
                $blueprint->create();
                $callback($blueprint);
                $this->blueprints[$table] = $blueprint;
            }
        };
        Schema::swap($recording);
        $migration = require $path;
        $migration->up(); // The only recipient is the in-memory callback recorder above.
        self::assertSame([$table], array_keys($recording->blueprints));
        $blueprint = $recording->blueprints[$table];
        self::assertSame('InnoDB', $blueprint->engine);
        self::assertSame('utf8mb4', $blueprint->charset);
        self::assertSame('utf8mb4_unicode_ci', $blueprint->collation);
        self::assertSame($columns, array_map(static fn ($column) => $column->name, $blueprint->getColumns()));
        $definitions = [];
        foreach ($blueprint->getColumns() as $column) { $definitions[$column->name] = $column; }
        foreach (['produit_id', $table === 'seller_product' ? 'seller_store_profile_id' : 'actor_client_id'] as $key) {
            self::assertSame('integer', $definitions[$key]->type);
            self::assertFalse((bool) $definitions[$key]->unsigned);
            self::assertFalse((bool) $definitions[$key]->autoIncrement);
            self::assertFalse((bool) $definitions[$key]->nullable);
        }
        $sql = $blueprint->toSql();
        $all = implode("\n", $sql);
        self::assertStringStartsWith('create table `'.$table.'`', $sql[0]);
        self::assertStringContainsString('default character set utf8mb4 collate', $sql[0]);
        self::assertStringContainsString('engine = InnoDB', $sql[0]);
        self::assertStringNotContainsString('cascade', $all);
        self::assertStringNotContainsString(' enum(', $all);
        self::assertStringNotContainsString(' check ', $all);
        self::assertSame(2, substr_count($all, ' foreign key '));
        self::assertSame(2, substr_count($all, 'on delete restrict on update restrict'));
        foreach ($sql as $statement) { self::assertMatchesRegularExpression('/^(?:create table|alter table) `'.$table.'` /', $statement); }

        $commands = $blueprint->getCommands();
        $foreigns = array_values(array_filter($commands, static fn ($command): bool => $command->name === 'foreign'));
        self::assertCount(2, $foreigns);
        if ($table === 'seller_product') {
            self::assertCount(5, $definitions);
            self::assertSame('integer', $definitions['stock_quantity']->type);
            self::assertTrue($definitions['stock_quantity']->unsigned);
            self::assertSame(0, $definitions['stock_quantity']->default);
            self::assertFalse((bool) $definitions['stock_quantity']->nullable);
            self::assertTrue($definitions['created_at']->nullable);
            self::assertTrue($definitions['updated_at']->nullable);
            self::assertStringContainsString('`produit_id` int not null', $sql[0]);
            self::assertStringContainsString('primary key (`produit_id`)', $sql[0]);
            self::assertStringNotContainsString('auto_increment', $all);
            self::assertStringNotContainsString('bigint', $all);
            self::assertStringNotContainsString('unique ', $all);
            self::assertStringContainsString('index `seller_product_seller_store_profile_id_produit_id_index`(`seller_store_profile_id`, `produit_id`)', $all);
            self::assertSame(['produit_id'], $foreigns[0]->columns);
            self::assertSame('produit', $foreigns[0]->on);
            self::assertSame('id', $foreigns[0]->references);
            self::assertSame(['seller_store_profile_id'], $foreigns[1]->columns);
            self::assertSame('seller_store_profile', $foreigns[1]->on);
            self::assertSame('id', $foreigns[1]->references);
        } else {
            self::assertCount(9, $definitions);
            self::assertSame('bigInteger', $definitions['id']->type);
            self::assertTrue($definitions['id']->unsigned);
            self::assertTrue($definitions['id']->autoIncrement);
            self::assertStringContainsString('`id` bigint unsigned not null auto_increment primary key', $sql[0]);
            foreach (['quantity_before', 'quantity_after'] as $quantity) {
                self::assertSame('integer', $definitions[$quantity]->type);
                self::assertTrue($definitions[$quantity]->unsigned);
                self::assertFalse((bool) $definitions[$quantity]->nullable);
            }
            self::assertSame('integer', $definitions['delta']->type);
            self::assertFalse((bool) $definitions['delta']->unsigned);
            self::assertSame('string', $definitions['reason']->type);
            self::assertSame(500, $definitions['reason']->length);
            self::assertSame('char', $definitions['idempotency_key']->type);
            self::assertSame(36, $definitions['idempotency_key']->length);
            self::assertSame('ascii', $definitions['idempotency_key']->charset);
            self::assertSame('ascii_bin', $definitions['idempotency_key']->collation);
            self::assertFalse((bool) $definitions['idempotency_key']->nullable);
            self::assertSame('timestamp', $definitions['created_at']->type);
            self::assertFalse((bool) $definitions['created_at']->nullable);
            self::assertArrayNotHasKey('updated_at', $definitions);
            self::assertStringContainsString('unique `product_stock_movement_produit_id_idempotency_key_unique`(`produit_id`, `idempotency_key`)', $all);
            self::assertStringContainsString('index `product_stock_movement_produit_id_id_index`(`produit_id`, `id`)', $all);
            self::assertStringContainsString('index `product_stock_movement_actor_client_id_index`(`actor_client_id`)', $all);
            self::assertSame(['produit_id'], $foreigns[0]->columns);
            self::assertSame('seller_product', $foreigns[0]->on);
            self::assertSame('produit_id', $foreigns[0]->references);
            self::assertSame(['actor_client_id'], $foreigns[1]->columns);
            self::assertSame('client', $foreigns[1]->on);
            self::assertSame('id', $foreigns[1]->references);
        }
        self::assertFalse($this->base->app->resolved('db'));
    }

    public function testAcceptedTwentyMigrationDefinitionsRemainByteIdentical(): void
    {
        $root = dirname(__DIR__, 2);
        require_once $root.'/tests/Support/Stage15DevelopmentPlan.php';
        $hashes = \Tests\Support\Stage15DevelopmentPlan::migrationHashes() + [
            '2026_10_24_000016_add_client_authentication_fields.php' => '8a8a21f82aca7e376948ba80ff2ff3754e870db6613e625c91a3a9dabbce8d37',
            '2026_10_24_000017_add_administrator_authentication_fields.php' => '7cc55746fb1f388865ba728a07e6ed54e41af6422f1572ff704b139307dbb8ce',
            '2026_10_24_000018_create_client_password_reset_tokens_table.php' => '89ed4565d2867e079ee4b5a1f0527d4ffb9faa888fcdd431ad31b504a983986e',
            '2026_10_25_000019_create_seller_application_table.php' => '874796420b6a1345f369264be6bbfee4b95b754779ffae708ccc5615ddd936f9',
            '2026_10_25_000020_create_seller_store_profile_table.php' => 'bc30bf33579a3e40034c354b32a75e29c7306b8b07d99b2128f13ff6143cbde6',
        ];
        self::assertCount(20, $hashes);
        foreach ($hashes as $name => $hash) { self::assertSame($hash, hash_file('sha256', $root.'/database/migrations/'.$name), $name); }
        $new = array_map('basename', glob($root.'/database/migrations/2026_11_09_*.php'));
        self::assertSame([
            '2026_11_09_000021_create_seller_product_table.php',
            '2026_11_09_000022_create_product_stock_movement_table.php',
        ], $new);
        // Recorded grammar is not proof of native DDL, FK enforcement or execution-ledger state.
    }
}
