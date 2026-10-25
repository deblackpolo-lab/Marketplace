<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Client;
use App\Support\Stage16DevelopmentProfile;
use DOMDocument;
use DOMXPath;
use Illuminate\Container\Container;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\HandleExceptions;
use Illuminate\Http\Request;
use Illuminate\Notifications\Notification as NativeNotification;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Testing\Fakes\MailFake;
use Illuminate\Support\Testing\Fakes\NotificationFake;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Actual Kernel rendering with synthetic settings and native database access denied. */
final class Stage16DevelopmentRenderingTest extends TestCase
{
    private ?Stage16DevelopmentProfile $profile = null;
    private ?Application $app = null;
    private string $runtime = '';

    protected function tearDown(): void
    {
        try {
            if ($this->app !== null) {
                self::assertSame([], $this->app['db']->getConnections(), 'Rendering must not create a database connection.');
                self::assertSame(0, $this->profile->connectionsVerified);
            }
        } finally {
            HandleExceptions::flushState($this);
            $this->app?->flush();
            $this->profile?->restoreEnvironment();
            Facade::clearResolvedInstances();
            Facade::setFacadeApplication(null);
            Model::unsetConnectionResolver();
            Container::setInstance(null);
            if ($this->runtime !== '') {
                $this->removeOwnedRuntime($this->runtime);
            }
        }
    }

    public static function forms(): iterable
    {
        foreach (['en', 'fr'] as $locale) {
            $prefix = $locale === 'fr' ? '/fr' : '';
            foreach ([
                ['client', 'client_login', 'clientPost', ['email', 'password']],
                ['admin', 'admin_login', 'loginPost', ['login', 'password']],
                ['register', 'create_account', 'registerPost', ['last_name', 'first_name', 'email', 'telephone_optional', 'address_optional', 'password', 'confirm_password']],
                ['forgot-password', 'forgot_password', 'forgot-password', ['email']],
                ['reset-password/'.str_repeat('a', 64), 'reset_password', 'reset-password', ['email', 'new_password', 'confirm_password']],
            ] as [$path, $heading, $action, $labels]) {
                yield $locale.'-'.$heading => [$locale, $prefix.'/'.$path, $heading, $prefix.'/'.$action, $labels];
            }
        }
    }

    #[DataProvider('forms')]
    public function testBilingualFormsUseNormalKernelWithoutDatabaseAccess(string $locale, string $uri, string $heading, string $action, array $labels): void
    {
        $app = $this->application($uri);
        $kernel = $app->make(HttpKernel::class);
        $request = Request::create(Stage16DevelopmentProfile::URL.$uri, 'GET', [], [], [], ['HTTP_ACCEPT' => 'text/html']);
        $response = $kernel->handle($request);
        try {
            self::assertSame(200, $response->getStatusCode());
            self::assertSame($locale, $app->getLocale());
            $xpath = $this->html((string) $response->getContent());
            $translations = require dirname(__DIR__, 2).'/resources/lang/'.$locale.'/authstage16.php';
            self::assertSame($locale, $xpath->evaluate('string(/html/@lang)'));
            self::assertSame($translations[$heading], $xpath->evaluate('normalize-space(string(//h1))'));
            self::assertSame(1, $xpath->query('//form')->length);
            self::assertSame('post', $xpath->evaluate('string(//form/@method)'));
            $formUrl = (string) $xpath->evaluate('string(//form/@action)');
            self::assertSame($action, parse_url($formUrl, PHP_URL_PATH));
            self::assertTrue(str_starts_with($formUrl, Stage16DevelopmentProfile::URL.'/'));
            foreach ($labels as $key) {
                $actualLabels = array_map(static fn ($node): string => trim($node->textContent), iterator_to_array($xpath->query('//label')));
                self::assertContains($translations[$key], $actualLabels);
            }
            $csrf = $xpath->query('//form/input[@type="hidden" and @name="_token"]');
            self::assertSame(1, $csrf->length);
            self::assertTrue(strlen($csrf->item(0)->getAttribute('value')) === 40, 'A native session CSRF field is required.');
            foreach ($xpath->query('//input[@type="password"]') as $password) {
                self::assertTrue(!$password->hasAttribute('value') || $password->getAttribute('value') === '', 'Passwords must never be refilled.');
                self::assertSame('72', $password->getAttribute('maxlength'));
            }
            $alternates = $xpath->query('//a[@hreflang]');
            self::assertSame($heading === 'reset_password' ? 0 : 2, $alternates->length);
            foreach ($alternates as $alternate) {
                $url = $alternate->getAttribute('href');
                self::assertTrue(in_array($alternate->getAttribute('hreflang'), ['en', 'fr'], true));
                self::assertTrue(str_starts_with($url, Stage16DevelopmentProfile::URL.'/'));
                self::assertTrue(parse_url($url, PHP_URL_QUERY) === null, 'Locale links must not contain proof query strings.');
                self::assertTrue(!str_contains($url, str_repeat('a', 64)), 'Locale links must not contain reset proofs.');
            }
            if ($heading === 'reset_password') {
                self::assertSame(1, $xpath->query('//input[@name="token" and @type="hidden"]')->length);
                self::assertTrue($xpath->evaluate('string(//input[@name="token"]/@value)') === str_repeat('a', 64));
            }
            self::assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
            self::assertSame('no-referrer', $response->headers->get('Referrer-Policy'));
            self::assertInstanceOf(MailFake::class, Mail::getFacadeRoot());
            self::assertInstanceOf(NotificationFake::class, Notification::getFacadeRoot());
            Mail::assertNothingOutgoing();
            Notification::assertNothingSent();
        } finally {
            $kernel->terminate($request, $response);
        }
    }

