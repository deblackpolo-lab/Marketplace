<?php

declare(strict_types=1);

namespace App\Support;

use RuntimeException;

/** Pure declared backup contracts. No connector, schema discovery, IO or execution authority. */
final class Stage19DatabaseManifest
{
    public const PRE = 'pre19';
    public const POST = 'post21';
    public const TEST_DATABASE = 'samass_stage16_auth_test';
    public const DEVELOPMENT_DATABASE = 'samassmarket_dev_v2';

    // A trailing ? means nullable; ! means NOT NULL. Order is physical column order.
    private const BASE_COLUMNS = [
        'categorie' => ['id'=>'int(11)!','libelle_fr'=>'varchar(255)?','libelle_en'=>'varchar(255)?','image_categorie'=>'varchar(255)?'],
        'client' => ['id'=>'int(11)!','nom'=>'varchar(255)?','prenom'=>'varchar(255)?','password'=>'varchar(255)?','email'=>'varchar(255)?','profil'=>'varchar(255)?','code'=>'varchar(255)?','adresse'=>'varchar(255)?','raison_sociale'=>'varchar(255)?','profile'=>'varchar(100)?','ville'=>'varchar(100)?','pays'=>'varchar(255)?','etat'=>'varchar(100)?','tel'=>'varchar(100)?','roles'=>'int(11)!','photo'=>'varchar(255)?','email_verified_at'=>'timestamp?','auth_status'=>'varchar(20)!'],
        'client_password_reset_tokens' => ['email'=>'varchar(255)!','token'=>'varchar(255)!','created_at'=>'timestamp?'],
        'commande' => ['id'=>'int(11)!','reference'=>'varchar(255)?','client_id'=>'int(11)?','etat'=>'varchar(100)?','etat1'=>'varchar(100)?','datecmde'=>'date?','montant'=>'decimal(18,2)?'],
        'information' => ['id'=>'int(11)!','adresse'=>'varchar(255)?','telephone1'=>'varchar(255)?','telephone2'=>'varchar(255)?','email'=>'varchar(255)?','slogan'=>'text?','nom_logo'=>'varchar(255)?','logo'=>'varchar(255)?'],
        'ligne_commande' => ['id'=>'int(11)!','commande_id'=>'int(11)?','produit_id'=>'int(11)?','client_id'=>'int(11)?','qte'=>'int(11)?','etat'=>'varchar(100)?','somligne'=>'decimal(18,2)?','etat1'=>'varchar(100)?'],
        'ligne_permission' => ['id'=>'int(11)!','permission_id'=>'int(11)?','vue_id'=>'int(11)?','role_id'=>'int(11)?','typepermission_id'=>'int(11)?'],
        'migrations' => ['id'=>'int(10) unsigned!','migration'=>'varchar(255)!','batch'=>'int(11)!'],
        'permission' => ['id'=>'int(11)!','role_id'=>'int(11)?'],
        'produit' => ['id'=>'int(11)!','designation_en'=>'varchar(255)?','image_produit'=>'varchar(255)?','nom_image_produit'=>'varchar(255)?','categorie_id'=>'int(11)?','designation_fr'=>'varchar(255)?','description_fr'=>'text?','description_en'=>'text?','prix'=>'decimal(18,2)?','etat_dispo'=>'varchar(100)?','etat_pub'=>'varchar(100)?','fou_id'=>'int(11)?','client_id'=>'int(11)?','dispo'=>'varchar(100)?','dateent'=>'date?','statent'=>'varchar(100)?'],
        'role' => ['id'=>'int(11)!','lib'=>'varchar(255)?'],
        'seller' => ['id'=>'int(11)!','produit_id'=>'int(11)?','qte_vendu'=>'int(11)?','commande_id'=>'int(11)?'],
        'seller_application' => ['id'=>'int(11)!','client_id'=>'int(11)!','status'=>'varchar(20)!','reviewed_by'=>'int(11)?','reviewed_at'=>'timestamp?','rejection_reason'=>'text?','suspended_by'=>'int(11)?','suspended_at'=>'timestamp?','suspension_reason'=>'text?','created_at'=>'timestamp?','updated_at'=>'timestamp?'],
        'seller_store_profile' => ['id'=>'int(11)!','seller_application_id'=>'int(11)!','store_name'=>'varchar(150)!','description'=>'text?','created_at'=>'timestamp?','updated_at'=>'timestamp?'],
        'similaire' => ['id'=>'int(11)!','produit_id'=>'int(11)?','img'=>'varchar(255)?','typefichier'=>'varchar(100)?'],
        'transaction' => ['id'=>'int(11)!','commande_id'=>'int(11)?','client_id'=>'int(11)?','montant'=>'decimal(18,2)?','datecmde'=>'date?','stripe_id'=>'varchar(255)?','email'=>'varchar(255)?','status'=>'varchar(50)?','nom'=>'varchar(255)?','datepaie'=>'date?','heurepaie'=>'time?','payment'=>'varchar(255)?','paypal_id'=>'varchar(255)?','fichier_preuve'=>'text?','zelle_id'=>'varchar(255)?','tel'=>'varchar(100)?','tx_reference'=>'varchar(255)?','message'=>'text?','updated_at'=>'datetime?'],
        'type_permission' => ['id'=>'int(11)!','lib'=>'varchar(255)?'],
        'user' => ['id'=>'int(11)!','login'=>'varchar(255)?','password'=>'varchar(255)?','role'=>'varchar(255)?','nom_user'=>'varchar(255)?','prenom'=>'varchar(255)?','sexe'=>'varchar(255)?','adresse'=>'varchar(255)?','photo'=>'varchar(255)?','tel'=>'varchar(255)?','auth_enabled'=>'tinyint(1)!'],
        'vue' => ['id'=>'int(11)!','lib'=>'varchar(255)?'],
    ];

