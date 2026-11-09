<?php
/**
 * Application configuration.
 *
 * Defaults match a fresh XAMPP install (MySQL on 3306, user "root", empty password).
 * To change anything, copy config.local.sample.php to config.local.php and edit it.
 * Environment variables (PORTFOLIO_DB_HOST, PORTFOLIO_DB_NAME ...) override both.
 */
declare(strict_types=1);

$config = [
    'db' => [
        'host'    => '127.0.0.1',
        'port'    => 3306,
        'name'    => 'portfolio_db',
        'user'    => 'root',
        'pass'    => '',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'debug'        => false,              // true shows exception details while developing
        'timezone'     => 'Asia/Karachi',
        'session_name' => 'uq_portfolio',
        'site_url'     => '',                 // optional canonical origin, e.g. https://example.com
    ],
    'security' => [
        'login_max_failures'   => 5,          // failed logins per IP ...
        'login_window_minutes' => 15,         // ... inside this window lock the IP out
        'contact_per_hour'     => 5,          // messages accepted per IP per hour
        'admin_idle_minutes'   => 30,         // admin session idle timeout
    ],
];

$local = __DIR__ . '/config.local.php';
if (is_file($local)) {
    $config = array_replace_recursive($config, (array) require $local);
}

$env = [
    'PORTFOLIO_DB_HOST' => ['db', 'host'],
    'PORTFOLIO_DB_PORT' => ['db', 'port'],
    'PORTFOLIO_DB_NAME' => ['db', 'name'],
    'PORTFOLIO_DB_USER' => ['db', 'user'],
    'PORTFOLIO_DB_PASS' => ['db', 'pass'],
    'PORTFOLIO_DEBUG'   => ['app', 'debug'],
];
foreach ($env as $var => [$group, $key]) {
    $val = getenv($var);
    if ($val !== false && $val !== '') {
        $config[$group][$key] = ($key === 'port') ? (int) $val : (($key === 'debug') ? ($val === '1') : $val);
    }
}

return $config;
