<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Models\Client;
use App\Models\Product;
use App\Models\SellerApplication;
use App\Models\SellerStoreProfile;
use App\Policies\ProductPolicy;
use App\Policies\SellerApplicationPolicy;
use App\Policies\SellerStoreProfilePolicy;
use Illuminate\Auth\Access\Gate as NativeGate;
use Illuminate\Database\ConnectionResolver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\MySqlConnection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use RuntimeException;
use Throwable;

/** Real Eloquent compilation with finite in-memory rows. No PDO or SQL execution. */
final class Stage19ProductFixtures
{
    public Stage16AuthFixtures $base;
    public MySqlConnection $connection;
    public array $rows;
    public array $queries = [];
    public array $transactions = [];
    public bool $failMovementInsert = false;
    public bool $failBalanceUpdate = false;
    public bool $zeroBalanceUpdate = false;
    public int $lastMovementId = 700;

    public function __construct()
    {
        if (!defined('STAGE19_SOURCE_ONLY') || STAGE19_SOURCE_ONLY !== true) {
            throw new RuntimeException('The guarded Stage19 source bootstrap is required.');
        }
        $this->base = new Stage16AuthFixtures;
        Model::setEventDispatcher($this->base->app['events']);
        Model::clearBootedModels();
        $this->base->app['config']->set('seller', [
            'onboarding_enabled' => true, 'activation_enabled' => true, 'reviewer_ids' => [31],
        ]);
        $this->base->app['config']->set('seller_products', require dirname(__DIR__, 2).'/config/seller_products.php');
        $gate = new NativeGate($this->base->app, static fn () => null);
        $gate->policy(Product::class, ProductPolicy::class);
        $gate->policy(SellerApplication::class, SellerApplicationPolicy::class);
        $gate->policy(SellerStoreProfile::class, SellerStoreProfilePolicy::class);
        Gate::swap($gate);
        $stamp = '2026-11-09 12:00:00';
        $approved = ['status' => 'approved', 'reviewed_by' => 31, 'reviewed_at' => $stamp,
            'rejection_reason' => null, 'suspended_by' => null, 'suspended_at' => null, 'suspension_reason' => null];
        $this->rows = [
            'client' => [11 => self::client()->getAttributes(), 22 => self::client(['id' => 22])->getAttributes()],
            'seller_application' => [71 => ['id' => 71, 'client_id' => 11] + $approved,
                72 => ['id' => 72, 'client_id' => 22] + $approved],
            'seller_store_profile' => [81 => ['id' => 81, 'seller_application_id' => 71, 'store_name' => 'Synthetic first store'],
                82 => ['id' => 82, 'seller_application_id' => 72, 'store_name' => 'Synthetic other store']],
            'produit' => [101 => ['id' => 101, 'designation_en' => 'Synthetic owned product', 'prix' => '12.34', 'fou_id' => 22, 'client_id' => null],
                102 => ['id' => 102, 'designation_en' => 'Synthetic other product', 'prix' => '45.67', 'fou_id' => 11, 'client_id' => null],
                103 => ['id' => 103, 'designation_en' => 'Synthetic unmapped legacy product', 'prix' => '78.90', 'fou_id' => 11, 'client_id' => 11]],
            'seller_product' => [101 => ['produit_id' => 101, 'seller_store_profile_id' => 81, 'stock_quantity' => 10, 'created_at' => $stamp, 'updated_at' => $stamp],
                102 => ['produit_id' => 102, 'seller_store_profile_id' => 82, 'stock_quantity' => 30, 'created_at' => $stamp, 'updated_at' => $stamp]],
            'product_stock_movement' => [],
        ];
        $this->connection = new class($this) extends MySqlConnection {
            public function __construct(private Stage19ProductFixtures $fixture)
            {
                parent::__construct(static fn () => throw new RuntimeException('Native PDO is forbidden.'),
                    'stage19_synthetic', '', ['name' => 'stage19_synthetic']);
            }

            public function select($query, $bindings = [], $useReadPdo = true, array $fetchUsing = [])
            {
                $this->fixture->queries[] = ['operation' => 'select', 'sql' => $query, 'bindings' => $bindings];
                // Only the exact bounded owner-list shape is added; existing detail/lock paths stay unchanged.
                if (preg_match('/\Aselect `produit`\.`id`, `produit`\.`designation_en`, `produit`\.`designation_fr`, `produit`\.`description_en`, `produit`\.`description_fr`, `seller_product`\.`stock_quantity` from `produit` inner join `seller_product` on `produit`\.`id` = `seller_product`\.`produit_id` where `seller_product`\.`seller_store_profile_id` = \? order by `produit`\.`id` asc limit 21 offset ([0-9]+)\z/D', $query, $pageMatch)) {
                    if (count($bindings) !== 1 || !is_scalar($bindings[0])) {
                        throw new RuntimeException('Exact synthetic owner binding required.');
                    }
                    $rows = [];
                    foreach ($this->fixture->rows['seller_product'] as $ownership) {
                        if ((string) $ownership['seller_store_profile_id'] !== (string) $bindings[0]) { continue; }
                        $product = $this->fixture->rows['produit'][$ownership['produit_id']] ?? null;
                        if ($product === null) { continue; }
                        $rows[] = ['id' => $product['id'], 'designation_en' => $product['designation_en'] ?? null,
                            'designation_fr' => $product['designation_fr'] ?? null,
                            'description_en' => $product['description_en'] ?? null,
                            'description_fr' => $product['description_fr'] ?? null,
                            'stock_quantity' => $ownership['stock_quantity']];
                    }
                    usort($rows, static fn (array $a, array $b): int => $a['id'] <=> $b['id']);

                    return array_map(static fn (array $row): object => (object) $row,
                        array_slice($rows, (int) $pageMatch[1], 21));
                }
                if (!preg_match('/\Aselect \* from `([a-z_]+)` where (.+) limit 1(?: for update)?\z/D', $query, $match)) {
                    throw new RuntimeException('Unsupported synthetic select shape.');
                }
                $where = preg_replace('/ for update\z/', '', $match[2]);
                return array_map(static fn (array $row): object => (object) $row,
                    array_slice($this->fixture->matching($match[1], $where, $bindings), 0, 1));
            }

            public function update($query, $bindings = [])
            {
                $this->fixture->queries[] = ['operation' => 'update', 'sql' => $query, 'bindings' => $bindings];
                if (!preg_match('/\Aupdate `seller_product` set (.+) where (.+)\z/D', $query, $match)) {
                    throw new RuntimeException('Only synthetic stock updates are supported.');
                }
                $sets = explode(', ', $match[1]); $columns = [];
                foreach ($sets as $set) {
                    if (!preg_match('/\A`(stock_quantity|updated_at)` = \?\z/D', $set, $column)) {
                        throw new RuntimeException('Unapproved synthetic update field.');
                    }
                    $columns[] = $column[1];
                }
                if (count($columns) !== 2 || count(array_unique($columns)) !== 2) {
                    throw new RuntimeException('Complete synthetic stock update required.');
                }
                $rows = $this->fixture->matching('seller_product', $match[2], array_slice($bindings, 2));
                if ($this->fixture->failBalanceUpdate) { throw new RuntimeException('Injected synthetic balance failure.'); }
                if ($this->fixture->zeroBalanceUpdate) { return 0; }
                $values = array_combine($columns, array_slice($bindings, 0, 2));
                foreach ($rows as $row) {
                    $id = $row['produit_id'];
                    $this->fixture->rows['seller_product'][$id] = array_replace($row, $values);
                }
                return count($rows);
            }

            public function insert($query, $bindings = [], $sequence = null)
            {
                $this->fixture->queries[] = ['operation' => 'insert', 'sql' => $query, 'bindings' => $bindings];
                if (!preg_match('/\Ainsert into `product_stock_movement` \(([^)]+)\) values \((\?(?:, \?)*)\)\z/D', $query, $match)) {
                    throw new RuntimeException('Only synthetic movement insertion is supported.');
                }
                preg_match_all('/`([a-z_]+)`/', $match[1], $columns);
                $names = $columns[1]; $sorted = $names; sort($sorted);
                $expected = ['actor_client_id', 'created_at', 'delta', 'idempotency_key', 'produit_id', 'quantity_after', 'quantity_before', 'reason'];
                if ($sorted !== $expected || count($bindings) !== count($names)) {
                    throw new RuntimeException('Exact synthetic server-authored movement fields required.');
                }
                if ($this->fixture->failMovementInsert) { throw new RuntimeException('Injected synthetic movement failure.'); }
                $row = array_combine($names, $bindings);
                $row['id'] = ++$this->fixture->lastMovementId;
                $this->fixture->rows['product_stock_movement'][$row['id']] = $row;
                return true;
            }

            public function getLastInsertId() { return $this->fixture->lastMovementId; }
            public function transaction(\Closure $callback, $attempts = 1)
            {
                if ($attempts !== 1) { throw new RuntimeException('Synthetic transaction retries are forbidden.'); }
                $this->fixture->transactions[] = 'begin'; $before = $this->fixture->rows;
                try { $result = $callback($this); $this->fixture->transactions[] = 'commit'; return $result; }
                catch (Throwable $error) { $this->fixture->rows = $before; $this->fixture->transactions[] = 'rollback'; throw $error; }
            }
            public function getPdo() { throw new RuntimeException('Native PDO is forbidden.'); }
            public function getReadPdo() { throw new RuntimeException('Native read PDO is forbidden.'); }
            public function statement($query, $bindings = []) { throw new RuntimeException('SQL execution is forbidden.'); }
            public function unprepared($query) { throw new RuntimeException('Unprepared SQL is forbidden.'); }
            public function delete($query, $bindings = []) { throw new RuntimeException('Deletion is forbidden.'); }
        };
        $resolver = new ConnectionResolver(['stage19_synthetic' => $this->connection]);
        $resolver->setDefaultConnection('stage19_synthetic'); Model::setConnectionResolver($resolver);
        DB::swap(new class($this->connection) implements \Illuminate\Database\ConnectionResolverInterface {
            public function __construct(private MySqlConnection $connection) {}
            public function connection($name = null)
            {
                if ($name !== null && $name !== 'stage19_synthetic') { throw new RuntimeException('Alternate connection is forbidden.'); }
                return $this->connection;
            }
            public function getDefaultConnection() { return 'stage19_synthetic'; }
            public function setDefaultConnection($name)
            {
                if ($name !== 'stage19_synthetic') { throw new RuntimeException('Alternate connection is forbidden.'); }
            }
            public function transaction(\Closure $callback, $attempts = 1) { return $this->connection->transaction($callback, $attempts); }
            public function table($table) { return $this->connection->table($table); }
        });
    }