    private const NEW_COLUMNS = [
        'seller_product' => ['produit_id'=>'int(11)!','seller_store_profile_id'=>'int(11)!','stock_quantity'=>'int(10) unsigned!','created_at'=>'timestamp?','updated_at'=>'timestamp?'],
        'product_stock_movement' => ['id'=>'bigint(20) unsigned!','produit_id'=>'int(11)!','actor_client_id'=>'int(11)!','quantity_before'=>'int(10) unsigned!','delta'=>'int(11)!','quantity_after'=>'int(10) unsigned!','reason'=>'varchar(500)!','idempotency_key'=>'char(36)!','created_at'=>'timestamp!'],
    ];

    private const MIGRATION_HASHES = [
        '2026_10_23_000001_create_information_table.php'=>'56dad80efeda98cc6ed7ef128da80f04cc045fcd9df00849d14540c96302e1c4',
        '2026_10_23_000002_create_categorie_table.php'=>'92bc2a2ae5efa1174ac292811f818c9ceaa71f6aa6b77c84b9713253ac1facea',
        '2026_10_23_000003_create_client_table.php'=>'fd4948a550e860247660ca750860871d57190ced710bc384121b4a1ee69efcae',
        '2026_10_23_000004_create_produit_table.php'=>'d7fd78a0fb71327626f8897e733253bb69f548cef9bfd66efe8a30f5e5b51350',
        '2026_10_23_000005_create_seller_table.php'=>'f784a6a78c8fd4a43365dfdddbbd9edd5dd78126bf94114a084fb34c7de33178',
        '2026_10_23_000006_create_similaire_table.php'=>'1fc3781b73582399a047894c6b5ecb8bc7d7426fc69cfab28ec324da09dbc057',
        '2026_10_23_000007_create_role_table.php'=>'414b126f1e5b83d076926143b19dfad36aca0b7b5b44355b80a9165c2414b65d',
        '2026_10_23_000008_create_vue_table.php'=>'3e731350b35084d14d8c0fe6edd8a8202dc0630386835f7ae4cc6a08bf163ddd',
        '2026_10_23_000009_create_type_permission_table.php'=>'924816b555fb1cc762898871fb890f4f0de656e0e9c71ed01106d5eb595ebfff',
        '2026_10_23_000010_create_user_table.php'=>'efc4a1933284e679dbb270334b5d4e330572b8db004dcd7ba4658d01f6b92ed0',
        '2026_10_23_000011_create_commande_table.php'=>'4c735831dce5567678d4bf3293d21646ec4b1189461faae6633377d135aaf988',
        '2026_10_23_000012_create_ligne_commande_table.php'=>'95da8c07325ae1e4e6b7a6e72e85bc4a9e8501632473275274e0ab27d1615cb0',
        '2026_10_23_000013_create_transaction_table.php'=>'8e7fccefb0167aa439c7b11aac454dab63236ddede3e02aebcc800a1cec156f3',
        '2026_10_23_000014_create_permission_table.php'=>'9dc243bb5b7ce53f8fee0ee30ffa3424b0c9ac816778f4e68b9e6bc8cfd54c5e',
        '2026_10_23_000015_create_ligne_permission_table.php'=>'70d488de1a46fb17f5cc9bc4a6b858a26ccec90ce786b83fab8d3b75b3bfe4d9',
        '2026_10_24_000016_add_client_authentication_fields.php'=>'8a8a21f82aca7e376948ba80ff2ff3754e870db6613e625c91a3a9dabbce8d37',
        '2026_10_24_000017_add_administrator_authentication_fields.php'=>'7cc55746fb1f388865ba728a07e6ed54e41af6422f1572ff704b139307dbb8ce',
        '2026_10_24_000018_create_client_password_reset_tokens_table.php'=>'89ed4565d2867e079ee4b5a1f0527d4ffb9faa888fcdd431ad31b504a983986e',
        '2026_10_25_000019_create_seller_application_table.php'=>'874796420b6a1345f369264be6bbfee4b95b754779ffae708ccc5615ddd936f9',
        '2026_10_25_000020_create_seller_store_profile_table.php'=>'bc30bf33579a3e40034c354b32a75e29c7306b8b07d99b2128f13ff6143cbde6',
        '2026_11_09_000021_create_seller_product_table.php'=>'ea0b6b5d3c02e670470d7a2b6646dc327a9c8387f8275577996cb38ca88e2b8d',
        '2026_11_09_000022_create_product_stock_movement_table.php'=>'3e56ec49327d5e46b04810b6172297d5c527da7a16cdd99bd3eea2606ba10b71',
    ];

