<?php

declare(strict_types=1);

namespace Tests\Unit;

use Illuminate\Database\MySqlConnection;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\TestCase;

/** Actual MySQL/MariaDB grammar compilation, without PDO or executing SQL. */
final class DraftProductMigrationTest extends TestCase
{
    public function testForwardOnlyDefinitionPreservesExistingOwnershipAndHasPrivateMetadataConstraints(): void
    {
        $connection = new class extends MySqlConnection {
            public function __construct()
            {
                parent::__construct(static fn () => throw new \RuntimeException('Native PDO forbidden'), 'recording', '',
                    ['charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci', 'engine' => 'InnoDB']);
                $this->useDefaultSchemaGrammar();
            }
            public function getPdo() { throw new \RuntimeException('Native PDO forbidden'); }
            public function getReadPdo() { throw new \RuntimeException('Native PDO forbidden'); }
        };
        $recorder = new class($connection) {
            public array $definitions = [];
            public function __construct(private MySqlConnection $connection) {}
            public function table(string $name, \Closure $callback): void { $this->record($name, $callback, false); }
            public function create(string $name, \Closure $callback): void { $this->record($name, $callback, true); }
            private function record(string $name, \Closure $callback, bool $create): void
            {
                $blueprint = new Blueprint($this->connection, $name);
                if ($create) { $blueprint->create(); }
                $callback($blueprint); $this->definitions[$name] = $blueprint;
            }
        };
        Schema::swap($recorder);
        try {
            $migration = require dirname(__DIR__, 2).'/database/migrations/2026_11_28_000023_add_private_draft_product_support.php';
            $migration->up();
            self::assertSame(['seller_product', 'draft_product_media'], array_keys($recorder->definitions));
            $alter = implode("\n", $recorder->definitions['seller_product']->toSql());
            self::assertStringContainsString('add `draft_revision` int unsigned null', $alter);
            self::assertStringNotContainsString('default 1', $alter);
            $create = implode("\n", $recorder->definitions['draft_product_media']->toSql());
            self::assertStringContainsString('engine = InnoDB', $create);
            self::assertStringContainsString('`produit_id` int not null', $create);
            self::assertStringContainsString('primary key (`id`)', $create);
            self::assertStringContainsString('add unique `draft_product_media_storage_key_unique`(`storage_key`)', $create);
            self::assertStringContainsString('`created_at` timestamp not null default CURRENT_TIMESTAMP', $create);
            self::assertStringContainsString('foreign key (`produit_id`) references `seller_product` (`produit_id`) on delete restrict on update restrict', $create);
            self::assertStringContainsString('index `draft_product_media_produit_id_deleted_at_index`(`produit_id`, `deleted_at`)', $create);
            self::assertSame(['id', 'produit_id', 'storage_key', 'mime', 'bytes', 'width', 'height', 'sha256', 'created_at', 'deleted_at'],
                array_map(static fn ($column) => $column->name, $recorder->definitions['draft_product_media']->getColumns()));
            try { $migration->down(); self::fail('Destructive automatic down allowed'); }
            catch (\LogicException $error) { self::assertStringContainsString('Forward-only', $error->getMessage()); }
        } finally { Schema::clearResolvedInstance('db.schema'); }
    }
}
