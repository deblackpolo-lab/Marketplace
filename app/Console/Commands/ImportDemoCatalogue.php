<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\DemoCatalogue;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PDO;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;

/** Explicit local catalogue import. No migrations, provisioning, payments or HTTP entry. */
final class ImportDemoCatalogue extends Command
{
    protected $signature = 'samass:import-demo {--apply : Back up, verify and atomically import the approved batch}';
    protected $description = 'Validate the local demo catalogue; import only with --apply after a verified full backup';
    private const ROOT = 'C:/Users/Nana Kwadwo/Documents/Marketplace';
    private const DATABASES = ['samassmarketdb', 'samassmarket_dev_v2', 'samass_stage16_auth_test'];
    private const TABLES = ['categorie', 'client', 'information', 'migrations', 'produit', 'seller', 'similaire'];
    private const JSON = JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;

    public function handle(): int
    {
        $pdo = null;
        $backup = null;
        try {
            $settings = $this->settings();
            $catalogue = DemoCatalogue::load(DemoCatalogue::sourceDirectory());
            $connection = DB::connection('mysql');
            $pdo = $connection->getPdo();
            $pdo->exec('SET SESSION TRANSACTION READ ONLY');
            $identity = $pdo->query('SELECT DATABASE() AS db, CURRENT_USER() AS account, @@hostname AS host, @@port AS port, VERSION() AS version, @@session.tx_read_only AS read_only, @@session.sql_mode AS sql_mode')->fetch(PDO::FETCH_ASSOC);
            if ($identity['db'] !== 'samassmarketdb' || $identity['host'] !== 'King' || (int) $identity['port'] !== 3306
                || $identity['version'] !== '10.4.32-MariaDB' || (int) $identity['read_only'] !== 1
                || !str_starts_with($identity['account'], $settings['username'].'@')
                || !in_array('STRICT_TRANS_TABLES', explode(',', $identity['sql_mode']), true)
                || $pdo->getAttribute(PDO::ATTR_EMULATE_PREPARES) !== false
                || $pdo->getAttribute(PDO::ATTR_CONNECTION_STATUS) !== '127.0.0.1 via TCP/IP') {
                throw new RuntimeException('Local server identity mismatch.');
            }
            $before = $this->snapshot($pdo);
            $local = $before['samassmarketdb'];
            if (array_keys($local) !== self::TABLES) { throw new RuntimeException('Unexpected protected schema inventory.'); }
            foreach ($local as $table) {
                if ($table['engine'] !== 'InnoDB') { throw new RuntimeException('Catalogue import requires transactional tables.'); }
            }
            foreach (['TRIGGERS' => 'TRIGGER_SCHEMA', 'ROUTINES' => 'ROUTINE_SCHEMA', 'EVENTS' => 'EVENT_SCHEMA'] as $object => $column) {
                $q = $pdo->prepare('SELECT COUNT(*) FROM information_schema.'.$object.' WHERE '.$column.'=?');
                $q->execute(['samassmarketdb']);
                if ((int) $q->fetchColumn() !== 0) { throw new RuntimeException('Unexpected database object; review before importing.'); }
            }
            $catalogue['rows']['information'][0] = array_replace(end($local['information']['rows']) ?: [], $catalogue['rows']['information'][0]);
            $inserts = [];
            foreach ($catalogue['rows'] as $table => $rows) {
                $existing = array_column($local[$table]['rows'], null, 'id');
                foreach ($rows as $row) {
                    if (isset($existing[$row['id']])) {
                        foreach ($row as $key => $value) {
                            if (!array_key_exists($key, $existing[$row['id']]) || $this->scalar($existing[$row['id']][$key]) !== $this->scalar($value)) {
                                throw new RuntimeException('Reserved demo identifier conflicts with existing data; nothing overwritten.');
                            }
                        }
                    } else { $inserts[$table][] = $row; }
                }
            }
            $old = $this->samples($local['produit']['rows']);
            $this->checkFiles($catalogue['files']);
            $summary = ['mode' => $this->option('apply') ? 'apply' : 'read-only', 'database' => $identity['db'],
                'products' => 99, 'categories' => 22, 'shops' => 4, 'images' => count($catalogue['files']),
                'new_rows' => array_sum(array_map('count', $inserts)), 'samples_to_unpublish' => count($old),
                'provisional_images' => $catalogue['provisional']];
            if (!$this->option('apply')) { $this->line(json_encode($summary, self::JSON)); return self::SUCCESS; }

            // Every application of this command takes a fresh complete backup before filesystem or record changes.
            $backup = storage_path('app/private/demo-catalogue-backups/'.gmdate('Ymd\THis\Z').'-'.bin2hex(random_bytes(4)));
            if (!mkdir($backup, 0700, true)) { throw new RuntimeException('Cannot create private backup directory.'); }
            $this->save($backup.'/database.json', $before);
            $process = new Process(['C:/xampp/mysql/bin/mysqldump.exe', '--no-defaults', '--protocol=tcp', '--host=127.0.0.1', '--port=3306',
                '--user='.$settings['username'], '--single-transaction', '--quick', '--skip-lock-tables', '--skip-add-locks', '--skip-extended-insert',
                '--complete-insert', '--order-by-primary', '--routines', '--events', '--triggers', '--hex-blob', '--default-character-set=utf8mb4', 'samassmarketdb'],
                self::ROOT, ['MYSQL_PWD' => (string) $settings['password']]);
            $process->setTimeout(60);
            $process->run();
            if (!$process->isSuccessful()) { throw new RuntimeException('Native backup failed; no import attempted.'); }
            $dump = $process->getOutput();
            if (file_put_contents($backup.'/samassmarketdb.sql', $dump, LOCK_EX) !== strlen($dump)) { throw new RuntimeException('Backup write failed.'); }
            $this->verifyDump($dump, $local);
            $readback = json_decode(file_get_contents($backup.'/database.json'), true, 512, JSON_THROW_ON_ERROR);
            if ($readback !== $before || $this->snapshot($pdo) !== $before) { throw new RuntimeException('Backup verification or preservation failed.'); }
            $this->save($backup.'/manifest.json', ['created_utc' => gmdate('c'), 'identity' => $identity,
                'sql_sha256' => hash_file('sha256', $backup.'/samassmarketdb.sql'), 'json_sha256' => hash_file('sha256', $backup.'/database.json'),
                'source_csv_sha256' => $catalogue['sourceHashes'], 'images' => $catalogue['files'], 'status' => 'BACKUP_VERIFIED']);
            $this->copyFiles($catalogue['files']);
            if (!is_dir(public_path('storage'))) { app('files')->link(storage_path('app/public'), public_path('storage')); }
            if (realpath(public_path('storage')) !== realpath(storage_path('app/public'))) { throw new RuntimeException('Public storage link verification failed.'); }
            $pdo->exec('SET SESSION TRANSACTION READ WRITE');
            $connection->transaction(function () use ($connection, $pdo, $before, $inserts, $old, $catalogue): void {
                foreach (['categorie', 'client', 'information', 'produit'] as $table) {
                    $connection->table($table)->orderBy('id')->lockForUpdate()->get();
                }
                if ($this->snapshot($pdo) !== $before) { throw new RuntimeException('Database changed after backup; import refused.'); }
                foreach ($inserts as $table => $rows) { foreach ($rows as $row) { $connection->table($table)->insert($row); } }
                foreach ($old as $id) {
                    if ($connection->table('produit')->where('id', $id)->where('etat_pub', 'Publié')->update(['etat_pub' => 'Non publié']) !== 1) {
                        throw new RuntimeException('Original sample changed concurrently.');
                    }
                }
                $after = $this->snapshot($pdo);
                $this->verifyPreservation($before, $after, $catalogue['rows']);
                $this->accept($connection);
            }, 1);
            $after = $this->snapshot($pdo);
            $this->verifyPreservation($before, $after, $catalogue['rows']);
            $this->checkFiles($catalogue['files'], true);
            $this->save($backup.'/result.json', $summary + ['status' => 'PASS', 'after' => $after]);
            $this->line(json_encode($summary + ['status' => 'PASS', 'backup' => $backup], self::JSON));
            return self::SUCCESS;
        } catch (Throwable $exception) {
            // Do not print database errors/arguments, private records or credentials.
            $this->error($exception instanceof RuntimeException && !$exception instanceof \PDOException
                ? $exception->getMessage() : 'Import stopped; retain the private backup and inspect the failure.');
            if ($backup !== null) { $this->line('Retained backup: '.$backup); }
            return self::FAILURE;
        } finally {
            if ($pdo !== null && !$pdo->inTransaction()) { $pdo->exec('SET SESSION TRANSACTION READ ONLY'); }
            DB::disconnect('mysql');
        }
    }

