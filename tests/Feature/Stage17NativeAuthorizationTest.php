<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Permission;
use App\Support\Stage17NativeProfile;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Testing\Fakes\NotificationFake;
use Illuminate\Testing\TestResponse;
use LogicException;
use Tests\Support\Stage17NativeFixtures;

/** One private, noncommitting native acceptance; coordinator owns execution. */
final class Stage17NativeAuthorizationTest extends TestCase
{
    private Stage17NativeProfile $profile;
    private Stage17NativeFixtures $fixtures;
    private string $fictionalPassword;
    private bool $fixtureActive = false;
    private int $requestsChecked = 0;

    public function createApplication()
    {
        $context = $GLOBALS['stage17_native'] ?? null;
        if (!is_array($context) || !($context['profile'] ?? null) instanceof Stage17NativeProfile
            || !is_array($context['plan'] ?? null) || !is_string($context['password'] ?? null)
            || !is_string($context['password_hash'] ?? null) || strlen($context['password']) < 20
            || strlen($context['password']) > 72 || !password_verify($context['password'], $context['password_hash'])) {
            throw new LogicException('Exact private native authorization context required.');
        }
        $this->profile = $context['profile'];
        $this->fictionalPassword = $context['password'];
        $app = $this->profile->application();
        $app->make(Kernel::class)->bootstrap();
        $this->fixtures = new Stage17NativeFixtures($this->profile->connection(), $context['plan'], $context['password_hash']);

        return $app;
    }

    protected function tearDown(): void
    {
        try {
            // Also recover a partial fixture INSERT failure, using the same live transaction.
            if (isset($this->profile) && isset($this->fixtures)
                && $this->profile->connection()->transactionLevel() === 1) {
                $GLOBALS['stage17_native_rollback'] = $this->fixtures->rollbackAndVerify();
                $this->fixtureActive = false;
            }
        } finally {
            if (isset($this->app) && $this->app->bound('db')) {
                foreach ($this->app['db']->getConnections() as $connection) { $connection->disconnect(); }
            }
            if (isset($this->profile)) { $this->profile->restoreEnvironment(); }
            parent::tearDown();
        }
    }

