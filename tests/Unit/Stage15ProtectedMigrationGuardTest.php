<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Support\Stage15ProtectedMigrationGuard as Guard;

require_once dirname(__DIR__).'/Support/Stage15ProtectedMigrationGuard.php';

/** Synthetic manifests only. No secrets, archives, application or native access. */
final class Stage15CFixtures
{
    public const ROOT = 'C:/Users/Nana Kwadwo/Documents/Marketplace';
    public const CHECKPOINT = 'c4c1ee59413e10fdd96614b6418668af0324610a';
    public const FILES = [
        '2026_10_23_000007_create_role_table.php' => ['role', '414b126f1e5b83d076926143b19dfad36aca0b7b5b44355b80a9165c2414b65d'],
        '2026_10_23_000008_create_vue_table.php' => ['vue', '3e731350b35084d14d8c0fe6edd8a8202dc0630386835f7ae4cc6a08bf163ddd'],
        '2026_10_23_000009_create_type_permission_table.php' => ['type_permission', '924816b555fb1cc762898871fb890f4f0de656e0e9c71ed01106d5eb595ebfff'],
        '2026_10_23_000010_create_user_table.php' => ['user', 'efc4a1933284e679dbb270334b5d4e330572b8db004dcd7ba4658d01f6b92ed0'],
        '2026_10_23_000011_create_commande_table.php' => ['commande', '4c735831dce5567678d4bf3293d21646ec4b1189461faae6633377d135aaf988'],
        '2026_10_23_000012_create_ligne_commande_table.php' => ['ligne_commande', '95da8c07325ae1e4e6b7a6e72e85bc4a9e8501632473275274e0ab27d1615cb0'],
        '2026_10_23_000013_create_transaction_table.php' => ['transaction', '8e7fccefb0167aa439c7b11aac454dab63236ddede3e02aebcc800a1cec156f3'],
        '2026_10_23_000014_create_permission_table.php' => ['permission', '9dc243bb5b7ce53f8fee0ee30ffa3424b0c9ac816778f4e68b9e6bc8cfd54c5e'],
        '2026_10_23_000015_create_ligne_permission_table.php' => ['ligne_permission', '70d488de1a46fb17f5cc9bc4a6b858a26ccec90ce786b83fab8d3b75b3bfe4d9'],
    ];

    public static function approval(int $index = 0): array
    {
        return [
            'approval_id' => 'synthetic-source-only-approval', 'checkpoint' => self::CHECKPOINT,
            'root' => self::ROOT, 'host' => '127.0.0.1', 'port' => 3306, 'hostname' => 'King',
            'server_version' => '10.4.32-MariaDB', 'database' => 'samassmarketdb',
            'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci',
            'migration' => array_keys(self::FILES)[$index], 'operations' => Guard::operations(),
            'backup_manifest_sha256' => '1a62011b650b879d32d88248440db9bfd3911bdbc7c9c80041255a4209ede183',
            'maintenance_reference' => 'synthetic-maintenance', 'inspection_reference' => 'synthetic-live-observer',
        ];
    }

    public static function workspace(): array
    {
        $hashes = $paths = [];
        foreach (self::FILES as $file => [, $hash]) {
            $hashes[$file] = $hash;
            $paths[$file] = self::ROOT.'/database/migrations/'.$file;
        }
        return ['root' => self::ROOT, 'head' => self::CHECKPOINT, 'branch' => 'main',
            'php_version' => '8.4.27', 'laravel_version' => '13.38.0', 'cached_config' => false,
            'hashes' => $hashes, 'paths' => $paths];
    }

    public static function environment(): array { return ['STAGE15C_MODE' => 'pure']; }

    public static function guard(int $index = 0): Guard
    {
        return new Guard(self::approval($index), self::environment(), self::workspace());
    }

