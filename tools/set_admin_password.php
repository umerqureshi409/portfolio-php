<?php
/**
 * Create or reset an admin account from the command line.
 *
 *   php tools/set_admin_password.php admin "a long new password"
 *   php tools/set_admin_password.php            (prompts for both values)
 *
 * Refuses to run in a web server context.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

define('APP_ROOT', dirname(__DIR__));
$GLOBALS['config'] = require APP_ROOT . '/includes/config.php';
require APP_ROOT . '/includes/helpers.php';
require APP_ROOT . '/includes/db.php';

$user = $argv[1] ?? '';
$pass = $argv[2] ?? '';
if ($user === '') {
    fwrite(STDOUT, 'Username: ');
    $user = trim((string) fgets(STDIN));
}
if ($pass === '') {
    fwrite(STDOUT, 'New password (min 10 characters; it will be visible while typing): ');
    $pass = rtrim((string) fgets(STDIN), "\r\n");
}
if (!preg_match('/^[A-Za-z0-9_.-]{3,40}$/', $user)) {
    fwrite(STDERR, "Username must be 3 to 40 letters, numbers, dots, dashes or underscores.\n");
    exit(1);
}
if (strlen($pass) < 10) {
    fwrite(STDERR, "Password must be at least 10 characters.\n");
    exit(1);
}

$hash = password_hash($pass, PASSWORD_BCRYPT, ['cost' => 12]);
$exists = (int) fetch_value('SELECT COUNT(*) FROM admins WHERE username = ?', [$user]);
if ($exists > 0) {
    run('UPDATE admins SET password_hash = ? WHERE username = ?', [$hash, $user]);
    fwrite(STDOUT, "Password updated for \"$user\".\n");
} else {
    run('INSERT INTO admins (username, display_name, password_hash) VALUES (?, ?, ?)', [$user, $user, $hash]);
    fwrite(STDOUT, "Admin \"$user\" created.\n");
}
