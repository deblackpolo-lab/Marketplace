<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Support\Stage19InventoryEntry as Entry;
use Throwable;

require_once dirname(__DIR__).'/Support/Stage19InventoryEntry.php';

/** Actual file-only guard. No application, connector, credentials or worker entry. */
final class Stage19InventoryEntryTest extends TestCase
{
    #[DataProvider('waiterQueries')]
    public function test_waiter_query_accepts_only_the_three_exact_bound_forms(mixed $query, int $client, bool $expected): void
    {
        self::assertSame($expected, Entry::waiterQueryMatches($query, $client));
    }

    public static function waiterQueries(): array
    {
        // Independent SQL literals: do not derive the expectation from lockSql().
        return [
            'A prepared' => ['select * from `client` where `client`.`id` = ? limit 1 for update', 225, true],
            'A numeric' => ['select * from `client` where `client`.`id` = 225 limit 1 for update', 225, true],
            'A string binding' => ["select * from `client` where `client`.`id` = '225' limit 1 for update", 225, true],
            'B prepared' => ['select * from `client` where `client`.`id` = ? limit 1 for update', 226, true],
            'B numeric' => ['select * from `client` where `client`.`id` = 226 limit 1 for update', 226, true],
            'B string binding' => ["select * from `client` where `client`.`id` = '226' limit 1 for update", 226, true],
            'unapproved client' => ['select * from `client` where `client`.`id` = ? limit 1 for update', 227, false],
            'other actor' => ['select * from `client` where `client`.`id` = 226 limit 1 for update', 225, false],
            'trailing SQL' => ['select * from `client` where `client`.`id` = 225 limit 1 for update; select 1', 225, false],
            'unexpected comment' => ['/* unrelated */ select * from `client` where `client`.`id` = 225 limit 1 for update', 225, false],
            'unexpected case' => ['SELECT * from `client` where `client`.`id` = 225 limit 1 for update', 225, false],
            'missing query' => [null, 225, false],
        ];
    }

    #[DataProvider('positiveActions')]
    public function test_complete_controlled_bindings_pass_without_loading_an_executable(string $action): void
    {
        [$directory, $context] = $this->fixture($action);
        $before = $this->hashes($directory);
        $included = get_included_files();
        [$result, $error, $autoload] = $this->call($directory.'/context.json', $action);
        self::assertNull($error);
        self::assertSame($context, $result);
        self::assertSame([], $autoload);
        self::assertSame($before, $this->hashes($directory));
        self::assertSame($included, get_included_files());
    }

    public static function positiveActions(): array
    {
        return ['fresh preflight' => ['preflight'], 'execute after complete prior receipts' => ['execute']];
    }

    #[DataProvider('forbiddenActions')]
    public function test_forbidden_operations_reject_before_even_reading_context(string $action): void
    {
        $this->reject('a-context-that-does-not-exist', $action, 'entry_action');
    }

    public static function forbiddenActions(): array
    {
        return array_combine(['initial', 'fixtures', 'migrate', 'qualify', 'cleanup'],
            array_map(static fn (string $action): array => [$action], ['initial', 'fixtures', 'migrate', 'qualify', 'cleanup']));
    }

    public function test_workspace_files_cannot_be_an_execution_context(): void
    {
        $this->reject(__FILE__, 'preflight', 'entry_private_directory');
    }

    #[DataProvider('authorityChanges')]
    public function test_changed_authority_or_target_cannot_reach_later_gates(string $field, mixed $value): void
    {
        [$directory, $context] = $this->fixture('preflight');
        $context[$field] = $value;
        $this->writeContext($directory, $context);
        $this->reject($directory.'/context.json', 'preflight', 'entry_authority');
    }

    public static function authorityChanges(): array
    {
        return [
            'previous owner' => ['authorization', 'owner-attachment-e3d771b8-1e7c-49b2-acf7-8593e09a8e7b'],
            'protected database' => ['database', 'samassmarketdb'],
            'cleanup enabled' => ['cleanup_authorized', true],
        ];
    }