    public static function identity(bool $strict = true): array
    {
        return ['host' => '127.0.0.1', 'port' => 3306, 'hostname' => 'King',
            'version' => '10.4.32-MariaDB', 'db' => 'samassmarketdb', 'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci', 'account' => 'samass_stage15_migrator@127.0.0.1',
            'active_role' => null, 'sql_mode' => $strict
                ? 'STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'
                : 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION'];
    }

    public static function grants(): array
    {
        $subject = '`samass_stage15_migrator`@`127.0.0.1`';
        $grants = ['GRANT USAGE ON *.* TO '.$subject];
        foreach (self::FILES as [$table]) {
            $grants[] = 'GRANT '.($table === 'role' ? 'CREATE' : 'CREATE, ALTER').' ON `samassmarketdb`.`'.$table.'` TO '.$subject;
        }
        $grants[] = 'GRANT SELECT, INSERT ON `samassmarketdb`.`migrations` TO '.$subject;
        return $grants;
    }

    public static function ledger(int $completed = 0): array
    {
        $names = ['information', 'categorie', 'client', 'produit', 'seller', 'similaire', ...array_column(self::FILES, 0)];
        $rows = [];
        foreach (array_slice($names, 0, 6 + $completed) as $i => $table) {
            $rows[] = ['id' => $i + 1, 'migration' => sprintf('2026_10_23_%06d_create_%s_table', $i + 1, $table), 'batch' => $i + 1];
        }
        return $rows;
    }

    public static function originalSix(): array
    {
        return Guard::ORIGINAL_BASELINE;
    }

    public static function inspection(int $tablesCompleted = 0, ?int $ledgerCompleted = null): array
    {
        $tables = ['categorie', 'client', 'information', 'migrations', 'produit', 'seller', 'similaire',
            ...array_slice(array_column(self::FILES, 0), 0, $tablesCompleted)];
        sort($tables);
        $metadata = [];
        foreach (array_slice(array_column(self::FILES, 0), 0, $tablesCompleted) as $table) {
            $metadata[$table] = ['engine' => 'InnoDB', 'collation' => 'utf8mb4_unicode_ci', ...Guard::definitions()[$table]];
        }
        return ['reference' => 'synthetic-live-observer', 'checkpoint' => self::CHECKPOINT,
            'database' => 'samassmarketdb', 'inventory' => $tables,
            'ledger' => self::ledger($ledgerCompleted ?? $tablesCompleted), 'original_six' => self::originalSix(),
            'ledger_metadata' => Guard::expectedLedgerMetadata($ledgerCompleted ?? $tablesCompleted),
            'metadata' => $metadata, 'empty_tables' => array_slice(array_column(self::FILES, 0), 0, $tablesCompleted),
            'no_extra_objects' => true];
    }
}

final class Stage15ProtectedMigrationGuardTest extends TestCase
{
    public static function blocked(callable $call): RuntimeException
    {
        try { $call(); self::fail('Unsafe protected operation was accepted.'); }
        catch (RuntimeException $error) {
            self::assertStringStartsWith('Stage 15C blocked:', $error->getMessage());
            self::assertStringNotContainsString('SYNTHETIC_PRIVATE_FAILURE', $error->getMessage());
            self::assertNull($error->getPrevious());
            return $error;
        }
    }

    public function testPinnedWorkspaceFilesAndNineOneFileBatchesAreExact(): void
    {
        self::assertSame(Stage15CFixtures::CHECKPOINT, Guard::CHECKPOINT);
        self::assertCount(9, Guard::MIGRATIONS);
        foreach (Stage15CFixtures::FILES as $file => [$table, $sha]) {
            self::assertSame(['table' => $table, 'sha256' => $sha], Guard::MIGRATIONS[$file]);
        }
        foreach (range(0, 8) as $index) {
            $step = Stage15CFixtures::guard($index)->step();
            self::assertSame(array_keys(Stage15CFixtures::FILES)[$index], $step['filename']);
            self::assertSame(array_column(Stage15CFixtures::FILES, 0)[$index], $step['table']);
            self::assertSame($index, $step['index']);
            self::assertSame(7 + $index, $step['batch']);
            Stage15CFixtures::guard($index)->assertLedger(Stage15CFixtures::ledger($index), $index);
        }
    }

