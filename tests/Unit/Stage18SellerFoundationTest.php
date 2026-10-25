<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\SellerApplication;
use App\Models\SellerStoreProfile;
use App\Policies\SellerApplicationPolicy;
use App\Policies\SellerStoreProfilePolicy;
use App\Services\SellerOnboarding;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\Stage18SellerFixtures as Fixtures;

/** Native policies, validation and Eloquent over synthetic endpoints; no SQL or real seller. */
final class Stage18SellerFoundationTest extends TestCase
{
    private Fixtures $fx;
    private SellerOnboarding $service;
    protected function setUp(): void { $this->fx = new Fixtures; $this->service = new SellerOnboarding; }
    protected function tearDown(): void { $this->fx->close(); }

    public function testPermanentFlagsAreStrictlyDisabledAndReviewerAssignmentEmpty(): void
    {
        $config = require dirname(__DIR__, 2).'/config/seller.php';
        self::assertSame(['onboarding_enabled' => false, 'activation_enabled' => false, 'reviewer_ids' => []], $config);
        foreach ([false, null, 0, 1, 'true', 'false', []] as $flag) {
            $this->fx->base->app['config']->set('seller.onboarding_enabled', $flag);
            self::assertFalse($this->fx->gate->forUser(Fixtures::client())->allows('create', SellerApplication::class));
        }
        self::assertSame([], $this->fx->queries);
    }

    public static function clientStates(): iterable
    {
        yield 'active verified' => ['active', '2026-10-25 01:00:00', true];
        yield 'active unverified' => ['active', null, false];
        yield 'pending verified' => ['pending', '2026-10-25 01:00:00', false];
        yield 'pending unverified' => ['pending', null, false];
        yield 'suspended verified' => ['suspended', '2026-10-25 01:00:00', false];
        yield 'case confused' => ['Active', '2026-10-25 01:00:00', false];
    }

    #[DataProvider('clientStates')]
    public function testOnlyVerifiedActiveClientMayApply(string $status, ?string $verified, bool $expected): void
    {
        $actor = Fixtures::client(['auth_status' => $status, 'email_verified_at' => $verified, 'profil' => 'Vendeur', 'roles' => 999]);
        self::assertSame($expected, $this->fx->gate->forUser($actor)->allows('create', SellerApplication::class));
        self::assertFalse($this->fx->gate->forUser($actor)->allows('view', Fixtures::profile(), Fixtures::application()));
        self::assertSame([], $this->fx->queries);
    }

    public static function invalidIdentifiers(): iterable
    {
        foreach ([null, true, false, 0, -1, 1.0, [], '', '01', '+1', ' 1', '1e0', '2147483648'] as $key => $id) { yield 'id-'.$key => [$id]; }
    }

    #[DataProvider('invalidIdentifiers')]
    public function testMalformedClientReviewerAndRecordIdentifiersNeverGrantAuthority(mixed $id): void
    {
        self::assertFalse((new SellerApplicationPolicy)->create(Fixtures::client(['id' => $id])));
        self::assertFalse(SellerApplicationPolicy::reviewer(Fixtures::administrator(['id' => $id])));
        self::assertFalse((new SellerApplicationPolicy)->view(Fixtures::client(), Fixtures::application(['client_id' => $id])));
        self::assertFalse((new SellerApplicationPolicy)->review(Fixtures::administrator(), Fixtures::application(['id' => $id])));
    }

    public function testReviewerIsExplicitEnabledAdministratorAndNeverLegacyRoleOrClient(): void
    {
        foreach ([null, Fixtures::client(['id' => 31, 'roles' => 999, 'profil' => 'admin']), Fixtures::administrator(['auth_enabled' => false]),
            Fixtures::administrator(['id' => 32, 'role' => 'admin']), (object) ['id' => 31, 'auth_enabled' => true]] as $actor) {
            self::assertFalse(SellerApplicationPolicy::reviewer($actor));
        }
        self::assertTrue(SellerApplicationPolicy::reviewer(Fixtures::administrator()));
        foreach ([[], [32], ['031'], ['31', 'bad'], '31', true] as $allowlist) {
            $this->fx->base->app['config']->set('seller.reviewer_ids', $allowlist);
            self::assertFalse(SellerApplicationPolicy::reviewer(Fixtures::administrator()));
        }
        $this->fx->base->app['config']->set('seller.reviewer_ids', ['31']);
        self::assertTrue(SellerApplicationPolicy::reviewer(Fixtures::administrator()));
    }