    #[DataProvider('requiredEvidence')]
    public function test_each_accepted_receipt_requires_its_explicit_pin(string $path): void
    {
        [$directory, $context] = $this->fixture('preflight');
        // Never remove or rewrite the genuine historical evidence itself.
        unset($context['source_pins'][$path]);
        $this->writeContext($directory, $context, true);
        $this->reject($directory.'/context.json', 'preflight', 'entry_required_accepted_evidence');
    }

    public static function requiredEvidence(): array
    {
        return [
            'native initial32' => ['C:/Users/Nana Kwadwo/.codex/backups/samassmarket/stage19b-native-c1-20261109T152200Z/result-initial.json'],
            'accepted qualification' => [Entry::ACCEPTED.'/qualification.json'],
            'accepted normal preservation' => [Entry::ACCEPTED.'/result-preserve.json'],
        ];
    }

    #[DataProvider('evidenceRoleChanges')]
    public function test_pinned_files_cannot_be_substituted_for_their_evidence_roles(string $role): void
    {
        [$directory, $context] = $this->fixture('preflight');
        if ($role === 'required_evidence') {
            $context[$role]['retained_baseline']['path'] = $context['readiness_baseline'];
        } else {
            $context[$role] = $role === 'readiness_baseline' ? $context['fixture_origin'] : $context['readiness_baseline'];
        }
        // The alternate real file remains correctly pinned; its different role must reject.
        $this->writeContext($directory, $context);
        $this->reject($directory.'/context.json', 'preflight', 'entry_evidence_role');
    }

    public static function evidenceRoleChanges(): array
    {
        return array_map(static fn (string $role): array => [$role],
            ['readiness_baseline','fixture_origin','retained_baseline','required_evidence','latest_readonly_evidence']);
    }

    public function test_declared_modified_owner_bytes_cannot_replace_the_literal_digest(): void
    {
        [$directory, $context] = $this->fixture('preflight');
        $literal = 'd86c217da418416766ff12da6766315b625d2220308cb60eb4fa015cdf2e0273';
        self::assertSame($literal, Entry::OWNER_SHA256);
        self::assertSame($literal, hash_file('sha256', Entry::OWNER));
        // Hash altered bytes IN MEMORY; never write the actual attachment or its marker.
        $changedHash = hash('sha256', (string) file_get_contents(Entry::OWNER)."\nsynthetic changed owner bytes");
        $context['owner_attachment_sha256'] = $changedHash;
        $context['source_pins'][Entry::OWNER] = $changedHash;
        $this->writeContext($directory, $context, true);
        $this->reject($directory.'/context.json', 'preflight', 'entry_owner');
        self::assertSame($literal, hash_file('sha256', Entry::OWNER));
    }

    public function test_workers_cannot_be_rebound_to_another_pinned_execution(): void
    {
        [$directory, $context] = $this->fixture('preflight');
        $context['worker_directory'] = Entry::ACCEPTED.'/workers';
        $this->writeContext($directory, $context);
        $this->reject($directory.'/context.json', 'preflight', 'entry_workers');
    }

