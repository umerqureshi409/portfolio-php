<?php
/**
 * Small, dependency-free helpers: config access, escaping, URLs, sessions,
 * CSRF, flash messages, dates and text utilities.
 */
declare(strict_types=1);

/** Read a dotted config path, e.g. cfg('db.host'). */
function cfg(string $path, mixed $default = null): mixed
{
    $node = $GLOBALS['config'] ?? [];
    foreach (explode('.', $path) as $key) {
        if (!is_array($node) || !array_key_exists($key, $node)) {
            return $default;
        }
        $node = $node[$key];
    }
    return $node;
}

/** Escape for HTML text and attribute contexts. Every dynamic value goes through this. */
function e(string|int|float|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? '') === '443');
}

/** REMOTE_ADDR only: forwarded headers are client-controlled and must not drive rate limits. */
function client_ip(): string
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

/** URL of a static file with a modification-time query string, so browsers refetch after edits. */
function asset(string $path): string
{
    $file = APP_ROOT . '/assets/' . ltrim($path, '/');
    $v = is_file($file) ? '?v=' . filemtime($file) : '';
    return BASE_URL . '/assets/' . ltrim($path, '/') . $v;
}

function nonce(): string
{
    return (string) $GLOBALS['csp_nonce'];
}

function redirect(string $to, int $status = 303): never
{
    header('Location: ' . $to, true, $status);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function wants_json(): bool
{
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    return str_contains($accept, 'application/json') || ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';
}

function json_out(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/* ---------------------------------------------------------------- sessions */

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name((string) cfg('app.session_name'));
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => BASE_URL === '' ? '/' : BASE_URL,
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/* -------------------------------------------------------------------- CSRF */

function csrf_token(): string
{
    start_session();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    start_session();
    $sent = (string) ($_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
    return $sent !== '' && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $sent);
}

/** Abort the request when a state-changing POST carries no valid token. */
function require_csrf(): void
{
    if (!csrf_valid()) {
        if (wants_json()) {
            json_out(['ok' => false, 'message' => 'Your session expired. Reload the page and try again.'], 419);
        }
        fatal_page(419, 'Session expired', 'The form token was missing or out of date. Go back, reload the page and submit again.');
    }
}

/* ------------------------------------------------------------ flash + old */

function flash(string $type, string $message): void
{
    start_session();
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/** @return list<array{type:string,message:string}> */
function take_flash(): array
{
    start_session();
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}

/** Previously submitted value for re-populating a form after a failed validation. */
function old(string $key, string $default = ''): string
{
    return (string) ($GLOBALS['old_input'][$key] ?? $default);
}

/* -------------------------------------------------------------------- text */

/** Split on blank lines into escaped <p> blocks. */
function paragraphs(string $text, string $class = ''): string
{
    $out = '';
    foreach (preg_split('/\n\s*\n/', trim($text)) ?: [] as $block) {
        $block = trim($block);
        if ($block !== '') {
            $out .= '<p' . ($class !== '' ? ' class="' . e($class) . '"' : '') . '>' . nl2br(e($block), false) . '</p>';
        }
    }
    return $out;
}

/** @return list<string> non-empty trimmed lines */
function lines(string $text): array
{
    return array_values(array_filter(array_map('trim', preg_split('/\R/', $text) ?: []), static fn($l) => $l !== ''));
}

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    return trim($text, '-');
}

function truncate(string $text, int $max): string
{
    return mb_strlen($text) <= $max ? $text : rtrim(mb_substr($text, 0, $max - 1)) . '…';
}

/** Allow only absolute http(s) links in href attributes coming from the database. */
function safe_href(string $url): string
{
    return (preg_match('#^https?://#i', $url) && filter_var($url, FILTER_VALIDATE_URL)) ? $url : '';
}

/* ------------------------------------------------------------------- dates */

/** Whole months between two dates (end defaults to today). */
function months_between(string $start, ?string $end = null): int
{
    $a = new DateTimeImmutable($start);
    $b = new DateTimeImmutable($end ?? 'now');
    $diff = $a->diff($b);
    return max(0, $diff->y * 12 + $diff->m);
}

function duration_label(int $months): string
{
    if ($months < 1) {
        return 'less than a month';
    }
    $y = intdiv($months, 12);
    $m = $months % 12;
    $parts = [];
    if ($y > 0) {
        $parts[] = $y . ' yr';
    }
    if ($m > 0) {
        $parts[] = $m . ' mo';
    }
    return implode(' ', $parts);
}

function month_year(?string $date): string
{
    return $date ? (new DateTimeImmutable($date))->format('M Y') : 'Present';
}

/* ------------------------------------------------------------------ labels */

function status_label(string $status): string
{
    return [
        'production'     => 'In production',
        'shipped'        => 'Shipped',
        'prototype'      => 'Prototype',
        'research'       => 'Research',
        'in_development' => 'In development',
    ][$status] ?? ucfirst($status);
}

/* ------------------------------------------------------------- error pages */

/** Self-contained error page: it must work even when the database or CSS is unavailable. */
function fatal_page(int $code, string $title, string $message, string $detail = ''): never
{
    if (!headers_sent()) {
        http_response_code($code);
        header('Content-Type: text/html; charset=utf-8');
    }
    $detailHtml = (cfg('app.debug') && $detail !== '') ? '<pre>' . e($detail) . '</pre>' : '';
    $css = ':root{color-scheme:dark}*{box-sizing:border-box}'
        . 'body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px;background:#091046;color:#f5f1e8;font:17px/1.6 system-ui,-apple-system,"Segoe UI",sans-serif}'
        . 'main{position:relative;width:min(36rem,100%);padding:2rem 2rem 2.2rem;background:#0f1a63;border:2px solid #f5f1e8;border-radius:28px;box-shadow:10px 10px 0 #ff4d68}'
        . '.code{margin:0 0 .5rem;font:800 4.5rem/.9 system-ui,sans-serif;letter-spacing:-.05em;color:transparent;-webkit-text-stroke:2px #ff4d68}'
        . 'h1{margin:0 0 .6rem;font:800 2.1rem/1.05 system-ui,sans-serif;letter-spacing:-.035em}p{margin:.5rem 0;color:#cfd5f2}'
        . '.back{display:inline-block;margin-top:1.2rem;padding:.8rem 1.5rem;border:2px solid #f5f1e8;border-radius:999px;background:#ff4d68;color:#050b33;font-weight:700;text-decoration:none;box-shadow:4px 4px 0 #f5f1e8}'
        . '.back:focus-visible{outline:3px solid #a9bfff;outline-offset:3px}pre{white-space:pre-wrap;color:#ff94a3;font:.85rem ui-monospace,Consolas,monospace}';
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>' . e($title) . '</title><style>' . $css . '</style></head><body><main>'
        . '<p class="code" aria-hidden="true">' . $code . '</p><h1>' . e($title) . '</h1><p>' . e($message) . '</p>'
        . $detailHtml . '<a class="back" href="' . e(url('/')) . '">Back to the home page</a></main></body></html>';
    exit;
}

set_exception_handler(static function (Throwable $e): void {
    error_log('[portfolio] ' . $e::class . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    fatal_page(500, 'Something went wrong', 'The page could not be built. The error has been logged.', $e::class . ': ' . $e->getMessage());
});