    public static function applicationStatuses(): iterable
    {
        foreach (['pending', 'approved', 'rejected', 'suspended', 'unknown', 'Approved'] as $status) { yield $status => [$status]; }
    }

    #[DataProvider('applicationStatuses')]
    public function testSellerAccessNeedsOwnedApprovalAuditAndExplicitActivation(string $status): void
    {
        $application = Fixtures::application(['status' => $status, 'reviewed_by' => 31, 'reviewed_at' => '2026-10-25 02:00:00']);
        $profile = Fixtures::profile();
        $policy = new SellerStoreProfilePolicy;
        self::assertFalse($policy->view(Fixtures::client(), $profile, $application));
        $this->fx->base->app['config']->set('seller.activation_enabled', true);
        self::assertSame($status === 'approved', $policy->view(Fixtures::client(), $profile, $application));
        self::assertSame($status === 'approved', $policy->update(Fixtures::client(), $profile, $application));
        self::assertFalse($policy->view(Fixtures::client(['id' => 22]), $profile, $application));
        self::assertFalse($policy->view(Fixtures::administrator(), $profile, $application));
        self::assertFalse($policy->view(Fixtures::client(), Fixtures::profile(['seller_application_id' => 72]), $application));
        self::assertFalse($policy->view(Fixtures::client(), $profile));
    }

    public static function inconsistentApproval(): iterable
    {
        foreach ([['reviewed_by' => null], ['reviewed_by' => '031'], ['reviewed_at' => null], ['reviewed_at' => '2026-02-30 00:00:00'],
            ['reviewed_at' => 'yesterday'], ['rejection_reason' => 'conflict'], ['suspended_by' => 31],
            ['suspended_at' => '2026-10-25 03:00:00'], ['suspension_reason' => 'suspended']] as $key => $attributes) { yield 'audit-'.$key => [$attributes]; }
    }

    #[DataProvider('inconsistentApproval')]
    public function testInconsistentApprovalMetadataFailsClosed(array $attributes): void
    {
        $application = Fixtures::application(array_replace(['status' => 'approved', 'reviewed_by' => 31,
            'reviewed_at' => '2026-10-25 02:00:00'], $attributes));
        $this->fx->base->app['config']->set('seller.activation_enabled', true);
        self::assertFalse((new SellerStoreProfilePolicy)->view(Fixtures::client(), Fixtures::profile(), $application));
        self::assertFalse((new SellerApplicationPolicy)->suspend(Fixtures::administrator(), $application));
    }

    public function testAllGenericMutationAndDeletionAbilitiesDenyEvenReviewers(): void
    {
        foreach ([Fixtures::client(), Fixtures::administrator()] as $actor) {
            foreach ([Fixtures::application(), Fixtures::profile()] as $record) {
                foreach (['delete', 'restore', 'forceDelete'] as $ability) {
                    self::assertFalse($this->fx->gate->forUser($actor)->allows($ability, $record));
                }
            }
            self::assertFalse($this->fx->gate->forUser($actor)->allows('update', Fixtures::application()));
        }
        foreach ([SellerApplication::class, SellerStoreProfile::class] as $class) {
            self::assertSame(['*'], (new $class)->getGuarded());
            try { (new $class)->fill(['client_id' => 22, 'status' => 'approved']); self::fail('Mass assignment permitted.'); }
            catch (MassAssignmentException) { self::assertTrue(true); }
        }
    }

    public function testSubmissionCreatesOnlyPendingApplicationAndLinkedProfileAtomically(): void
    {
        $application = $this->service->submit(Fixtures::client(), ['store_name' => ' Fictional Shop ', 'description' => ' Only synthetic ']);
        self::assertSame('pending', $application->status);
        self::assertSame(11, $application->client_id);
        self::assertSame('Fictional Shop', $application->profile->store_name);
        self::assertSame('Only synthetic', $application->profile->description);
        self::assertSame($application->getKey(), $application->profile->seller_application_id);
        foreach (['reviewed_by', 'reviewed_at', 'rejection_reason', 'suspended_by', 'suspended_at', 'suspension_reason'] as $field) { self::assertNull($application->$field); }
        self::assertSame(['begin', 'commit'], $this->fx->transactions);
        self::assertCount(1, $this->fx->rows['seller_application']); self::assertCount(1, $this->fx->rows['seller_store_profile']);
        self::assertSame('Client', $this->fx->rows['client'][11]['profil']);
        self::assertStringContainsString('for update', $this->fx->queries[0]['sql']);
        self::assertStringContainsString('for update', $this->fx->queries[1]['sql']);
        self::assertSame(['select', 'select', 'insert', 'insert'], array_column($this->fx->queries, 'operation'));
    }

