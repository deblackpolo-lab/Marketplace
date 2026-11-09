<?php

declare(strict_types=1);

namespace Tests\Unit;

use DOMDocument;
use DOMXPath;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Request;
use Illuminate\View\Compilers\BladeCompiler;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Support\Stage16AuthFixtures;

/** Real Blade icon fragments/native asset URLs; no app bootstrap, PDO or HTTP. */
final class Stage18IconAssetTest extends TestCase
{
    private Stage16AuthFixtures $fixture;

    protected function setUp(): void
    {
        self::assertTrue(defined('STAGE18_SOURCE_ONLY') && STAGE18_SOURCE_ONLY === true);
        $this->fixture = new Stage16AuthFixtures;
    }

    protected function tearDown(): void
    {
        $this->fixture->close();
    }

    public static function localizedRequests(): iterable
    {
        yield 'canonical English' => ['en', '/'];
        yield 'explicit English before redirect' => ['en', '/en/'];
        yield 'French' => ['fr', '/fr/'];
        yield 'French without trailing slash' => ['fr', '/fr'];
    }

    #[DataProvider('localizedRequests')]
    public function testEveryActualHomeIconFragmentRendersCanonicalAssetForBothLocales(string $locale, string $path): void
    {
        $origin = 'http://127.0.0.1:8046';
        $this->fixture->app->setLocale($locale);
        $this->fixture->url->setRequest(Request::create($origin.$path));
        $source = file_get_contents(dirname(__DIR__, 2).'/resources/views/accueil.blade.php');
        self::assertIsString($source);
        self::assertSame(4, preg_match_all('/<img\b[^>]*icon-slider\.png[^>]*>/', $source, $matches));
        $compiler = new BladeCompiler(new Filesystem, sys_get_temp_dir());
        // Compile the exact four source tags in memory; do not render the home's
        // unrelated database-backed layout or write compiled views/runtime files.
        $compiled = $compiler->compileString(implode("\n", $matches[0]));
        ob_start();
        try {
            eval('?>'.$compiled);
            $html = (string) ob_get_contents();
        } finally {
            ob_end_clean();
        }
        $document = new DOMDocument;
        self::assertTrue($document->loadHTML('<!doctype html><html><body>'.$html.'</body></html>', LIBXML_NONET));
        $xpath = new DOMXPath($document);
        self::assertSame(4, $xpath->query('//img')->length);
        foreach ($xpath->query('//img') as $image) {
            self::assertSame($origin.'/assets/images/icon-slider.png', $image->getAttribute('src'));
            self::assertSame('', $image->getAttribute('alt'));
            self::assertSame($origin.'/assets/images/icon-slider.png', (string) UriResolver::resolve(new Uri($origin.$path), new Uri($image->getAttribute('src'))));
            self::assertFalse($image->hasAttribute('style'));
        }
        self::assertStringNotContainsString('/fr/assets/', $html);
        self::assertStringNotContainsString('{{', $html);
        self::assertSame($locale, $this->fixture->app->getLocale());
    }

    public function testRegressionDistinguishesTheConfirmedFrenchRelativePathAndPreservesExistingIconBytes(): void
    {
        $origin = 'http://127.0.0.1:8046';
        self::assertSame($origin.'/fr/assets/images/icon-slider.png', (string) UriResolver::resolve(new Uri($origin.'/fr/'), new Uri('assets/images/icon-slider.png')));
        self::assertSame($origin.'/assets/images/icon-slider.png', (string) UriResolver::resolve(new Uri($origin.'/'), new Uri('assets/images/icon-slider.png')));
        $file = dirname(__DIR__, 2).'/public/assets/images/icon-slider.png';
        self::assertFileExists($file);
        self::assertSame(1062, filesize($file));
        self::assertSame('21374d1ce48b6ec14bb77850d9979fc5b765f6fa9ddf4995222adc3f006ab21a', hash_file('sha256', $file));
        $image = getimagesize($file);
        self::assertIsArray($image);
        self::assertSame([13, 13, IMAGETYPE_PNG], array_slice($image, 0, 3));
        // The source-only container refuses any accidental database resolution.
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Database manager forbidden in source tests.');
        $this->fixture->app->make('db');
    }
}
