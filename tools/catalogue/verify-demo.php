<?php

declare(strict_types=1);

// Standalone source/asset verification: no Laravel bootstrap, dotenv or database.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit(1); }
require_once dirname(__DIR__, 2).'/app/Support/DemoCatalogue.php';

function samassVerifyDemoPackage(?string $directory = null): array
{
    $directory ??= \App\Support\DemoCatalogue::sourceDirectory();
    $root = realpath($directory);
    if ($root === false || !is_dir($root)) { throw new RuntimeException('Demo package missing.'); }
    $manifest = json_decode(file_get_contents($root.'/manifest.json'), true, 512, JSON_THROW_ON_ERROR);
    if (($manifest['schema_version'] ?? null) !== 1 || ($manifest['batch'] ?? null) !== 'samass-demo-v1'
        || ($manifest['products'] ?? null) !== 99 || ($manifest['categories'] ?? null) !== 22
        || ($manifest['shops'] ?? null) !== 4 || ($manifest['media'] ?? null) !== 126
        || !is_array($manifest['files'] ?? null) || count($manifest['files']) !== 129) {
        throw new RuntimeException('Exact demo package manifest required.');
    }
    $seen = [];
    $totalBytes = 0;
    foreach ($manifest['files'] as $file) {
        $relative = $file['path'] ?? null;
        if (!is_string($relative) || str_contains($relative, '..') || isset($seen[$relative])
            || !preg_match('~\A(?:catalogue/samass-(?:category|product|shop)-catalogue\.csv|(?:branding|categories|shops)/[a-z0-9][a-z0-9.-]*\.(?:png|jpg)|products/batch-[0-9]{2}/[a-z0-9][a-z0-9.-]*\.jpg)\z~D', $relative)
            || !is_int($file['bytes'] ?? null) || $file['bytes'] < 1 || $file['bytes'] > 5 * 1024 * 1024
            || !is_string($file['sha256'] ?? null) || !preg_match('/\A[0-9a-f]{64}\z/D', $file['sha256'])) {
            throw new RuntimeException('Unsafe, duplicate or invalid demo manifest entry.');
        }
        $path = realpath($root.'/'.$relative);
        if ($path === false || !str_starts_with(str_replace('\\', '/', $path), str_replace('\\', '/', $root).'/')
            || !is_file($path) || filesize($path) !== $file['bytes'] || hash_file('sha256', $path) !== $file['sha256']) {
            throw new RuntimeException('Demo payload missing or checksum mismatch.');
        }
        $seen[$relative] = true;
        $totalBytes += $file['bytes'];
    }
    // Independently resolve the CSV relationships, allowed paths, image types and money.
    $batch = \App\Support\DemoCatalogue::load($root);
    $expected = array_map(static fn (array $file): string => substr(str_replace('\\', '/', $file['source']), strlen(str_replace('\\', '/', $root)) + 1), $batch['files']);
    foreach (array_keys($batch['sourceHashes']) as $csv) { $expected[] = 'catalogue/'.$csv; }
    sort($expected);
    $actual = array_keys($seen);
    sort($actual);
    if ($actual !== array_values($expected)) { throw new RuntimeException('Manifest and CSV image references differ.'); }
    foreach ($batch['rows']['client'] as $shop) {
        if ($shop['email'] !== null || $shop['password'] !== null || $shop['code'] !== null
            || $shop['etat'] !== 'Inactif' || $shop['roles'] !== 0) {
            throw new RuntimeException('Demo shops must not contain login credentials.');
        }
    }
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $item) {
        $relative = str_replace('\\', '/', substr($item->getPathname(), strlen($root) + 1));
        if ($item->isLink() || (!isset($seen[$relative]) && !in_array($relative, ['README.md', 'README.txt', 'manifest.json'], true))) {
            throw new RuntimeException('Unexpected file in curated demo package.');
        }
    }
    return ['passed' => true, 'batch' => 'samass-demo-v1', 'products' => 99, 'categories' => 22,
        'shops' => 4, 'media' => 126, 'verified_files' => count($seen), 'bytes' => $totalBytes,
        'provisional_product_visuals' => count($batch['provisional']), 'database_connections' => 0];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    ini_set('zend.exception_ignore_args', '1');
    try {
        if ($argc !== 1) { throw new RuntimeException('Run without arguments; this verifier never imports data.'); }
        echo json_encode(samassVerifyDemoPackage(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES).PHP_EOL;
    } catch (Throwable $error) {
        fwrite(STDERR, 'Demo package verification failed: '.$error->getMessage().PHP_EOL);
        exit(1);
    }
}