    public function testProfileFailureRollsBackEntireSyntheticSubmission(): void
    {
        $before = $this->fx->rows;
        $this->fx->failInsertTable = 'seller_store_profile';
        try { $this->service->submit(Fixtures::client(), ['store_name' => 'Fictional']); self::fail('Injected failure ignored.'); }
        catch (\RuntimeException $error) { self::assertSame('Injected synthetic insert failure.', $error->getMessage()); }
        self::assertSame($before, $this->fx->rows);
        self::assertSame(['begin', 'rollback'], $this->fx->transactions);
    }

    public function testDuplicateSubmissionRejectsWithoutOverwritingAnyState(): void
    {
        $this->fx->addApplication(); $before = $this->fx->rows;
        try { $this->service->submit(Fixtures::client(), ['store_name' => 'Replacement']); self::fail('Duplicate accepted.'); }
        catch (HttpException $error) { self::assertSame(409, $error->getStatusCode()); }
        self::assertSame($before, $this->fx->rows); self::assertSame(['begin', 'rollback'], $this->fx->transactions);
        self::assertSame(['select', 'select'], array_column($this->fx->queries, 'operation'));
    }

    public static function privilegedFields(): iterable
    {
        foreach (['id', 'client_id', 'seller_application_id', 'application_id', 'status', 'reviewed_by', 'reviewed_at', 'rejection_reason',
            'suspended_by', 'suspended_at', 'suspension_reason', 'created_at', 'updated_at', 'roles', 'role', 'profil', 'profile',
            'auth_status', 'auth_enabled', 'email_verified_at', 'reviewer_ids', 'decision', 'reason', 'onboarding_enabled', 'activation_enabled'] as $field) { yield $field => [$field]; }
    }

    #[DataProvider('privilegedFields')]
    public function testForgedAuthorityFieldsFailValidationBeforeTransactionOrRead(string $field): void
    {
        try { $this->service->submit(Fixtures::client(), ['store_name' => 'Fictional', $field => 'approved']); self::fail('Forged authority accepted.'); }
        catch (ValidationException $error) { self::assertArrayHasKey($field, $error->errors()); }
        self::assertSame([], $this->fx->queries); self::assertSame([], $this->fx->transactions);
    }

    public static function invalidProfiles(): iterable
    {
        yield 'missing' => [[]]; yield 'empty' => [['store_name' => '']]; yield 'array' => [['store_name' => []]];
        yield 'too long' => [['store_name' => str_repeat('a', 151)]]; yield 'control name' => [['store_name' => "bad\x00name"]];
        yield 'long description' => [['store_name' => 'Fictional', 'description' => str_repeat('x', 2001)]];
        yield 'control description' => [['store_name' => 'Fictional', 'description' => "bad\x01text"]];
    }

    #[DataProvider('invalidProfiles')]
    public function testProfileValidationPrecedesDatabase(array $values): void
    {
        $this->expectException(ValidationException::class);
        try { $this->service->submit(Fixtures::client(), $values); }
        finally { self::assertSame([], $this->fx->queries); self::assertSame([], $this->fx->transactions); }
    }

    public function testOwnStatusUsesFreshClientAndScopedApplicationWithLinkedProfile(): void
    {
        $this->fx->addApplication();
        $application = $this->service->ownApplication(Fixtures::client());
        self::assertSame(71, $application->id); self::assertSame(81, $application->profile->id);
        self::assertSame(['11'], $this->fx->queries[0]['bindings']);
        self::assertSame([11], $this->fx->queries[1]['bindings']);
        self::assertNull($this->service->ownApplication(Fixtures::client(['id' => 22])));
        self::assertSame([], $this->fx->transactions);
    }

    public function testStaleClientSnapshotCannotBypassFreshSuspension(): void
    {
        $this->fx->rows['client'][11]['auth_status'] = 'suspended';
        $this->expectException(AuthorizationException::class);
        try { $this->service->submit(Fixtures::client(), ['store_name' => 'Fictional']); }
        finally { self::assertSame(['begin', 'rollback'], $this->fx->transactions); self::assertCount(1, $this->fx->queries); }
    }

