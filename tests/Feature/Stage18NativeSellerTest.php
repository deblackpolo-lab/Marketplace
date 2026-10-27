<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Client;
use App\Models\SellerApplication;
use App\Models\SellerStoreProfile;
use App\Support\Stage18NativeProfile;
use Closure;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Testing\Fakes\NotificationFake;
use Illuminate\Testing\TestResponse;
use LogicException;
use PDOException;
use Tests\Support\Stage18NativeFixtures;
use Throwable;

/** One bounded ordinary-Kernel acceptance; fixture transactions never commit. */
final class Stage18NativeSellerTest extends TestCase
{
    private Stage18NativeProfile $profile;
    private Stage18NativeFixtures $fixtures;
    private string $fictionalPassword;
    private bool $fixtureActive = false;
    private int $requestsChecked = 0;
    private bool $exceptionCaptured = false;
    private ?int $capturedExceptionId = null;

    public function createApplication()
    {
        $context = $GLOBALS['stage18_native'] ?? null;
        if (!is_array($context) || !($context['profile'] ?? null) instanceof Stage18NativeProfile
            || !is_array($context['plan'] ?? null) || !is_string($context['password'] ?? null)
            || !is_string($context['password_hash'] ?? null) || strlen($context['password']) < 20
            || strlen($context['password']) > 72 || !password_verify($context['password'], $context['password_hash'])) {
            throw new LogicException('Exact private Stage18 native acceptance context required.');
        }
        $this->profile = $context['profile']; $this->fictionalPassword = $context['password'];
        $app = $this->profile->application();
        $app->make(Kernel::class)->bootstrap();
        // Authentication routes intentionally bypass the application's reportable callbacks.
        // This test-only delegate records metadata before the unchanged handler sees it.
        $evidence = dirname($this->profile->config()['view.compiled'], 2);
        $exceptionPath = $evidence.'/native-exception.json';
        $responsePath = $evidence.'/native-exception-response.json';
        if (file_exists($exceptionPath) || is_link($exceptionPath) || file_exists($responsePath) || is_link($responsePath)) {
            throw new LogicException('Fresh private native exception evidence required.');
        }
        $app->extend(ExceptionHandler::class, fn (ExceptionHandler $handler): ExceptionHandler => self::diagnosticHandler(
            $handler,
            function (Throwable $exception) use ($exceptionPath): void {
                if ($this->exceptionCaptured || !self::unexpectedException($exception, config('seller.onboarding_enabled') === false)) {
                    return;
                }
                $this->exceptionCaptured = true;
                $this->capturedExceptionId = spl_object_id($exception);
                self::writeDiagnosticReceipt($exceptionPath, ['status' => 'NATIVE_UNEXPECTED_EXCEPTION',
                    'authorization' => Stage18NativeProfile::AUTHORIZATION, 'checkpoint' => Stage18NativeProfile::CHECKPOINT,
                    'database' => Stage18NativeProfile::DATABASE] + self::exceptionMetadata($exception));
            },
            function (Throwable $exception, int $status) use ($responsePath): void {
                if ($this->capturedExceptionId === spl_object_id($exception)) {
                    self::writeDiagnosticReceipt($responsePath, ['status' => 'NATIVE_EXCEPTION_RESPONSE',
                        'http_status' => $status, 'utc' => gmdate('c')]);
                }
            },
        ));
        $this->fixtures = new Stage18NativeFixtures($this->profile->connection(), $context['plan'], $context['password_hash']);

        return $app;
    }

    private static function writeDiagnosticReceipt(string $path, array $metadata): void
    {
        $bytes = json_encode($metadata, JSON_THROW_ON_ERROR);
        if (strlen($bytes) > 8192) { throw new LogicException('Native diagnostic metadata exceeded its bound.'); }
        $stream = fopen($path, 'xb');
        if (!is_resource($stream)) { throw new LogicException('Fresh private native exception evidence required.'); }
        try {
            if (fwrite($stream, $bytes) !== strlen($bytes) || !fflush($stream) || !fsync($stream)) {
                throw new LogicException('Private native exception evidence could not be retained.');
            }
        } finally {
            fclose($stream);
        }
    }