    private function settings(): array
    {
        $c = config('database.connections.mysql');
        if (PHP_SAPI !== 'cli' || PHP_VERSION_ID < 80400 || str_replace('\\', '/', (string) realpath(base_path())) !== self::ROOT
            || !app()->environment('local') || app()->configurationIsCached() || config('database.default') !== 'mysql'
            || ($c['driver'] ?? null) !== 'mysql' || ($c['database'] ?? null) !== 'samassmarketdb' || ($c['host'] ?? null) !== '127.0.0.1'
            || (string) ($c['port'] ?? '') !== '3306' || !empty($c['url']) || !empty($c['unix_socket']) || !empty($c['prefix'])
            || ($c['strict'] ?? false) !== true || isset($c['read']) || isset($c['write']) || config('auth.foundation_enabled') !== false
            || config('auth.notifications_enabled') !== false || config('seller_products.enabled', false) !== false) {
            throw new RuntimeException('Import requires the unchanged local default samassmarketdb configuration and disabled account/payment operations.');
        }
        return $c;
    }

    private function snapshot(PDO $pdo): array
    {
        $out = [];
        foreach (self::DATABASES as $db) {
            $q = $pdo->prepare('SELECT TABLE_NAME, TABLE_TYPE, ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=? ORDER BY TABLE_NAME');
            $q->execute([$db]);
            $out[$db] = [];
            foreach ($q->fetchAll(PDO::FETCH_NUM) as [$table, $type, $engine]) {
                if ($type !== 'BASE TABLE' || !preg_match('/^[a-z0-9_]+$/D', $table)) { throw new RuntimeException('Unexpected schema object.'); }
                $ddl = $pdo->query('SHOW CREATE TABLE `'.$db.'`.`'.$table.'`')->fetch(PDO::FETCH_NUM)[1];
                $columns = $pdo->query('SHOW COLUMNS FROM `'.$db.'`.`'.$table.'`')->fetchAll(PDO::FETCH_COLUMN);
                $order = in_array('id', $columns, true) ? '`id`' : '`'.implode('`,`', $columns).'`';
                $rows = $pdo->query('SELECT * FROM `'.$db.'`.`'.$table.'` ORDER BY '.$order)->fetchAll(PDO::FETCH_ASSOC);
                $out[$db][$table] = ['engine' => $engine, 'ddl' => $ddl, 'count' => count($rows), 'sha256' => hash('sha256', json_encode($rows, self::JSON))];
                if ($db === 'samassmarketdb') { $out[$db][$table]['rows'] = $rows; }
            }
        }
        $out['global_sql_mode'] = $pdo->query('SELECT @@global.sql_mode')->fetchColumn();
        $out['current_grants_sha256'] = hash('sha256', json_encode($pdo->query('SHOW GRANTS')->fetchAll(PDO::FETCH_COLUMN), self::JSON));
        return $out;
    }

