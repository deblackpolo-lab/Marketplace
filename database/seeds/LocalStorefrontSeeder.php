<?php

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Explicit, one-time fixtures for an empty local storefront schema only.
 * Not registered in DatabaseSeeder. No accounts, passwords, or payment data.
 */
final class LocalStorefrontSeeder extends Seeder
{
    public function run(): void
    {
        // Reject unsafe destinations before opening a database connection.
        if (!app()->environment('local')) {
            throw new RuntimeException('Local storefront fixtures require APP_ENV=local.');
        }

        $connectionName = config('database.default');
        $settings = config('database.connections.'.$connectionName);

        if (!is_array($settings)
            || !in_array($settings['driver'] ?? null, ['mysql', 'mariadb'], true)
            || ($settings['database'] ?? null) !== 'samassmarketdb'
            || !in_array($settings['host'] ?? null, ['127.0.0.1', 'localhost', '::1'], true)
            || (string) ($settings['port'] ?? '') !== '3306'
            || !empty($settings['url'])
            || !empty($settings['unix_socket'])
            || !empty($settings['prefix'])
            || array_key_exists('read', $settings)
            || array_key_exists('write', $settings)) {
            throw new RuntimeException('Fixtures require the approved loopback samassmarketdb connection on port 3306, without URL or replica overrides.');
        }

        $connection = DB::connection($connectionName);
        $selectedDatabase = $connection->selectOne('SELECT DATABASE() AS database_name');

        if (($selectedDatabase->database_name ?? null) !== 'samassmarketdb'
            || $connection->getTablePrefix() !== '') {
            throw new RuntimeException('The active database is not the approved local fixture destination.');
        }

        $tables = ['information', 'categorie', 'client', 'produit', 'seller'];

        foreach ($tables as $table) {
            if (!$connection->getSchemaBuilder()->hasTable($table)) {
                throw new RuntimeException('Apply the five storefront migrations before running fixtures.');
            }

            $metadata = $connection->selectOne(
                'SELECT ENGINE AS engine FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?',
                ['samassmarketdb', $table]
            );

            if (strtoupper($metadata->engine ?? '') !== 'INNODB') {
                throw new RuntimeException('All five storefront tables must use InnoDB for atomic fixtures.');
            }
        }

        $connection->transaction(function () use ($connection, $tables): void {
            foreach ($tables as $table) {
                if ($connection->table($table)->exists()) {
                    throw new RuntimeException('Fixtures require all five storefront tables to be empty; existing records will not be overwritten.');
                }
            }

            // Fixed primary keys also prevent concurrent fixture runs from
            // duplicating records: a conflicting insert aborts the transaction.
            $connection->table('information')->insert([
                'id' => 1,
                'adresse' => 'Fictional local demonstration marketplace',
                'telephone1' => null,
                'telephone2' => null,
                'email' => 'storefront@example.test',
                'slogan' => 'Samass Market local demonstration / Démonstration locale',
                'nom_logo' => null,
                'logo' => null,
            ]);

            $connection->table('categorie')->insert([
                ['id' => 1, 'libelle_fr' => 'Sacs', 'libelle_en' => 'Bags', 'image_categorie' => null],
                ['id' => 2, 'libelle_fr' => 'Papeterie', 'libelle_en' => 'Stationery', 'image_categorie' => null],
                ['id' => 3, 'libelle_fr' => 'Électronique', 'libelle_en' => 'Electronics', 'image_categorie' => null],
            ]);

            $date = now()->toDateString();
            $common = [
                'image_produit' => null,
                'nom_image_produit' => null,
                'fou_id' => null,
                'client_id' => null,
                'etat_pub' => 'Publié',
                'dispo' => 'Oui',
                'etat_dispo' => 'Vente',
                'dateent' => $date,
                'statent' => 'Nouveau',
            ];

            $connection->table('produit')->insert([
                array_merge($common, [
                    'id' => 1,
                    'categorie_id' => 1,
                    'designation_en' => 'Canvas Bag',
                    'designation_fr' => 'Cabas en toile',
                    'description_en' => 'Fictional canvas bag for local storefront testing.',
                    'description_fr' => 'Cabas fictif pour les essais locaux de la boutique.',
                    'prix' => '15000.00',
                ]),
                array_merge($common, [
                    'id' => 2,
                    'categorie_id' => 2,
                    'designation_en' => 'Notebook',
                    'designation_fr' => 'Livre de notes',
                    'description_en' => 'Fictional notebook for local storefront testing.',
                    'description_fr' => 'Carnet fictif pour les essais locaux de la boutique.',
                    'prix' => '2500.00',
                ]),
                array_merge($common, [
                    'id' => 3,
                    'categorie_id' => 3,
                    'designation_en' => 'Wireless Speaker',
                    'designation_fr' => 'Sonorisateur sans fil',
                    'description_en' => 'Fictional wireless speaker for local storefront testing.',
                    'description_fr' => 'Enceinte fictive pour les essais locaux de la boutique.',
                    'prix' => '30000.00',
                ]),
            ]);

            // Public guest pages allow nullable owners. Leave client and seller
            // empty: no login-capable vendor or invented sales history is needed.
            // Images stay NULL; no external URLs or additional files are required.
        });
    }
}
