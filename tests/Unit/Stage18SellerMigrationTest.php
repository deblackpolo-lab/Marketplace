<?php

declare(strict_types=1);

namespace Tests\Unit;

use Illuminate\Database\MySqlConnection;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Support\Stage16AuthFixtures;

/** Includes only audited new definitions; recording Schema compiles SQL and NEVER executes it. */
final class Stage18SellerMigrationTest extends TestCase
{
    private Stage16AuthFixtures $base;
    protected function setUp(): void { $this->base = new Stage16AuthFixtures; }
    protected function tearDown(): void { $this->base->close(); }

    public static function definitions(): iterable
    {
        yield 'application' => ['2026_10_25_000019_create_seller_application_table.php', 'seller_application', [
            'id', 'client_id', 'status', 'reviewed_by', 'reviewed_at', 'rejection_reason',
            'suspended_by', 'suspended_at', 'suspension_reason', 'created_at', 'updated_at',
        ], 3];
        yield 'profile' => ['2026_10_25_000020_create_seller_store_profile_table.php', 'seller_store_profile', [
            'id', 'seller_application_id', 'store_name', 'description', 'created_at', 'updated_at',
        ], 1];
    }

    #[DataProvider('definitions')]
    public function testNewDefinitionsCompileMariaDbCompatibleSignedKeysAndRestrictRelations(string $file, string $table, array $columns, int $foreignKeys): void
    {
        $path = dirname(__DIR__, 2).'/database/migrations/'.$file;
        $source = file_get_contents($path);
        $code = '';
        foreach (token_get_all($source, TOKEN_PARSE) as $token) {
            if (is_array($token)) {
                self::assertNotContains($token[0], [T_EVAL, T_INCLUDE, T_INCLUDE_ONCE, T_REQUIRE, T_REQUIRE_ONCE, T_EXIT]);
                if (!in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true)) { $code .= $token[1]; }
            } else { $code .= $token; }
        }
        self::assertDoesNotMatchRegularExpression('/(?:DB::|PDO|env\s*\(|Schema::(?:table|connection)|->(?:insert|update|delete|truncate|change|rename|cascadeOnDelete)\s*\()/i', $code);
        $connection = new class extends MySqlConnection {
            public function __construct()
            {
                parent::__construct(static fn () => throw new \RuntimeException('Native PDO forbidden.'), 'synthetic', '', [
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
                $blueprint = new Blueprint($this->connection, $table);
                $blueprint->create();
                $callback($blueprint);
                $this->blueprints[$table] = $blueprint;
            }
        };
        Schema::swap($recording);
        $migration = require $path;
        $migration->up(); // Recording callbacks only; no schema builder or real connection.
        self::assertSame([$table], array_keys($recording->blueprints));
        $blueprint = $recording->blueprints[$table];
        self::assertSame('InnoDB', $blueprint->engine);
        self::assertSame('utf8mb4', $blueprint->charset);
        self::assertSame('utf8mb4_unicode_ci', $blueprint->collation);
        self::assertSame($columns, array_map(static fn ($column) => $column->name, $blueprint->getColumns()));
        $definitions = $blueprint->getColumns();
        self::assertSame('integer', $definitions[0]->type); self::assertTrue($definitions[0]->autoIncrement);
        self::assertFalse((bool) $definitions[0]->unsigned);
        self::assertSame('integer', $definitions[1]->type); self::assertFalse((bool) $definitions[1]->unsigned);
        $sql = $blueprint->toSql();
        $all = implode("\n", $sql);
        self::assertStringContainsString('create table `'.$table.'`', $sql[0]);
        self::assertStringContainsString('`id` int not null auto_increment primary key', $sql[0]);
        self::assertStringContainsString('default character set utf8mb4 collate', $sql[0]);
        self::assertStringContainsString('engine = InnoDB', $sql[0]);
        self::assertStringNotContainsString('bigint', $all); self::assertStringNotContainsString('unsigned', $all);
        self::assertStringNotContainsString('cascade', $all); self::assertStringNotContainsString(' enum(', $all);
        self::assertSame($foreignKeys, substr_count($all, ' foreign key '));
        self::assertSame($foreignKeys, substr_count($all, 'on delete restrict on update restrict'));
        foreach ($sql as $statement) { self::assertMatchesRegularExpression('/^(?:create table|alter table) `'.$table.'` /', $statement); }
        if ($table === 'seller_application') {
            self::assertStringContainsString("`status` varchar(20) not null default 'pending'", $all);
            self::assertStringContainsString('unique `seller_application_client_id_unique`(`client_id`)', $all);
            self::assertStringContainsString('index `seller_application_status_id_index`(`status`, `id`)', $all);
            self::assertStringContainsString('references `client` (`id`)', $all);
            self::assertSame(2, substr_count($all, 'references `user` (`id`)'));
            self::assertStringContainsString('`reviewed_by` int null', $all);
            self::assertStringContainsString('`suspended_by` int null', $all);
            self::assertStringContainsString('`reviewed_at` timestamp null', $all);
            self::assertStringContainsString('`suspended_at` timestamp null', $all);
            self::assertStringContainsString('`rejection_reason` text null', $all);
            self::assertStringContainsString('`suspension_reason` text null', $all);
        } else {
            self::assertStringContainsString('unique `seller_store_profile_seller_application_id_unique`(`seller_application_id`)', $all);
            self::assertStringContainsString('references `seller_application` (`id`)', $all);
            self::assertStringContainsString('`store_name` varchar(150) not null', $all);
            self::assertStringContainsString('`description` text null', $all);
            self::assertStringNotContainsString('`client_id`', $all);
            self::assertStringNotContainsString('`fou_id`', $all);
        }
        self::assertStringContainsString("Schema::dropIfExists('".$table."')", $source);
        self::assertSame([], $this->base->app->resolved('db') ? ['unexpected database manager'] : []);
    }

    public function testAllEighteenAcceptedMigrationSourcesRemainUnchanged(): void
    {
        $root = dirname(__DIR__, 2);
        require_once $root.'/tests/Support/Stage15DevelopmentPlan.php';
        $hashes = \Tests\Support\Stage15DevelopmentPlan::migrationHashes() + [
            '2026_10_24_000016_add_client_authentication_fields.php' => '8a8a21f82aca7e376948ba80ff2ff3754e870db6613e625c91a3a9dabbce8d37',
            '2026_10_24_000017_add_administrator_authentication_fields.php' => '7cc55746fb1f388865ba728a07e6ed54e41af6422f1572ff704b139307dbb8ce',
            '2026_10_24_000018_create_client_password_reset_tokens_table.php' => '89ed4565d2867e079ee4b5a1f0527d4ffb9faa888fcdd431ad31b504a983986e',
        ];
        self::assertCount(18, $hashes);
        foreach ($hashes as $name => $hash) { self::assertSame($hash, hash_file('sha256', $root.'/database/migrations/'.$name), $name); }
        $new = glob($root.'/database/migrations/2026_10_25_*.php');
        self::assertSame(['2026_10_25_000019_create_seller_application_table.php', '2026_10_25_000020_create_seller_store_profile_table.php'], array_map('basename', $new));
        // FUTURE native acceptance must verify19 tables/135 columns/20 ledger rows; compilation is not native evidence.
        self::assertCount(2, $new);
    }
}
