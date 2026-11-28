<?php

declare(strict_types=1);

namespace Tests\Support;

use RuntimeException;

/** File-only boundary for the single owner-approved retained-state continuation. */
final class Stage19InventoryEntry
{
    public const ROOT = 'C:/Users/Nana Kwadwo/Documents/Marketplace';
    public const HEAD = 'd01559253c6fc4eca9799e8b5b69073d030491ea';
    public const AUTHORITY = 'owner-attachment-d46bf65c-cc9f-4015-957b-9abf1fa7e1f4';
    public const OWNER = 'C:/Users/Nana Kwadwo/.codex/attachments/d46bf65c-cc9f-4015-957b-9abf1fa7e1f4/Pasted text.txt';
    public const OWNER_SHA256 = 'd86c217da418416766ff12da6766315b625d2220308cb60eb4fa015cdf2e0273';
    public const ACCEPTED = 'C:/Users/Nana Kwadwo/.codex/backups/samassmarket/stage19b-q5-sampling-native-20261116T175341Z';
    public const ACTIONS = ['preflight', 'backup56', 'execute', 'diagnose'];

    /** Exactly the prepared, numeric and string-bound forms of the real service lock. */
    public static function waiterQueryMatches(mixed $query, int $client): bool
    {
        if (!in_array($client, [225,226], true) || !is_string($query)) { return false; }
        $sql = 'select * from `client` where `client`.`id` = ? limit 1 for update';
        return in_array($query, [$sql, str_replace('?', (string) $client, $sql),
            str_replace('?', "'".$client."'", $sql)], true);
    }

