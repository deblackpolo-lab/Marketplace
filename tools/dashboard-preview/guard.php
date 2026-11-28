<?php
declare(strict_types=1);
/** Pure guard: this development tool never bootstraps Laravel or connects to a database. */
function samassPreviewAllowed(string $sapi, array $server, string $fileEnvironment, ?string $processEnvironment, bool $cached): bool
{
    if ($sapi !== 'cli-server' || $cached || $fileEnvironment !== 'local') return false;
    if ($processEnvironment !== null && $processEnvironment !== 'local') return false;
    if (($server['REMOTE_ADDR'] ?? '') !== '127.0.0.1') return false;
    if (($server['HTTP_HOST'] ?? '') !== '127.0.0.1:8053') return false;
    if ((int)($server['SERVER_PORT'] ?? 0) !== 8053) return false;
    foreach (['HTTP_FORWARDED','HTTP_X_FORWARDED_FOR','HTTP_X_FORWARDED_HOST','HTTP_X_FORWARDED_PROTO','HTTP_X_ORIGINAL_URL','HTTP_X_REWRITE_URL'] as $header) {
        if (isset($server[$header])) return false;
    }
    return true;
}
function samassPreviewFileEnvironment(string $root): string
{
    $handle = @fopen($root.'/.env','rb');
    if ($handle === false) return '';
    $values = [];
    while (($line = fgets($handle)) !== false) {
        if (preg_match('/^\s*APP_ENV\s*=\s*([A-Za-z]+)\s*(?:#.*)?$/D',trim($line),$match)) $values[]=$match[1];
    }
    fclose($handle);
    return count($values) === 1 ? $values[0] : '';
}