    protected function tearDown(): void
    {
        try {
            // Also undo an incomplete fixture seed or unfinished nested service/test savepoint.
            if (isset($this->profile, $this->fixtures) && $this->profile->connection()->transactionLevel() > 0) {
                $GLOBALS['stage18_native_rollback'] = $this->fixtures->rollbackAndVerify();
                $this->fixtureActive = false;
            }
        } finally {
            if (isset($this->app) && $this->app->bound('db')) {
                foreach ($this->app['db']->getConnections() as $connection) { $connection->disconnect(); }
            }
            if (isset($this->profile)) { $this->profile->restoreEnvironment(); }
            parent::tearDown();
        }
    }

    /** Expected client/authorization/validation responses are not diagnostic failures. */
    private static function unexpectedException(Throwable $exception, bool $onboardingDisabled): bool
    {
        if ($exception instanceof \Illuminate\Auth\AuthenticationException
            || $exception instanceof \Illuminate\Auth\Access\AuthorizationException
            || $exception instanceof \Illuminate\Validation\ValidationException
            || $exception instanceof \Illuminate\Database\Eloquent\ModelNotFoundException
            || $exception instanceof \Illuminate\Database\RecordNotFoundException
            || $exception instanceof \Illuminate\Database\RecordsNotFoundException
            || $exception instanceof \Illuminate\Session\TokenMismatchException
            || $exception instanceof \Illuminate\Http\Exceptions\OriginMismatchException) {
            return false;
        }
        if ($exception instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface) {
            return $exception->getStatusCode() >= 500 && !($exception->getStatusCode() === 503 && $onboardingDisabled);
        }
        if ($exception instanceof \Illuminate\Http\Exceptions\HttpResponseException) {
            return $exception->getResponse()->getStatusCode() >= 500;
        }

        return true;
    }