    public function testBothLocalesKeepAllFortyFourAuthenticationKeys(): void
    {
        $en = require dirname(__DIR__, 2).'/resources/lang/en/authstage16.php';
        $fr = require dirname(__DIR__, 2).'/resources/lang/fr/authstage16.php';
        self::assertCount(44, $en);
        self::assertSame(array_keys($en), array_keys($fr));
        foreach ([$en, $fr] as $translations) {
            foreach ($translations as $value) {
                self::assertIsString($value);
                self::assertNotSame('', trim($value));
            }
        }
    }

    public static function notifications(): iterable
    {
        foreach (['en', 'fr'] as $locale) {
            foreach (['reset', 'verification'] as $kind) {
                yield $locale.'-'.$kind => [$locale, $kind];
            }
        }
    }

    #[DataProvider('notifications')]
    public function testNativeFakeDeliveryCapturesOnlyTrustedFictionalActionInMemory(string $locale, string $kind): void
    {
        $app = $this->bootHttp($locale === 'fr' ? '/fr/client' : '/client');
        $app->setLocale($locale);
        $client = (new Client)->forceFill(['id' => 900001, 'email' => 'stage16c-fictional@example.test']);
        // Warm the native generator with an untrusted incoming root; callbacks must still pin APP_URL.
        $app['url']->setRequest(Request::create('https://untrusted.example.invalid/client'));
        $app['url']->route('client');
        $kind === 'reset' ? $client->sendPasswordResetNotification(str_repeat('b', 64)) : $client->sendEmailVerificationNotification();
        $captured = $this->profile->captureNotifications();
        self::assertCount(1, $captured);
        self::assertSame($kind, $captured[0]['kind']);
        $parts = parse_url($captured[0]['url']);
        self::assertTrue(is_array($parts));
        self::assertTrue(($parts['scheme'] ?? null) === 'http' && ($parts['host'] ?? null) === '127.0.0.1' && ($parts['port'] ?? null) === 8046, 'Action origin must remain the fixed trusted loopback origin.');
        self::assertTrue(str_starts_with($parts['path'], $locale === 'fr' ? '/fr/' : '/'));
        self::assertTrue($locale === 'fr' || !str_starts_with($parts['path'], '/fr/'));
        parse_str($parts['query'] ?? '', $query);
        if ($kind === 'reset') {
            self::assertTrue(str_ends_with($parts['path'], '/reset-password/'.str_repeat('b', 64)));
            self::assertTrue(($query['email'] ?? null) === 'stage16c-fictional@example.test');
        } else {
            self::assertTrue(isset($query['expires'], $query['signature']));
            self::assertTrue($app['url']->hasValidSignature(Request::create($captured[0]['url'])));
        }
        self::assertSame($locale, $app->getLocale());
        Mail::assertNothingOutgoing();
    }