    public function testNativeOwnershipAndFailClosedBoundariesWithoutCommittingFixtures(): void
    {
        self::assertFalse($this->app->runningUnitTests(), 'Real native CSRF must remain enabled.');
        self::assertTrue(config('app.env') === 'local' && config('app.debug') === false);
        self::assertTrue($this->profile->connectionsVerified === 1);
        self::assertTrue(Notification::getFacadeRoot() instanceof NotificationFake);
        self::assertTrue(!Hash::needsRehash($GLOBALS['stage17_native']['password_hash']), 'Stable fixture hashes must not trigger provider writes.');
        $this->fixtures->begin(); $this->fixtureActive = true;
        $ids = $this->fixtures->ids(); $names = $this->fixtures->publiccredentials();
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.71']);
        $this->withSession(['_token' => bin2hex(random_bytes(20))]);
        $this->withCookie(config('session.cookie'), session()->getId());

        foreach (['/detail_compte', '/client_commande', '/detail_commande_client/'.$ids['order_a']] as $uri) {
            $this->assertRedirectPath($this->get($uri), '/client');
            $this->assertHttpStatus($this->getJson($uri), 401);
        }
        $this->assertHttpStatus($this->post('/clientPost', ['email' => $names['client_a'], 'password' => $this->fictionalPassword]), 419);
        $this->assertHttpStatus($this->post('/clientPost', ['_token' => 'foreign-synthetic-proof', 'email' => $names['client_a'], 'password' => $this->fictionalPassword]), 419);
        $this->loginCustomer($names['client_a'], $ids['client_a']);
        $profile = $this->get('/detail_compte?id='.$ids['client_b'].'&client_id='.$ids['client_b']);
        $this->assertHttpStatus($profile, 200);
        $this->assertContainsPrivate($profile, 'STAGE17 OWNER A');
        $this->assertNotContainsPrivate($profile, 'STAGE17 OWNER B PRIVATE');
        $orders = $this->get('/client_commande?client_id='.$ids['client_b']);
        $this->assertHttpStatus($orders, 200);
        $this->assertContainsPrivate($orders, 'STAGE17-OWNED-A');
        $this->assertNotContainsPrivate($orders, 'STAGE17-OWNED-B-PRIVATE');
        $detail = $this->get('/detail_commande_client/'.$ids['order_a'].'?client_id='.$ids['client_b']);
        $this->assertHttpStatus($detail, 200);
        $this->assertContainsPrivate($detail, 'STAGE17 PUBLISHED PRODUCT');
        $this->assertNotContainsPrivate($detail, 'STAGE17 UNPUBLISHED PRIVATE PRODUCT');
        self::assertTrue(count($detail->viewData('deta')) === 1 && (string) $detail->viewData('deta')->first()->id === (string) $ids['line_a']);
        self::assertTrue(abs((float) $detail->viewData('tot') - 12.30) < 0.00001, 'Contradictory foreign lines must not influence totals.');
        $this->assertHttpStatus($this->get('/detail_commande_client/'.$ids['order_b']), 404);
        $this->assertHttpStatus($this->getJson('/detail_commande_client/'.$ids['order_b']), 404);
        foreach (['0', '-1', '01', '1e0', '2147483648', '99999999999999999999', 'absent'] as $malformed) {
            $this->assertHttpStatus($this->get('/detail_commande_client/'.$malformed), 404);
        }
        $this->assertRedirectPath($this->get('/admin/account'), '/admin');
        $this->assertDeniedBusinessRoutes($ids);
        $this->assertPublicProjection($ids);
        self::assertFalse(Permission::can(null, 'manage-marketplace-products', 'produit'));
        $this->fixtures->assertFixtureUnchanged();
        $this->logout('/Deconnexion_client', '/client');

        $this->loginCustomer($names['client_b'], $ids['client_b']);
        $this->assertHttpStatus($this->get('/detail_compte?client_id='.$ids['client_a']), 200);
        $ownB = $this->get('/client_commande'); $this->assertHttpStatus($ownB, 200);
        $this->assertContainsPrivate($ownB, 'STAGE17-OWNED-B-PRIVATE');
        $this->assertNotContainsPrivate($ownB, 'STAGE17-OWNED-A');
        $detailB = $this->get('/detail_commande_client/'.$ids['order_b']); $this->assertHttpStatus($detailB, 200);
        self::assertTrue(count($detailB->viewData('deta')) === 1 && (string) $detailB->viewData('deta')->first()->id === (string) $ids['line_b']);
        $this->assertHttpStatus($this->get('/detail_commande_client/'.$ids['order_a']), 404);
        $this->assertDeniedBusinessRoutes($ids);
        $this->logout('/Deconnexion_client', '/client');

        $this->withHeader('Referer', Stage17NativeProfile::URL.'/client');
        $this->assertRedirectPath($this->postCsrf('/clientPost', ['email' => $names['client_suspended'], 'password' => $this->fictionalPassword]), '/client');
        self::assertTrue(auth('client')->guest() && auth('admin')->guest());
        $this->assertHttpStatus($this->getJson('/detail_compte'), 401);
        $this->withHeader('Referer', Stage17NativeProfile::URL.'/admin');
        $before = session()->getId();
        $this->assertRedirectPath($this->postCsrf('/loginPost', ['login' => $names['administrator'], 'password' => $this->fictionalPassword]), '/admin/account');
        self::assertTrue(!hash_equals($before, session()->getId()));
        self::assertTrue((string) auth('admin')->id() === (string) $ids['administrator'] && auth('client')->guest());
        $this->assertHttpStatus($this->get('/admin/account'), 200);
        $this->assertHttpStatus($this->getJson('/detail_compte'), 401);
        $this->assertRedirectPath($this->get('/account'), '/client');
        $this->assertDeniedBusinessRoutes($ids);
        $this->logout('/Deconnexion', '/admin');
        foreach (['/admin/register', '/admin/forgot-password', '/unreviewed-stage17-native-route'] as $uri) {
            $this->assertHttpStatus($this->get($uri), 404);
        }
        Mail::assertNothingOutgoing(); Notification::assertNothingSent();
        $this->fixtures->assertFixtureUnchanged();
        self::assertTrue($this->profile->connectionsVerified === 1 && $this->requestsChecked > 70);
        $GLOBALS['stage17_native_rollback'] = $this->fixtures->rollbackAndVerify();
        $this->fixtureActive = false;
        $GLOBALS['stage17_native_acceptance'] = ['status' => 'NATIVE_AUTHORIZATION_PASS', 'requests_checked' => $this->requestsChecked,
            'fictional_rows' => 13, 'tables_preserved' => 17, 'actual_pdos' => 1, 'committed' => false];
    }

    /** Real encrypted cookie transport; no actingAs, setUser, legacy or guard injection. */
    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        if (!is_string($uri) || !str_starts_with($uri, '/') || str_starts_with($uri, '//')) { throw new LogicException('Only fixed local native paths are accepted.'); }
        if ($this->app->resolved('auth')) { $this->app['auth']->forgetGuards(); }
        $response = parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
        foreach ($response->headers->getCookies() as $cookie) { $this->withUnencryptedCookie($cookie->getName(), (string) $cookie->getValue()); }
        ++$this->requestsChecked;
        if ($this->fixtureActive) { $this->fixtures->assertFixtureUnchanged(); }
        self::assertTrue($response->getStatusCode() < 500, 'Unexpected native server failure: retain evidence and stop.');

