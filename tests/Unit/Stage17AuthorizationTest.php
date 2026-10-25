<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Controllers\Auth\ClientRecordController;
use App\Http\Controllers\ProduitController;
use App\Models\Administrator;
use App\Models\Client;
use App\Models\Order;
use App\Policies\ClientPolicy;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\Stage17AuthorizationFixtures as Fixtures;

/** Native Gate and real query compilation; synthetic data, never native SQL/PDO. */
final class Stage17AuthorizationTest extends TestCase
{
    private Fixtures $fx;

    protected function setUp(): void { $this->fx = new Fixtures; }
    protected function tearDown(): void { $this->fx->close(); }

    public static function invalidIdentifiers(): iterable
    {
        foreach ([null, true, false, 0, -1, 1.0, 1.5, [], new \stdClass, '', '0', '01', '+1', '-1',
            ' 1', '1 ', '1e0', '1.0', '1/2', '2147483648', 2147483648, '999999999999999', "1\n", '١', '１'] as $index => $value) {
            yield 'invalid-'.$index => [$value];
        }
    }

    #[DataProvider('invalidIdentifiers')]
    public function testNoncanonicalIdentifiersNeverBecomeOwnership(mixed $value): void
    {
        self::assertNull(ClientPolicy::identifier($value));
        $actor = Fixtures::client(['id' => $value]);
        $order = (new Order)->forceFill(['id' => 81, 'client_id' => $value]);
        self::assertFalse($this->fx->gate->forUser($actor)->allows('view', $actor));
        self::assertFalse($this->fx->gate->forUser($actor)->allows('viewAny', Order::class));
        self::assertFalse($this->fx->gate->forUser($actor)->allows('view', $order));
    }

    public function testVerifiedCustomerCanReadOnlyItsOwnCanonicalRecords(): void
    {
        foreach ([1, '1', 2147483647, '2147483647'] as $id) {
            self::assertSame((string) $id, ClientPolicy::identifier($id));
        }
        $a = Fixtures::client();
        $b = Fixtures::client(['id' => 22]);
        $own = (new Order)->forceFill(['id' => 81, 'client_id' => '11']);
        $foreign = (new Order)->forceFill(['id' => 82, 'client_id' => 22]);
        $gate = $this->fx->gate->forUser($a);
        self::assertTrue($gate->allows('view', $a));
        self::assertFalse($gate->allows('view', $b));
        self::assertTrue($gate->allows('viewAny', Order::class));
        self::assertTrue($gate->allows('view', $own));
        self::assertFalse($gate->allows('view', $foreign));
        self::assertFalse($this->fx->gate->forUser($b)->allows('view', $own));
        self::assertFalse($gate->allows('view', (new Order)->forceFill(['id' => '01', 'client_id' => 11])));
    }

    public static function ineligibleActors(): iterable
    {
        yield 'guest' => [null];
        yield 'legacy array' => [['id' => 11, 'role' => 'admin']];
        yield 'legacy object' => [(object) ['id' => 11, 'roles' => 999, 'auth_status' => 'active']];
        yield 'administrator' => [(new Administrator)->forceFill(['id' => 11, 'auth_enabled' => true])];
        foreach ([['pending', null], ['pending', '2026-10-25 01:00:00'], ['active', null],
            ['suspended', null], ['suspended', '2026-10-25 01:00:00'], ['Active', '2026-10-25 01:00:00']] as [$status, $verified]) {
            yield $status.'-'.($verified === null ? 'unverified' : 'verified') => [Fixtures::client(['auth_status' => $status, 'email_verified_at' => $verified])];
        }
    }

    #[DataProvider('ineligibleActors')]
    public function testLegacyAuthorityGuardOrInconsistentStatusCannotReadPrivateRecords(mixed $actor): void
    {
        self::assertFalse(ClientPolicy::eligible($actor));
        $gate = $this->fx->gate->forUser($actor);
        self::assertFalse($gate->allows('view', Fixtures::client()));
        self::assertFalse($gate->allows('viewAny', Order::class));
        self::assertFalse($gate->allows('view', (new Order)->forceFill(['id' => 81, 'client_id' => 11])));
    }

    public function testNoLegacyRoleLabelGrantsMutationOrAdministratorAuthority(): void
    {
        foreach ([Fixtures::client(), Fixtures::client(['profil' => 'Vendeur', 'profile' => 'admin', 'roles' => 999]),
            (new Administrator)->forceFill(['id' => 11, 'auth_enabled' => true])] as $actor) {
            $gate = $this->fx->gate->forUser($actor);
            foreach ([Client::class, Order::class] as $model) {
                self::assertFalse($gate->allows('create', $model));
                foreach (['update', 'delete', 'restore', 'forceDelete'] as $ability) {
                    $record = $model === Client::class ? Fixtures::client() : (new Order)->forceFill(['id' => 81, 'client_id' => 11]);
                    self::assertFalse($gate->allows($ability, $record));
                }
            }
        }
    }