    public function testPinnedFilesStillMatchActualSourceWithoutLoadingAnyMigration(): void
    {
        $before = get_included_files();
        foreach (Stage15CFixtures::FILES as $name => [, $digest]) {
            $path = dirname(__DIR__, 2).'/database/migrations/'.$name;
            self::assertFileExists($path);
            self::assertSame($digest, hash_file('sha256', $path));
            self::assertNotContains(realpath($path), array_map('realpath', get_included_files()));
        }
        self::assertSame($before, get_included_files());
    }

    public function testOfflineDefinitionsMatchIndependentApprovedSchemaMatrix(): void
    {
        foreach (Stage15MigrationDefinitionTest::definitions() as [$table, $columns, $indexes]) {
            $actual = Guard::definitions()[$table];
            $normalized = [];
            foreach ($actual['columns'] as $name => [$type, $arguments, $nullable]) {
                $normalized[$name] = [strtolower($type), array_map(static fn (mixed $value): mixed => $value === true ? 'true' : $value, $arguments), $nullable];
            }
            self::assertSame($columns, $normalized, $table.' must retain approved type, width, order, precision, signedness and nullability.');
            self::assertSame($indexes, $actual['indexes'], $table.' index membership and inner-column order.');
        }
    }

    public static function unsafeApprovals(): iterable
    {
        $approval = Stage15CFixtures::approval();
        foreach (['root' => Stage15CFixtures::ROOT.'/other', 'checkpoint' => str_repeat('b', 40),
            'host' => 'localhost', 'port' => 3307, 'hostname' => 'other', 'server_version' => '10.4.33-MariaDB',
            'database' => 'samass_stage15_rehearsal', 'charset' => 'latin1', 'collation' => 'utf8mb4_general_ci',
            'migration' => '../2026_10_23_000007_create_role_table.php', 'backup_manifest_sha256' => 'invalid',
            'approval_id' => '', 'maintenance_reference' => '', 'inspection_reference' => ''] as $key => $value) {
            yield 'wrong '.$key => [array_replace($approval, [$key => $value]), Stage15CFixtures::environment(), Stage15CFixtures::workspace()];
        }
        foreach (array_keys($approval) as $key) {
            $missing = $approval; unset($missing[$key]);
            yield 'missing '.$key => [$missing, Stage15CFixtures::environment(), Stage15CFixtures::workspace()];
            yield 'nonscalar '.$key => [array_replace($approval, [$key => ['SYNTHETIC_PRIVATE_FAILURE']]), Stage15CFixtures::environment(), Stage15CFixtures::workspace()];
        }
        yield 'extra account override' => [$approval + ['username' => 'root'], Stage15CFixtures::environment(), Stage15CFixtures::workspace()];
        yield 'additional destructive operation' => [array_replace($approval, ['operations' => [...Guard::operations(), 'drop']]), Stage15CFixtures::environment(), Stage15CFixtures::workspace()];
        yield 'missing operation' => [array_replace($approval, ['operations' => []]), Stage15CFixtures::environment(), Stage15CFixtures::workspace()];
    }

