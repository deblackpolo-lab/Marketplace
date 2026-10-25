<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Policies\ClientPolicy;
use App\Support\Stage17NativeProfile;
use Illuminate\Database\Connection;
use LogicException;
use PDO;

/** Explicit fictional rows inside one verified transaction; no schema/cleanup DML. */
final class Stage17NativeFixtures
{
    public const TABLES = ['categorie', 'client', 'client_password_reset_tokens', 'commande', 'information',
        'ligne_commande', 'ligne_permission', 'migrations', 'permission', 'produit', 'role', 'seller',
        'similaire', 'transaction', 'type_permission', 'user', 'vue'];

    private ?PDO $pdo = null;
    private bool $started = false;
    private bool $consumed = false;
    private string $phase = 'unstarted';
    private array $fixtureHashes = [];

    public function __construct(private readonly Connection $connection, #[\SensitiveParameter] private readonly array $plan,
        #[\SensitiveParameter] private readonly string $passwordHash)
    {
        $hashInfo = password_get_info($passwordHash);
        if (array_keys($plan) !== ['baseline_record_sha256', 'next_ids', 'ids', 'expected_next_ids']
            || ($hashInfo['algoName'] ?? null) !== 'bcrypt' || ($hashInfo['options']['cost'] ?? null) !== 12) {
            throw new LogicException('An exact reviewed fixture plan and stable maintained hash are required.');
        }
        foreach (['baseline_record_sha256', 'next_ids', 'expected_next_ids'] as $key) {
            $names = array_keys($plan[$key] ?? []); sort($names);
            if ($names !== self::TABLES) { throw new LogicException('Complete seventeen-table fixture baseline required.'); }
        }
        foreach ($plan['baseline_record_sha256'] as $hash) {
            if (!is_string($hash) || !preg_match('/\A[a-f0-9]{64}\z/D', $hash)) { throw new LogicException('Exact private record fingerprints required.'); }
        }
        $groups = ['client' => ['client_a', 'client_b', 'client_suspended'], 'commande' => ['order_a', 'order_b'],
            'ligne_commande' => ['line_a', 'line_b', 'line_contradictory'], 'user' => ['administrator'],
            'produit' => ['product_published', 'product_unpublished'], 'categorie' => ['category'], 'information' => ['information']];
        $expectedNames = [];
        foreach (self::TABLES as $table) {
            $next = $plan['next_ids'][$table];
            if ($table === 'client_password_reset_tokens') {
                if ($next !== null || $plan['expected_next_ids'][$table] !== null) { throw new LogicException('Token table must have no counter.'); }
                continue;
            }
            if (!is_int($next) || ClientPolicy::identifier($next) === null) { throw new LogicException('Canonical fresh counter values required.'); }
            $keys = $groups[$table] ?? [];
            foreach ($keys as $offset => $key) {
                $expectedNames[] = $key;
                if (($plan['ids'][$key] ?? null) !== $next + $offset || ClientPolicy::identifier($plan['ids'][$key]) === null) {
                    throw new LogicException('Only reviewed contiguous positive fixture identifiers are permitted.');
                }
            }
            if ($plan['expected_next_ids'][$table] !== $next + count($keys)) { throw new LogicException('Declared monotonic fixture counters required.'); }
        }
        $actualNames = array_keys($plan['ids']); sort($actualNames); sort($expectedNames);
        if ($actualNames !== $expectedNames) { throw new LogicException('Exact bounded fixture identifiers required.'); }
    }

    public function ids(): array { return $this->plan['ids']; }

    /** Fictional identifiers only; plaintext passwords never leave the private caller. */
    public function publiccredentials(): array
    {
        return ['client_a' => 'stage17-native-a@example.test', 'client_b' => 'stage17-native-b@example.test',
            'client_suspended' => 'stage17-native-suspended@example.test', 'administrator' => 'stage17-native-fictional-admin'];
    }

    public function begin(): void
    {
        if ($this->started || $this->consumed || $this->connection->transactionLevel() !== 0
            || $this->connection->getDatabaseName() !== Stage17NativeProfile::DATABASE
            || $this->connection->getConfig('username') !== Stage17NativeProfile::USER
            || $this->connection->getConfig('host') !== Stage17NativeProfile::HOST) {
            throw new LogicException('One scoped fixture transaction required.');
        }
        $this->pdo = $this->connection->getPdo();
        if ($this->pdo->inTransaction()) { throw new LogicException('Existing native transactions are never adopted.'); }
        $this->connection->disableQueryLog();
        $this->connection->setReconnector(static fn () => throw new LogicException('Fixture reconnect refused.'));
        $this->assertHashes($this->plan['baseline_record_sha256']);
        $this->connection->beginTransaction();
        $this->started = true;
        $this->phase = 'seed';
        $this->connection->beforeExecuting(function (string $query): void {
            if ($this->phase === 'rolled-back') {
                if ($this->connection->getPdo() !== $this->pdo || $this->connection->transactionLevel() !== 0 || $this->pdo->inTransaction()
                    || !preg_match('/\A(?:select|show)\s/iD', $query)) {
                    throw new LogicException('Only independent record reads may follow fixture rollback.');
                }
                return;
            }
            $this->assertTransaction();
            if (preg_match('/\A(?:select|show)\s/iD', $query)) { return; }
            if ($this->phase === 'seed' && preg_match('/\Ainsert into `(client|commande|ligne_commande|user|produit|categorie|information)` /iD', $query)) { return; }
            throw new LogicException('Unexpected fixture or acceptance write refused.');
        });
        $i = $this->ids(); $names = $this->publiccredentials();
        $client = ['nom' => 'Fictional', 'password' => $this->passwordHash, 'profil' => 'Client', 'roles' => 1,
            'email_verified_at' => '2026-10-25 01:00:00', 'auth_status' => 'active'];
        $this->connection->table('client')->insert([
            array_replace($client, ['id' => $i['client_a'], 'prenom' => 'STAGE17 OWNER A', 'email' => $names['client_a']]),
            array_replace($client, ['id' => $i['client_b'], 'prenom' => 'STAGE17 OWNER B PRIVATE', 'email' => $names['client_b']]),
            array_replace($client, ['id' => $i['client_suspended'], 'prenom' => 'STAGE17 SUSPENDED', 'email' => $names['client_suspended'], 'auth_status' => 'suspended']),
        ]);
        $this->connection->table('user')->insert(['id' => $i['administrator'], 'login' => $names['administrator'],
            'nom_user' => 'STAGE17 FICTIONAL ADMIN', 'password' => $this->passwordHash, 'auth_enabled' => true, 'role' => null]);
        $this->connection->table('categorie')->insert(['id' => $i['category'], 'libelle_en' => 'Stage17 fictional category', 'libelle_fr' => 'Catégorie fictive Stage17']);
        $this->connection->table('information')->insert(['id' => $i['information'], 'adresse' => 'Stage17 fictional marketplace',
            'email' => 'stage17-storefront@example.test', 'slogan' => 'Stage17 fictional demonstration']);
        $product = ['categorie_id' => $i['category'], 'description_en' => 'Fictional authorization fixture.',
            'description_fr' => 'Donnée fictive pour autorisation.', 'dispo' => 'Oui', 'etat_dispo' => 'Vente',
            'dateent' => '2026-10-25', 'statent' => 'Nouveau', 'prix' => '12.30'];
        $this->connection->table('produit')->insert([
            array_replace($product, ['id' => $i['product_published'], 'designation_en' => 'STAGE17 PUBLISHED PRODUCT',
                'designation_fr' => 'STAGE17 PRODUIT PUBLIE', 'etat_pub' => 'Publié', 'fou_id' => $i['client_a'], 'client_id' => $i['client_b']]),
            array_replace($product, ['id' => $i['product_unpublished'], 'designation_en' => 'STAGE17 UNPUBLISHED PRIVATE PRODUCT',
                'designation_fr' => 'STAGE17 PRODUIT PRIVE NON PUBLIE', 'etat_pub' => 'Brouillon', 'fou_id' => $i['client_b'], 'client_id' => $i['client_a']]),
        ]);
        $order = ['etat' => 'En cours', 'etat1' => 'Non traitée', 'datecmde' => '2026-10-25', 'montant' => '12.30'];
        $this->connection->table('commande')->insert([
            array_replace($order, ['id' => $i['order_a'], 'client_id' => $i['client_a'], 'reference' => 'STAGE17-OWNED-A']),
            array_replace($order, ['id' => $i['order_b'], 'client_id' => $i['client_b'], 'reference' => 'STAGE17-OWNED-B-PRIVATE']),
        ]);
        $line = ['qte' => 1, 'etat' => 'En cours', 'etat1' => 'Non traitée', 'somligne' => '12.30'];
        $this->connection->table('ligne_commande')->insert([
            array_replace($line, ['id' => $i['line_a'], 'commande_id' => $i['order_a'], 'client_id' => $i['client_a'], 'produit_id' => $i['product_published']]),
            array_replace($line, ['id' => $i['line_b'], 'commande_id' => $i['order_b'], 'client_id' => $i['client_b'], 'produit_id' => $i['product_unpublished']]),
            array_replace($line, ['id' => $i['line_contradictory'], 'commande_id' => $i['order_a'], 'client_id' => $i['client_b'], 'produit_id' => $i['product_unpublished'], 'somligne' => '999.00']),
        ]);
        $this->phase = 'acceptance';
        $this->fixtureHashes = $this->recordHashes();
        $this->assertTransaction();
    }

    public function assertFixtureUnchanged(): void
    {
        $this->assertTransaction();
        $this->assertHashes($this->fixtureHashes);
    }

    public function rollbackAndVerify(): array
    {
        $this->assertTransaction();
        $this->connection->rollBack();
        $this->started = false; $this->consumed = true; $this->phase = 'rolled-back';
        if ($this->connection->transactionLevel() !== 0 || $this->pdo->inTransaction()) { throw new LogicException('Exact fixture rollback failed.'); }
        $this->assertHashes($this->plan['baseline_record_sha256']);

        return ['status' => 'ROLLBACK_VERIFIED', 'tables' => 17, 'fictional_rows' => 13, 'committed' => false,
            'record_baseline_equal' => true, 'counter_reset_performed' => false];
    }

    private function assertTransaction(): void
    {
        if (!$this->started || $this->connection->transactionLevel() !== 1 || $this->connection->getPdo() !== $this->pdo || !$this->pdo->inTransaction()) {
            throw new LogicException('Native fixture transaction or PDO changed.');
        }
    }

    private function assertHashes(#[\SensitiveParameter] array $expected): void
    {
        $actual = $this->recordHashes(); ksort($actual); ksort($expected);
        if ($actual !== $expected) { throw new LogicException('Private native record fingerprints differ; retain evidence.'); }
    }

    private function recordHashes(): array
    {
        $hashes = [];
        foreach (self::TABLES as $table) {
            $key = $table === 'client_password_reset_tokens' ? 'email' : 'id';
            $rows = array_map(static fn ($row): array => (array) $row,
                $this->connection->select('SELECT * FROM `samass_stage16_auth_test`.`'.$table.'` ORDER BY `'.$key.'`'));
            $hashes[$table] = hash('sha256', json_encode($rows, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }

        return $hashes;
    }
}
