<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\SellerApplication;
use App\Models\SellerStoreProfile;
use Illuminate\Container\Container;
use Illuminate\Database\ConnectionResolver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\MySqlConnection;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use Tests\Support\Stage18NativeFixtures;

require_once dirname(__DIR__).'/Support/Stage18NativeFixtures.php';

/** Installed Eloquent SQL compilation plus the fixture's pure write guard; never PDO or bootstrap. */
final class Stage18NativeFixtureSqlTest extends TestCase
{
    private const TIME = '2026-10-27 01:00:00';
    private int $pdoCalls = 0;

    #[DataProvider('genuineUpdates')]
    public function testActualEloquentTimestampQualificationPassesOnlyTheBoundedFixtureGuard(string $kind): void
    {
        $container = new \ReflectionClass(Container::class);
        $beforeContainer = $container->getStaticPropertyValue('instance'); $beforeEnvironment = getenv();
        [$sql, $bindings] = $this->compiledUpdate($kind);
        $table = $kind === 'profile' ? 'seller_store_profile' : 'seller_application';
        self::assertStringContainsString('`'.$table.'`.`updated_at` = ?', $sql);
        self::assertStringStartsWith('update `'.$table.'` set ', $sql);
        self::assertStringEndsWith(' where `id` = ?', $sql);
        $this->assertAccepted($sql, $bindings);
        $this->assertAccepted(str_replace('`'.$table.'`.`updated_at`', '`updated_at`', $sql), $bindings);
        self::assertSame($beforeContainer, $container->getStaticPropertyValue('instance'));
        self::assertSame($beforeEnvironment, getenv());
        self::assertSame(0, $this->pdoCalls, 'Compilation and the pure fixture guard must never resolve a PDO.');
    }

    public static function genuineUpdates(): iterable
    {
        foreach (['approval', 'rejection', 'suspension', 'profile'] as $kind) { yield $kind => [$kind]; }
    }

    #[DataProvider('forbiddenChanges')]
    public function testQualifiedTimestampCompatibilityDoesNotExpandWriteAuthority(string $case): void
    {
        $kind = str_starts_with($case, 'profile ') ? 'profile' : 'approval';
        [$sql, $bindings] = $this->compiledUpdate($kind);
        $table = $kind === 'profile' ? 'seller_store_profile' : 'seller_application';
        $qualified = '`'.$table.'`.`updated_at`';
        switch ($case) {
            case 'other seller timestamp qualifier':
                $sql = str_replace($qualified, '`seller_store_profile`.`updated_at`', $sql); break;
            case 'profile other seller timestamp qualifier':
                $sql = str_replace($qualified, '`seller_application`.`updated_at`', $sql); break;
            case 'unrelated timestamp qualifier':
                $sql = str_replace($qualified, '`client`.`updated_at`', $sql); break;
            case 'database-qualified timestamp':
                $sql = str_replace($qualified, '`samass_stage16_auth_test`.'.$qualified, $sql); break;
            case 'qualified business status':
                $sql = str_replace('`status` = ?', '`seller_application`.`status` = ?', $sql); break;
            case 'qualified audit identity':
                $sql = str_replace('`reviewed_by` = ?', '`seller_application`.`reviewed_by` = ?', $sql); break;
            case 'profile qualified store field':
                $sql = str_replace('`store_name` = ?', '`seller_store_profile`.`store_name` = ?', $sql); break;
            case 'duplicate bare and qualified timestamp':
                $this->appendAssignment($sql, $bindings, '`updated_at`', self::TIME); break;
            case 'duplicate qualified timestamp':
                $this->appendAssignment($sql, $bindings, $qualified, self::TIME); break;
            case 'timestamp expression':
                $sql = str_replace($qualified.' = ?', $qualified.' = NOW()', $sql); break;
            case 'malformed assignment separator':
                $sql = str_replace(', ', ',', $sql); break;
            case 'trailing statement':
                $sql .= '; update `client` set `roles` = 9'; break;
            case 'qualified row predicate':
                $sql = str_replace('where `id` = ?', 'where `seller_application`.`id` = ?', $sql); break;
            case 'alternate row predicate':
                $sql = str_replace('where `id` = ?', 'where `client_id` = ?', $sql); break;
            case 'literal row predicate':
                $sql = str_replace('where `id` = ?', 'where `id` = 71', $sql); break;
            case 'unrelated update table':
                $sql = str_replace('update `seller_application`', 'update `user`', $sql); break;
            case 'database-qualified update table':
                $sql = str_replace('update `seller_application`', 'update `samass_stage16_auth_test`.`seller_application`', $sql); break;
            case 'missing binding':
                array_pop($bindings); break;
            case 'extra binding':
                $bindings[] = 71; break;
            case 'foreign application row':
                $bindings[array_key_last($bindings)] = 73; break;
            case 'noncanonical application row':
                $bindings[array_key_last($bindings)] = '071'; break;
            case 'profile foreign row':
                $bindings[array_key_last($bindings)] = 83; break;
            case 'foreign reviewer identity':
                $bindings[array_search(31, $bindings, true)] = 32; break;
            case 'unapproved pending transition':
                $bindings[array_search('approved', $bindings, true)] = 'pending'; break;
            case 'invented reactivation transition':
                $bindings[array_search('approved', $bindings, true)] = 'reactivated'; break;
            case 'forged application owner field':
                $this->appendAssignment($sql, $bindings, '`client_id`', 12); break;
            case 'forged nonempty approval rejection reason':
                $this->appendAssignment($sql, $bindings, '`rejection_reason`', 'Fictional forged reason'); break;
            case 'profile forged application owner field':
                $this->appendAssignment($sql, $bindings, '`seller_application_id`', 72); break;
            case 'invalid updated timestamp':
                // Eloquent appends its qualified timestamp immediately before the row predicate.
                $bindings[count($bindings) - 2] = 'not-a-timestamp'; break;
            default:
                self::fail('Unknown source-only denial case.');
        }
        try {
            $this->guard()->invoke($this->fixture(), $sql, $bindings);
            self::fail('Expanded SQL or write authority must remain rejected.');
        } catch (LogicException) {
            self::assertSame(0, $this->pdoCalls, 'Rejected SQL must never resolve a PDO.');
        }
    }