    private function scalar(mixed $value): ?string { return $value === null ? null : (string) $value; }

    private function samples(array $rows): array
    {
        $names = [1 => 'Canvas Bag', 2 => 'Notebook', 3 => 'Wireless Speaker'];
        $ids = [];
        foreach ($rows as $r) {
            if (!isset($names[$r['id']])) { continue; }
            if ($r['designation_en'] !== $names[$r['id']] || $r['image_produit'] !== null || $r['fou_id'] !== null || $r['client_id'] !== null) {
                throw new RuntimeException('Legacy sample identification failed; no existing product may be hidden automatically.');
            }
            if ($r['etat_pub'] === 'Publié') { $ids[] = $r['id']; }
            elseif ($r['etat_pub'] !== 'Non publié') { throw new RuntimeException('Unexpected legacy sample publication state.'); }
        }
        return $ids;
    }

    private function checkFiles(array $files, bool $required = false): void
    {
        $link = public_path('storage');
        if ((file_exists($link) || is_link($link)) && realpath($link) !== realpath(storage_path('app/public'))) {
            throw new RuntimeException('Existing public storage path points elsewhere; preserve it.');
        }
        foreach ($files as $relative => $file) {
            $path = storage_path('app/public/'.$relative);
            for ($parent = dirname($path); str_starts_with(str_replace('\\', '/', $parent), str_replace('\\', '/', storage_path('app/public'))); $parent = dirname($parent)) {
                if (is_link($parent)) { throw new RuntimeException('Unexpected media directory link.'); }
            }
            if (is_link($path) || (file_exists($path) && hash_file('sha256', $path) !== $file['sha256']) || ($required && !is_file($path))) {
                throw new RuntimeException('Media destination conflicts or verification failed; no overwrite permitted.');
            }
        }
    }