    public static function client(array $attributes = []): Client
    {
        return Stage17AuthorizationFixtures::client(array_replace(['id' => 11], $attributes));
    }

    /** A hypothetical test-only unit contract; the permanent configuration stays null. */
    public function enableStock(): void
    {
        $this->base->app['config']->set('seller_products', ['enabled' => true, 'stock_adjustments_enabled' => true,
            'stock_adjuster_client_ids' => [11], 'stock_unit' => 'whole_units']);
    }

    public function matching(string $table, string $where, array $bindings): array
    {
        $allowed = ['client' => ['id'], 'seller_application' => ['id', 'client_id'],
            'seller_store_profile' => ['id', 'seller_application_id'], 'produit' => ['id'],
            'seller_product' => ['produit_id', 'seller_store_profile_id', 'stock_quantity'],
            'product_stock_movement' => ['produit_id', 'idempotency_key']];
        if (!isset($allowed[$table])) { throw new RuntimeException('Unsupported synthetic table.'); }
        $parts = explode(' and ', $where);
        if (count($parts) !== count($bindings)) { throw new RuntimeException('Uninterpreted synthetic bindings.'); }
        $rows = array_values($this->rows[$table]);
        foreach ($parts as $index => $part) {
            if (!preg_match('/\A(?:`([a-z_]+)`\.)?`([a-z_]+)` = \?\z/D', $part, $match)
                || (isset($match[1]) && $match[1] !== '' && $match[1] !== $table)
                || !in_array($match[2], $allowed[$table], true) || !is_scalar($bindings[$index])) {
                throw new RuntimeException('Unsupported synthetic predicate.');
            }
            $column = $match[2]; $expected = (string) $bindings[$index];
            $rows = array_values(array_filter($rows, static fn (array $row): bool =>
                isset($row[$column]) && (string) $row[$column] === $expected));
        }
        return $rows;
    }

    public function writes(): array
    {
        return array_values(array_filter($this->queries, static fn (array $query): bool => $query['operation'] !== 'select'));
    }

    public function locks(): array
    {
        return array_map(static function (array $query): string {
            preg_match('/from `([a-z_]+)`/', $query['sql'], $match); return $match[1];
        }, array_values(array_filter($this->queries, static fn (array $query): bool =>
            $query['operation'] === 'select' && str_ends_with($query['sql'], ' for update'))));
    }

    public function close(): void
    {
        Model::unsetEventDispatcher(); Model::clearBootedModels();
        $this->base->close();
    }
}