    public function testLegacyPermissionHelperCannotDereferenceMissingRowsOrInventAuthority(): void
    {
        foreach ([null, 1, '1', 'admin', 999, [], (object) ['role' => 1]] as $role) {
            self::assertFalse(\App\Models\Permission::can($role, 'modify', 'marketplace'));
        }
        self::assertFalse($this->fx->base->app->resolved('db'));
    }

    public function testDisabledBroadcastingNeverUsesCoerciveIdEqualityAsAuthorization(): void
    {
        $callback = null;
        $broadcast = \Mockery::mock();
        $broadcast->shouldReceive('channel')->once()->with('App.User.{id}', \Mockery::type('Closure'))
            ->andReturnUsing(static function ($name, $handler) use (&$callback): void { $callback = $handler; });
        \Illuminate\Support\Facades\Broadcast::swap($broadcast);
        require dirname(__DIR__, 2).'/routes/channels.php';
        self::assertInstanceOf(\Closure::class, $callback);
        foreach ([null, Fixtures::client(), (new Administrator)->forceFill(['id' => 11, 'auth_enabled' => true])] as $actor) {
            foreach ([11, '11', '011', true, null] as $id) { self::assertFalse($callback($actor, $id)); }
        }
        $config = require dirname(__DIR__, 2).'/config/app.php';
        self::assertNotContains(\App\Providers\BroadcastServiceProvider::class, $config['providers']);
    }

    public function testProfileIdentityComesFromClientGuardNotQueryParameters(): void
    {
        $actor = Fixtures::client();
        (new ClientRecordController)->profile($this->fx->request($actor, ['id' => 22, 'client_id' => 22, 'user' => 22]));
        self::assertSame('detail_compte', $this->fx->viewName);
        self::assertSame($actor, $this->fx->viewData['client']);
        self::assertSame('11', $this->fx->viewData['idcli']);
        self::assertSame([], $this->fx->queries);
    }

    public function testOrderCollectionQueryIsScopedBeforeHydration(): void
    {
        $this->fx->queries(static function ($sql, $bindings): array {
            self::assertStringContainsString('from `commande`', $sql);
            self::assertStringContainsString('where `client_id` = ?', $sql);
            self::assertStringContainsString('order by `id` desc', $sql);
            self::assertSame(['11'], $bindings);

            return [(object) ['id' => 81, 'client_id' => 11, 'montant' => '12.30']];
        });
        (new ClientRecordController)->orders($this->fx->request(Fixtures::client(), ['client_id' => 22]));
        self::assertSame('client_commande', $this->fx->viewName);
        self::assertSame('11', $this->fx->viewData['idcli']);
        self::assertCount(1, $this->fx->viewData['cmde']);
        self::assertCount(1, $this->fx->queries);
    }

    public function testForeignOrMissingOrderNeverQueriesLinesOrProducts(): void
    {
        $this->fx->queries(static function ($sql, $bindings): array {
            self::assertStringContainsString('where `client_id` = ? and `commande`.`id` = ?', $sql);
            self::assertSame(['11', '82'], $bindings);

            return []; // Synthetic order82 belongs to another customer or is absent.
        });
        try {
            (new ClientRecordController)->order($this->fx->request(Fixtures::client()), '82');
            self::fail('A foreign order must not produce private view data.');
        } catch (ModelNotFoundException) {
            self::assertSame('', $this->fx->viewName);
            self::assertCount(1, $this->fx->queries);
        }
    }

    public function testDetailScopesBothOrderAndLineOwnersAndLoadsOnlyReferencedLocalizedProducts(): void
    {
        $this->fx->base->app->setLocale('fr');
        $this->fx->queries(static function ($sql, $bindings): array {
            if (str_contains($sql, 'from `commande`')) {
                self::assertSame(['11', '81'], $bindings);

                return [(object) ['id' => 81, 'client_id' => 11]];
            }
            if (str_contains($sql, 'from `ligne_commande`')) {
                self::assertStringContainsString('where `commande_id` = ? and `client_id` = ?', $sql);
                self::assertSame(['81', '11'], $bindings);

                return [(object) ['id' => 1, 'commande_id' => 81, 'client_id' => 11, 'produit_id' => 7, 'somligne' => '12.30']];
            }
            self::assertStringContainsString('select `id`, `designation_fr` as `designation`, `prix` from `produit`', $sql);
            self::assertSame(['7'], $bindings);

            return [(object) ['id' => 7, 'designation' => 'Fictional', 'prix' => '12.30']];
        });
        (new ClientRecordController)->order($this->fx->request(Fixtures::client(), ['client_id' => 22, 'id' => 82]), '81');
        self::assertCount(3, $this->fx->queries);
        self::assertSame('commande_details_client', $this->fx->viewName);
        self::assertSame('11', $this->fx->viewData['idcli']);
        self::assertSame('81', $this->fx->viewData['idcmde']);
        self::assertCount(1, $this->fx->viewData['productsById']);
    }

    public function testMalformedOrderIdIsRejectedBeforeAnyRead(): void
    {
        $this->fx->queries(static fn () => self::fail('Malformed order IDs must not reach query compilation.'));
        try { (new ClientRecordController)->order($this->fx->request(Fixtures::client()), '01'); self::fail('Malformed order accepted.'); }
        catch (HttpException $exception) { self::assertSame(404, $exception->getStatusCode()); }
        self::assertSame([], $this->fx->queries);
    }