    /** Runs before Composer, credentials, a process launcher or any database access. */
    public static function guard(string $path, string $action, bool $intent = true): array
    {
        self::need(PHP_SAPI === 'cli' && PHP_VERSION_ID >= 80400 && PHP_VERSION_ID < 80500, 'entry_php84');
        self::need(in_array($action, self::ACTIONS, true), 'entry_action');
        self::need(str_replace('\\', '/', getcwd()) === self::ROOT, 'entry_workspace');
        $real = realpath($path);
        self::need(is_string($real) && is_file($real) && !is_link($real), 'entry_context');
        $dir = str_replace('\\', '/', dirname($real));
        self::need(!str_starts_with(strtolower($dir).'/', strtolower(self::ROOT).'/'), 'entry_private_directory');
        for ($cursor = dirname($real); dirname($cursor) !== $cursor; $cursor = dirname($cursor)) {
            self::need(!is_link($cursor), 'entry_reparse');
        }
        $c = self::json($real);
        self::need(($c['authorization'] ?? null) === self::AUTHORITY
            && ($c['checkpoint'] ?? null) === self::HEAD
            && ($c['database'] ?? null) === 'samass_stage16_auth_test'
            && ($c['host'] ?? null) === '127.0.0.1' && ($c['port'] ?? null) === 3306
            && ($c['native_operations'] ?? null) === true && ($c['cleanup_authorized'] ?? null) === false
            && ($c['allowed_actions'] ?? null) === self::ACTIONS
            && ($c['native_context_path'] ?? null) === $dir.'/context.json'
            && is_string($c['run_id'] ?? null) && preg_match('/\A[a-f0-9]{32}\z/D', $c['run_id']) === 1,
            'entry_authority');
        self::need(trim((string) file_get_contents(self::ROOT.'/.git/HEAD')) === 'ref: refs/heads/main'
            && trim((string) file_get_contents(self::ROOT.'/.git/refs/heads/main')) === self::HEAD, 'entry_checkpoint');
        self::need(($c['owner_attachment'] ?? null) === self::OWNER
            && ($c['owner_attachment_sha256'] ?? null) === self::OWNER_SHA256
            && hash_file('sha256', self::OWNER) === self::OWNER_SHA256, 'entry_owner');
        $pins = $c['source_pins'] ?? null;
        self::need(is_array($pins) && $pins !== [], 'entry_pins');
        foreach ($pins as $file => $hash) {
            self::need(is_string($file) && is_string($hash) && is_file($file) && !is_link($file)
                && hash_file('sha256', $file) === $hash, 'entry_source_pin');
        }
        $accepted = self::json(self::ACCEPTED.'/context.json');
        self::need(($pins[self::ACCEPTED.'/context.json'] ?? null) === '9248d386815c8c76b2615fc9f0871c4e711e9fd87017539e1b9adec3bec578b6', 'entry_accepted_context');
        foreach ($accepted['source_pins'] as $file => $hash) {
            self::need(($pins[$file] ?? null) === $hash, 'entry_accepted_pin');
        }
        foreach (['readiness_baseline','fixture_origin','retained_baseline','required_evidence','latest_readonly_evidence'] as $key) {
            self::need(array_key_exists($key, $accepted) && ($c[$key] ?? null) === $accepted[$key], 'entry_evidence_role');
        }
        self::need(($c['worker_directory'] ?? null) === $dir.'/workers', 'entry_workers');
        $evidence = [
            self::ACCEPTED.'/qualification.json' => 'a3448e1e31c14655be16372cce7b86dcc7fa31a7ed7fee51ace54b70602035ee',
            self::ACCEPTED.'/result-preserve.json' => 'c46c4746d193bd64833a4cd34dd7564f38a45a590e7ce03b59d323cea576acdf',
            'C:/Users/Nana Kwadwo/.codex/backups/samassmarket/stage19b-native-c1-20261109T152200Z/result-initial.json'
                => '6cabddd6c72c9807f3b8b31a1a739a46716c4ee43108a28835eaa3612716ed32',
        ];
        foreach ($evidence as $file => $hash) {
            self::need(($pins[$file] ?? null) === $hash
                && ($pins[$file.'.complete'] ?? null) === hash('sha256', ''), 'entry_required_accepted_evidence');
        }
        foreach (['common.php','capture.php','snapshot.php','inventory.php','preservation.php','clock.php',
            'operator.php','worker.php','race.php','adapter.php','launch.ps1'] as $name) {
            self::need(isset($pins[$dir.'/'.$name]), 'entry_required_private_pin');
        }
        foreach (['Stage19InventoryEntry.php','Stage19InventoryContinuation.php','Stage19InventoryPreservation.php'] as $name) {
            self::need(isset($pins[self::ROOT.'/tests/Support/'.$name]), 'entry_required_support_pin');
        }
        self::need(($pins[self::OWNER] ?? null) === $c['owner_attachment_sha256'], 'entry_required_owner_pin');
        ksort($pins, SORT_STRING);
        self::need(hash('sha256', json_encode($pins, JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE))
            === ($c['source_bundle_sha256'] ?? null), 'entry_bundle');
        foreach (['owner-approval.json', 'source-review.json'] as $name) {
            $receipt = self::receipt($dir, $name, $c);
            self::need(($receipt['source_bundle_sha256'] ?? null) === $c['source_bundle_sha256'], 'entry_review_bundle');
            if ($name === 'source-review.json') {
                self::need(($receipt['security'] ?? null) === 'GO' && ($receipt['qa'] ?? null) === 'GO', 'entry_independent_review');
            } else {
                self::need(($receipt['approved'] ?? null) === true && ($receipt['cleanup_authorized'] ?? null) === false
                    && ($receipt['quiet_window_confirmed'] ?? null) === true, 'entry_approval');
            }
        }
        $stopped = glob($dir.'/stop-*.json*') !== [];
        self::need($action === 'diagnose' ? $stopped : !$stopped, 'entry_stop_latch');
        if ($action !== 'diagnose') {
            self::need(!file_exists($dir.'/result-'.$action.'.json') && !file_exists($dir.'/result-'.$action.'.json.complete'), 'entry_no_replay');
        }
        foreach (match ($action) { 'backup56' => ['preflight'], 'execute' => ['preflight','backup56'], default => [] } as $prior) {
            $r = self::receipt($dir, 'result-'.$prior.'.json', $c);
            self::need(($r['status'] ?? null) === 'N19_PASS' && ($r['action'] ?? null) === $prior, 'entry_prior_phase');
        }
        if ($action === 'execute') {
            $backup = self::receipt($dir, 'backup56/verification.json', $c);
            self::need(($backup['status'] ?? null) === 'VERIFIED_PRIVATE_BACKUP' && ($backup['records'] ?? null) === 56,
                'entry_backup');
            foreach (['archive.json','primary.json','independent.json'] as $name) {
                self::need(is_file($dir.'/backup56/'.$name.'.complete')
                    && ($backup['files'][$name] ?? null) === hash_file('sha256', $dir.'/backup56/'.$name), 'entry_backup_pin');
            }
        }
        if ($intent) {
            $r = self::receipt($dir, 'intent-'.$action.'.json', $c);
            self::need(($r['action'] ?? null) === $action, 'entry_intent');
        }
        return $c;
    }

    private static function receipt(string $dir, string $name, array $context): array
    {
        self::need(is_file($dir.'/'.$name.'.complete') && !is_link($dir.'/'.$name.'.complete'), 'entry_receipt_incomplete');
        $r = self::json($dir.'/'.$name);
        foreach (['authorization','checkpoint','database','run_id'] as $key) {
            self::need(($r[$key] ?? null) === $context[$key], 'entry_receipt_binding');
        }
        return $r;
    }

    private static function json(string $path): array
    {
        self::need(is_file($path) && !is_link($path), 'entry_receipt_missing');
        $r = json_decode((string) file_get_contents($path), true, 128, JSON_THROW_ON_ERROR);
        self::need(is_array($r), 'entry_json');
        return $r;
    }

    private static function need(bool $ok, string $label): void
    {
        if (!$ok) { throw new RuntimeException($label); }
    }
}