    public function testCaptureRejectsNonfictionalRecipientsBeforeReturningProofs(): void
    {
        $this->bootHttp('/client');
        $client = (new Client)->forceFill(['id' => 900002, 'email' => 'synthetic@example.invalid']);
        $client->sendPasswordResetNotification(str_repeat('c', 64));
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Only fictional native authentication notifications may be captured.');
        $this->profile->captureNotifications();
    }

    public function testCaptureRejectsUnrelatedNotificationTypes(): void
    {
        $this->bootHttp('/client');
        $client = (new Client)->forceFill(['id' => 900003, 'email' => 'stage16c-fictional@example.test']);
        $client->notify(new class extends NativeNotification {
            public function via($notifiable): array { return ['mail']; }
        });
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Only fictional native authentication notifications may be captured.');
        $this->profile->captureNotifications();
    }

    public function testNormalApplicationDatabaseResolutionStopsBeforeNativeFactoryCanConnect(): void
    {
        $app = $this->application('/client');
        $app->make(ConsoleKernel::class)->bootstrap();
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Database access denied; separate execution approval required.');
        $app['db']->connection('mysql');
    }

    private function application(string $uri): Application
    {
        self::assertTrue(defined('STAGE16C_SOURCE_ONLY') && STAGE16C_SOURCE_ONLY === true, 'This test requires the dedicated source-only bootstrap.');
        $directory = sys_get_temp_dir().'/samass-stage16c-render-'.bin2hex(random_bytes(12));
        self::assertTrue(mkdir($directory, 0700));
        $this->runtime = str_replace('\\', '/', (string) realpath($directory));
        foreach (['sessions', 'cache', 'views', 'bootstrap', 'storage/framework', 'storage/logs'] as $child) {
            self::assertTrue(mkdir($this->runtime.'/'.$child, 0700, true));
        }
        $this->profile = new Stage16DevelopmentProfile([
            'runtime_directory' => $this->runtime,
            'password' => str_repeat('synthetic-no-database-password-', 2),
            'application_key' => 'base64:'.base64_encode(random_bytes(32)),
            'purpose' => 'runtime', 'database_access' => false,
        ]);
        $this->app = $this->profile->application($uri);

        return $this->app;
    }

    private function html(string $html): DOMXPath
    {
        $document = new DOMDocument;
        self::assertTrue($document->loadHTML('<?xml encoding="utf-8" ?>'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING));

        return new DOMXPath($document);
    }

    private function bootHttp(string $uri): Application
    {
        $app = $this->application($uri);
        $kernel = $app->make(HttpKernel::class);
        $request = Request::create(Stage16DevelopmentProfile::URL.$uri, 'GET');
        $response = $kernel->handle($request);
        try {
            self::assertSame(200, $response->getStatusCode());
        } finally {
            $kernel->terminate($request, $response);
        }

        return $app;
    }

    private function removeOwnedRuntime(string $path): void
    {
        $root = str_replace('\\', '/', (string) realpath(sys_get_temp_dir()));
        if (!str_starts_with($this->runtime, $root.'/samass-stage16c-render-') || !str_starts_with($path.'/', $this->runtime.'/') || is_link($path)) {
            throw new LogicException('Only this synthetic test runtime may be removed.');
        }
        foreach (new \FilesystemIterator($path, \FilesystemIterator::SKIP_DOTS) as $entry) {
            if ($entry->isLink()) {
                throw new LogicException('Linked synthetic runtime entry refused.');
            }
            $entry->isDir() ? $this->removeOwnedRuntime(str_replace('\\', '/', $entry->getPathname())) : unlink($entry->getPathname());
        }
        rmdir($path);
    }
}
