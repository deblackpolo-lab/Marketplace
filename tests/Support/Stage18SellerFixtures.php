<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Models\Administrator;
use App\Models\Client;
use App\Models\SellerApplication;
use App\Models\SellerStoreProfile;
use App\Policies\SellerApplicationPolicy;
use App\Policies\SellerStoreProfilePolicy;
use Illuminate\Auth\Access\Gate as NativeGate;
use Illuminate\Database\ConnectionResolver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\MySqlConnection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

/** Real Eloquent/query compilation with an explicitly synthetic row endpoint. NO PDO/SQL. */
final class Stage18SellerFixtures
{
    public Stage16AuthFixtures $base;
    public NativeGate $gate;
    public MySqlConnection $connection;
    public array $rows = [];
    public array $queries = [];
    public array $transactions = [];
    public ?string $failInsertTable = null;
    public ?string $failUpdateTable = null;
    public ?\Throwable $insertError = null;

    public function __construct()
    {
        $this->base = new Stage16AuthFixtures;
        $this->base->app['config']->set('seller', [
            'onboarding_enabled' => true, 'activation_enabled' => false, 'reviewer_ids' => [31],
        ]);
        $this->gate = new NativeGate($this->base->app, static fn () => null);
        $this->gate->policy(SellerApplication::class, SellerApplicationPolicy::class);
        $this->gate->policy(SellerStoreProfile::class, SellerStoreProfilePolicy::class);
        Gate::swap($this->gate);
        $this->rows = ['client' => [11 => self::client()->getAttributes(), 22 => self::client(['id' => 22])->getAttributes()],
            'user' => [31 => self::administrator()->getAttributes(), 32 => self::administrator(['id' => 32])->getAttributes()],
            'seller_application' => [], 'seller_store_profile' => []];
        $this->connection = new class($this) extends MySqlConnection {
            private int $syntheticLastId = 100;
            public function __construct(private Stage18SellerFixtures $fixture)
            {
                parent::__construct(static fn () => throw new RuntimeException('Native PDO forbidden in Stage18 source tests.'),
                    'stage18_synthetic', '', ['name' => 'stage18_synthetic']);
            }
            public function select($query, $bindings = [], $useReadPdo = true, array $fetchUsing = [])
            {
                $this->fixture->queries[] = ['operation' => 'select', 'sql' => $query, 'bindings' => $bindings];
                if (!preg_match('/from `([a-z_]+)`/', $query, $table)) { throw new RuntimeException('Unreviewed synthetic select.'); }
                $rows = $this->fixture->matching($table[1], $query, $bindings);
                if (str_starts_with($query, 'select exists(')) { return [(object) ['exists' => $rows !== []]]; }
                if (str_contains($query, 'count(*)')) { return [(object) ['aggregate' => count($rows)]]; }
                if (str_contains($query, 'order by `id` desc')) { $rows = array_reverse($rows); }
                if (str_contains($query, 'limit 1')) { $rows = array_slice($rows, 0, 1); }
                return array_map(static fn (array $row): object => (object) $row, $rows);
            }
            public function insert($query, $bindings = [], $sequence = null)
            {
                $this->fixture->queries[] = ['operation' => 'insert', 'sql' => $query, 'bindings' => $bindings];
                if (!preg_match('/^insert into `(seller_application|seller_store_profile)` \(([^)]+)\) values \(/', $query, $match)) {
                    throw new RuntimeException('Only synthetic onboarding inserts are allowed.');
                }
                if ($this->fixture->failInsertTable === $match[1]) { throw new RuntimeException('Injected synthetic insert failure.'); }
                if ($this->fixture->insertError !== null) { throw $this->fixture->insertError; }
                preg_match_all('/`([^`]+)`/', $match[2], $columns);
                $row = array_combine($columns[1], $bindings);
                $this->syntheticLastId++;
                $row['id'] = $this->syntheticLastId;
                $this->fixture->rows[$match[1]][$row['id']] = $row;
                return true;
            }
            public function getLastInsertId() { return $this->syntheticLastId; }
            public function update($query, $bindings = [])
            {
                $this->fixture->queries[] = ['operation' => 'update', 'sql' => $query, 'bindings' => $bindings];
                if (!preg_match('/^update `(seller_application|seller_store_profile)` set (.+) where /', $query, $match)) {
                    throw new RuntimeException('Only synthetic onboarding updates are allowed.');
                }
                if ($this->fixture->failUpdateTable === $match[1]) { throw new RuntimeException('Injected synthetic update failure.'); }
                preg_match_all('/`([^`]+)` = \?/', $match[2], $columns);
                $count = count($columns[1]);
                $values = array_combine($columns[1], array_slice($bindings, 0, $count));
                $rows = $this->fixture->matching($match[1], substr($query, strpos($query, ' where ')), array_slice($bindings, $count));
                foreach ($rows as $row) { $this->fixture->rows[$match[1]][$row['id']] = array_replace($row, $values); }
                return count($rows);
            }
            public function transaction(\Closure $callback, $attempts = 1)
            {
                if ($attempts !== 1) { throw new RuntimeException('Synthetic transaction retries forbidden.'); }
                $this->fixture->transactions[] = 'begin';
                $snapshot = $this->fixture->rows;
                try { $result = $callback($this); $this->fixture->transactions[] = 'commit'; return $result; }
                catch (\Throwable $error) { $this->fixture->rows = $snapshot; $this->fixture->transactions[] = 'rollback'; throw $error; }
            }
            public function getPdo() { throw new RuntimeException('Native PDO forbidden in Stage18 source tests.'); }
            public function getReadPdo() { throw new RuntimeException('Native read PDO forbidden in Stage18 source tests.'); }
            public function statement($query, $bindings = []) { throw new RuntimeException('SQL statements forbidden in Stage18 source tests.'); }
            public function delete($query, $bindings = []) { throw new RuntimeException('Deletion forbidden in Stage18 source tests.'); }
        };
        $this->installConnections();
    }