    #[DataProvider('invalidArtifacts')]
    public function test_invalid_current_artifacts_reject_without_connector_or_claim(string $case, string $action, string $code): void
    {
        [$directory, $context] = $this->fixture($action);
        if ($case === 'source hash') { $context['source_pins'][$directory.'/worker.php'] = str_repeat('0', 64); }
        elseif ($case === 'private closure') { unset($context['source_pins'][$directory.'/worker.php']); }
        elseif ($case === 'bundle') { $context['source_bundle_sha256'] = str_repeat('0', 64); }
        elseif ($case === 'review marker') { unlink($directory.'/source-review.json.complete'); }
        elseif ($case === 'intent identity') {
            $this->receipt($directory, 'intent-'.$action.'.json', $context, ['action' => $action, 'run_id' => str_repeat('0', 32)]);
        } elseif ($case === 'replay') { touch($directory.'/result-'.$action.'.json.complete'); }
        elseif ($case === 'stop latch') { touch($directory.'/stop-execute.json.complete'); }
        elseif ($case === 'backup incomplete') { unlink($directory.'/backup56/verification.json.complete'); }
        elseif ($case === 'backup tampered') { file_put_contents($directory.'/backup56/archive.json', '{"changed":true}'); }
        $this->writeContext($directory, $context, $case === 'private closure');
        $before = $this->hashes($directory);
        $included = get_included_files();
        $this->reject($directory.'/context.json', $action, $code);
        self::assertSame($before, $this->hashes($directory));
        self::assertSame($included, get_included_files());
    }

    public static function invalidArtifacts(): array
    {
        return [
            'changed worker bytes binding' => ['source hash', 'preflight', 'entry_source_pin'],
            'missing private worker pin' => ['private closure', 'preflight', 'entry_required_private_pin'],
            'wrong bundle' => ['bundle', 'preflight', 'entry_bundle'],
            'incomplete independent review' => ['review marker', 'preflight', 'entry_receipt_incomplete'],
            'wrong intent run' => ['intent identity', 'preflight', 'entry_receipt_binding'],
            'completed action cannot replay' => ['replay', 'preflight', 'entry_no_replay'],
            'STOP remains latched' => ['stop latch', 'preflight', 'entry_stop_latch'],
            'incomplete current backup' => ['backup incomplete', 'execute', 'entry_receipt_incomplete'],
            'backup archive hash mismatch' => ['backup tampered', 'execute', 'entry_backup_pin'],
        ];
    }

    private function fixture(string $action): array
    {
        $directory = str_replace('\\', '/', sys_get_temp_dir()).'/stage19-entry-'.bin2hex(random_bytes(8));
        self::assertTrue(mkdir($directory, 0700));
        // Windows TEMP can use an 8.3 alias; the real guard binds canonical paths.
        $canonical = realpath($directory);
        self::assertIsString($canonical);
        $directory = str_replace('\\', '/', $canonical);
        self::assertTrue(mkdir($directory.'/backup56', 0700));
        $accepted = json_decode((string) file_get_contents(Entry::ACCEPTED.'/context.json'), true, 128, JSON_THROW_ON_ERROR);
        $pins = $accepted['source_pins'];
        $pins[Entry::ACCEPTED.'/context.json'] = hash_file('sha256', Entry::ACCEPTED.'/context.json');
        foreach (self::requiredEvidence() as [$file]) {
            $pins[$file] = hash_file('sha256', $file);
            $pins[$file.'.complete'] = hash_file('sha256', $file.'.complete');
        }
        foreach (['common.php','capture.php','snapshot.php','inventory.php','preservation.php','clock.php',
            'operator.php','worker.php','race.php','adapter.php','launch.ps1'] as $name) {
            // Any accidental inclusion fails; these files contain no connector.
            file_put_contents($directory.'/'.$name, '<?php throw new \\RuntimeException("entry_fixture_executed");');
            $pins[$directory.'/'.$name] = hash_file('sha256', $directory.'/'.$name);
        }
        foreach (['Stage19InventoryEntry.php','Stage19InventoryContinuation.php','Stage19InventoryPreservation.php'] as $name) {
            $file = Entry::ROOT.'/tests/Support/'.$name;
            $pins[$file] = hash_file('sha256', $file);
        }
        $pins[Entry::OWNER] = hash_file('sha256', Entry::OWNER);
        $context = ['authorization'=>Entry::AUTHORITY, 'checkpoint'=>Entry::HEAD, 'database'=>'samass_stage16_auth_test',
            'host'=>'127.0.0.1', 'port'=>3306, 'native_operations'=>true, 'cleanup_authorized'=>false,
            'allowed_actions'=>Entry::ACTIONS, 'native_context_path'=>$directory.'/context.json', 'worker_directory'=>$directory.'/workers',
            'run_id'=>bin2hex(random_bytes(16)), 'owner_attachment'=>Entry::OWNER,
            'owner_attachment_sha256'=>$pins[Entry::OWNER], 'source_pins'=>$pins, 'fixture_kind'=>'database_disabled_guard_test'];
        foreach (['readiness_baseline','fixture_origin','retained_baseline','required_evidence','latest_readonly_evidence'] as $role) {
            $context[$role] = $accepted[$role];
        }
        $this->writeContext($directory, $context, true);
        $this->receipt($directory, 'owner-approval.json', $context,
            ['approved'=>true, 'cleanup_authorized'=>false, 'quiet_window_confirmed'=>true]);
        $this->receipt($directory, 'source-review.json', $context, ['security'=>'GO', 'qa'=>'GO']);
        $this->receipt($directory, 'intent-'.$action.'.json', $context, ['action'=>$action]);
        if ($action === 'execute') {
            foreach (['preflight','backup56'] as $prior) {
                $this->receipt($directory, 'result-'.$prior.'.json', $context, ['status'=>'N19_PASS', 'action'=>$prior]);
            }
            $files=[];
            foreach (['archive.json','primary.json','independent.json'] as $name) {
                $this->receipt($directory, 'backup56/'.$name, $context, ['fixture_kind'=>'inert_backup_guard_test']);
                $files[$name]=hash_file('sha256', $directory.'/backup56/'.$name);
            }
            $this->receipt($directory, 'backup56/verification.json', $context,
                ['status'=>'VERIFIED_PRIVATE_BACKUP', 'records'=>56, 'files'=>$files]);
        }
        [$result, $error, $autoload]=$this->call($directory.'/context.json', $action);
        self::assertNull($error, 'Each negative starts from a complete accepted guard fixture.');
        self::assertSame($context, $result);
        self::assertSame([], $autoload);
        return [$directory, $context];
    }

