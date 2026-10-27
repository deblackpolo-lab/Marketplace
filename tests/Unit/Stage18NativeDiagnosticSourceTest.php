<?php

declare(strict_types=1);

namespace Tests\Unit;

use Illuminate\Container\Container;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use PDOException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use ReflectionProperty;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Tests\Feature\Stage18NativeSellerTest;
use Throwable;

/** Pure sanitizer/delegation regressions: no native bootstrap, application, evidence path or PDO. */
final class Stage18NativeDiagnosticSourceTest extends TestCase
{
    public function testLoadingNativeTestAndProjectingMetadataDoesNotBootstrapOrChangeProcessState(): void
    {
        $reflection = new \ReflectionClass(Container::class);
        $before = $reflection->getStaticPropertyValue('instance'); $environment = getenv();
        self::assertTrue(class_exists(Stage18NativeSellerTest::class));
        $metadata = $this->project(new \LogicException('Fictional private message must never be retained.'));
        self::assertSame('logic', $metadata['exceptions'][0]['category']);
        self::assertSame(\LogicException::class, $metadata['exceptions'][0]['exception_class']);
        self::assertSame('tests/Unit/Stage18NativeDiagnosticSourceTest.php', $metadata['exceptions'][0]['source_file']);
        self::assertIsInt($metadata['exceptions'][0]['source_line']);
        self::assertSame(['event', 'exceptions', 'chain_truncated', 'utc'], array_keys($metadata));
        self::assertSame(['category', 'exception_class', 'code', 'sqlstate', 'source_file', 'source_line'], array_keys($metadata['exceptions'][0]));
        self::assertSame($before, $reflection->getStaticPropertyValue('instance'));
        self::assertSame($environment, getenv());
        self::assertArrayNotHasKey('stage18_native', $GLOBALS);
    }

    public function testQueryAndPreviousPdoMetadataRetainSqlstateWithoutMessagesBindingsOrTraceArguments(): void
    {
        $private = 'FICTIONAL_PRIVATE_SECRET_NEVER_RETAIN';
        $pdo = new PDOException($private, 23000);
        $pdo->errorInfo = ['23000', 1062, $private];
        $query = new QueryException('synthetic-private-connection', 'select '.$private, [$private], $pdo);
        $metadata = $this->project($query); $json = json_encode($metadata, JSON_THROW_ON_ERROR);
        self::assertCount(2, $metadata['exceptions']);
        self::assertSame(QueryException::class, $metadata['exceptions'][0]['exception_class']);
        foreach ($metadata['exceptions'] as $exception) {
            self::assertSame('database', $exception['category']);
            self::assertSame(23000, $exception['code']);
            self::assertSame('23000', $exception['sqlstate']);
        }
        self::assertFalse($metadata['chain_truncated']);
        foreach ([$private, 'synthetic-private-connection', 'select ', 'bindings', 'message', 'trace', 'password', 'session'] as $forbidden) {
            self::assertStringNotContainsString($forbidden, $json);
        }
    }

    public function testAnonymousClassExternalPathsAndArbitraryStringCodesCannotBecomeEvidence(): void
    {
        $exception = new class extends PDOException {
            public function __construct()
            {
                parent::__construct('FICTIONAL PRIVATE MESSAGE');
                $this->code = 'FICTIONAL PRIVATE CODE';
                $this->errorInfo = ['FICTIONAL PRIVATE STATE', 1, 'FICTIONAL PRIVATE ERROR'];
            }
        };
        (new ReflectionProperty(\Exception::class, 'file'))->setValue($exception, 'C:/private/FICTIONAL-PRIVATE-FILENAME.php');
        $metadata = $this->project($exception); $first = $metadata['exceptions'][0];
        self::assertSame(Throwable::class, $first['exception_class']);
        self::assertNull($first['code']); self::assertNull($first['sqlstate']); self::assertNull($first['source_file']);
        self::assertStringNotContainsString('FICTIONAL', json_encode($metadata, JSON_THROW_ON_ERROR));
    }

    public function testPreviousExceptionProjectionHasAnExplicitEightExceptionBound(): void
    {
        $exception = new RuntimeException('Fictional private root');
        for ($i = 0; $i < 10; ++$i) { $exception = new RuntimeException('Fictional private wrapper', 0, $exception); }
        $metadata = $this->project($exception);
        self::assertCount(8, $metadata['exceptions']);
        self::assertTrue($metadata['chain_truncated']);
        self::assertLessThan(8192, strlen(json_encode($metadata, JSON_THROW_ON_ERROR)));
    }

    #[DataProvider('expectedResponses')]
    public function testExpectedRefusalsAreNotRecordedAsUnexpectedFailures(Throwable $exception, bool $disabled = false): void
    {
        self::assertFalse($this->unexpected($exception, $disabled));
    }

