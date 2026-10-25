<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Models\Administrator;
use App\Models\Client;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;

abstract class Stage16NativeTestCase extends TestCase
{
    protected const PASSWORD = 'Stage16 Fictional Strong Password!';

    public function createApplication()
    {
        $app = Stage16NativeEnvironment::application();
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $connection = $this->app['db']->connection();
        Stage16NativeEnvironment::verify($connection->getPdo());
        $connection->beginTransaction();
        $this->app['cache']->flush();
        Notification::fake();
        $this->establishSession();
    }

    protected function tearDown(): void
    {
        if (isset($this->app) && $this->app->bound('db')) {
            foreach ($this->app['db']->getConnections() as $connection) {
                while ($connection->transactionLevel() > 0) { $connection->rollBack(); }
                $connection->disconnect();
            }
        }
        parent::tearDown();
    }

    protected function client(array $attributes = []): Client
    {
        $client = (new Client)->forceFill(array_replace([
            'nom' => 'Fictional', 'prenom' => 'Customer',
            'email' => 'customer-'.bin2hex(random_bytes(8)).'@example.test',
            'password' => Hash::make(self::PASSWORD), 'profil' => 'Client', 'roles' => 1,
            'auth_status' => 'active', 'email_verified_at' => now(),
        ], $attributes));
        $client->save();

        return $client;
    }

    protected function administrator(array $attributes = []): Administrator
    {
        $admin = (new Administrator)->forceFill(array_replace([
            'login' => 'admin-'.bin2hex(random_bytes(8)), 'password' => Hash::make(self::PASSWORD),
            'nom_user' => 'Fictional Administrator', 'auth_enabled' => true,
        ], $attributes));
        $admin->save();

        return $admin;
    }

    protected function establishSession(): void
    {
        $this->withSession(['_token' => bin2hex(random_bytes(20))]);
        $this->withCookie(config('session.cookie'), $this->app['session']->getId());
    }

    protected function postWithCsrf(string $uri, array $data = []): TestResponse
    {
        return $this->post($uri, ['_token' => $this->app['session']->token()] + $data);
    }

    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        // Match a fresh request's provider lookup, rather than retaining a cached model.
        if ($this->app->resolved('auth')) { $this->app['auth']->forgetGuards(); }
        $response = parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
        foreach ($response->headers->getCookies() as $cookie) {
            $this->withUnencryptedCookie($cookie->getName(), (string) $cookie->getValue());
        }

        return $response;
    }
}
