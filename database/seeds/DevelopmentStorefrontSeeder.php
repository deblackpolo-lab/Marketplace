<?php

declare(strict_types=1);

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/DevelopmentDatabaseGuard.php';

/** Explicit one-time fictional fixtures, never registered in DatabaseSeeder. */
final class DevelopmentStorefrontSeeder extends Seeder
{
    public function run(): void
    {
        $connection = null;
        try {
            $name = config('database.default');
            if (!is_string($name)) { throw new RuntimeException('Configuration required.'); }
            $settings = config('database.connections.'.$name);
            if (!is_array($settings)) { throw new RuntimeException('Configuration required.'); }
            $checkConfiguration = static function (array $resolved) use ($name): void {
                DevelopmentDatabaseGuard::assertConfiguration($resolved, app()->environment(), app()->configurationIsCached(), DevelopmentDatabaseGuard::environment(), $name);
            };
            $checkConfiguration($settings); // No DB manager/PDO resolution before this gate.
            $fingerprint = DevelopmentDatabaseGuard::fingerprint($settings);
            $connection = DB::connection($name); $checkConfiguration($connection->getConfig());
            if (DevelopmentDatabaseGuard::fingerprint($connection->getConfig()) !== $fingerprint || $connection->getRawReadPdo() !== null || $connection->hasDirectConnection()
                || $connection->getTablePrefix() !== '' || $connection->getDatabaseName() !== DevelopmentDatabaseGuard::DATABASE || $connection->transactionLevel() !== 0) { throw new RuntimeException('Alternate connection or existing transaction refused.'); }
            $pdo = $connection->getPdo(); $sessionId = null;
            $verify = static function () use ($connection, $pdo, $checkConfiguration, $fingerprint, &$sessionId): void {
                $checkConfiguration($connection->getConfig());
                if ($connection->getRawPdo() !== $pdo || !in_array($connection->getRawReadPdo(), [null, $pdo], true) || $connection->getRawDirectPdo() !== null
                    || $connection->hasDirectConnection() || $connection->getTablePrefix() !== '' || $connection->getDatabaseName() !== DevelopmentDatabaseGuard::DATABASE
                    || DevelopmentDatabaseGuard::fingerprint($connection->getConfig()) !== $fingerprint || !in_array($connection->transactionLevel(), [0, 1], true)
                    || $pdo->inTransaction() !== ($connection->transactionLevel() === 1)) { throw new RuntimeException('Connection or transaction changed.'); }
                $identity = $pdo->query('SELECT DATABASE() AS db, @@hostname AS hostname, @@port AS port, VERSION() AS version, CURRENT_USER() AS account, CURRENT_ROLE() AS active_role, @@character_set_database AS charset, @@collation_database AS collation, @@SESSION.sql_mode AS sql_mode, CONNECTION_ID() AS connection_id')->fetch(PDO::FETCH_ASSOC);
                $grants = array_map(static fn (array $row): string => array_values($row)[0], $pdo->query('SHOW GRANTS')->fetchAll(PDO::FETCH_ASSOC));
                if (!is_array($identity)) { throw new RuntimeException('Identity unavailable.'); }
                DevelopmentDatabaseGuard::assertRuntime($identity, $grants, ['driver' => $pdo->getAttribute(PDO::ATTR_DRIVER_NAME), 'tcp' => $pdo->getAttribute(PDO::ATTR_CONNECTION_STATUS),
                    'emulated' => (bool) $pdo->getAttribute(PDO::ATTR_EMULATE_PREPARES), 'stringify' => (bool) $pdo->getAttribute(PDO::ATTR_STRINGIFY_FETCHES),
                    'persistent' => (bool) $pdo->getAttribute(PDO::ATTR_PERSISTENT), 'exceptions' => $pdo->getAttribute(PDO::ATTR_ERRMODE) === PDO::ERRMODE_EXCEPTION]);
                if ($sessionId !== null && $sessionId !== $identity['connection_id']) { throw new RuntimeException('Session changed.'); } $sessionId ??= $identity['connection_id'];
                // Identity/driver hooks must not replace the framework connection.
                $checkConfiguration($connection->getConfig());
                if ($connection->getRawPdo() !== $pdo || !in_array($connection->getRawReadPdo(), [null, $pdo], true) || $connection->getRawDirectPdo() !== null
                    || $connection->hasDirectConnection() || $connection->getTablePrefix() !== '' || $connection->getDatabaseName() !== DevelopmentDatabaseGuard::DATABASE
                    || DevelopmentDatabaseGuard::fingerprint($connection->getConfig()) !== $fingerprint || !in_array($connection->transactionLevel(), [0, 1], true)
                    || $pdo->inTransaction() !== ($connection->transactionLevel() === 1)) { throw new RuntimeException('Connection changed during verification.'); }
            };
            $verify();
            $connection->setReconnector(static function (): never { throw new RuntimeException('Development fixture reconnection refused.'); });
            $connection->beforeExecuting(static function () use ($verify): void { $verify(); });
            $connection->beforeStartingTransaction(static function () use ($verify): void { $verify(); });
            $tables = array_map(static fn ($row): array => (array) $row, $connection->select('SELECT TABLE_NAME AS table_name, TABLE_TYPE AS table_type, ENGINE AS engine, TABLE_COLLATION AS collation FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? ORDER BY TABLE_NAME', [DevelopmentDatabaseGuard::DATABASE]));
            $ledger = array_map(static fn ($row): array => (array) $row, $connection->table('migrations')->orderBy('id')->get()->all());
            DevelopmentDatabaseGuard::assertSchema($tables, $ledger);
            $counts = static function () use ($connection): array { $result = []; foreach (DevelopmentDatabaseGuard::TABLES as $table) { $result[$table] = $connection->table($table)->count(); } return $result; };
            DevelopmentDatabaseGuard::assertCounts($counts());
            $fixtures = self::fixtures(now()->toDateString());
            $connection->transaction(static function () use ($connection, $counts, $verify, $fixtures): void {
                $verify(); DevelopmentDatabaseGuard::assertCounts($counts());
                foreach ($fixtures as $table => $rows) { $verify(); $connection->table($table)->insert($rows); }
                DevelopmentDatabaseGuard::assertCounts($counts(), true); $verify();
            }, 1);
        } catch (Throwable) {
            throw new RuntimeException('Development fixtures stopped; no overwrite, retry, account or payment fixtures are permitted.');
        } finally {
            try { $connection?->disconnect(); }
            catch (Throwable) { throw new RuntimeException('Development fixture connection close failed; retain state for review.'); }
        }
    }

