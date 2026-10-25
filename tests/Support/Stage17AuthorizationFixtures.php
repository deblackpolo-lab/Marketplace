<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Models\Client;
use App\Models\Order;
use App\Policies\ClientPolicy;
use App\Policies\OrderPolicy;
use Illuminate\Auth\Access\Gate as NativeGate;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\ConnectionResolver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\MySqlConnection;
use Illuminate\Database\Query\Expression;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Mockery;
use RuntimeException;

/** Actual policies/query builders, synthetic rows only: no connector or SQL execution. */
final class Stage17AuthorizationFixtures
{
    public Stage16AuthFixtures $base;
    public NativeGate $gate;
    public array $queries = [];
    public array $viewData = [];
    public string $viewName = '';

    public function __construct()
    {
        if (!class_exists('DB', false)) { class_alias(DB::class, 'DB'); }
        $this->base = new Stage16AuthFixtures;
        $this->gate = new NativeGate($this->base->app, static fn () => null);
        $this->gate->policy(Client::class, ClientPolicy::class);
        $this->gate->policy(Order::class, OrderPolicy::class);
        Gate::swap($this->gate);
        $views = Mockery::mock(Factory::class);
        $views->shouldReceive('make')->andReturnUsing(function ($name, $data): View {
            $this->viewName = $name;
            $this->viewData = $data;

            return Mockery::mock(View::class);
        });
        $this->base->app->instance(Factory::class, $views);
    }

    public static function client(array $attributes = []): Client
    {
        $client = new Client;
        $client->setDateFormat('Y-m-d H:i:s');

        return $client->forceFill(array_replace([
            'id' => 11, 'email' => 'stage17-a@example.test', 'nom' => 'Fictional',
            'auth_status' => 'active', 'email_verified_at' => '2026-10-25 01:00:00',
            'profil' => 'Client', 'roles' => 1,
        ], $attributes));
    }

    public function queries(callable $rows): void
    {
        $connection = new class($this, $rows) extends MySqlConnection {
            public function __construct(private Stage17AuthorizationFixtures $fixture, private $rows)
            {
                parent::__construct(static fn () => throw new RuntimeException('PDO forbidden in Stage17 source tests.'), 'synthetic');
            }

            public function select($query, $bindings = [], $useReadPdo = true, array $fetchUsing = [])
            {
                $this->fixture->queries[] = ['sql' => $query, 'bindings' => $bindings];

                return ($this->rows)($query, $bindings);
            }

            public function getPdo() { throw new RuntimeException('PDO forbidden in Stage17 source tests.'); }
            public function getReadPdo() { throw new RuntimeException('Read PDO forbidden in Stage17 source tests.'); }
        };
        $resolver = new ConnectionResolver(['synthetic' => $connection]);
        $resolver->setDefaultConnection('synthetic');
        Model::setConnectionResolver($resolver);
        $manager = new class($connection) {
            public function __construct(private MySqlConnection $connection) {}
            public function table($table) { return $this->connection->table($table); }
            public function raw($value) { return new Expression($value); }
        };
        DB::swap($manager);
    }

    public function request(mixed $actor, array $input = []): \Illuminate\Http\Request
    {
        $request = $this->base->request($input, 'GET', 'https://stage16.test/detail_compte');
        $request->setUserResolver(static fn ($guard = null) => $guard === 'client' ? $actor : null);

        return $request;
    }

    public function close(): void { $this->base->close(); }
}