    private function writeContext(string $directory, array &$context, bool $bundle = false): void
    {
        if ($bundle) {
            ksort($context['source_pins'], SORT_STRING);
            $context['source_bundle_sha256'] = hash('sha256', json_encode($context['source_pins'],
                JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE));
        }
        file_put_contents($directory.'/context.json', json_encode($context, JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES));
    }

    private function receipt(string $directory, string $name, array $context, array $extra): void
    {
        $data = array_replace(array_intersect_key($context, array_flip(['authorization','checkpoint','database','run_id','source_bundle_sha256'])), $extra);
        file_put_contents($directory.'/'.$name, json_encode($data, JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES));
        touch($directory.'/'.$name.'.complete');
    }

    private function call(string $path, string $action): array
    {
        $autoload=[]; $result=null; $error=null;
        $sentinel=static function (string $class) use (&$autoload): never {
            $autoload[]=$class; throw new RuntimeException('entry_unexpected_autoload');
        };
        spl_autoload_register($sentinel, true, true);
        try { $result=Entry::guard($path, $action); }
        catch (Throwable $caught) { $error=$caught; }
        finally { spl_autoload_unregister($sentinel); }
        return [$result, $error, $autoload];
    }

    private function reject(string $path, string $action, string $code): void
    {
        [$result, $error, $autoload]=$this->call($path, $action);
        self::assertNull($result);
        self::assertInstanceOf(RuntimeException::class, $error);
        self::assertSame($code, $error->getMessage());
        self::assertSame([], $autoload);
    }

    private function hashes(string $directory): array
    {
        $hashes=[];
        $iterator=new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) { if ($file->isFile()) { $hashes[$file->getPathname()]=hash_file('sha256', $file->getPathname()); } }
        ksort($hashes, SORT_STRING);
        return $hashes;
    }
}
