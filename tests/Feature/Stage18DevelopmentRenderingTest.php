<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Support\Stage16DevelopmentProfile;
use DOMDocument;
use DOMXPath;
use Illuminate\Container\Container;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\HandleExceptions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Support\Stage18SellerFixtures as Fixtures;

/** Process-only seller integration through the real Kernel; no native SQL or browser. */
final class Stage18DevelopmentRenderingTest extends TestCase
{
    private ?Stage16DevelopmentProfile $profile = null;
    private ?Application $app = null;
    private ?Fixtures $fixture = null;
    private $database = null;
    private string $runtime = '';
    private array $cookies = [];

    protected function tearDown(): void
    {
        try {
            if ($this->app !== null) {
                self::assertSame([], $this->database->getConnections());
                self::assertSame(0, $this->profile->connectionsVerified);
                Mail::assertNothingOutgoing(); Notification::assertNothingSent(); Http::assertNothingSent();
                self::assertSame([], $this->fixture->transactions, 'Rendering must not mutate even synthetic rows.');
            }
        } finally {
            HandleExceptions::flushState($this);
            $this->app?->flush(); $this->profile?->restoreEnvironment(); $this->fixture?->close();
            Facade::clearResolvedInstances(); Facade::setFacadeApplication(null);
            Model::unsetConnectionResolver(); Container::setInstance(null);
            if ($this->runtime !== '') { $this->removeRuntime($this->runtime); }
        }
    }

    public static function locales(): iterable
    {
        yield 'English' => ['en', ''];
        yield 'French' => ['fr', '/fr'];
    }

    #[DataProvider('locales')]
    public function testDisabledSellerProcessRefusesBeforeDatabase(string $locale, string $prefix): void
    {
        $this->start($prefix.'/seller/application', ['seller_integration' => false]);
        foreach (['/seller/application', '/seller/profile', '/admin/seller/applications'] as $path) {
            self::assertSame(503, $this->request($prefix.$path)->getStatusCode());
        }
        self::assertFalse(config('seller.onboarding_enabled'));
        self::assertFalse(config('seller.activation_enabled'));
        self::assertSame([], $this->fixture->queries);
    }

    #[DataProvider('locales')]
    public function testSellerOptInDoesNotAuthenticateGuestsOrAuthorizeReviewers(string $locale, string $prefix): void
    {
        $this->start($prefix.'/seller/application');
        self::assertFalse(config('auth.notifications_enabled'));
        foreach (['/seller/application', '/seller/profile', '/admin/seller/applications'] as $path) {
            self::assertSame(401, $this->request($prefix.$path)->getStatusCode());
        }
        self::assertSame([], config('seller.reviewer_ids'));
        self::assertFalse(config('seller.activation_enabled'));
        self::assertSame(419, $this->request($prefix.'/seller/application', 'POST')->getStatusCode());
        self::assertSame([], $this->fixture->queries);
        self::assertTrue(Http::preventingStrayRequests());
    }

    #[DataProvider('locales')]
    public function testBilingualSellerFormsInheritExplicitProcessSettings(string $locale, string $prefix): void
    {
        $this->start($prefix.'/seller/application', ['seller_activation_enabled' => true, 'seller_reviewer_ids' => [31]]);
        self::assertFalse(config('auth.notifications_enabled'));
        $this->fixture->installConnections();
        $this->app['auth']->guard('client')->setUser(Fixtures::client(['password' => 'synthetic-source-hash']));
        $translations = require dirname(__DIR__, 2).'/resources/lang/'.$locale.'/sellerstage18.php';
        $application = $this->request($prefix.'/seller/application');
        self::assertSame(200, $application->getStatusCode());
        $this->assertForm($application, $locale, $prefix.'/seller/application', $translations['application_title']);
        self::assertSame(['31'], config('seller.reviewer_ids'));

        $this->fixture->addApplication([
            'status' => 'approved', 'reviewed_by' => 31, 'reviewed_at' => '2026-10-25 02:00:00',
        ], ['store_name' => '<script>fictional-process-shop</script>', 'description' => 'Fictional process description']);
        $profile = $this->request($prefix.'/seller/profile');
        self::assertSame(200, $profile->getStatusCode());
        $xpath = $this->assertForm($profile, $locale, $prefix.'/seller/profile', $translations['profile_title']);
        self::assertSame('<script>fictional-process-shop</script>', $xpath->evaluate('string(//input[@name="store_name"]/@value)'));
        self::assertStringNotContainsString('<script>fictional-process-shop</script>', (string) $profile->getContent());
        self::assertSame('Fictional process description', $xpath->evaluate('string(//textarea[@name="description"])'));
        self::assertSame(['onboarding_enabled' => false, 'activation_enabled' => false, 'reviewer_ids' => []],
            require dirname(__DIR__, 2).'/config/seller.php');
        foreach ($this->fixture->queries as $query) {
            self::assertSame('select', $query['operation']);
        }
    }