    private function copyFiles(array $files): void
    {
        foreach ($files as $relative => $file) {
            $path = storage_path('app/public/'.$relative);
            if (is_file($path)) { continue; }
            if (!is_dir(dirname($path)) && !mkdir(dirname($path), 0755, true)) { throw new RuntimeException('Cannot prepare media directory.'); }
            $in = fopen($file['source'], 'rb');
            $out = fopen($path, 'xb');
            if ($in === false || $out === false) { throw new RuntimeException('Media copy refused.'); }
            try { stream_copy_to_stream($in, $out); } finally { fclose($in); fclose($out); }
        }
        $this->checkFiles($files, true);
    }

    private function save(string $path, array $value): void
    {
        $bytes = json_encode($value, self::JSON);
        if (file_put_contents($path, $bytes, LOCK_EX) !== strlen($bytes)) { throw new RuntimeException('Private evidence write failed.'); }
    }

    private function verifyDump(string $dump, array $tables): void
    {
        // Native Windows mysqldump emits CRLF; SHOW CREATE TABLE uses LF.
        $dump = str_replace("\r\n", "\n", $dump);
        foreach ($tables as $name => $table) {
            if (!str_contains($dump, $table['ddl'].';')) { throw new RuntimeException('SQL backup schema mismatch.'); }
            preg_match_all('/^INSERT INTO `'.preg_quote($name, '/').'` \(([^\r\n]+)\) VALUES \(([^\r\n]*)\);$/m', $dump, $matches, PREG_SET_ORDER);
            $rows = [];
            foreach ($matches as $m) {
                preg_match_all('/`([^`]+)`/', $m[1], $columns);
                $values = []; $token = ''; $quoted = false; $wasQuoted = false;
                for ($i = 0, $n = strlen($m[2]); $i <= $n; $i++) {
                    $c = $i === $n ? ',' : $m[2][$i];
                    if ($quoted) {
                        if ($c === '\\') { $next = $m[2][++$i]; $token .= match ($next) { 'n' => "\n", 'r' => "\r", 't' => "\t", '0' => "\0", 'Z' => chr(26), default => $next }; }
                        elseif ($c === "'") { $quoted = false; }
                        else { $token .= $c; }
                    } elseif ($c === "'") { $quoted = $wasQuoted = true; }
                    elseif ($c === ',') { $values[] = !$wasQuoted && $token === 'NULL' ? null : $token; $token = ''; $wasQuoted = false; }
                    else { $token .= $c; }
                }
                if (count($columns[1]) !== count($values)) { throw new RuntimeException('SQL backup row could not be verified.'); }
                $rows[] = array_combine($columns[1], $values);
            }
            $normalize = fn (array $rows): array => array_map(fn (array $r): array => array_map($this->scalar(...), $r), $rows);
            if ($normalize($rows) !== $normalize($table['rows'])) { throw new RuntimeException('SQL backup record verification failed.'); }
        }
    }