        return $response;
    }

    private function assertDeniedBusinessRoutes(array $ids): void
    {
        foreach (['/liste_client', '/liste_commande', '/liste_transaction', '/Permission/1', '/Photos/1', '/Informations/1',
            '/Categories/1', '/clear-cache', '/transaction/status/stage17-fictional', '/api/user', '/mes-publications',
            '/_ignition/health-check', '/produit/modification/'.$ids['product_published'], '/produit/modification/'.$ids['product_unpublished']] as $uri) {
            $this->assertHttpStatus($this->getJson($uri), 403);
        }
        foreach (['/permissionPost/1', '/nouveau_fouPost', '/nouveau_photoPost/'.$ids['product_published'], '/SupprimerprouPost',
            '/create-payment-intent', '/traitcommandePost', '/savePost', '/_ignition/execute-solution', '/_ignition/update-config'] as $uri) {
            $this->assertHttpStatus($this->postJson($uri, ['id' => $ids['product_unpublished'], 'client_id' => $ids['client_b'],
                'fou_id' => $ids['client_a'], 'role' => 'administrator', 'profil' => 'Vendeur', 'amount' => '999.00']), 403);
        }
    }

    private function assertPublicProjection(array $ids): void
    {
        // This one ordinary application registers its bootstrap locale only.
        // French requests require the separately owned fresh-request browser adapter.
        foreach (['' => 'STAGE17 PUBLISHED PRODUCT'] as $locale => $published) {
            $json = $this->getJson($locale.'/Produits/'.$ids['product_published']); $this->assertHttpStatus($json, 200);
            $payload = $json->json();
            self::assertTrue(is_array($payload) && isset($payload['produ']) && $payload['produ']['designation'] === $published);
            foreach (['client_id', 'fou_id', 'password', 'email'] as $privateColumn) { self::assertTrue(!array_key_exists($privateColumn, $payload['produ'])); }
            $this->assertHttpStatus($this->getJson($locale.'/Produits/'.$ids['product_unpublished']), 404);
            $html = $this->get($locale.'/produits/'.$ids['product_published']); $this->assertHttpStatus($html, 200);
            $this->assertContainsPrivate($html, $published);
            $this->assertHttpStatus($this->get($locale.'/produits/'.$ids['product_unpublished']), 404);
            $catalogue = $this->get($locale.'/boutique'); $this->assertHttpStatus($catalogue, 200);
            $this->assertContainsPrivate($catalogue, $published);
            $this->assertNotContainsPrivate($catalogue, 'STAGE17 UNPUBLISHED PRIVATE PRODUCT');
            $this->assertNotContainsPrivate($catalogue, 'STAGE17 PRODUIT PRIVE NON PUBLIE');
            $this->assertHttpStatus($this->get($locale.'/articles-par-boutique/'.$ids['client_a']), 404);
        }
    }

    private function loginCustomer(string $email, int $id): void
    {
        $this->withHeader('Referer', Stage17NativeProfile::URL.'/client'); $before = session()->getId();
        $this->assertRedirectPath($this->postCsrf('/clientPost', ['email' => $email, 'password' => $this->fictionalPassword]), '/account');
        self::assertTrue(!hash_equals($before, session()->getId()));
        self::assertTrue((string) auth('client')->id() === (string) $id && auth('admin')->guest());
    }

    private function logout(string $uri, string $destination): void
    {
        $before = session()->getId(); $token = session()->token();
        $this->assertRedirectPath($this->postCsrf($uri), $destination);
        self::assertTrue(!hash_equals($before, session()->getId()) && !hash_equals($token, session()->token()));
        self::assertTrue(auth('client')->guest() && auth('admin')->guest());
    }

    private function postCsrf(string $uri, array $data = []): TestResponse { return $this->post($uri, ['_token' => session()->token()] + $data); }
    private function assertHttpStatus(TestResponse $response, int $expected): void { self::assertTrue($response->getStatusCode() === $expected, 'Expected bounded native HTTP status.'); }
    private function assertContainsPrivate(TestResponse $response, string $marker): void { self::assertTrue(str_contains($response->getContent(), $marker), 'Expected fictional owned/public marker.'); }
    private function assertNotContainsPrivate(TestResponse $response, string $marker): void { self::assertFalse(str_contains($response->getContent(), $marker), 'Foreign or unpublished fixture content must remain absent.'); }
    private function assertRedirectPath(TestResponse $response, string $path): void
    {
        $location = $response->headers->get('Location');
        self::assertTrue($response->getStatusCode() === 302 && is_string($location) && str_starts_with($location, Stage17NativeProfile::URL.'/')
            && parse_url($location, PHP_URL_PATH) === $path, 'Expected fixed local native redirect.');
    }
}