    public function testDisabledOperationsFailBeforeDatabaseEvenForApprovedOwner(): void
    {
        foreach (['ownProfile', 'updateProfile'] as $method) {
            try { $this->service->$method(Fixtures::client(), ['store_name' => 'Fictional']); self::fail('Disabled seller operation accepted.'); }
            catch (HttpException $error) { self::assertSame(403, $error->getStatusCode()); }
        }
        $this->fx->base->app['config']->set('seller.onboarding_enabled', false);
        foreach (['ownApplication', 'submit'] as $method) {
            try { $this->service->$method(Fixtures::client(), ['store_name' => 'Fictional']); self::fail('Disabled onboarding accepted.'); }
            catch (AuthorizationException) { self::assertTrue(true); }
        }
        self::assertSame([], $this->fx->queries); self::assertSame([], $this->fx->transactions);
    }

    public function testApprovedOwnerProfileReadAndUpdateRemainOwnerScoped(): void
    {
        $this->fx->base->app['config']->set('seller.activation_enabled', true);
        $this->fx->addApplication(['status' => 'approved', 'reviewed_by' => 31, 'reviewed_at' => '2026-10-25 02:00:00']);
        self::assertSame(81, $this->service->ownProfile(Fixtures::client())->id);
        $profile = $this->service->updateProfile(Fixtures::client(), ['store_name' => 'Changed Fictional', 'description' => '<script>inert text</script>']);
        self::assertSame('Changed Fictional', $profile->store_name);
        self::assertSame('<script>inert text</script>', $profile->description);
        self::assertSame('approved', $this->fx->rows['seller_application'][71]['status']);
        self::assertSame(['begin', 'commit'], $this->fx->transactions);
        $locked = array_values(array_filter($this->fx->queries, static fn (array $q): bool => str_contains($q['sql'], 'for update')));
        self::assertCount(3, $locked);
        foreach (['client', 'seller_application', 'seller_store_profile'] as $i => $table) { self::assertStringContainsString('from `'.$table.'`', $locked[$i]['sql']); }
        $this->expectException(ModelNotFoundException::class);
        $this->service->ownProfile(Fixtures::client(['id' => 22]));
    }

    public function testTwoApprovedSellersReadAndUpdateOnlyTheirOwnCoexistingProfiles(): void
    {
        $this->fx->base->app['config']->set('seller.activation_enabled', true);
        $audit = ['status' => 'approved', 'reviewed_by' => 31, 'reviewed_at' => '2026-10-25 02:00:00'];
        $this->fx->addApplication($audit, ['store_name' => 'Fictional owner A only marker']);
        $this->fx->addApplication($audit + ['id' => 72, 'client_id' => 22], ['store_name' => 'Fictional owner B only marker']);
        self::assertCount(2, $this->fx->rows['seller_application']);
        self::assertCount(2, $this->fx->rows['seller_store_profile']);
        foreach ([[11, 71, 81, 22, 72, 82, 'A'], [22, 72, 82, 11, 71, 81, 'B']] as [$owner, $applicationId, $profileId, $foreignOwner, $foreignApplication, $foreignProfile, $label]) {
            $actor = Fixtures::client(['id' => $owner]);
            $profile = $this->service->ownProfile($actor);
            self::assertSame($profileId, $profile->id);
            self::assertSame($applicationId, $profile->seller_application_id);
            self::assertSame('Fictional owner '.$label.' only marker', $profile->store_name);
            self::assertSame($applicationId, $this->service->ownApplication($actor)->id);
            $foreignBefore = $this->fx->rows['seller_store_profile'][$foreignProfile];
            $updated = $this->service->updateProfile($actor, ['store_name' => 'Updated fictional owner '.$label]);
            self::assertSame($profileId, $updated->id);
            self::assertSame('Updated fictional owner '.$label, $updated->store_name);
            self::assertSame($foreignBefore, $this->fx->rows['seller_store_profile'][$foreignProfile]);
            foreach (['client_id' => $foreignOwner, 'seller_application_id' => $foreignApplication] as $field => $value) {
                $before = $this->fx->rows;
                $transactionCount = count($this->fx->transactions);
                try { $this->service->updateProfile($actor, ['store_name' => 'Forged takeover', $field => $value]); self::fail('Cross-seller ownership input accepted.'); }
                catch (ValidationException $error) { self::assertSame(422, $error->status); self::assertArrayHasKey($field, $error->errors()); }
                self::assertSame($before, $this->fx->rows);
                self::assertCount($transactionCount, $this->fx->transactions, 'Forged ownership refuses before a transaction.');
            }
            $foreign = Fixtures::profile($this->fx->rows['seller_store_profile'][$foreignProfile]);
            $foreignApplicationModel = Fixtures::application($this->fx->rows['seller_application'][$foreignApplication]);
            self::assertFalse((new SellerStoreProfilePolicy)->view($actor, $foreign, $foreignApplicationModel));
            self::assertFalse((new SellerStoreProfilePolicy)->update($actor, $foreign, $foreignApplicationModel));
        }
        self::assertSame(['begin', 'commit', 'begin', 'commit'], $this->fx->transactions);
        self::assertSame('approved', $this->fx->rows['seller_application'][71]['status']);
        self::assertSame('approved', $this->fx->rows['seller_application'][72]['status']);
    }