    /** Reinstall only synthetic endpoints after a separately database-disabled Kernel bootstrap. */
    public function installConnections(): void
    {
        $resolver = new ConnectionResolver(['stage18_synthetic' => $this->connection]);
        $resolver->setDefaultConnection('stage18_synthetic');
        Model::setConnectionResolver($resolver);
        DB::swap(new class($this->connection) implements \Illuminate\Database\ConnectionResolverInterface {
            public function __construct(private MySqlConnection $connection) {}
            public function connection($name = null)
            {
                if ($name !== null && $name !== 'stage18_synthetic') { throw new RuntimeException('Alternate synthetic connection forbidden.'); }
                return $this->connection;
            }
            public function getDefaultConnection() { return 'stage18_synthetic'; }
            public function setDefaultConnection($name)
            {
                if ($name !== 'stage18_synthetic') { throw new RuntimeException('Alternate synthetic connection forbidden.'); }
            }
            public function transaction(\Closure $callback, $attempts = 1) { return $this->connection->transaction($callback, $attempts); }
            public function table($table) { return $this->connection->table($table); }
            public function raw($value) { return new \Illuminate\Database\Query\Expression($value); }
        });
    }

    /** Deliberately small equality/IN endpoint; unsupported query shapes fail closed. */
    public function matching(string $table, string $sql, array $bindings): array
    {
        if (!array_key_exists($table, $this->rows)) { throw new RuntimeException('Unapproved synthetic table.'); }
        $rows = array_values($this->rows[$table]);
        preg_match_all('/(?:`[a-z_]+`\.)?`([a-z_]+)` (?:= \?|in \(([?, ]+)\))/', $sql, $matches, PREG_SET_ORDER);
        $offset = 0;
        foreach ($matches as $match) {
            $number = isset($match[2]) && $match[2] !== '' ? substr_count($match[2], '?') : 1;
            $values = array_map('strval', array_slice($bindings, $offset, $number));
            $rows = array_values(array_filter($rows, static fn (array $row): bool => isset($row[$match[1]]) && in_array((string) $row[$match[1]], $values, true)));
            $offset += $number;
        }
        if ($offset !== count($bindings)) { throw new RuntimeException('Uninterpreted synthetic bindings.'); }
        preg_match_all('/(?:`[a-z_]+`\.)?`([a-z_]+)` in \(([0-9, ]+)\)/', $sql, $literalMatches, PREG_SET_ORDER);
        foreach ($literalMatches as $match) {
            $values = array_map('trim', explode(',', $match[2]));
            $rows = array_values(array_filter($rows, static fn (array $row): bool => isset($row[$match[1]]) && in_array((string) $row[$match[1]], $values, true)));
        }
        return $rows;
    }

    public static function client(array $attributes = []): Client
    {
        return Stage17AuthorizationFixtures::client(array_replace(['email' => 'stage18-fictional@example.test'], $attributes));
    }

    public static function administrator(array $attributes = []): Administrator
    {
        return (new Administrator)->forceFill(array_replace(['id' => 31, 'auth_enabled' => true, 'role' => null], $attributes));
    }

    public static function application(array $attributes = []): SellerApplication
    {
        return (new SellerApplication)->setRawAttributes(array_replace([
            'id' => 71, 'client_id' => 11, 'status' => 'pending', 'reviewed_by' => null,
            'reviewed_at' => null, 'rejection_reason' => null, 'suspended_by' => null,
            'suspended_at' => null, 'suspension_reason' => null,
        ], $attributes));
    }

    public static function profile(array $attributes = []): SellerStoreProfile
    {
        return (new SellerStoreProfile)->forceFill(array_replace([
            'id' => 81, 'seller_application_id' => 71, 'store_name' => 'Fictional Canvas Shop', 'description' => 'Synthetic source fixture',
        ], $attributes));
    }

    public function addApplication(array $attributes = [], array $profileAttributes = []): SellerApplication
    {
        $application = self::application($attributes);
        $this->rows['seller_application'][$application->getKey()] = $application->getAttributes();
        $profile = self::profile(array_replace([
            'id' => (int) $application->getKey() + 10,
            'seller_application_id' => $application->getKey(),
        ], $profileAttributes));
        $this->rows['seller_store_profile'][$profile->getKey()] = $profile->getAttributes();
        return $application;
    }

    public function close(): void { $this->base->close(); }
}