    public static function unsafeEnvironmentAndWorkspace(): iterable
    {
        foreach (['DB_URL', 'DATABASE_URL', 'MYSQL_HOST', 'DB_HOST', 'DB_DATABASE', 'DB_CONNECTION', 'DB_PASSWORD', 'APP_CONFIG_CACHE', 'STAGE15C_OTHER', '__conflict'] as $key) {
            yield 'unsafe env '.$key => [Stage15CFixtures::approval(), Stage15CFixtures::environment() + [$key => 'SYNTHETIC_PRIVATE_FAILURE'], Stage15CFixtures::workspace()];
        }
        foreach (['STAGE15C_MODE' => 'danger-full-access', 'STAGE15C_MIGRATOR_USERNAME' => 'root'] as $key => $value) {
            yield 'wrong env '.$key => [Stage15CFixtures::approval(), array_replace(Stage15CFixtures::environment(), [$key => $value]), Stage15CFixtures::workspace()];
        }
        foreach (['root' => Stage15CFixtures::ROOT.'/other', 'head' => str_repeat('c', 40), 'branch' => 'other',
            'php_version' => '8.3.0', 'laravel_version' => '12.0.0', 'cached_config' => true] as $key => $value) {
            yield 'workspace '.$key => [Stage15CFixtures::approval(), Stage15CFixtures::environment(), array_replace(Stage15CFixtures::workspace(), [$key => $value])];
        }
        foreach (['hashes', 'paths'] as $key) {
            $workspace = Stage15CFixtures::workspace(); array_pop($workspace[$key]);
            yield 'missing source '.$key => [Stage15CFixtures::approval(), Stage15CFixtures::environment(), $workspace];
            $workspace = Stage15CFixtures::workspace(); $workspace[$key][array_key_first($workspace[$key])] = 'SYNTHETIC_PRIVATE_FAILURE';
            yield 'changed source '.$key => [Stage15CFixtures::approval(), Stage15CFixtures::environment(), $workspace];
        }
    }

    #[DataProvider('unsafeApprovals')]
    #[DataProvider('unsafeEnvironmentAndWorkspace')]
    public function testMalformedInputsFailBeforeConnectorInspectorExecutionOrStore(array $approval, array $environment, array $workspace): void
    {
        $effects = [];
        self::blocked(function () use ($approval, $environment, $workspace, &$effects): void {
            new Guard($approval, $environment, $workspace);
            $effects[] = 'would construct command';
        });
        self::assertSame([], $effects);
        self::assertFalse(class_exists(\Illuminate\Foundation\Application::class, false));
    }

    public static function unsafeIdentities(): iterable
    {
        foreach (['host' => 'localhost', 'port' => 3307, 'hostname' => 'Other', 'version' => '10.4.31-MariaDB',
            'db' => 'samass_stage15_restore', 'charset' => 'latin1', 'collation' => 'utf8mb4_general_ci',
            'account' => 'root@127.0.0.1', 'active_role' => 'administrator', 'sql_mode' => '',
            'sql_mode_extra' => Stage15CFixtures::identity()['sql_mode'].',ANSI_QUOTES'] as $key => $value) {
            if ($key === 'sql_mode_extra') { $key = 'sql_mode'; }
            yield $key.' '.(string) $value => [array_replace(Stage15CFixtures::identity(), [$key => $value]), Stage15CFixtures::grants()];
        }
        foreach (['account', 'active_role', 'hostname', 'sql_mode'] as $key) {
            $identity = Stage15CFixtures::identity(); unset($identity[$key]);
            yield 'missing '.$key => [$identity, Stage15CFixtures::grants()];
        }
    }

    public static function unsafeGrants(): iterable
    {
        $grants = Stage15CFixtures::grants();
        $subject = '`samass_stage15_migrator`@`127.0.0.1`';
        foreach (['GRANT ALL PRIVILEGES ON *.* TO '.$subject,
            'GRANT SELECT ON `samassmarketdb`.* TO '.$subject,
            'GRANT CREATE ON `unrelated`.`role` TO '.$subject,
            'GRANT INSERT ON `samassmarketdb`.`produit` TO '.$subject,
            'GRANT SELECT ON `samassmarketdb`.`role` TO '.$subject,
            'GRANT DROP ON `samassmarketdb`.`role` TO '.$subject,
            'GRANT DELETE ON `samassmarketdb`.`migrations` TO '.$subject,
            'GRANT `admin` TO '.$subject, 'GRANT PROXY ON `root`@`localhost` TO '.$subject,
            'GRANT CREATE ON `samassmarketdb`.`role` TO '.$subject.' WITH GRANT OPTION'] as $index => $extra) {
            yield 'extra privilege '.$index => [Stage15CFixtures::identity(), [...$grants, $extra]];
        }
        $missing = $grants; array_pop($missing);
        yield 'missing ledger scope' => [Stage15CFixtures::identity(), $missing];
        yield 'duplicate scope' => [Stage15CFixtures::identity(), [...$grants, $grants[1]]];
        yield 'localhost fallback' => [Stage15CFixtures::identity(), str_replace('`127.0.0.1`', '`localhost`', $grants)];
        yield 'wrong identity' => [Stage15CFixtures::identity(), str_replace('samass_stage15_migrator', 'root', $grants)];
        yield 'unknown syntax' => [Stage15CFixtures::identity(), ['SYNTHETIC_PRIVATE_FAILURE']];
    }

