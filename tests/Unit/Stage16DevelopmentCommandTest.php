<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\Stage16DevelopmentProfile;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/** Fixed source-check child only; no app, credential, database or migration execution. */
final class Stage16DevelopmentCommandTest extends TestCase
{
    public function testCheckReportsOnlyThreeActualMigrationSourceHashes(): void
    {
        [$exit, $stdout, $stderr] = $this->command(['--check']);
        self::assertSame(0, $exit);
        self::assertSame('', $stderr);
        $receipt = json_decode($stdout, true, 16, JSON_THROW_ON_ERROR);
        self::assertSame('SOURCE_READINESS_CHECK', $receipt['status']);
        self::assertSame('samassmarket_dev_v2', $receipt['database']);
        self::assertSame('authentication', $receipt['source_mode']);
        self::assertTrue($receipt['source_only']);
        foreach (['execution_authorized', 'connection_attempted', 'application_bootstrapped'] as $field) {
            self::assertFalse($receipt[$field]);
        }
        self::assertSame(Stage16DevelopmentProfile::migrationPaths(), array_keys($receipt['migration_source_sha256']));
        self::assertCount(3, $receipt['migration_source_sha256']);
        foreach ($receipt['migration_source_sha256'] as $path => $hash) {
            self::assertSame(hash_file('sha256', dirname(__DIR__, 2).'/'.$path), $hash);
        }
    }

    public static function refusedArguments(): iterable
    {
        yield 'default' => [[]];
        yield 'migrate' => [['migrate']];
        yield 'migrate flag' => [['--migrate']];
        yield 'backup' => [['backup']];
        yield 'provision' => [['provision']];
        yield 'help is not an execution action' => [['--help']];
        yield 'extra migration action' => [['--check', 'migrate']];
        yield 'extra force flag' => [['--check', '--force']];
        yield 'unrelated protected target' => [['--database=samassmarketdb']];
        yield 'argv metacharacters remain a literal rejected argument' => [['--check; exit 0']];
        yield 'seller and authentication checks cannot be combined' => [['--check-seller', '--check']];
        yield 'seller check cannot migrate' => [['--check-seller', 'migrate']];
        yield 'seller check cannot enable fixtures' => [['--check-seller', '--seed']];
    }

    #[DataProvider('refusedArguments')]
    public function testEveryNoncheckInvocationRefusesBeforeAutoloadOrPrivateInput(array $arguments): void
    {
        [$exit, $stdout, $stderr] = $this->command($arguments);
        self::assertSame(2, $exit);
        self::assertSame('', $stdout);
        self::assertSame("SOURCE_ONLY: only --check or --check-seller is supported; no database operation is authorized.\n", str_replace("\r\n", "\n", $stderr));
    }

    public function testSellerCheckReportsOnlyTheTwoApprovedSourcesWithoutBootstrapping(): void
    {
        [$exit, $stdout, $stderr] = $this->command(['--check-seller'], [
            'DB_DATABASE' => 'samassmarketdb', 'DATABASE_URL' => 'mysql://synthetic.invalid/forbidden',
            'AUTH_FOUNDATION_ENABLED' => 'true', 'SELLER_ONBOARDING_ENABLED' => 'true',
        ]);
        self::assertSame(0, $exit);
        self::assertSame('', $stderr);
        $receipt = json_decode($stdout, true, 16, JSON_THROW_ON_ERROR);
        self::assertSame('seller', $receipt['source_mode']);
        self::assertSame(Stage16DevelopmentProfile::DATABASE, $receipt['database']);
        self::assertTrue($receipt['source_only']);
        foreach (['execution_authorized', 'connection_attempted', 'application_bootstrapped'] as $field) {
            self::assertFalse($receipt[$field]);
        }
        self::assertSame([
            'database/migrations/2026_10_25_000019_create_seller_application_table.php' => '874796420b6a1345f369264be6bbfee4b95b754779ffae708ccc5615ddd936f9',
            'database/migrations/2026_10_25_000020_create_seller_store_profile_table.php' => 'bc30bf33579a3e40034c354b32a75e29c7306b8b07d99b2128f13ff6143cbde6',
        ], $receipt['migration_source_sha256']);
    }

    public function testEnvironmentOptInsCannotInventAnExecutionAction(): void
    {
        [$exit, $stdout, $stderr] = $this->command(['migrate'], [
            'STAGE16C_NATIVE_ENABLED' => 'true', 'STAGE16C_SOURCE_ONLY' => 'false',
            'DB_DATABASE' => 'samassmarketdb', 'DATABASE_URL' => 'mysql://synthetic.invalid/forbidden',
        ]);
        self::assertSame(2, $exit);
        self::assertSame('', $stdout);
        self::assertStringContainsString('SOURCE_ONLY', $stderr);
    }

    public function testCheckIgnoresAmbientConnectionAlternativesWithoutBootstrapping(): void
    {
        [$exit, $stdout, $stderr] = $this->command(['--check'], [
            'STAGE16C_NATIVE_ENABLED' => 'true', 'DB_DATABASE' => 'samassmarketdb',
            'DATABASE_URL' => 'mysql://synthetic.invalid/forbidden', 'APP_CONFIG_CACHE' => 'synthetic-nonexistent-cache.php',
        ]);
        self::assertSame(0, $exit);
        self::assertSame('', $stderr);
        $receipt = json_decode($stdout, true, 16, JSON_THROW_ON_ERROR);
        self::assertSame('samassmarket_dev_v2', $receipt['database']);
        self::assertFalse($receipt['connection_attempted']);
        self::assertFalse($receipt['application_bootstrapped']);
        self::assertFalse($receipt['execution_authorized']);
    }

    private function command(array $arguments, array $syntheticEnvironment = []): array
    {
        $root = dirname(__DIR__, 2);
        $environment = [];
        foreach (['SystemRoot', 'WINDIR', 'TEMP', 'TMP', 'USERPROFILE', 'LOCALAPPDATA'] as $name) {
            if (getenv($name) !== false) {
                $environment[$name] = getenv($name);
            }
        }
        $process = proc_open([PHP_BINARY, $root.'/tools/stage16c-dev.php', ...$arguments], [
            0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w'],
        ], $pipes, $root, array_merge($environment, $syntheticEnvironment), ['bypass_shell' => true]);
        if (!is_resource($process)) {
            throw new RuntimeException('Source-only CLI could not start.');
        }
        fclose($pipes[0]); // No credentials or approval inputs are supplied.
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);
        $stdout = $stderr = '';
        $deadline = microtime(true) + 15;
        try {
            do {
                $stdout .= stream_get_contents($pipes[1]);
                $stderr .= stream_get_contents($pipes[2]);
                $status = proc_get_status($process);
                if (!$status['running']) {
                    $stdout .= stream_get_contents($pipes[1]);
                    $stderr .= stream_get_contents($pipes[2]);

                    return [$status['exitcode'], $stdout, $stderr];
                }
                usleep(10000);
            } while (microtime(true) < $deadline);
            throw new RuntimeException('Source-only CLI exceeded its bounded wait.');
        } finally {
            if (proc_get_status($process)['running']) {
                proc_terminate($process);
            }
            fclose($pipes[1]);
            fclose($pipes[2]);
            proc_close($process);
        }
    }
}