    private function verifyPreservation(array $before, array $after, array $expected): void
    {
        foreach (['samassmarket_dev_v2', 'samass_stage16_auth_test', 'global_sql_mode', 'current_grants_sha256'] as $key) {
            if ($before[$key] !== $after[$key]) { throw new RuntimeException('Unrelated database or security state changed; retain evidence.'); }
        }
        foreach ($before['samassmarketdb'] as $name => $original) {
            $new = $after['samassmarketdb'][$name];
            if (preg_replace('/ AUTO_INCREMENT=[0-9]+/', '', $original['ddl']) !== preg_replace('/ AUTO_INCREMENT=[0-9]+/', '', $new['ddl'])) {
                throw new RuntimeException('Schema changed unexpectedly.');
            }
            $known = array_column($original['rows'], null, 'id');
            foreach ($new['rows'] as $row) {
                if (isset($known[$row['id']])) {
                    $want = $known[$row['id']];
                    if ($name === 'produit' && in_array((int) $row['id'], [1, 2, 3], true)) { $want['etat_pub'] = 'Non publié'; }
                    if ($row !== $want) { throw new RuntimeException('Existing record preservation failed.'); }
                    unset($known[$row['id']]);
                } else {
                    $approved = array_column($expected[$name] ?? [], null, 'id')[$row['id']] ?? null;
                    if ($approved === null) { throw new RuntimeException('Unapproved record inserted.'); }
                    foreach ($approved as $key => $value) {
                        if ($this->scalar($row[$key]) !== $this->scalar($value)) { throw new RuntimeException('Imported field verification failed.'); }
                    }
                }
            }
            if ($known !== []) { throw new RuntimeException('Existing record was removed.'); }
        }
        foreach ($expected as $name => $rows) {
            $actual = array_column($after['samassmarketdb'][$name]['rows'], null, 'id');
            foreach ($rows as $row) {
                if (!isset($actual[$row['id']])) { throw new RuntimeException('Imported record missing.'); }
                foreach ($row as $key => $value) {
                    if ($this->scalar($actual[$row['id']][$key]) !== $this->scalar($value)) { throw new RuntimeException('Imported record differs from its CSV mapping.'); }
                }
            }
        }
    }

    private function accept(\Illuminate\Database\Connection $c): void
    {
        if ($c->table('produit')->where('etat_pub', 'Publié')->where('dispo', 'Oui')->count() !== 99
            || $c->table('categorie')->whereBetween('id', [10001, 10022])->count() !== 22
            || $c->table('client')->whereBetween('id', [10001, 10004])->where('profil', 'Vendeur')->whereNull('password')->whereNull('email')->count() !== 4
            || $c->table('produit as p')->leftJoin('categorie as c', 'c.id', '=', 'p.categorie_id')->whereNull('c.id')->exists()
            || $c->table('produit as p')->leftJoin('client as c', 'c.id', '=', 'p.fou_id')->whereNotNull('p.fou_id')->whereNull('c.id')->exists()) {
            throw new RuntimeException('Catalogue acceptance or relationship check failed.');
        }
    }
}