    #[DataProvider('unsafeIdentities')]
    #[DataProvider('unsafeGrants')]
    public function testUnexpectedEffectiveIdentityOrGrantsAreRejected(array $identity, array $grants): void
    {
        self::blocked(fn () => Stage15CFixtures::guard()->assertIdentity($identity, $grants));
    }

    #[DataProvider('unsafeIdentities')]
    public function testIndependentlyObservedExecutionIdentityUsesTheSamePinnedTargetAndStrictRules(array $identity, array $unusedGrants): void
    {
        self::blocked(fn () => Stage15CFixtures::guard()->assertTargetIdentity($identity));
    }

    public function testCorrectIdentityRequiresStrictOnlyAfterInitializationAndAcceptsSemanticModeOrder(): void
    {
        $guard = Stage15CFixtures::guard();
        $guard->assertIdentity(Stage15CFixtures::identity(false), Stage15CFixtures::grants(), false);
        $identity = Stage15CFixtures::identity();
        $identity['sql_mode'] = implode(',', array_reverse(explode(',', $identity['sql_mode'])));
        $guard->assertIdentity($identity, array_reverse(Stage15CFixtures::grants()));
        self::assertTrue(true);
    }

    public static function missingApprovedCredentials(): iterable
    {
        foreach ([[], ['STAGE15C_MIGRATOR_USERNAME' => 'samass_stage15_migrator'],
            ['STAGE15C_MIGRATOR_PASSWORD' => 'synthetic-source-only'],
            ['STAGE15C_MIGRATOR_USERNAME' => 'root', 'STAGE15C_MIGRATOR_PASSWORD' => 'synthetic-source-only'],
            ['STAGE15C_MIGRATOR_USERNAME' => 'samass_stage15_migrator', 'STAGE15C_MIGRATOR_PASSWORD' => ''],
            ['STAGE15C_MIGRATOR_USERNAME' => 'samass_stage15_migrator', 'STAGE15C_MIGRATOR_PASSWORD' => ['SYNTHETIC_PRIVATE_FAILURE']]] as $index => $credentials) {
            yield 'invalid approved credential envelope '.$index => [['STAGE15C_MODE' => 'approved-protected'] + $credentials];
        }
    }

    #[DataProvider('missingApprovedCredentials')]
    public function testApprovedModeRequiresExactPrivateCredentialEnvelopeBeforeAnyCommand(array $environment): void
    {
        self::blocked(fn () => new Guard(Stage15CFixtures::approval(), $environment, Stage15CFixtures::workspace()));
    }

    public static function invalidLedgers(): iterable
    {
        $ledger = Stage15CFixtures::ledger();
        foreach (['id' => 99, 'batch' => 7, 'migration' => 'unrelated', 'extra' => 'SYNTHETIC_PRIVATE_FAILURE'] as $key => $value) {
            $rows = $ledger; $rows[0][$key] = $value;
            yield $key => [$rows];
        }
        yield 'missing' => [array_slice($ledger, 1)];
        yield 'duplicate' => [[...$ledger, $ledger[0]]];
        yield 'wrong order' => [array_reverse($ledger)];
        yield 'already complete' => [Stage15CFixtures::ledger(1)];
        $rows = $ledger; $rows[0]['id'] = '1';
        yield 'untyped id' => [$rows];
    }