    public static function decisions(): iterable { yield 'approved' => ['approved', null]; yield 'rejected' => ['rejected', ' Fictional review reason ']; }

    #[DataProvider('decisions')]
    public function testExplicitReviewerDecidesPendingOnlyAndRecordsServerAudit(string $decision, ?string $reason): void
    {
        $this->fx->addApplication();
        $application = $this->service->decide(Fixtures::administrator(), '71', $decision, $reason);
        self::assertSame($decision, $application->status); self::assertSame(31, $application->reviewed_by);
        self::assertNotNull($application->reviewed_at); self::assertNull($application->suspended_at);
        self::assertSame($decision === 'rejected' ? trim($reason) : null, $application->rejection_reason);
        self::assertSame(['begin', 'commit'], $this->fx->transactions);
        $locked = array_values(array_filter($this->fx->queries, static fn (array $q): bool => str_contains($q['sql'], 'for update')));
        self::assertCount(4, $locked);
        foreach (['user', 'client', 'seller_application', 'seller_store_profile'] as $i => $table) { self::assertStringContainsString('from `'.$table.'`', $locked[$i]['sql']); }
        self::assertStringContainsString('`client_id` = ? and `seller_application`.`id` = ?', $locked[2]['sql']);
        self::assertSame(['11', '71'], array_map('strval', $locked[2]['bindings']));
        $before = $this->fx->rows;
        try { $this->service->decide(Fixtures::administrator(), 71, $decision, $reason); self::fail('Decision replay accepted.'); }
        catch (HttpException $error) { self::assertSame(409, $error->getStatusCode()); }
        self::assertSame($before, $this->fx->rows);
    }

    public function testSuspensionPreservesApprovalAuditImmediatelyRevokesProfileAndDeniesReplay(): void
    {
        $this->fx->base->app['config']->set('seller.activation_enabled', true);
        $this->fx->addApplication(['status' => 'approved', 'reviewed_by' => 31, 'reviewed_at' => '2026-10-25 02:00:00']);
        self::assertSame(81, $this->service->ownProfile(Fixtures::client())->id);
        $application = $this->service->suspend(Fixtures::administrator(), 71, ' Fictional suspension ');
        self::assertSame('suspended', $application->status); self::assertSame(31, $application->suspended_by);
        self::assertNotNull($application->suspended_at); self::assertSame('Fictional suspension', $application->suspension_reason);
        self::assertSame('2026-10-25 02:00:00', $application->getRawOriginal('reviewed_at'));
        try { $this->service->ownProfile(Fixtures::client()); self::fail('Suspended seller retained access.'); }
        catch (AuthorizationException) { self::assertTrue(true); }
        try { $this->service->suspend(Fixtures::administrator(), 71, 'Replay'); self::fail('Suspension replay accepted.'); }
        catch (HttpException $error) { self::assertSame(409, $error->getStatusCode()); }
    }

    public function testNonreviewerAndStaleDisabledReviewerCannotDecideOrReadReviewRecords(): void
    {
        foreach (['reviewApplications', 'reviewApplication', 'decide', 'suspend'] as $method) {
            try { $this->service->$method(Fixtures::administrator(['id' => 32]), 71, 'approved', null); self::fail('Nonreviewer accepted.'); }
            catch (AuthorizationException) { self::assertTrue(true); }
        }
        self::assertSame([], $this->fx->queries);
        $this->fx->addApplication(); $this->fx->rows['user'][31]['auth_enabled'] = false;
        try { $this->service->decide(Fixtures::administrator(), 71, 'approved', null); self::fail('Stale reviewer accepted.'); }
        catch (AuthorizationException) { self::assertSame([], $this->fx->transactions); }
        self::assertSame('pending', $this->fx->rows['seller_application'][71]['status']);
    }

