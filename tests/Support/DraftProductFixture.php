<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Models\Administrator;
use App\Models\Client;
use App\Models\SellerApplication;
use App\Models\SellerStoreProfile;
use App\Policies\SellerApplicationPolicy;
use App\Policies\SellerStoreProfilePolicy;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\DatabaseTransactionsManager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Filesystem\FilesystemManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Mockery;

/** Existing test container + actual Eloquent/SQLite transactions, no retained database connection. */
final class DraftProductFixture
{
    public Stage16AuthFixtures $base;
    public Capsule $capsule;
    public string $directory;
    public array $logs = [];

    public function __construct()
    {
        if (!defined('SAMASS_DRAFT_SQLITE_ONLY') || SAMASS_DRAFT_SQLITE_ONLY !== true || \PDO::getAvailableDrivers() !== ['sqlite']) {
            throw new \RuntimeException('Use the dedicated SQLite-only draft test bootstrap.');
        }
        $this->base = new Stage16AuthFixtures;
        $this->directory = str_replace('\\', '/', sys_get_temp_dir()).'/samass-draft-tests-'.bin2hex(random_bytes(12));
        mkdir($this->directory, 0700);
        $this->base->app['config']->set('filesystems.disks.draft_products', [
            'driver' => 'local', 'root' => $this->directory, 'visibility' => 'private', 'throw' => true, 'serve' => false,
        ]);
        Storage::swap(new FilesystemManager($this->base->app));
        $logger = Mockery::mock(\Psr\Log\LoggerInterface::class);
        foreach (['info', 'critical'] as $level) {
            $logger->shouldReceive($level)->andReturnUsing(function ($message, array $context = []) use ($level): void {
                $this->logs[] = compact('level', 'message', 'context');
            });
        }
        Log::swap($logger);
        $this->capsule = new Capsule($this->base->app);
        $this->capsule->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true]);
        $this->capsule->setEventDispatcher($this->base->app['events']);
        $this->capsule->bootEloquent();
        DB::swap($this->capsule->getDatabaseManager());
        $connection = $this->capsule->getConnection();
        // Existing migration022 explicitly uses ascii_bin for canonical ASCII UUIDs.
        // SQLite needs this test-only binary comparator; it does not emulate MariaDB collation/locking.
        $connection->getPdo()->sqliteCreateCollation('ascii_bin', strcmp(...));
        $connection->getPdo()->sqliteCreateFunction('regexp', static fn ($pattern, $value): int =>
            preg_match('~'.$pattern.'~u', (string) $value) === 1 ? 1 : 0);
        $connection->setTransactionManager(new DatabaseTransactionsManager);
        Schema::swap($connection->getSchemaBuilder());
        foreach (['2026_10_23_000002_create_categorie_table', '2026_10_23_000003_create_client_table',
            '2026_10_23_000004_create_produit_table', '2026_10_23_000005_create_seller_table', '2026_10_23_000010_create_user_table',
            '2026_10_24_000016_add_client_authentication_fields', '2026_10_24_000017_add_administrator_authentication_fields',
            '2026_10_25_000019_create_seller_application_table', '2026_10_25_000020_create_seller_store_profile_table',
            '2026_11_09_000021_create_seller_product_table', '2026_11_09_000022_create_product_stock_movement_table',
            '2026_11_28_000023_add_private_draft_product_support'] as $migration) {
            (require dirname(__DIR__, 2).'/database/migrations/'.$migration.'.php')->up();
        }
        $this->base->app['config']->set('seller', ['onboarding_enabled' => true, 'activation_enabled' => true, 'reviewer_ids' => [31]]);
        $this->base->app['config']->set('seller_products', array_replace(require dirname(__DIR__, 2).'/config/seller_products.php', [
            'enabled' => true, 'drafts_enabled' => true, 'stock_adjustments_enabled' => true, 'stock_adjuster_client_ids' => [11, 22],
            'stock_unit' => 'whole_units', 'admin_review_enabled' => true, 'product_reviewer_admin_ids' => [31],
        ]));
        Gate::policy(SellerApplication::class, SellerApplicationPolicy::class);
        Gate::policy(SellerStoreProfile::class, SellerStoreProfilePolicy::class);
        DB::table('user')->insert(['id' => 31, 'login' => 'fictional-reviewer', 'auth_enabled' => 1]);
        foreach ([11, 22] as $id) {
            DB::table('client')->insert(Stage18SellerFixtures::client(['id' => $id, 'email' => 'fictional'.$id.'@example.test'])->getAttributes());
            DB::table('seller_application')->insert(['id' => $id, 'client_id' => $id, 'status' => 'approved',
                'reviewed_by' => 31, 'reviewed_at' => '2026-11-28 00:00:00', 'created_at' => '2026-11-28 00:00:00', 'updated_at' => '2026-11-28 00:00:00']);
            DB::table('seller_store_profile')->insert(['id' => $id, 'seller_application_id' => $id,
                'store_name' => 'Fictional store '.$id, 'created_at' => '2026-11-28 00:00:00', 'updated_at' => '2026-11-28 00:00:00']);
        }
        DB::table('categorie')->insert(['id' => 1, 'libelle_en' => 'Fictional category', 'libelle_fr' => 'Catégorie fictive']);
    }

    public function client(int $id = 11): Client { return Client::query()->findOrFail($id); }
    public function administrator(): Administrator { return Administrator::query()->findOrFail(31); }
    public function input(array $changes = []): array
    {
        return array_replace(['designation_en' => 'Fictional draft', 'designation_fr' => 'Brouillon fictif',
            'description_en' => 'Private test only', 'description_fr' => 'Essai privé uniquement',
            'categorie_id' => '1', 'price_fcfa' => '24900'], $changes);
    }

    public function close(): void
    {
        $this->capsule->getConnection()->disconnect();
        $resolved = str_replace('\\', '/', (string) realpath($this->directory));
        $prefix = str_replace('\\', '/', (string) realpath(sys_get_temp_dir())).'/samass-draft-tests-';
        if (!str_starts_with($resolved, $prefix) || !preg_match('/\A[a-f0-9]{24}\z/D', substr($resolved, strlen($prefix)))) {
            throw new \RuntimeException('Test-directory cleanup rejected');
        }
        (new Filesystem)->deleteDirectory($resolved);
        Model::clearBootedModels();
        $this->base->close();
        Mockery::close();
    }
}