    #[DataProvider('invalidLedgers')]
    public function testLedgerMustMatchExactExpectedPrefix(array $ledger): void
    {
        self::blocked(fn () => Stage15CFixtures::guard()->assertLedger($ledger, 0));
    }

    public function testPathsCannotSelectScaffoldOriginalMigrationTraversalOrOtherDirectory(): void
    {
        $guard = Stage15CFixtures::guard();
        $expected = Stage15CFixtures::ROOT.'/database/migrations/'.array_key_first(Stage15CFixtures::FILES);
        $guard->assertPath($expected);
        foreach (['database/migrations', $expected.';DROP', $expected.'/../other.php',
            Stage15CFixtures::ROOT.'/database/migrations/2026_10_23_000001_create_information_table.php',
            Stage15CFixtures::ROOT.'/database/migrations/0001_01_01_000000_create_users_table.php',
            Stage15CFixtures::ROOT.'/database/migrations/'.array_keys(Stage15CFixtures::FILES)[1]] as $path) {
            self::blocked(fn () => $guard->assertPath($path));
        }
    }

    public function testOnlyExactOrderedCompiledStatementsAndPreparedLedgerBindingsAreAllowed(): void
    {
        foreach (range(0, 8) as $index) {
            $guard = Stage15CFixtures::guard($index);
            foreach ($guard->expectedStatements() as $sequence => $statement) {
                $guard->assertStatement($statement, $sequence === count($guard->expectedStatements()) - 1 ? $guard->ledgerBindings() : [], $sequence);
            }
        }
        $guard = Stage15CFixtures::guard();
        foreach (['DROP TABLE `role`', 'DELETE FROM `migrations`', 'INSERT INTO `produit` VALUES (?)',
            'SET GLOBAL sql_mode = ""', 'USE other', 'CREATE TABLE `offre` (`id` int)',
            'SELECT * FROM `role`', 'SHOW CREATE TABLE `role`', 'SELECT TABLE_ROWS FROM information_schema.TABLES',
            $guard->expectedStatements()[0].'; DROP TABLE `client`'] as $sql) {
            self::blocked(fn () => $guard->assertStatement($sql, [], 0));
        }
    }

    public function testIndependentInspectionAcceptsEachCompletePrefixAndPreLedgerDdlPhase(): void
    {
        foreach (range(0, 9) as $completed) {
            $guard = Stage15CFixtures::guard(min($completed, 8));
            self::assertSame(Stage15CFixtures::originalSix(), $guard->assertInspection(Stage15CFixtures::inspection($completed), $completed, $completed));
            self::assertCount(7 + $completed, Guard::expectedInventory($completed));
            self::assertSame(Stage15CFixtures::ledger($completed), Guard::expectedLedger($completed));
            if ($completed > 0) {
                self::assertSame(Stage15CFixtures::originalSix(), $guard->assertInspection(
                    Stage15CFixtures::inspection($completed, $completed - 1), $completed, $completed - 1, Stage15CFixtures::originalSix(),
                ));
            }
        }
    }