    public function testUniqueInsertRaceMapsToConflictAndRollsBackWithoutRetry(): void
    {
        $before = $this->fx->rows;
        $this->fx->insertError = new \Illuminate\Database\UniqueConstraintViolationException('stage18_synthetic',
            'synthetic duplicate insert', [], new \RuntimeException('Synthetic race'));
        try { $this->service->submit(Fixtures::client(), ['store_name' => 'Fictional']); self::fail('Duplicate race accepted.'); }
        catch (HttpException $error) { self::assertSame(409, $error->getStatusCode()); }
        self::assertSame($before, $this->fx->rows); self::assertSame(['begin', 'rollback'], $this->fx->transactions);
        self::assertSame(['select', 'select', 'insert'], array_column($this->fx->queries, 'operation'));
    }

    public function testSyntheticProfileUpdateFailureRollsBackWithoutChangingApplication(): void
    {
        $this->fx->base->app['config']->set('seller.activation_enabled', true);
        $this->fx->addApplication(['status' => 'approved', 'reviewed_by' => 31, 'reviewed_at' => '2026-10-25 02:00:00']);
        $before = $this->fx->rows; $this->fx->failUpdateTable = 'seller_store_profile';
        try { $this->service->updateProfile(Fixtures::client(), ['store_name' => 'Changed Fictional']); self::fail('Failed update accepted.'); }
        catch (\RuntimeException $error) { self::assertSame('Injected synthetic update failure.', $error->getMessage()); }
        self::assertSame($before, $this->fx->rows); self::assertSame(['begin', 'rollback'], $this->fx->transactions);
    }

    public static function nonapprovedStatuses(): iterable
    {
        foreach (['pending', 'rejected', 'suspended', 'unknown', 'Approved'] as $status) { yield $status => [$status]; }
    }

    #[DataProvider('nonapprovedStatuses')]
    public function testServiceRejectsEveryNonapprovedStatusEvenWithActivationExplicitlyEnabled(string $status): void
    {
        $this->fx->base->app['config']->set('seller.activation_enabled', true);
        $this->fx->addApplication(['status' => $status, 'reviewed_by' => 31, 'reviewed_at' => '2026-10-25 02:00:00']);
        $before = $this->fx->rows;
        foreach (['ownProfile', 'updateProfile'] as $method) {
            try { $this->service->$method(Fixtures::client(), ['store_name' => 'Forged']); self::fail('Unapproved service access accepted.'); }
            catch (AuthorizationException) { self::assertTrue(true); }
        }
        self::assertSame($before, $this->fx->rows); self::assertSame(['begin', 'rollback'], $this->fx->transactions);
    }

    public function testExplicitReviewerCanReadPaginatedApplicationsAndExactDetail(): void
    {
        $this->fx->addApplication();
        $list = $this->service->reviewApplications(Fixtures::administrator());
        self::assertSame(1, $list->total()); self::assertSame(20, $list->perPage());
        self::assertSame(71, $list->items()[0]->id); self::assertSame(81, $list->items()[0]->profile->id);
        self::assertSame(71, $this->service->reviewApplication(Fixtures::administrator(), '71')->id);
        self::assertSame([], $this->fx->transactions);
        $this->expectException(ModelNotFoundException::class);
        $this->service->reviewApplication(Fixtures::administrator(), '72');
    }

    public static function invalidDecisions(): iterable
    {
        yield 'pending' => ['pending', null]; yield 'suspended' => ['suspended', 'reason'];
        yield 'case' => ['Approved', null]; yield 'rejection without reason' => ['rejected', null];
        yield 'approval with reason' => ['approved', 'forbidden']; yield 'long reason' => ['rejected', str_repeat('x', 1001)];
    }

    #[DataProvider('invalidDecisions')]
    public function testInvalidReviewInputsRejectBeforeDatabase(string $decision, ?string $reason): void
    {
        $this->expectException(ValidationException::class);
        try { $this->service->decide(Fixtures::administrator(), 71, $decision, $reason); }
        finally { self::assertSame([], $this->fx->queries); self::assertSame([], $this->fx->transactions); }
    }
}
