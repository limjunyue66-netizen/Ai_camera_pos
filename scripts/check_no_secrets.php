<?php
/**
 * Fail if sensitive local files would be committed.
 * Usage: php scripts/check_no_secrets.php
 */
$root = dirname(__DIR__);
$forbidden = [
    'config/database.php',
    'config/secrets.php',
];
$patterns = [
    '/AQ\.[A-Za-z0-9_-]{20,}/',          // Google API-style keys seen in chat
    '/AIza[0-9A-Za-z_-]{20,}/',         // classic Google API keys
    "/define\(\s*'DB_PASS'\s*,\s*'[^']+'\s*\)/", // non-empty DB password in committed PHP
];

$fail = false;

// Tracked files check via git
$tracked = [];
exec('git -C ' . escapeshellarg($root) . ' ls-files', $tracked);
foreach ($tracked as $file) {
    $norm = str_replace('\\', '/', trim($file));
    if (in_array($norm, $forbidden, true)) {
        fwrite(STDERR, "ERROR: tracked secret file: {$norm}\n");
        $fail = true;
    }
    $path = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $norm);
    if (!is_file($path)) {
        continue;
    }
    // Only scan text-ish tracked files
    if (!preg_match('/\.(php|md|js|json|sql|env|ini|bat|txt)$/i', $norm)) {
        continue;
    }
    if (preg_match('/\.example\.(php|env)$/i', $norm) || $norm === 'docs/SECURITY.md') {
        continue;
    }
    $content = file_get_contents($path);
    foreach ($patterns as $re) {
        if (preg_match($re, $content)) {
            fwrite(STDERR, "ERROR: possible secret in {$norm}\n");
            $fail = true;
            break;
        }
    }
}

if ($fail) {
    fwrite(STDERR, "Secret check FAILED. Do not push.\n");
    exit(1);
}
echo "Secret check OK — safe to push.\n";