    /** Pure allowlist projection: never inspect a message, SQL, bindings, request or trace. */
    private static function exceptionMetadata(#[\SensitiveParameter] Throwable $exception): array
    {
        $chain = [];
        do {
            $class = $exception::class;
            $file = str_replace('\\', '/', $exception->getFile());
            $prefix = Stage18NativeProfile::ROOT.'/';
            $relative = str_starts_with($file, $prefix) ? substr($file, strlen($prefix)) : null;
            $code = $exception->getCode();
            $state = $exception instanceof PDOException && is_array($exception->errorInfo)
                ? ($exception->errorInfo[0] ?? null) : null;
            $chain[] = [
                'category' => match (true) {
                    $exception instanceof PDOException => 'database',
                    $exception instanceof LogicException => 'logic',
                    $exception instanceof \Error => 'php_error',
                    $exception instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface => 'http',
                    default => 'exception',
                },
                'exception_class' => strlen($class) <= 180 && preg_match('/\A[A-Za-z_][A-Za-z0-9_]*(?:\\\\[A-Za-z_][A-Za-z0-9_]*)*\z/D', $class)
                    ? $class : Throwable::class,
                'code' => is_int($code) || (is_string($code) && preg_match('/\A[A-Z0-9]{5}\z/D', $code)) ? $code : null,
                'sqlstate' => is_string($state) && preg_match('/\A[A-Z0-9]{5}\z/D', $state) ? $state : null,
                'source_file' => is_string($relative) && strlen($relative) <= 240
                    && preg_match('~\A[A-Za-z0-9_./-]+\z~D', $relative) && !str_contains($relative, '..') ? $relative : null,
                'source_line' => $exception->getLine(),
            ];
            $exception = $exception->getPrevious();
        } while ($exception !== null && count($chain) < 8);

        return ['event' => 'native_exception_reported', 'exceptions' => $chain,
            'chain_truncated' => $exception !== null, 'utc' => gmdate('c')];
    }

    /** Preserve the original handler's reporting, rendering and authorization semantics. */
    private static function diagnosticHandler(ExceptionHandler $handler, Closure $capture, Closure $rendered): ExceptionHandler
    {
        return new class($handler, $capture, $rendered) implements ExceptionHandler {
            public function __construct(private readonly ExceptionHandler $handler, private readonly Closure $capture, private readonly Closure $rendered) {}
            public function report(Throwable $exception)
            {
                ($this->capture)($exception);
                $this->handler->report($exception);
            }
            public function shouldReport(Throwable $exception) { return $this->handler->shouldReport($exception); }
            public function render($request, Throwable $exception)
            {
                $response = $this->handler->render($request, $exception);
                ($this->rendered)($exception, $response->getStatusCode());

                return $response;
            }
            public function renderForConsole($output, Throwable $exception) { $this->handler->renderForConsole($output, $exception); }
        };
    }

    public function testNativeSellerLifecycleOwnershipAndAuthorityWithoutCommittingFixtures(): void
    {
        self::assertTrue(!$this->app->runningUnitTests(), 'Native CSRF must remain active.');
        self::assertTrue(config('app.env') === 'local' && config('app.debug') === false);
        self::assertTrue(config('auth.foundation_enabled') === true && config('auth.notifications_enabled') === false);
        self::assertTrue(config('seller.onboarding_enabled') === true && config('seller.activation_enabled') === false
            && config('seller.reviewer_ids') === []);
        self::assertTrue(Notification::getFacadeRoot() instanceof NotificationFake);
        self::assertTrue(!Hash::needsRehash($GLOBALS['stage18_native']['password_hash']), 'Stable fictional hashes must not cause identity writes.');
        self::assertTrue($this->profile->connectionsVerified === 1);
        $this->fixtures->begin(); $this->fixtureActive = true;
        $ids = $this->fixtures->ids(); $owned = $this->fixtures->applicationIds(); $names = $this->fixtures->publiccredentials();
        $connection = $this->profile->connection();
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.81']);
        $this->withSession(['_token' => bin2hex(random_bytes(20))]);
        $this->withCookie(config('session.cookie'), session()->getId());

        // Process-only feature control and anonymous requests keep their real middleware.
        config(['seller.onboarding_enabled' => false]);
        $this->expectStatus($this->getJson('/seller/application'), 503);
        config(['seller.onboarding_enabled' => true]);
        $this->expectStatus($this->getJson('/seller/application'), 401);
        $this->expectStatus($this->post('/seller/application', ['store_name' => 'STAGE18 NO CSRF']), 419);
        $this->expectStatus($this->post('/seller/application', ['_token' => 'foreign-fictional-proof', 'store_name' => 'STAGE18 BAD CSRF']), 419);

        // An unverified identity may authenticate only into the existing verification flow.
        $this->loginCustomer($names['client_unverified'], $ids['client_unverified'], '/email/verify');
        $this->expectRedirect($this->get('/seller/application'), '/email/verify');
        $this->expectRedirect($this->postCsrf('/seller/application', ['store_name' => 'STAGE18 UNVERIFIED SHOP']), '/email/verify');
        self::assertTrue(!Gate::forUser(Client::query()->findOrFail($ids['client_unverified']))->allows('create', SellerApplication::class));
        self::assertTrue(SellerApplication::query()->count() === 0);
        $this->logout('/Deconnexion_client', '/client');
        $this->withHeader('Referer', Stage18NativeProfile::URL.'/client');
        $this->expectRedirect($this->postCsrf('/clientPost', ['email' => $names['client_suspended'], 'password' => $this->fictionalPassword]), '/client');
        self::assertTrue(auth('client')->guest() && auth('admin')->guest());
        self::assertTrue(!Gate::forUser(Client::query()->findOrFail($ids['client_suspended']))->allows('create', SellerApplication::class));

        // Two valid clients submit through actual login, validation, policy, transaction and CSRF.
        $this->loginCustomer($names['client_a'], $ids['client_a']);
        $this->expectStatus($this->get('/seller/application'), 200);
        $this->expectStatus($this->postCsrfJson('/seller/application', ['store_name' => str_repeat('x', 151)]), 422);
        $this->expectStatus($this->postCsrfJson('/seller/application', ['store_name' => 'STAGE18 FORGED',
            'client_id' => $ids['client_b'], 'status' => 'approved', 'reviewed_by' => $ids['administrator']]), 422);
        self::assertTrue(SellerApplication::query()->count() === 0 && SellerStoreProfile::query()->count() === 0);
        $this->expectRedirect($this->postCsrf('/seller/application', ['store_name' => 'STAGE18 OWNER A SHOP',
            'description' => '<script>stage18-fictional-private-a</script>']), '/seller/application');
        $applicationA = SellerApplication::query()->findOrFail($owned['application_a']);
        self::assertTrue((string) $applicationA->client_id === (string) $ids['client_a'] && $applicationA->status === 'pending');
        self::assertTrue($applicationA->reviewed_by === null && $applicationA->suspended_by === null);
        self::assertTrue((string) $applicationA->profile->id === (string) $owned['profile_a']);
        $statusA = $this->get('/seller/application?client_id='.$ids['client_b'].'&id='.$owned['application_b']);
        $this->expectStatus($statusA, 200); $this->expectContains($statusA, 'STAGE18 OWNER A SHOP');
        $this->expectContains($statusA, '&lt;script&gt;stage18-fictional-private-a&lt;/script&gt;');
        $this->expectNotContains($statusA, '<script>stage18-fictional-private-a</script>');
        $this->expectStatus($this->getJson('/seller/profile'), 403);
        config(['seller.activation_enabled' => true]);
        $this->expectStatus($this->getJson('/seller/profile'), 403, 'Pending applications never grant seller profile capabilities.');
        config(['seller.activation_enabled' => false]);
        $this->expectStatus($this->postCsrfJson('/seller/application', ['store_name' => 'STAGE18 DUPLICATE A']), 409);
        $this->expectStatus($this->postCsrfJson('/admin/seller/applications/'.$owned['application_a'].'/decision', ['decision' => 'approved']), 401);
        $this->expectDeniedBusinessOperations();
        $this->logout('/Deconnexion_client', '/client');

        $this->loginCustomer($names['client_b'], $ids['client_b']);
        $this->expectRedirect($this->postCsrf('/seller/application', ['store_name' => 'STAGE18 OWNER B PRIVATE SHOP',
            'description' => 'STAGE18 B PRIVATE DESCRIPTION']), '/seller/application');
        self::assertTrue(SellerApplication::query()->count() === 2 && SellerStoreProfile::query()->count() === 2);
        $statusB = $this->get('/seller/application?client_id='.$ids['client_a'].'&id='.$owned['application_a']);
        $this->expectStatus($statusB, 200); $this->expectContains($statusB, 'STAGE18 OWNER B PRIVATE SHOP');
        $this->expectNotContains($statusB, 'STAGE18 OWNER A SHOP');
        $this->logout('/Deconnexion_client', '/client');

        $this->loginAdministrator($names['administrator'], $ids['administrator']);
        $this->expectStatus($this->getJson('/seller/application'), 401, 'The administrator guard cannot replace a customer identity.');
        $this->expectStatus($this->getJson('/admin/seller/applications'), 403, 'Authentication alone grants no review authority.');
        $this->expectStatus($this->postCsrfJson('/admin/seller/applications/'.$owned['application_a'].'/decision', ['decision' => 'approved']), 403);
        config(['seller.reviewer_ids' => [$ids['administrator']]]);
        $this->expectStatus($this->get('/admin/seller/applications'), 200);
        $this->expectStatus($this->get('/admin/seller/applications/'.$owned['application_a']), 200);
        foreach (['0', '-1', '01', '1e0', '2147483648', 'absent'] as $malformed) {
            $this->expectStatus($this->getJson('/admin/seller/applications/'.$malformed), 404);
        }
        $this->expectStatus($this->postCsrfJson('/admin/seller/applications/'.$owned['application_a'].'/decision', [
            'decision' => 'approved', 'reviewed_by' => $ids['administrator'], 'reviewer_ids' => [$ids['administrator']]]), 422);
        $this->expectStatus($this->postCsrfJson('/admin/seller/applications/'.$owned['application_a'].'/decision', ['decision' => 'rejected']), 422);
        $this->expectStatus($this->post('/admin/seller/applications/'.$owned['application_a'].'/decision', ['decision' => 'approved']), 419);
        $this->fixtures->withIdentityRevocation('client_a', function () use ($owned): void {
            $this->expectStatus($this->postCsrfJson('/admin/seller/applications/'.$owned['application_a'].'/decision', ['decision' => 'approved']), 403,
                'The actual approval lock must reject a newly suspended fictional customer.');
        });
        $this->expectRedirect($this->postCsrf('/admin/seller/applications/'.$owned['application_a'].'/decision', ['decision' => 'approved']),
            '/admin/seller/applications/'.$owned['application_a']);
        $applicationA->refresh();
        self::assertTrue($applicationA->status === 'approved' && (string) $applicationA->reviewed_by === (string) $ids['administrator']
            && $applicationA->reviewed_at !== null && $applicationA->rejection_reason === null && $applicationA->suspended_by === null);
        $approvedAudit = [$applicationA->getRawOriginal('reviewed_by'), $applicationA->getRawOriginal('reviewed_at')];
        $this->fixtures->withIdentityRevocation('administrator', function () use ($owned): void {
            $this->expectStatus($this->getJson('/admin/seller/applications'), 403,
                'An already logged-in reviewer must lose access when its native account is disabled.');
            $this->expectStatus($this->postCsrfJson('/admin/seller/applications/'.$owned['application_a'].'/suspend', [
                'reason' => 'STAGE18 DISABLED REVIEWER WRITE']), 403);
        });
        $this->expectStatus($this->get('/admin/seller/applications'), 200,
            'The unchanged reviewer session must work after the fictional revocation savepoint rolls back.');
        $this->expectStatus($this->postCsrfJson('/admin/seller/applications/'.$owned['application_a'].'/decision', ['decision' => 'approved']), 409);
        $this->expectStatus($this->postCsrfJson('/admin/seller/applications/'.$owned['application_a'].'/decision', [
            'decision' => 'rejected', 'reason' => 'STAGE18 REPLAY']), 409);

        // Native savepoint branch: prove two real approved owners, then return B to pending.
        // No transaction commit, resubmission policy or shared fixture is introduced.
        $beforeBranch = $this->fixtures->recordHashes();
        $connection->beginTransaction(); self::assertTrue($connection->transactionLevel() === 2);
        try {
            $this->expectRedirect($this->postCsrf('/admin/seller/applications/'.$owned['application_b'].'/decision', ['decision' => 'approved']),
                '/admin/seller/applications/'.$owned['application_b']);
            $this->logout('/Deconnexion', '/admin');
            $this->loginCustomer($names['client_a'], $ids['client_a']);
            $this->expectStatus($this->getJson('/seller/profile'), 403, 'Approval does not enable the default-off profile capability.');
            config(['seller.activation_enabled' => true]);
            $sessions = [];
            foreach ([['a', 'b'], ['b', 'a']] as [$owner, $foreign]) {
                if ($owner === 'b') { $this->loginCustomer($names['client_b'], $ids['client_b']); }
                $sessions[] = session()->getId();
                $uri = '/seller/profile?id='.$owned['profile_'.$foreign].'&client_id='.$ids['client_'.$foreign]
                    .'&seller_application_id='.$owned['application_'.$foreign];
                $profile = $this->get($uri); $this->expectStatus($profile, 200);
                $this->expectContains($profile, $owner === 'a' ? 'STAGE18 OWNER A SHOP' : 'STAGE18 OWNER B PRIVATE SHOP');
                $this->expectNotContains($profile, $owner === 'a' ? 'STAGE18 OWNER B PRIVATE SHOP' : 'STAGE18 OWNER A SHOP');
                $this->expectNotContains($profile, 'STAGE18 UPDATED OWNER '.strtoupper($foreign));
                $this->expectStatus($this->postCsrfJson('/seller/profile', ['store_name' => 'STAGE18 FOREIGN WRITE',
                    'id' => $owned['profile_'.$foreign], 'seller_application_id' => $owned['application_'.$foreign],
                    'client_id' => $ids['client_'.$foreign]]), 422);
                $foreignBefore = SellerStoreProfile::query()->findOrFail($owned['profile_'.$foreign])->getAttributes();
                $this->expectRedirect($this->postCsrf('/seller/profile', ['store_name' => 'STAGE18 UPDATED OWNER '.strtoupper($owner),
                    'description' => 'STAGE18 UPDATED FICTIONAL PRESENTATION']), '/seller/profile');
                self::assertTrue(SellerStoreProfile::query()->findOrFail($owned['profile_'.$foreign])->getAttributes() === $foreignBefore,
                    'An own-profile update must preserve the other native seller row.');
                self::assertTrue(SellerStoreProfile::query()->findOrFail($owned['profile_'.$owner])->store_name === 'STAGE18 UPDATED OWNER '.strtoupper($owner));
                if ($owner === 'a') {
                    $this->fixtures->withIdentityRevocation('client_a', function (): void {
                        $this->expectStatus($this->getJson('/seller/profile'), 403,
                            'An already logged-in seller must observe native customer account suspension.');
                        $this->expectStatus($this->postCsrfJson('/seller/profile', ['store_name' => 'STAGE18 REVOKED CLIENT WRITE']), 403);
                        $this->expectStatus($this->getJson('/seller/application'), 403);
                    });
                    $this->expectStatus($this->get('/seller/profile'), 200,
                        'The original client session must work after the fictional revocation savepoint rolls back.');
                }
                $this->expectDeniedBusinessOperations();
                $this->logout('/Deconnexion_client', '/client');
            }
            self::assertTrue($sessions[0] !== $sessions[1], 'Owners must use distinct native sessions.');
            $this->loginAdministrator($names['administrator'], $ids['administrator']);
        } finally {
            $connection->rollBack(1);
        }
        self::assertTrue($connection->transactionLevel() === 1 && $this->fixtures->recordHashes() === $beforeBranch,
            'Native savepoint rollback must restore exact pre-branch records.');
        self::assertTrue(SellerApplication::query()->findOrFail($owned['application_b'])->status === 'pending');

        $this->expectRedirect($this->postCsrf('/admin/seller/applications/'.$owned['application_b'].'/decision', [
            'decision' => 'rejected', 'reason' => 'STAGE18 FICTIONAL REJECTION']), '/admin/seller/applications/'.$owned['application_b']);
        $applicationB = SellerApplication::query()->findOrFail($owned['application_b']);
        self::assertTrue($applicationB->status === 'rejected' && (string) $applicationB->reviewed_by === (string) $ids['administrator']
            && $applicationB->reviewed_at !== null && $applicationB->rejection_reason === 'STAGE18 FICTIONAL REJECTION');
        $rejectionAudit = $applicationB->getAttributes();
        $this->expectStatus($this->postCsrfJson('/admin/seller/applications/'.$owned['application_b'].'/decision', ['decision' => 'approved']), 409);
        $this->expectStatus($this->postCsrfJson('/admin/seller/applications/'.$owned['application_b'].'/suspend', ['reason' => 'STAGE18 INVALID SUSPENSION']), 409);
        self::assertTrue(SellerApplication::query()->findOrFail($owned['application_b'])->getAttributes() === $rejectionAudit);
        $this->logout('/Deconnexion', '/admin');
        $this->loginCustomer($names['client_b'], $ids['client_b']);
        $rejected = $this->get('/seller/application'); $this->expectStatus($rejected, 200);
        $this->expectContains($rejected, __('sellerstage18.status_rejected'));
        $this->expectNotContains($rejected, 'STAGE18 FICTIONAL REJECTION');
        $this->expectStatus($this->getJson('/seller/profile'), 403, 'Rejected applications never grant seller capabilities.');
        $this->expectStatus($this->postCsrfJson('/seller/application', ['store_name' => 'STAGE18 REAPPLY B']), 409);
        $this->logout('/Deconnexion_client', '/client');

        $this->loginAdministrator($names['administrator'], $ids['administrator']);
        config(['seller.reviewer_ids' => []]);
        $this->expectStatus($this->getJson('/admin/seller/applications'), 403, 'Reviewer capability removal takes effect on the next request.');
        config(['seller.reviewer_ids' => [$ids['administrator']]]);
        $this->expectStatus($this->postCsrfJson('/admin/seller/applications/'.$owned['application_a'].'/suspend', [
            'reason' => 'STAGE18 FORGED SUSPENSION', 'suspended_by' => $ids['administrator']]), 422);
        $this->expectRedirect($this->postCsrf('/admin/seller/applications/'.$owned['application_a'].'/suspend', [
            'reason' => 'STAGE18 FICTIONAL SUSPENSION']), '/admin/seller/applications/'.$owned['application_a']);
        $applicationA->refresh();
        self::assertTrue($applicationA->status === 'suspended' && (string) $applicationA->suspended_by === (string) $ids['administrator']
            && $applicationA->suspended_at !== null && $applicationA->suspension_reason === 'STAGE18 FICTIONAL SUSPENSION');
        self::assertTrue([$applicationA->getRawOriginal('reviewed_by'), $applicationA->getRawOriginal('reviewed_at')] === $approvedAudit,
            'Suspension must preserve original native approval audit fields.');
        $suspensionAudit = $applicationA->getAttributes();
        $this->expectStatus($this->postCsrfJson('/admin/seller/applications/'.$owned['application_a'].'/suspend', [
            'reason' => 'STAGE18 REPEATED SUSPENSION']), 409);
        $this->expectStatus($this->postCsrfJson('/admin/seller/applications/'.$owned['application_a'].'/decision', ['decision' => 'approved']), 409);
        self::assertTrue(SellerApplication::query()->findOrFail($owned['application_a'])->getAttributes() === $suspensionAudit);
        $this->logout('/Deconnexion', '/admin');
        $this->loginCustomer($names['client_a'], $ids['client_a']);
        $suspended = $this->get('/seller/application'); $this->expectStatus($suspended, 200);
        $this->expectContains($suspended, __('sellerstage18.status_suspended'));
        $this->expectNotContains($suspended, 'STAGE18 FICTIONAL SUSPENSION');
        $this->expectStatus($this->getJson('/seller/profile'), 403, 'Seller suspension removes approved profile capability.');
        $this->expectStatus($this->postCsrfJson('/seller/profile', ['store_name' => 'STAGE18 SUSPENDED WRITE']), 403);
        $this->expectStatus($this->postCsrfJson('/seller/application', ['store_name' => 'STAGE18 REAPPLY A']), 409);
        $this->logout('/Deconnexion_client', '/client');

        config(['seller.onboarding_enabled' => false, 'seller.activation_enabled' => false, 'seller.reviewer_ids' => []]);
        self::assertTrue(config('auth.notifications_enabled') === false);
        $this->expectStatus($this->getJson('/seller/application'), 503);
        Mail::assertNothingOutgoing(); Notification::assertNothingSent();
        $this->fixtures->assertFixtureIntegrity();
        self::assertTrue($connection->transactionLevel() === 1 && $connection->getPdo()->inTransaction());
        self::assertTrue($this->profile->connectionsVerified === 1 && $this->requestsChecked > 60 && !$this->exceptionCaptured);
        $GLOBALS['stage18_native_rollback'] = $this->fixtures->rollbackAndVerify(); $this->fixtureActive = false;
        $GLOBALS['stage18_native_acceptance'] = ['status' => 'NATIVE_SELLER_PASS', 'requests_checked' => $this->requestsChecked,
            'tables_preserved' => 19, 'fictional_identity_rows' => 5, 'application_rows' => 2, 'profile_rows' => 2,
            'actual_pdos' => 1, 'committed' => false, 'savepoint_branch_rollback_verified' => true,
            'concurrent_worker_execution' => false, 'browser_execution' => false];
    }

    /** Native encrypted cookie transport; no actingAs, setUser or injected guard/session identity. */
    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        if (!is_string($uri) || !preg_match('~\A/(?!/)[^\x00-\x20#]*\z~D', $uri)) {
            throw new LogicException('Only fixed local native request paths are accepted.');
        }
        if ($this->app->resolved('auth')) { $this->app['auth']->forgetGuards(); }
        $response = parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
        self::assertFalse($this->exceptionCaptured,
            'Unexpected native exception captured; HTTP status '.(int) $response->getStatusCode().': retain evidence and stop.');
        foreach ($response->headers->getCookies() as $cookie) {
            $this->withUnencryptedCookie($cookie->getName(), (string) $cookie->getValue());
        }
        ++$this->requestsChecked;
        if ($this->fixtureActive) { $this->fixtures->assertFixtureIntegrity(); }
        self::assertTrue($response->getStatusCode() < 500
            || ($response->getStatusCode() === 503 && config('seller.onboarding_enabled') === false),
            'Unexpected native server failure; HTTP status '.(int) $response->getStatusCode().': retain evidence and stop.');
        self::assertTrue(!str_contains((string) $response->getContent(), 'SQLSTATE')
            && !str_contains((string) $response->getContent(), $this->fictionalPassword), 'Private native exception/credential content must remain absent.');

        return $response;
    }