    public static function forbiddenChanges(): iterable
    {
        foreach (['other seller timestamp qualifier', 'profile other seller timestamp qualifier', 'unrelated timestamp qualifier',
            'database-qualified timestamp', 'qualified business status', 'qualified audit identity', 'profile qualified store field',
            'duplicate bare and qualified timestamp', 'duplicate qualified timestamp', 'timestamp expression',
            'malformed assignment separator', 'trailing statement', 'qualified row predicate', 'alternate row predicate',
            'literal row predicate', 'unrelated update table', 'database-qualified update table', 'missing binding', 'extra binding',
            'foreign application row', 'noncanonical application row', 'profile foreign row', 'foreign reviewer identity',
            'unapproved pending transition', 'invented reactivation transition', 'forged application owner field',
            'forged nonempty approval rejection reason', 'profile forged application owner field', 'invalid updated timestamp'] as $case) {
            yield $case => [$case];
        }
    }

    /** Real installed Eloquent Builder and MySqlGrammar stop synchronously before PDO resolution. */
    private function compiledUpdate(string $kind): array
    {
        $connection = $this->inertConnection(); $captured = null;
        $connection->beforeExecuting(static function (string $sql, array $bindings) use (&$captured): never {
            $captured = [$sql, $bindings];
            throw new Stage18SqlCaptured;
        });
        $resolver = new ConnectionResolver(['stage18-source' => $connection]);
        $resolver->setDefaultConnection('stage18-source');
        $previousResolver = Model::getConnectionResolver();
        Model::setConnectionResolver($resolver);
        try {
            $model = $kind === 'profile' ? new SellerStoreProfile : new SellerApplication;
            $model->setConnection('stage18-source');
            $values = match ($kind) {
                'approval' => ['status' => 'approved', 'reviewed_by' => 31, 'reviewed_at' => self::TIME, 'updated_at' => self::TIME],
                'rejection' => ['status' => 'rejected', 'reviewed_by' => 31, 'reviewed_at' => self::TIME,
                    'rejection_reason' => 'Fictional source-only rejection', 'updated_at' => self::TIME],
                'suspension' => ['status' => 'suspended', 'suspended_by' => 31, 'suspended_at' => self::TIME,
                    'suspension_reason' => 'Fictional source-only suspension', 'updated_at' => self::TIME],
                'profile' => ['store_name' => 'Fictional source-only store', 'description' => 'Fictional presentation', 'updated_at' => self::TIME],
                default => throw new LogicException('Only known source-only update cases are permitted.'),
            };
            try {
                $model->newModelQuery()->where('id', $kind === 'profile' ? 81 : 71)->update($values);
                self::fail('Inert update capture must stop before execution.');
            } catch (Stage18SqlCaptured) {
                self::assertIsArray($captured);
                self::assertSame(0, $this->pdoCalls);

                return $captured;
            }
        } finally {
            $previousResolver === null ? Model::unsetConnectionResolver() : Model::setConnectionResolver($previousResolver);
        }
    }

    private function inertConnection(): MySqlConnection
    {
        return new MySqlConnection(function (): never {
            ++$this->pdoCalls;
            throw new LogicException('No native PDO is permitted in this source-only regression.');
        }, 'synthetic-stage18', '', ['name' => 'stage18-source', 'driver' => 'mysql']);
    }

    private function fixture(): Stage18NativeFixtures
    {
        $next = $expected = $hashes = [];
        foreach (Stage18NativeFixtures::TABLES as $table) {
            $next[$table] = $table === 'client_password_reset_tokens' ? null : 1;
            $hashes[$table] = hash('sha256', '[]');
        }
        $next['client'] = 11; $next['user'] = 31; $next['seller_application'] = 71; $next['seller_store_profile'] = 81;
        $expected = $next; $expected['client'] += 4; ++$expected['user'];
        $expected['seller_application'] += 2; $expected['seller_store_profile'] += 2;
        $plan = ['baseline_record_sha256' => $hashes, 'next_ids' => $next,
            'ids' => ['client_a' => 11, 'client_b' => 12, 'client_unverified' => 13, 'client_suspended' => 14, 'administrator' => 31],
            'expected_next_ids' => $expected];

        // Syntactic synthetic bcrypt metadata only; never a login credential or real hash.
        return new Stage18NativeFixtures($this->inertConnection(), $plan, '$2y$12$'.str_repeat('A', 53));
    }

    private function guard(): ReflectionMethod
    {
        return new ReflectionMethod(Stage18NativeFixtures::class, 'assertOnboardingWrite');
    }

    private function assertAccepted(string $sql, array $bindings): void
    {
        self::assertNull($this->guard()->invoke($this->fixture(), $sql, $bindings));
    }

    private function appendAssignment(string &$sql, array &$bindings, string $field, mixed $value): void
    {
        $id = array_pop($bindings); $bindings[] = $value; $bindings[] = $id;
        $sql = str_replace(' where `id` = ?', ', '.$field.' = ? where `id` = ?', $sql);
    }
}

/** Internal inert SQL capture signal, deliberately thrown before Connection requests its PDO. */
final class Stage18SqlCaptured extends \RuntimeException {}
