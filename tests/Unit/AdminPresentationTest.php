<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\Stage16DevelopmentProfile;
use Illuminate\Foundation\Bootstrap\HandleExceptions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\TestCase;

/** Presentation-only checks: no credentials, native connector, SQL or HTTP login. */
final class AdminPresentationTest extends TestCase
{
    /** Preserve callbacks owned by the preceding test rather than a disposed app. */
    private array $paginationResolvers = [];

    protected function setUp(): void
    {
        parent::setUp();
        foreach ([
            \Illuminate\Pagination\Paginator::class => ['currentPathResolver', 'currentPageResolver', 'queryStringResolver', 'viewFactoryResolver'],
            \Illuminate\Pagination\CursorPaginator::class => ['currentCursorResolver'],
        ] as $class => $properties) {
            foreach ($properties as $name) {
                $property = new \ReflectionProperty($class, $name);
                $this->paginationResolvers[] = [$property, $property->getValue()];
            }
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->paginationResolvers as [$property, $value]) {
            $property->setValue(null, $value);
        }
        $this->paginationResolvers = [];
        parent::tearDown();
    }

    public function test_native_pages_keep_sample_models_out_and_preserve_logout(): void
    {
        self::assertFalse(defined('SAMASS_ADMIN_REFERENCE_RENDERER'));
        $runtime = str_replace('\\', '/', sys_get_temp_dir()).'/samass-admin-source-'.bin2hex(random_bytes(12));
        mkdir($runtime, 0700);
        $runtime = str_replace('\\', '/', (string) realpath($runtime));
        foreach (['sessions','cache','views','bootstrap','storage/framework','storage/logs'] as $child) {
            mkdir($runtime.'/'.$child, 0700, true);
        }
        $profile = new Stage16DevelopmentProfile([
            'runtime_directory' => $runtime,
            'password' => str_repeat('synthetic-no-database-', 2),
            'application_key' => 'base64:'.base64_encode(random_bytes(32)),
            'database_access' => false,
        ]);
        $app = null;
        try {
            $app = $profile->application('/admin/account');
            $app->make(\Illuminate\Contracts\Http\Kernel::class)->bootstrap();
            $app['config']->set('session.driver', 'array');
            $app['session']->forgetDrivers();
            $app['session']->driver()->start();
            $app['view']->share('errors', new \Illuminate\Support\ViewErrorBag);
            $definitions = json_decode(file_get_contents(resource_path('views/auth/stage16/admin/definitions.json')), true, 512, JSON_THROW_ON_ERROR);
            self::assertCount(19, $definitions);
            $pages = ['dashboard', ...array_keys($definitions)];
            foreach (['en','fr'] as $locale) {
                $app->setLocale($locale);
                \Mcamara\LaravelLocalization\Facades\LaravelLocalization::setLocale($locale);
                foreach ($pages as $page) {
                    $request = Request::create('http://127.0.0.1:8046/admin/account', 'GET', [
                        'view' => $page, 'demo' => '1',
                        'adminPreview' => ['demo' => true, 'metrics' => ['LEAK-SAMPLE-999']],
                    ]);
                    $request->setRouteResolver(fn () => $app['router']->getRoutes()->getByName('auth.admin-status'));
                    $app->instance('request', $request);
                    $html = $app['view']->make('auth.stage16.admin-status', [
                        'administrator' => (object) ['nom_user' => 'Authorized <Admin>'],
                        'adminPreview' => ['demo' => true, 'metrics' => ['LEAK-SAMPLE-999']],
                    ])->render();
                    self::assertStringNotContainsString('LEAK-SAMPLE-999', $html, $page);
                    self::assertStringNotContainsString('SAMPLE DATA', $html, $page);
                    self::assertStringNotContainsString('data-ad-demo="true"', $html, $page);
                    self::assertStringNotContainsString('adminpages.', $html, $page);
                    self::assertStringContainsString('Authorized &lt;Admin&gt;', $html, $page);
                    self::assertStringContainsString('data-admin-page="'.$page.'"', $html, $page);
                    self::assertStringContainsString('name="_token"', $html, $page);
                    self::assertStringContainsString('method="post"', $html, $page);
                    preg_match_all('/<a\\b([^>]*data-admin-destination="([^"]+)"[^>]*)>/', $html, $links, PREG_SET_ORDER);
                    self::assertCount(20, $links);
                    $active = array_values(array_filter($links, fn ($link) => str_contains($link[1], 'aria-current="page"')));
                    self::assertCount(1, $active);
                    self::assertSame($page, $active[0][2]);
                }
                foreach (['unrecognized','../../unsafe', ['settings']] as $invalid) {
                    $request = Request::create('http://127.0.0.1:8046/admin/account', 'GET', ['view' => $invalid]);
                    $request->setRouteResolver(fn () => $app['router']->getRoutes()->getByName('auth.admin-status'));
                    $app->instance('request', $request);
                    $html = $app['view']->make('auth.stage16.admin-status', ['administrator' => (object) ['nom_user' => 'Authorized Admin']])->render();
                    self::assertStringContainsString('data-admin-page="dashboard"', $html);
                }
            }
            self::assertSame(0, $profile->connectionsVerified);
            self::assertSame([], $app['db']->getConnections());
        } finally {
            HandleExceptions::flushState($this);
            $app?->flush();
            $profile->restoreEnvironment();
            Facade::clearResolvedInstances();
            Facade::setFacadeApplication(null);
            $this->removeOwnedRuntime($runtime, $runtime);
        }
    }

    public function test_translation_keys_and_financial_policy_disclosures(): void
    {
        $root = dirname(__DIR__, 2);
        $en = require $root.'/resources/lang/en/adminpages.php';
        $fr = require $root.'/resources/lang/fr/adminpages.php';
        self::assertSame(array_keys($en), array_keys($fr));
        self::assertSame(count($en), count(array_unique(array_keys($en))));
        foreach (['policy_notice','permission_truth','security_truth','backup_truth','no_document','preview_notice','native_notice'] as $key) {
            self::assertNotEmpty($en[$key]);
            self::assertNotEmpty($fr[$key]);
        }
        self::assertStringContainsString('not approved marketplace policy', $en['policy_notice']);
        self::assertStringContainsString('No real grants', $en['permission_truth']);
        self::assertStringContainsString('No invoice', $en['no_document']);
    }

    private function removeOwnedRuntime(string $path, string $owned): void
    {
        $base = str_replace('\\', '/', (string) realpath(sys_get_temp_dir()));
        $resolved = str_replace('\\', '/', (string) realpath($path));
        if (!str_starts_with($owned, $base.'/samass-admin-source-') || !str_starts_with($resolved.'/', $owned.'/') || is_link($path)) {
            throw new \LogicException('Only the exact owned source-test runtime may be removed.');
        }
        foreach (new \FilesystemIterator($path, \FilesystemIterator::SKIP_DOTS) as $entry) {
            if ($entry->isLink()) throw new \LogicException('Linked runtime refused.');
            if ($entry->isDir()) $this->removeOwnedRuntime(str_replace('\\', '/', $entry->getPathname()), $owned);
            else unlink($entry->getPathname());
        }
        rmdir($path);
    }
}
