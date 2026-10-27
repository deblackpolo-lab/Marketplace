<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Policies\ClientPolicy;
use App\Support\Stage18NativeProfile;
use Illuminate\Database\Connection;
use Illuminate\Database\Events\TransactionCommitting;
use LogicException;
use PDO;

/** Five fictional identities and two owned applications, always inside one outer transaction. */
final class Stage18NativeFixtures
{
    public const TABLES = ['categorie', 'client', 'client_password_reset_tokens', 'commande', 'information',
        'ligne_commande', 'ligne_permission', 'migrations', 'permission', 'produit', 'role', 'seller',
        'seller_application', 'seller_store_profile', 'similaire', 'transaction', 'type_permission', 'user', 'vue'];

    private ?PDO $pdo = null;
    private bool $started = false;
    private bool $consumed = false;
    private string $phase = 'unstarted';
    private array $seedHashes = [];
    private ?array $identityRevocation = null;

    public function __construct(private readonly Connection $connection, #[\SensitiveParameter] private readonly array $plan,
        #[\SensitiveParameter] private readonly string $passwordHash)
    {
        $hashInfo = password_get_info($passwordHash);
        if (array_keys($plan) !== ['baseline_record_sha256', 'next_ids', 'ids', 'expected_next_ids']
            || ($hashInfo['algoName'] ?? null) !== 'bcrypt' || ($hashInfo['options']['cost'] ?? null) !== 12) {
            throw new LogicException('Exact private native fixture plan and maintained hash required.');
        }
        foreach (['baseline_record_sha256', 'next_ids', 'expected_next_ids'] as $key) {
            if (!is_array($plan[$key] ?? null)) { throw new LogicException('Complete nineteen-table fixture baseline required.'); }
            $names = array_keys($plan[$key]); sort($names);
            if ($names !== self::TABLES) { throw new LogicException('Complete nineteen-table fixture baseline required.'); }
        }
        foreach ($plan['baseline_record_sha256'] as $hash) {
            if (!is_string($hash) || !preg_match('/\A[a-f0-9]{64}\z/D', $hash)) {
                throw new LogicException('Private typed record fingerprints required.');
            }
        }
        if (!is_array($plan['ids'] ?? null)) { throw new LogicException('Exact fictional identifiers required.'); }
        $groups = ['client' => ['client_a', 'client_b', 'client_unverified', 'client_suspended'], 'user' => ['administrator']];
        $expectedNames = [];
        foreach (self::TABLES as $table) {
            $next = $plan['next_ids'][$table];
            if ($table === 'client_password_reset_tokens') {
                if ($next !== null || $plan['expected_next_ids'][$table] !== null) {
                    throw new LogicException('The token table has no identity counter.');
                }
                continue;
            }
            if (!is_int($next) || ClientPolicy::identifier($next) === null) {
                throw new LogicException('Canonical positive native counters required.');
            }
            foreach ($groups[$table] ?? [] as $offset => $name) {
                $expectedNames[] = $name;
                if (($plan['ids'][$name] ?? null) !== $next + $offset || ClientPolicy::identifier($plan['ids'][$name]) === null) {
                    throw new LogicException('Only declared contiguous fictional identities are permitted.');
                }
            }
            $advance = in_array($table, ['seller_application', 'seller_store_profile'], true) ? 2 : count($groups[$table] ?? []);
            if ($plan['expected_next_ids'][$table] !== $next + $advance
                || ClientPolicy::identifier($next + $advance) === null) {
                throw new LogicException('Exact monotonic fixture counter advances required.');
            }
        }
        $actualNames = array_keys($plan['ids']); sort($actualNames); sort($expectedNames);
        if ($actualNames !== $expectedNames) { throw new LogicException('Exact fictional identifiers required.'); }
        $empty = hash('sha256', '[]');
        foreach (['seller_application', 'seller_store_profile'] as $table) {
            if ($plan['baseline_record_sha256'][$table] !== $empty) {
                throw new LogicException('New onboarding tables must be empty before fictional acceptance.');
            }
        }
    }

    public function ids(): array { return $this->plan['ids']; }

    public function applicationIds(): array
    {
        return ['application_a' => $this->plan['next_ids']['seller_application'],
            'application_b' => $this->plan['next_ids']['seller_application'] + 1,
            'profile_a' => $this->plan['next_ids']['seller_store_profile'],
            'profile_b' => $this->plan['next_ids']['seller_store_profile'] + 1];
    }

    /** Fictional login names only; passwords remain private process inputs. */
    public function publiccredentials(): array
    {
        return ['client_a' => 'stage18-native-a@example.test', 'client_b' => 'stage18-native-b@example.test',
            'client_unverified' => 'stage18-native-unverified@example.test',
            'client_suspended' => 'stage18-native-suspended@example.test', 'administrator' => 'stage18-native-fictional-admin'];
    }

    public function begin(): void
    {
        if ($this->started || $this->consumed || $this->connection->transactionLevel() !== 0
            || $this->connection->getDatabaseName() !== Stage18NativeProfile::DATABASE
            || $this->connection->getConfig('username') !== Stage18NativeProfile::USER
            || $this->connection->getConfig('host') !== Stage18NativeProfile::HOST
            || (int) $this->connection->getConfig('port') !== Stage18NativeProfile::PORT) {
            throw new LogicException('One fixed-target fixture transaction required.');
        }
        $this->pdo = $this->connection->getPdo();
        if ($this->pdo->inTransaction()) { throw new LogicException('Existing transactions are never adopted.'); }
        $this->connection->disableQueryLog();
        $this->connection->setReconnector(static fn () => throw new LogicException('Fixture reconnection refused.'));
        $this->assertHashes($this->plan['baseline_record_sha256']);
        $this->connection->getEventDispatcher()?->listen(TransactionCommitting::class, function (TransactionCommitting $event): void {
            if ($event->connection === $this->connection && $this->started) {
                throw new LogicException('Committing the fictional outer transaction is prohibited.');
            }
        });
        $this->connection->beginTransaction();
        $this->started = true; $this->phase = 'seed';
        $this->connection->beforeExecuting(function (string $query, array $bindings): void {
            if ($this->phase === 'rolled-back') {
                if ($this->connection->getPdo() !== $this->pdo || $this->connection->transactionLevel() !== 0
                    || $this->pdo->inTransaction() || !$this->isRead($query)) {
                    throw new LogicException('Only record reads may follow verified fixture rollback.');
                }
                return;
            }
            $this->assertTransaction();
            if ($this->isRead($query)) { return; }
            if ($this->phase === 'seed') { $this->assertSeedInsert($query, $bindings); return; }
            if ($this->phase === 'identity-revocation') {
                $revocation = $this->identityRevocation;
                if ($revocation === null || $query !== 'update `'.$revocation['table'].'` set `'.$revocation['field'].'` = ? where `id` = ?'
                    || $bindings !== [$revocation['value'], $revocation['id']]) {
                    throw new LogicException('Only the declared fictional identity revocation is permitted.');
                }
                return;
            }
            if ($this->phase === 'acceptance') { $this->assertOnboardingWrite($query, $bindings); return; }
            throw new LogicException('Unexpected fictional acceptance operation refused.');
        });
        $this->connection->table('client')->insert($this->seedRows('client'));
        $this->connection->table('user')->insert($this->seedRows('user'));
        $this->phase = 'acceptance';
        $this->seedHashes = $this->recordHashes();
        $this->assertFixtureIntegrity();
    }

    /** Revoke one newly inserted identity inside a native savepoint, restoring only by rollback. */
    public function withIdentityRevocation(string $identity, callable $scenario): mixed
    {
        $this->assertFixtureIntegrity();
        $level = $this->connection->transactionLevel();
        if ($this->phase !== 'acceptance' || $this->identityRevocation !== null || !in_array($level, [1, 2], true)
            || !in_array($identity, ['client_a', 'administrator'], true)) {
            throw new LogicException('Only a bounded fictional identity revocation savepoint is permitted.');
        }
        $revocation = $identity === 'client_a'
            ? ['table' => 'client', 'field' => 'auth_status', 'value' => 'suspended', 'id' => $this->ids()['client_a']]
            : ['table' => 'user', 'field' => 'auth_enabled', 'value' => false, 'id' => $this->ids()['administrator']];
        $beforeHashes = $this->recordHashes(); $seedHashes = $this->seedHashes;
        $expectedRows = $this->connection->table($revocation['table'])->orderBy('id')->get()
            ->map(static fn ($row): array => (array) $row)->all();
        $matched = 0;
        foreach ($expectedRows as &$row) {
            if (ClientPolicy::identifier($row['id'] ?? null) === (string) $revocation['id']) {
                ++$matched;
                $row[$revocation['field']] = $identity === 'client_a' ? 'suspended' : (is_int($row[$revocation['field']]) ? 0 : '0');
            }
        }
        unset($row);
        if ($matched !== 1) { throw new LogicException('The exact newly inserted fictional identity is required.'); }
        $this->connection->beginTransaction();
        $this->identityRevocation = $revocation; $this->phase = 'identity-revocation';
        try {
            if ($this->connection->table($revocation['table'])->where('id', $revocation['id'])
                ->update([$revocation['field'] => $revocation['value']]) !== 1) {
                throw new LogicException('The bounded fictional identity revocation did not change one row.');
            }
            $expectedHash = hash('sha256', json_encode($expectedRows, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            if (($this->recordHashes()[$revocation['table']] ?? null) !== $expectedHash) {
                throw new LogicException('Identity revocation changed records outside its one fictional field.');
            }
            $this->seedHashes[$revocation['table']] = $expectedHash; $this->phase = 'acceptance';
            $this->assertFixtureIntegrity();

            return $scenario();
        } finally {
            $this->connection->rollBack($level);
            $this->seedHashes = $seedHashes; $this->identityRevocation = null; $this->phase = 'acceptance';
            $this->assertFixtureIntegrity();
            if ($this->connection->transactionLevel() !== $level || $this->recordHashes() !== $beforeHashes) {
                throw new LogicException('Native identity-revocation savepoint did not restore exact prior records.');
            }
        }
    }

    /** Verify old records plus the exact two application/profile ownership chains after each request. */
    public function assertFixtureIntegrity(): void
    {
        $this->assertTransaction();
        $actual = $this->recordHashes();
        foreach (self::TABLES as $table) {
            if (!in_array($table, ['seller_application', 'seller_store_profile'], true)
                && ($actual[$table] ?? null) !== ($this->seedHashes[$table] ?? null)) {
                throw new LogicException('Pre-existing or fictional identity records changed unexpectedly.');
            }
        }
        $applications = $this->connection->table('seller_application')->orderBy('id')->get()->map(static fn ($row): array => (array) $row)->all();
        $profiles = $this->connection->table('seller_store_profile')->orderBy('id')->get()->map(static fn ($row): array => (array) $row)->all();
        if (count($applications) > 2 || count($profiles) !== count($applications)) {
            throw new LogicException('Only paired fictional applications and profiles are permitted.');
        }
        $ids = $this->ids(); $owned = $this->applicationIds();
        foreach ($applications as $offset => $row) {
            $label = $offset === 0 ? 'a' : 'b'; $profile = $profiles[$offset];
            if (ClientPolicy::identifier($row['id'] ?? null) !== (string) $owned['application_'.$label]
                || ClientPolicy::identifier($row['client_id'] ?? null) !== (string) $ids['client_'.$label]
                || ClientPolicy::identifier($profile['id'] ?? null) !== (string) $owned['profile_'.$label]
                || ClientPolicy::identifier($profile['seller_application_id'] ?? null) !== (string) $owned['application_'.$label]) {
                throw new LogicException('Fictional application/profile ownership drifted.');
            }
            $status = $row['status'] ?? null;
            if (!in_array($status, ['pending', 'approved', 'rejected', 'suspended'], true)) {
                throw new LogicException('Unexpected native application state.');
            }
            $review = ['reviewed_by', 'reviewed_at', 'rejection_reason'];
            $suspension = ['suspended_by', 'suspended_at', 'suspension_reason'];
            if ($status === 'pending') {
                foreach (array_merge($review, $suspension) as $field) {
                    if ($row[$field] !== null) { throw new LogicException('Pending native audit metadata changed.'); }
                }
                continue;
            }
            if (ClientPolicy::identifier($row['reviewed_by'] ?? null) !== (string) $ids['administrator']
                || !self::timestamp($row['reviewed_at'] ?? null)
                || ($status === 'rejected' ? !self::reason($row['rejection_reason'] ?? null) : $row['rejection_reason'] !== null)) {
                throw new LogicException('Native review audit metadata is inconsistent.');
            }
            if ($status === 'suspended') {
                if (ClientPolicy::identifier($row['suspended_by'] ?? null) !== (string) $ids['administrator']
                    || !self::timestamp($row['suspended_at'] ?? null) || !self::reason($row['suspension_reason'] ?? null)) {
                    throw new LogicException('Native suspension audit metadata is inconsistent.');
                }
            } else {
                foreach ($suspension as $field) {
                    if ($row[$field] !== null) { throw new LogicException('Unexpected native suspension metadata.'); }
                }
            }
        }
    }

    public function rollbackAndVerify(): array
    {
        $this->assertTransaction();
        // Roll back the approved outer transaction, including any unfinished test savepoint.
        $this->connection->rollBack(0);
        $this->started = false; $this->consumed = true; $this->phase = 'rolled-back';
        if ($this->connection->transactionLevel() !== 0 || $this->pdo->inTransaction()) {
            throw new LogicException('Native fixture rollback did not finish.');
        }
        $this->assertHashes($this->plan['baseline_record_sha256']);

        return ['status' => 'ROLLBACK_VERIFIED', 'tables' => 19, 'fictional_identity_rows' => 5,
            'application_rows' => 2, 'profile_rows' => 2, 'committed' => false,
            'record_baseline_equal' => true, 'counter_reset_performed' => false];
    }

    /** Same ordered, typed PDO-row JSON algorithm used by the independently captured private plan. */
    public function recordHashes(): array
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

    private function assertTransaction(): void
    {
        if (!$this->started || !in_array($this->connection->transactionLevel(), [1, 2, 3], true)
            || $this->connection->getPdo() !== $this->pdo || !$this->pdo->inTransaction()) {
            throw new LogicException('The scoped outer transaction or native PDO changed.');
        }
    }

    private function assertHashes(#[\SensitiveParameter] array $expected): void
    {
        $actual = $this->recordHashes(); ksort($actual); ksort($expected);
        if ($actual !== $expected) { throw new LogicException('Private native record fingerprints differ; retain evidence.'); }
    }

    private function isRead(string $query): bool
    {
        return preg_match('/\A(?:select|show)\s/iD', $query) === 1
            && !preg_match('/(?:samassmarketdb|samassmarket_dev_v2|;)/i', $query);
    }

    private function seedRows(string $table): array
    {
        $i = $this->ids(); $names = $this->publiccredentials();
        if ($table === 'user') {
            return [['id' => $i['administrator'], 'login' => $names['administrator'], 'nom_user' => 'STAGE18 FICTIONAL REVIEWER',
                'password' => $this->passwordHash, 'auth_enabled' => true, 'role' => null]];
        }
        $base = ['nom' => 'Fictional', 'password' => $this->passwordHash, 'profil' => 'Client', 'roles' => 1,
            'email_verified_at' => '2026-10-27 01:00:00', 'auth_status' => 'active'];

        return [array_replace($base, ['id' => $i['client_a'], 'prenom' => 'STAGE18 OWNER A', 'email' => $names['client_a']]),
            array_replace($base, ['id' => $i['client_b'], 'prenom' => 'STAGE18 OWNER B PRIVATE', 'email' => $names['client_b']]),
            array_replace($base, ['id' => $i['client_unverified'], 'prenom' => 'STAGE18 UNVERIFIED', 'email' => $names['client_unverified'],
                'email_verified_at' => null, 'auth_status' => 'pending']),
            array_replace($base, ['id' => $i['client_suspended'], 'prenom' => 'STAGE18 SUSPENDED', 'email' => $names['client_suspended'],
                'auth_status' => 'suspended'])];
    }

    private function assertSeedInsert(string $query, #[\SensitiveParameter] array $bindings): void
    {
        $insert = $this->parseInsert($query, $bindings);
        if (!in_array($insert['table'], ['client', 'user'], true)) { throw new LogicException('Only declared identity seed inserts are permitted.'); }
        $expected = $this->seedRows($insert['table']);
        foreach ($expected as &$row) { ksort($row); } unset($row);
        foreach ($insert['rows'] as &$row) { ksort($row); } unset($row);
        if ($insert['rows'] !== $expected) { throw new LogicException('Identity seed differs from its exact private plan.'); }
    }

    private function assertOnboardingWrite(string $query, #[\SensitiveParameter] array $bindings): void
    {
        $owned = $this->applicationIds(); $ids = $this->ids();
        if (str_starts_with($query, 'insert into ')) {
            $insert = $this->parseInsert($query, $bindings);
            if (count($insert['rows']) !== 1) { throw new LogicException('Only one native onboarding insert is permitted at a time.'); }
            $row = $insert['rows'][0];
            if ($insert['table'] === 'seller_application') {
                $expected = ['client_id', 'status', 'reviewed_by', 'reviewed_at', 'rejection_reason',
                    'suspended_by', 'suspended_at', 'suspension_reason', 'created_at', 'updated_at'];
                $this->assertKeys($row, $expected);
                if (!in_array(ClientPolicy::identifier($row['client_id']), [(string) $ids['client_a'], (string) $ids['client_b']], true)
                    || $row['status'] !== 'pending' || !self::timestamp($row['created_at']) || !self::timestamp($row['updated_at'])) {
                    throw new LogicException('Only eligible fictional pending application inserts are permitted.');
                }
                foreach (['reviewed_by', 'reviewed_at', 'rejection_reason', 'suspended_by', 'suspended_at', 'suspension_reason'] as $field) {
                    if ($row[$field] !== null) { throw new LogicException('New native application audit metadata must be empty.'); }
                }
                return;
            }
            if ($insert['table'] === 'seller_store_profile') {
                $this->assertKeys($row, ['seller_application_id', 'store_name', 'description', 'created_at', 'updated_at']);
                if (!in_array(ClientPolicy::identifier($row['seller_application_id']), [(string) $owned['application_a'], (string) $owned['application_b']], true)
                    || !is_string($row['store_name']) || mb_strlen($row['store_name']) > 150
                    || !self::timestamp($row['created_at']) || !self::timestamp($row['updated_at'])) {
                    throw new LogicException('Only linked fictional profile inserts are permitted.');
                }
                return;
            }
            throw new LogicException('Only onboarding-table inserts are permitted during acceptance.');
        }
        if (!preg_match('/\Aupdate `(seller_application|seller_store_profile)` set (.+) where `id` = \?\z/D', $query, $match)) {
            throw new LogicException('Only exact owned onboarding updates are permitted.');
        }
        $columns = [];
        foreach (explode(', ', $match[2]) as $assignment) {
            if (preg_match('/\A`([a-z_]+)` = \?\z/D', $assignment, $column)) {
                $columns[] = $column[1];
            } elseif (preg_match('/\A`(seller_application|seller_store_profile)`\.`updated_at` = \?\z/D', $assignment, $column)
                && $column[1] === $match[1]) {
                // Eloquent qualifies its timestamp even when all business fields are bare.
                $columns[] = 'updated_at';
            } else {
                throw new LogicException('Only bare fields and the same-table Eloquent timestamp are permitted.');
            }
        }
        if (count($bindings) !== count($columns) + 1 || count(array_unique($columns)) !== count($columns)) {
            throw new LogicException('Unexpected native update shape.');
        }
        $id = ClientPolicy::identifier(array_pop($bindings)); $row = array_combine($columns, $bindings);
        $permitted = $match[1] === 'seller_application' ? [$owned['application_a'], $owned['application_b']] : [$owned['profile_a'], $owned['profile_b']];
        if (!in_array($id, array_map('strval', $permitted), true)
            || (array_key_exists('updated_at', $row) && !self::timestamp($row['updated_at']))) {
            throw new LogicException('Only declared fictional row identifiers may be updated.');
        }
        if ($match[1] === 'seller_store_profile') {
            $keys = array_keys($row); sort($keys);
            if (array_diff($keys, ['description', 'store_name', 'updated_at']) !== []
                || (!array_key_exists('store_name', $row) && !array_key_exists('description', $row))) {
                throw new LogicException('Only fictional store presentation fields may change.');
            }
            return;
        }
        if (in_array($row['status'] ?? null, ['approved', 'rejected'], true)) {
            $expected = ['status', 'reviewed_by', 'reviewed_at'];
            if ($row['status'] === 'rejected' || array_key_exists('rejection_reason', $row)) { $expected[] = 'rejection_reason'; }
            if (array_key_exists('updated_at', $row)) { $expected[] = 'updated_at'; }
            $this->assertKeys($row, $expected);
            if (ClientPolicy::identifier($row['reviewed_by']) !== (string) $ids['administrator'] || !self::timestamp($row['reviewed_at'])
                || ($row['status'] === 'approved' ? ($row['rejection_reason'] ?? null) !== null : !self::reason($row['rejection_reason']))) {
                throw new LogicException('Only server-audited fictional review updates are permitted.');
            }
            return;
        }
        if (($row['status'] ?? null) === 'suspended') {
            $expected = ['status', 'suspended_by', 'suspended_at', 'suspension_reason'];
            if (array_key_exists('updated_at', $row)) { $expected[] = 'updated_at'; }
            $this->assertKeys($row, $expected);
            if (ClientPolicy::identifier($row['suspended_by']) !== (string) $ids['administrator']
                || !self::timestamp($row['suspended_at']) || !self::reason($row['suspension_reason'])) {
                throw new LogicException('Only server-audited fictional suspension updates are permitted.');
            }
            return;
        }
        throw new LogicException('Unapproved native status transition write refused.');
    }

    private function parseInsert(string $query, #[\SensitiveParameter] array $bindings): array
    {
        if (!preg_match('/\Ainsert into `([a-z_]+)` \((`[a-z_]+`(?:, `[a-z_]+`)*)\) values (.+)\z/D', $query, $match)
            || !preg_match('/\A\(\?(?:, \?)*\)(?:, \(\?(?:, \?)*\))*\z/D', $match[3])) {
            throw new LogicException('Only bound standard Laravel inserts are permitted.');
        }
        $columns = array_map(static fn (string $column): string => trim($column, '`'), explode(', ', $match[2]));
        if (count(array_unique($columns)) !== count($columns) || count($bindings) === 0 || count($bindings) % count($columns) !== 0) {
            throw new LogicException('Unexpected native insert shape.');
        }
        $rows = array_map(static fn (array $values): array => array_combine($columns, $values), array_chunk($bindings, count($columns)));

        return ['table' => $match[1], 'rows' => $rows];
    }

    private function assertKeys(array $row, array $expected): void
    {
        $actual = array_keys($row); sort($actual); sort($expected);
        if ($actual !== $expected) { throw new LogicException('Unexpected fictional field projection.'); }
    }

    private static function timestamp(mixed $value): bool
    {
        if (!is_string($value)) { return false; }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value);

        return $date !== false && $date->format('Y-m-d H:i:s') === $value;
    }

    private static function reason(mixed $value): bool
    {
        return is_string($value) && trim($value) !== '' && mb_strlen($value) <= 1000;
    }
}