    private function expectDeniedBusinessOperations(): void
    {
        foreach (['/mes-publications', '/liste_transaction', '/Permission/1'] as $uri) {
            $this->expectStatus($this->getJson($uri), 403);
        }
        foreach (['/create-payment-intent', '/nouveau_fouPost', '/permissionPost/1'] as $uri) {
            $this->expectStatus($this->postCsrfJson($uri, ['role' => 'administrator', 'profil' => 'Vendeur', 'amount' => '999.00']), 403);
        }
    }

    private function loginCustomer(string $email, int $id, string $destination = '/account'): void
    {
        $this->withHeader('Referer', Stage18NativeProfile::URL.'/client'); $before = session()->getId();
        $this->expectRedirect($this->postCsrf('/clientPost', ['email' => $email, 'password' => $this->fictionalPassword]), $destination);
        self::assertTrue(!hash_equals($before, session()->getId()) && (string) auth('client')->id() === (string) $id && auth('admin')->guest());
    }

    private function loginAdministrator(string $login, int $id): void
    {
        $this->withHeader('Referer', Stage18NativeProfile::URL.'/admin'); $before = session()->getId();
        $this->expectRedirect($this->postCsrf('/loginPost', ['login' => $login, 'password' => $this->fictionalPassword]), '/admin/account');
        self::assertTrue(!hash_equals($before, session()->getId()) && (string) auth('admin')->id() === (string) $id && auth('client')->guest());
    }