    private function start(string $uri, array $changes = []): void
    {
        self::assertTrue(defined('STAGE18_SOURCE_ONLY') && STAGE18_SOURCE_ONLY === true);
        self::assertTrue(defined('STAGE16C_SOURCE_ONLY') && STAGE16C_SOURCE_ONLY === true);
        $this->fixture = new Fixtures;
        $directory = sys_get_temp_dir().'/samass-stage18c-render-'.bin2hex(random_bytes(12));
        self::assertTrue(mkdir($directory, 0700));
        $this->runtime = str_replace('\\', '/', (string) realpath($directory));
        foreach (['sessions', 'cache', 'views', 'bootstrap', 'storage/framework', 'storage/logs', 'no-environment'] as $child) {
            self::assertTrue(mkdir($this->runtime.'/'.$child, 0700, true));
        }
        $this->profile = new Stage16DevelopmentProfile(array_replace([
            'runtime_directory' => $this->runtime, 'password' => str_repeat('synthetic-no-database-', 2),
            'application_key' => 'base64:'.base64_encode(random_bytes(32)),
            'database_access' => false, 'seller_integration' => true,
        ], $changes));
        $this->app = $this->profile->application(($changes['purpose'] ?? null) === 'setup' ? '/' : $uri);
        $this->app->make(Kernel::class)->bootstrap();
        $this->database = $this->app['db'];
    }

    private function request(string $uri, string $method = 'GET')
    {
        $request = Request::create(Stage16DevelopmentProfile::URL.$uri, $method, [], $this->cookies, [], ['HTTP_ACCEPT' => 'application/json']);
        $kernel = $this->app->make(Kernel::class);
        $response = $kernel->handle($request);
        $kernel->terminate($request, $response);
        foreach ($response->headers->getCookies() as $cookie) { $this->cookies[$cookie->getName()] = $cookie->getValue(); }

        return $response;
    }

    private function assertForm($response, string $locale, string $action, string $heading): DOMXPath
    {
        self::assertSame($locale, $this->app->getLocale());
        $document = new DOMDocument;
        self::assertTrue($document->loadHTML('<?xml encoding="utf-8" ?>'.$response->getContent(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING));
        $xpath = new DOMXPath($document);
        self::assertSame($locale, $xpath->evaluate('string(/html/@lang)'));
        self::assertSame($heading, $xpath->evaluate('normalize-space(string(//h1))'));
        self::assertSame(1, $xpath->query('//form')->length);
        self::assertSame('post', $xpath->evaluate('string(//form/@method)'));
        $url = $xpath->evaluate('string(//form/@action)');
        self::assertStringStartsWith(Stage16DevelopmentProfile::URL.'/', $url);
        self::assertSame($action, parse_url($url, PHP_URL_PATH));
        self::assertSame(40, strlen($xpath->evaluate('string(//input[@name="_token"]/@value)')));
        self::assertSame('150', $xpath->evaluate('string(//input[@name="store_name"]/@maxlength)'));
        self::assertSame('2000', $xpath->evaluate('string(//textarea[@name="description"]/@maxlength)'));
        self::assertSame(2, $xpath->query('//a[@hreflang]')->length);
        foreach ($xpath->query('//a[@hreflang]') as $link) {
            self::assertStringStartsWith(Stage16DevelopmentProfile::URL.'/', $link->getAttribute('href'));
            self::assertNull(parse_url($link->getAttribute('href'), PHP_URL_QUERY));
        }
        foreach (['client_id', 'status', 'reviewed_by', 'seller_application_id', 'activation_enabled'] as $field) {
            self::assertSame(0, $xpath->query('//input[@name="'.$field.'"]')->length);
        }
        self::assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));

        return $xpath;
    }

    private function removeRuntime(string $path): void
    {
        $root = str_replace('\\', '/', (string) realpath(sys_get_temp_dir()));
        if (!str_starts_with($this->runtime, $root.'/samass-stage18c-render-') || !str_starts_with($path.'/', $this->runtime.'/') || is_link($path)) {
            throw new LogicException('Only this synthetic test runtime may be removed.');
        }
        foreach (new \FilesystemIterator($path, \FilesystemIterator::SKIP_DOTS) as $entry) {
            if ($entry->isLink()) { throw new LogicException('Linked synthetic runtime refused.'); }
            $entry->isDir() ? $this->removeRuntime(str_replace('\\', '/', $entry->getPathname())) : unlink($entry->getPathname());
        }
        rmdir($path);
    }
}