    public static function expectedResponses(): iterable
    {
        foreach ([401, 403, 404, 409, 419, 422, 429] as $status) {
            yield 'expected HTTP '.$status => [new \Symfony\Component\HttpKernel\Exception\HttpException($status)];
        }
        yield 'default off 503' => [new \Symfony\Component\HttpKernel\Exception\HttpException(503), true];
        yield 'authentication' => [new \Illuminate\Auth\AuthenticationException];
        yield 'authorization' => [new \Illuminate\Auth\Access\AuthorizationException];
        yield 'model absence' => [new \Illuminate\Database\Eloquent\ModelNotFoundException];
        yield 'record absence' => [new \Illuminate\Database\RecordNotFoundException];
        yield 'records absence' => [new \Illuminate\Database\RecordsNotFoundException];
        yield 'CSRF token' => [new \Illuminate\Session\TokenMismatchException];
        yield 'CSRF origin' => [new \Illuminate\Http\Exceptions\OriginMismatchException];
        yield 'explicit client response' => [new \Illuminate\Http\Exceptions\HttpResponseException(new Response('', 422))];
    }

    public function testOrdinaryValidationFailureIsExcludedWithoutAnApplicationOrValidatorFacade(): void
    {
        $validator = new class {
            public function errors(): \Illuminate\Support\MessageBag
            {
                return new \Illuminate\Support\MessageBag(['store_name' => ['Fictional invalid presentation']]);
            }
        };
        self::assertFalse($this->unexpected(new \Illuminate\Validation\ValidationException($validator), false));
    }

    #[DataProvider('unexpectedResponses')]
    public function testUnexpectedServerFailuresRemainCaptureCandidates(Throwable $exception, bool $disabled = false): void
    {
        self::assertTrue($this->unexpected($exception, $disabled));
    }

    public static function unexpectedResponses(): iterable
    {
        yield 'pre PDO fixture guard' => [new \LogicException('Fictional private guard context')];
        yield 'PDO error' => [new PDOException('Fictional private database error')];
        yield 'PHP error' => [new \TypeError('Fictional private PHP error')];
        yield 'HTTP 500' => [new \Symfony\Component\HttpKernel\Exception\HttpException(500)];
        yield 'enabled 503' => [new \Symfony\Component\HttpKernel\Exception\HttpException(503)];
        yield 'other failure while feature disabled' => [new \Symfony\Component\HttpKernel\Exception\HttpException(500), true];
        yield 'explicit server response' => [new \Illuminate\Http\Exceptions\HttpResponseException(new Response('', 500))];
    }

    public function testDelegateCapturesBeforeOriginalReportAndPreservesAllHandlerContractMethods(): void
    {
        $events = []; $exception = new RuntimeException('Fictional private message');
        $request = Request::create('/synthetic-source-only'); $response = new Response('unchanged', 500); $output = new \stdClass;
        $original = $this->createMock(ExceptionHandler::class);
        $original->expects(self::once())->method('report')->with(self::identicalTo($exception))
            ->willReturnCallback(static function () use (&$events): void { $events[] = 'original report'; });
        $original->expects(self::once())->method('shouldReport')->with(self::identicalTo($exception))->willReturn(false);
        $original->expects(self::once())->method('render')->with(self::identicalTo($request), self::identicalTo($exception))->willReturn($response);
        $original->expects(self::once())->method('renderForConsole')->with(self::identicalTo($output), self::identicalTo($exception));
        $handler = (new ReflectionMethod(Stage18NativeSellerTest::class, 'diagnosticHandler'))->invoke(null, $original,
            static function (Throwable $captured) use (&$events, $exception): void {
                self::assertSame($exception, $captured); $events[] = 'private capture';
            },
            static function (Throwable $captured, int $status) use (&$events, $exception): void {
                self::assertSame($exception, $captured); self::assertSame(500, $status); $events[] = 'rendered status';
            });
        $handler->report($exception);
        self::assertSame(['private capture', 'original report'], $events);
        self::assertFalse($handler->shouldReport($exception));
        self::assertSame($response, $handler->render($request, $exception));
        self::assertSame(['private capture', 'original report', 'rendered status'], $events);
        self::assertNull($handler->renderForConsole($output, $exception));
    }

    public function testCaptureFailureStopsBeforeOriginalHandlerAndPreservesTheFailureObject(): void
    {
        $original = $this->createMock(ExceptionHandler::class);
        $original->expects(self::never())->method('report');
        $failure = new \LogicException('Private evidence capture failed');
        $handler = (new ReflectionMethod(Stage18NativeSellerTest::class, 'diagnosticHandler'))->invoke(null, $original,
            static function () use ($failure): never { throw $failure; },
            static function (): never { self::fail('A failed capture cannot reach response metadata.'); });
        try {
            $handler->report(new RuntimeException('Fictional source-only failure'));
            self::fail('A failed private capture must not silently continue.');
        } catch (\LogicException $actual) {
            self::assertSame($failure, $actual);
        }
    }

    private function project(Throwable $exception): array
    {
        return (new ReflectionMethod(Stage18NativeSellerTest::class, 'exceptionMetadata'))->invoke(null, $exception);
    }

    private function unexpected(Throwable $exception, bool $disabled): bool
    {
        return (new ReflectionMethod(Stage18NativeSellerTest::class, 'unexpectedException'))->invoke(null, $exception, $disabled);
    }
}