    public function testInvalidLegacyLineProductReferencesNeverBroadenProductLookup(): void
    {
        $this->fx->queries(static function ($sql): array {
            if (str_contains($sql, 'from `commande`')) { return [(object) ['id' => 81, 'client_id' => 11]]; }
            self::assertStringContainsString('from `ligne_commande`', $sql);

            return [(object) ['id' => 1, 'produit_id' => null, 'somligne' => '0.00'],
                (object) ['id' => 2, 'produit_id' => '01', 'somligne' => '0.00']];
        });
        (new ClientRecordController)->order($this->fx->request(Fixtures::client()), '81');
        self::assertCount(2, $this->fx->queries);
        self::assertCount(0, $this->fx->viewData['productsById']);
    }

    public static function publicProductActions(): iterable
    {
        foreach (['show', 'VoirSuppression'] as $action) {
            foreach (['en', 'fr'] as $locale) { yield $action.'-'.$locale => [$action, $locale]; }
        }
    }

    #[DataProvider('publicProductActions')]
    public function testPublicProductDetailAndJsonRequirePublishedProjection(string $action, string $locale): void
    {
        $this->fx->base->app->setLocale($locale);
        $this->fx->queries(static function ($sql, $bindings) use ($locale): array {
            if (str_contains($sql, 'from `similaire`')) {
                self::assertSame(['7'], $bindings);
                self::assertStringContainsString('select `id`, `img`, `typefichier`', $sql);

                return [];
            }
            self::assertStringContainsString('where `id` = ? and `etat_pub` = ?', $sql);
            self::assertStringContainsString('designation_'.$locale.' as designation', $sql);
            self::assertSame(['7', 'Publié'], $bindings);
            foreach (['password', 'client_id', 'fou_id', 'code'] as $private) { self::assertStringNotContainsString('`'.$private.'`', $sql); }

            return [(object) ['id' => 7, 'designation' => 'Fictional', 'prix' => '12.30', 'etat_pub' => 'Publié']];
        });
        (new ProduitController)->{$action}('7');
        self::assertCount($action === 'show' ? 1 : 2, $this->fx->queries);
    }

    #[DataProvider('publicProductActions')]
    public function testUnpublishedOrAbsentProductDoesNotExposeMedia(string $action, string $locale): void
    {
        $this->fx->base->app->setLocale($locale);
        $this->fx->queries(static fn () => []);
        try { (new ProduitController)->{$action}('7'); self::fail('Unpublished product exposed.'); }
        catch (HttpException $exception) { self::assertSame(404, $exception->getStatusCode()); }
        self::assertCount(1, $this->fx->queries);
    }

    public function testBestsellerCountersDoNotExposeAnUnpublishedProduct(): void
    {
        $this->fx->queries(static function ($sql, $bindings): array {
            if (str_contains($sql, 'from `seller`')) {
                self::assertStringContainsString('`qte_vendu` >= ?', $sql);
                self::assertStringContainsString('`produit_id` in (select `id` from `produit` where `etat_pub` = ?)', $sql);
                self::assertSame([1, 'Publié'], $bindings);

                return [(object) ['id' => 1, 'produit_id' => 7, 'qte_vendu' => 3]];
            }

            return [];
        });
        (new \App\Http\Controllers\AuthentificationController)->accueil();
        self::assertSame('accueil', $this->fx->viewName);
        self::assertCount(1, $this->fx->viewData['best']);
        self::assertSame(7, $this->fx->viewData['best'][0]->produit_id);
    }

    public function testPublicVendorListingUsesCanonicalRouteAndPublishedProductsOnly(): void
    {
        $this->fx->base->request(['id' => 999], 'GET');
        $this->fx->queries(static function ($sql, $bindings): array {
            if (str_contains($sql, 'exists(')) {
                self::assertStringContainsString('`id` = ? and `profil` = ?', $sql);
                self::assertSame(['7', 'Vendeur'], $bindings);

                return [(object) ['exists' => true]];
            }
            if (str_contains($sql, 'from `client`')) { return []; }
            self::assertStringContainsString('`fou_id` = ? and `etat_pub` = ?', $sql);
            self::assertSame(['7', 'Publié'], $bindings);

            return [(object) ['aggregate' => 0]];
        });
        (new ProduitController)->bouti3('7');
        self::assertSame('boutique9', $this->fx->viewName);
        self::assertSame('7', $this->fx->viewData['fouid']);
    }

    public function testNonvendorCustomerIdDoesNotBecomePublicVendorInformation(): void
    {
        $this->fx->queries(static function ($sql, $bindings): array {
            self::assertStringContainsString('exists(', $sql);
            self::assertSame(['7', 'Vendeur'], $bindings);

            return [(object) ['exists' => false]];
        });
        try { (new ProduitController)->bouti3('7'); self::fail('Customer identity exposed as a vendor.'); }
        catch (HttpException $exception) { self::assertSame(404, $exception->getStatusCode()); }
        self::assertCount(1, $this->fx->queries);
    }
}