    /** Source-authored fictional values copied from the preserved original seeder. */
    public static function fixtures(string $date): array
    {
        if (!preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $date)) { throw new RuntimeException('A valid fixture date is required.'); }
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if ($parsed === false || $parsed->format('Y-m-d') !== $date) { throw new RuntimeException('A valid fixture date is required.'); }
        $common = ['image_produit' => null, 'nom_image_produit' => null, 'fou_id' => null, 'client_id' => null, 'etat_pub' => 'Publié', 'dispo' => 'Oui', 'etat_dispo' => 'Vente', 'dateent' => $date, 'statent' => 'Nouveau'];
        return [
            'information' => [['id' => 1, 'adresse' => 'Fictional local demonstration marketplace', 'telephone1' => null, 'telephone2' => null, 'email' => 'storefront@example.test', 'slogan' => 'Samass Market local demonstration / Démonstration locale', 'nom_logo' => null, 'logo' => null]],
            'categorie' => [
                ['id' => 1, 'libelle_fr' => 'Sacs', 'libelle_en' => 'Bags', 'image_categorie' => null],
                ['id' => 2, 'libelle_fr' => 'Papeterie', 'libelle_en' => 'Stationery', 'image_categorie' => null],
                ['id' => 3, 'libelle_fr' => 'Électronique', 'libelle_en' => 'Electronics', 'image_categorie' => null],
            ],
            'produit' => [
                array_merge($common, ['id' => 1, 'categorie_id' => 1, 'designation_en' => 'Canvas Bag', 'designation_fr' => 'Cabas en toile', 'description_en' => 'Fictional canvas bag for local storefront testing.', 'description_fr' => 'Cabas fictif pour les essais locaux de la boutique.', 'prix' => '15000.00']),
                array_merge($common, ['id' => 2, 'categorie_id' => 2, 'designation_en' => 'Notebook', 'designation_fr' => 'Livre de notes', 'description_en' => 'Fictional notebook for local storefront testing.', 'description_fr' => 'Carnet fictif pour les essais locaux de la boutique.', 'prix' => '2500.00']),
                array_merge($common, ['id' => 3, 'categorie_id' => 3, 'designation_en' => 'Wireless Speaker', 'designation_fr' => 'Sonorisateur sans fil', 'description_en' => 'Fictional wireless speaker for local storefront testing.', 'description_fr' => 'Enceinte fictive pour les essais locaux de la boutique.', 'prix' => '30000.00']),
            ],
        ];
    }
}
