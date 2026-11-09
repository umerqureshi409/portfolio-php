<?php
/**
 * Request bootstrap: config, error policy, security headers, helpers.
 * Every entry script requires this file first.
 */
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));

$GLOBALS['config'] = require __DIR__ . '/config.php';

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/validation.php';
require_once __DIR__ . '/repo.php';

date_default_timezone_set((string) cfg('app.timezone'));
mb_internal_encoding('UTF-8');

// Never leak stack traces to visitors. Developers can opt in through config.
ini_set('display_errors', cfg('app.debug') ? '1' : '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

// BASE_URL is the folder the app lives in ("" at the web root, "/portfolio" under htdocs/portfolio).
$scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
if (str_ends_with($scriptDir, '/admin')) {
    $scriptDir = substr($scriptDir, 0, -6);
}
define('BASE_URL', $scriptDir);

// One CSP nonce per request, used by the few inline scripts.
$GLOBALS['csp_nonce'] = rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '=');

if (PHP_SAPI !== 'cli' && !headers_sent()) {
    $nonce = $GLOBALS['csp_nonce'];
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-{$nonce}'; "
        . "style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self'; connect-src 'self'; "
        . "object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
    header('Cross-Origin-Opener-Policy: same-origin');
    if (is_https()) {
        header('Strict-Transport-Security: max-age=15552000');
    }
}