    private function logout(string $uri, string $destination): void
    {
        $before = session()->getId(); $token = session()->token();
        $this->expectRedirect($this->postCsrf($uri), $destination);
        self::assertTrue(!hash_equals($before, session()->getId()) && !hash_equals($token, session()->token())
            && auth('client')->guest() && auth('admin')->guest());
    }

    private function postCsrf(string $uri, array $values = []): TestResponse { return $this->post($uri, ['_token' => session()->token()] + $values); }
    private function postCsrfJson(string $uri, array $values = []): TestResponse { return $this->postJson($uri, ['_token' => session()->token()] + $values); }
    private function expectStatus(TestResponse $response, int $expected, string $message = 'Expected bounded native HTTP status.'): void
    {
        self::assertTrue($response->getStatusCode() === $expected, $message);
    }
    private function expectContains(TestResponse $response, string $marker): void
    {
        self::assertTrue(str_contains((string) $response->getContent(), $marker), 'Expected owned fictional presentation.');
    }
    private function expectNotContains(TestResponse $response, string $marker): void
    {
        self::assertTrue(!str_contains((string) $response->getContent(), $marker), 'Foreign/private fictional content must remain absent.');
    }
    private function expectRedirect(TestResponse $response, string $path): void
    {
        $location = $response->headers->get('Location');
        self::assertTrue($response->getStatusCode() === 302 && is_string($location) && str_starts_with($location, Stage18NativeProfile::URL.'/')
            && parse_url($location, PHP_URL_PATH) === $path, 'Expected fixed local native redirect.');
    }
}