    public static function invalidInspections(): iterable
    {
        $evidence = Stage15CFixtures::inspection(7);
        foreach (['reference' => 'another-observer', 'checkpoint' => str_repeat('b', 40), 'database' => 'other',
            'no_extra_objects' => false, 'inventory' => ['categorie', 'client', 'information', 'migrations', 'produit', 'seller', 'similaire'],
            'empty_tables' => [], 'metadata' => [], 'original_six' => [], 'ledger' => Stage15CFixtures::ledger(6)] as $key => $value) {
            yield 'wrong '.$key => [array_replace($evidence, [$key => $value])];
        }
        foreach (array_keys($evidence) as $key) {
            $copy = $evidence; unset($copy[$key]); yield 'missing '.$key => [$copy];
        }
        $copy = $evidence; $copy['inventory'][] = 'offre'; yield 'unexpected extra table' => [$copy];
        $copy = $evidence; $copy['inventory'] = array_reverse($copy['inventory']); yield 'unordered inventory' => [$copy];
        $copy = $evidence; $copy['original_six']['categorie']['count'] = 4; yield 'original count drift' => [$copy];
        $copy = $evidence; $copy['original_six']['client']['schema_sha256'] = 'bad'; yield 'invalid digest' => [$copy];
        $copy = $evidence; $copy['original_six']['produit']['schema_sha256'] = str_repeat('b', 64); yield 'original schema counter drift' => [$copy];
        $copy = $evidence; $copy['original_six']['produit']['rows_sha256'] = str_repeat('c', 64); yield 'original ordered record drift' => [$copy];
        $copy = $evidence; $copy['ledger_metadata'] = []; yield 'ledger schema missing' => [$copy];
        $copy = $evidence; $copy['ledger_metadata']['columns']['id'] = 'int(11) NOT NULL AUTO_INCREMENT'; yield 'ledger signed ID drift' => [$copy];
        $copy = $evidence; $copy['ledger_metadata']['columns']['batch'] = 'int(11) DEFAULT NULL'; yield 'ledger batch nullability drift' => [$copy];
        $copy = $evidence; $copy['ledger_metadata']['columns']['migration'] = 'varchar(100) NOT NULL'; yield 'ledger migration width drift' => [$copy];
        $copy = $evidence; $copy['ledger_metadata']['defaults']['batch'] = 1; yield 'ledger default drift' => [$copy];
        $copy = $evidence; $copy['ledger_metadata']['primary'] = ['migration']; yield 'ledger primary drift' => [$copy];
        $copy = $evidence; $copy['ledger_metadata']['indexes']['batch_index'] = ['batch']; yield 'ledger extra index' => [$copy];
        $copy = $evidence; $copy['ledger_metadata']['auto_increment']['next'] = 15; yield 'ledger counter drift despite correct rows' => [$copy];
        $copy = $evidence; $copy['ledger_metadata']['engine'] = 'MyISAM'; yield 'ledger engine drift' => [$copy];
        $copy = $evidence; $copy['ledger_metadata']['checks'] = ['unapproved']; yield 'ledger new constraint' => [$copy];
        $copy = $evidence; $copy['metadata']['transaction']['engine'] = 'MyISAM'; yield 'wrong engine' => [$copy];
        $copy = $evidence; $copy['metadata']['transaction']['collation'] = 'utf8mb4_general_ci'; yield 'wrong collation' => [$copy];
        $copy = $evidence; $copy['metadata']['transaction']['columns']['montant'] = ['decimal', [10, 2], true]; yield 'money precision drift' => [$copy];
        $copy = $evidence; $copy['metadata']['transaction']['columns']['email'] = ['string', [100], true]; yield 'width drift' => [$copy];
        $copy = $evidence; $copy['metadata']['transaction']['columns']['stripe_id'] = ['integer', [], true]; yield 'provider ID type drift' => [$copy];
        $copy = $evidence; $copy['metadata']['transaction']['columns']['client_id'][2] = false; yield 'nullability drift' => [$copy];
        $copy = $evidence; $copy['metadata']['commande']['indexes'][0] = ['etat', 'client_id']; yield 'composite order drift' => [$copy];
        $copy = $evidence; $copy['metadata']['commande']['constraints'] = ['foreign']; yield 'new unapproved constraint' => [$copy];
        $copy = $evidence; $copy['metadata']['transaction']['estimated_rows'] = 0; yield 'estimates are not live empty proof' => [$copy];
        yield 'arbitrary untrusted field' => [$evidence + ['approval_json_is_live_inspection' => true]];
    }