    public static function assertTarget(string $database): void
    {
        if (!in_array($database, [self::TEST_DATABASE, self::DEVELOPMENT_DATABASE], true)) { self::deny(); }
    }

    public static function columns(string $stage): array
    {
        self::assertStage($stage);
        $tables = self::BASE_COLUMNS + ($stage === self::POST ? self::NEW_COLUMNS : []);
        ksort($tables, SORT_STRING);
        foreach ($tables as &$columns) {
            foreach ($columns as &$definition) {
                $definition = ['type'=>substr($definition, 0, -1), 'nullable'=>str_ends_with($definition, '?')];
            }
            unset($definition);
        }
        unset($columns);
        return $tables;
    }

    public static function tables(string $stage): array { return array_keys(self::columns($stage)); }

    public static function primaryKeys(string $stage): array
    {
        $keys = array_fill_keys(self::tables($stage), 'id');
        $keys['client_password_reset_tokens'] = 'email';
        if ($stage === self::POST) { $keys['seller_product'] = 'produit_id'; }
        return $keys;
    }

    public static function migrationHashes(string $stage): array
    {
        self::assertStage($stage);
        return array_slice(self::MIGRATION_HASHES, 0, $stage === self::PRE ? 20 : 22, true);
    }

    public static function migrations(string $stage): array
    {
        return array_map(static fn (string $file): string => substr($file, 0, -4), array_keys(self::migrationHashes($stage)));
    }

    public static function totals(string $stage): array
    {
        self::assertStage($stage);
        return $stage === self::PRE
            ? ['tables'=>19,'columns'=>135,'primary_indexes'=>19,'secondary_indexes'=>35,'foreign_keys'=>4,'migrations'=>20]
            : ['tables'=>21,'columns'=>149,'primary_indexes'=>21,'secondary_indexes'=>39,'foreign_keys'=>8,'migrations'=>22];
    }

    private static function assertStage(string $stage): void
    {
        if (!in_array($stage, [self::PRE, self::POST], true)) { self::deny(); }
    }

    private static function deny(): never { throw new RuntimeException('Stage19 readiness manifest rejected.'); }
}
