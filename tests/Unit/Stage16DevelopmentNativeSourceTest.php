<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use RuntimeException;

/** Compile the real inheritance tree; php -l alone cannot detect final-method collisions. */
final class Stage16DevelopmentNativeSourceTest extends TestCase
{
    public function testNativeAcceptanceClassLoadsWithoutApplicationOrPrivateContext(): void
    {
        $source = <<<'PHP'
declare(strict_types=1);
ini_set('zend.exception_ignore_args', '1');
ini_set('display_errors', '0');
ini_set('log_errors', '0');
define('STAGE16C_SOURCE_ONLY', true);
require getcwd().'/vendor/autoload.php';
require getcwd().'/tests/Feature/Stage16DevelopmentNativeTest.php';
$test = new ReflectionClass(Tests\Feature\Stage16DevelopmentNativeTest::class);
$container = new ReflectionClass(Illuminate\Container\Container::class);
echo json_encode([
    'loaded' => $test->isSubclassOf(Illuminate\Foundation\Testing\TestCase::class),
    'source_only' => STAGE16C_SOURCE_ONLY,
    'native_context_present' => array_key_exists('stage16c_native', $GLOBALS),
    'application_initialized' => $container->getStaticPropertyValue('instance') !== null,
    'profile_loaded' => class_exists(App\Support\Stage16DevelopmentProfile::class, false),
    'private_status_helper' => $test->getMethod('assertHttpStatus')->isPrivate(),
    'inherited_status_preserved' => $test->getMethod('status')->isFinal()
        && $test->getMethod('status')->getDeclaringClass()->getName() === PHPUnit\Framework\TestCase::class,
], JSON_THROW_ON_ERROR);
PHP;
        $environment = [];
        foreach (['SystemRoot', 'WINDIR', 'TEMP', 'TMP'] as $name) {
            if (getenv($name) !== false) { $environment[$name] = getenv($name); }
        }
        $process = proc_open([PHP_BINARY, '-d', 'zend.exception_ignore_args=1', '-d', 'display_errors=0',
            '-d', 'log_errors=0', '-r', $source], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes, dirname(__DIR__, 2), $environment, ['bypass_shell' => true]);
        if (!is_resource($process)) { throw new RuntimeException('Source class-loading child could not start.'); }
        fclose($pipes[0]); // No private input, bootstrap, credentials or native approval context.
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);
        $stdout = $stderr = '';
        $deadline = microtime(true) + 15;
        try {
            do {
                $stdout .= stream_get_contents($pipes[1]);
                $stderr .= stream_get_contents($pipes[2]);
                $status = proc_get_status($process);
                if (strlen($stdout) > 16384 || strlen($stderr) > 16384) {
                    throw new RuntimeException('Source class-loading output exceeded its bound.');
                }
                if (!$status['running']) {
                    $stdout .= stream_get_contents($pipes[1]);
                    $stderr .= stream_get_contents($pipes[2]);
                    self::assertSame(0, $status['exitcode'], 'Native acceptance inheritance must compile.');
                    self::assertSame('', $stderr, 'Source loading must have no diagnostic output.');
                    self::assertSame([
                        'loaded' => true, 'source_only' => true, 'native_context_present' => false,
                        'application_initialized' => false, 'profile_loaded' => false,
                        'private_status_helper' => true, 'inherited_status_preserved' => true,
                    ], json_decode($stdout, true, 8, JSON_THROW_ON_ERROR));

                    return;
                }
                usleep(10000);
            } while (microtime(true) < $deadline);
            throw new RuntimeException('Source class-loading child exceeded its bounded wait.');
        } finally {
            if (proc_get_status($process)['running']) { proc_terminate($process); }
            fclose($pipes[1]);
            fclose($pipes[2]);
            proc_close($process);
        }
    }
}