    public function testLedgerMetadataKeepsAcceptedUnsignedIdAndOnlyItsCounterAdvances(): void
    {
        $baseline = Guard::expectedLedgerMetadata(0);
        self::assertSame(['id' => 'int(10) unsigned NOT NULL AUTO_INCREMENT', 'migration' => 'varchar(255) NOT NULL',
            'batch' => 'int(11) NOT NULL'], $baseline['columns']);
        self::assertSame(['id'], $baseline['primary']);
        self::assertSame(['PRIMARY' => ['id']], $baseline['unique_indexes']);
        foreach (range(0, 9) as $completed) {
            $expected = $baseline;
            $expected['auto_increment']['next'] = 7 + $completed;
            self::assertSame($expected, Guard::expectedLedgerMetadata($completed));
        }
    }

    #[DataProvider('invalidInspections')]
    public function testIndependentInspectionRejectsMissingVisibilityMetadataOrPreservationProof(array $evidence): void
    {
        self::blocked(fn () => Stage15CFixtures::guard(6)->assertInspection($evidence, 7, 7, Stage15CFixtures::originalSix()));
    }

    public function testBackupSevenTableVisibilityCannotAttestNewTablesOrCompleteSourceInventory(): void
    {
        $guard = Stage15CFixtures::guard();
        $readerVisible = Stage15CFixtures::inspection();
        self::blocked(fn () => $guard->assertInspection($readerVisible, 1, 0));
        $falseProof = Stage15CFixtures::inspection(1, 0);
        $falseProof['empty_tables'] = ['role' => 0];
        self::blocked(fn () => $guard->assertInspection($falseProof, 1, 0));
        self::blocked(fn () => $guard->assertIdentity(Stage15CFixtures::identity(), [
            'GRANT SELECT ON `samassmarketdb`.* TO `samass_stage15_backup`@`127.0.0.1`',
        ]));
    }

    public function testStatementPositionAndLedgerBindingsCannotBeChanged(): void
    {
        $guard = Stage15CFixtures::guard(4);
        $statements = $guard->expectedStatements();
        self::blocked(fn () => $guard->assertStatement($statements[0], [], 1));
        self::blocked(fn () => $guard->assertStatement($statements[1], [], 0));
        $last = count($statements) - 1;
        foreach ([[], ['wrong-path', 11], [$guard->ledgerBindings()[0], 7], [$guard->ledgerBindings()[0], '11'], [...$guard->ledgerBindings(), 'extra']] as $bindings) {
            self::blocked(fn () => $guard->assertStatement($statements[$last], $bindings, $last));
        }
        self::blocked(fn () => $guard->assertStatement($statements[$last], $guard->ledgerBindings(), $last + 1));
        $guard->assertRead('select `migration` from `migrations` order by `batch` asc, `migration` asc', []);
        $guard->assertRead('select max(`batch`) as aggregate from `migrations`', []);
        foreach (['select * from `role`', 'show create table `role`', 'select count(*) from `migrations`', 'select * from `client`'] as $sql) {
            self::blocked(fn () => $guard->assertRead($sql, []));
        }
    }

    public function testExpectedDdlHasOnlyOneCreateAndTheFifteenApprovedIndexStatements(): void
    {
        $creates = $alters = 0;
        foreach (range(0, 8) as $index) {
            $guard = Stage15CFixtures::guard($index);
            $statements = $guard->expectedStatements();
            foreach (array_slice($statements, 0, -1) as $offset => $sql) {
                self::assertMatchesRegularExpression('/^(?:create table|alter table) `'.preg_quote($guard->step()['table'], '/').'` /', $sql);
                self::assertStringNotContainsString(';', $sql);
                if ($offset === 0) { ++$creates; self::assertStringStartsWith('create table ', $sql); }
                else { ++$alters; self::assertMatchesRegularExpression('/^alter table .* add index /', $sql); }
            }
            self::assertSame('insert into `migrations` (`migration`, `batch`) values (?, ?)', end($statements));
        }
        self::assertSame(9, $creates);
        self::assertSame(15, $alters);
    }
}
