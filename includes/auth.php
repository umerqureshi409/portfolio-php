<?php
/**
 * Admin authentication.
 * - bcrypt verification with a dummy hash so unknown users cost the same time as known ones
 * - per-IP lockout after repeated failures (login_attempts table)
 * - session ID regenerated on login, idle timeout, light user-agent binding
 */
declare(strict_types=1);

// A valid bcrypt hash of a random string: verified against when the username does not exist.
const DUMMY_HASH = '$2y$12$smF7mvcGzaNb/BSUdobmTujgzThdnOntzAOx5clKSw94R2Iu1SKlO';

function client_fingerprint(): string
{
    return hash('sha256', (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
}

/** Failed login attempts from this IP inside the lockout window. */
function recent_login_failures(string $ip): int
{
    return (int) fetch_value(
        'SELECT COUNT(*) FROM login_attempts
          WHERE ip_address = ? AND was_success = 0 AND attempted_at > (NOW() - INTERVAL ? MINUTE)',
        [$ip, (int) cfg('security.login_window_minutes')]
    );
}

function login_locked(string $ip): bool
{
    return recent_login_failures($ip) >= (int) cfg('security.login_max_failures');
}

/** @return array{0:bool,1:string} [success, error message] */
function attempt_login(string $username, string $password): array
{
    $ip = client_ip();
    if (login_locked($ip)) {
        return [false, 'Too many failed sign-in attempts. Try again in ' . (int) cfg('security.login_window_minutes') . ' minutes.'];
    }

    $admin = fetch_one('SELECT id, username, display_name, password_hash FROM admins WHERE username = ?', [$username]);
    $hash = $admin['password_hash'] ?? DUMMY_HASH;
    $ok = password_verify($password, $hash) && $admin !== null;

    run('INSERT INTO login_attempts (ip_address, username, was_success) VALUES (?, ?, ?)', [$ip, mb_substr($username, 0, 40), $ok ? 1 : 0]);

    if (!$ok) {
        return [false, 'Incorrect username or password.'];
    }

    if (password_needs_rehash($admin['password_hash'], PASSWORD_BCRYPT, ['cost' => 12])) {
        run('UPDATE admins SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]), $admin['id']]);
    }

    start_session();
    session_regenerate_id(true);                // defeats session fixation
    unset($_SESSION['csrf']);
    $_SESSION['admin'] = [
        'id'    => (int) $admin['id'],
        'name'  => $admin['display_name'],
        'user'  => $admin['username'],
        'fp'    => client_fingerprint(),
        'last'  => time(),
    ];
    run('UPDATE admins SET last_login_at = NOW() WHERE id = ?', [$admin['id']]);
    audit('login', 'admin', (int) $admin['id'], 'Signed in');
    return [true, ''];
}

function admin_logout(): void
{
    start_session();
    if (!empty($_SESSION['admin'])) {
        audit('logout', 'admin', (int) $_SESSION['admin']['id'], 'Signed out');
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => $p['path'], 'secure' => $p['secure'], 'httponly' => true, 'samesite' => 'Lax']);
    }
    session_destroy();
}

/** @return array{id:int,name:string,user:string}|null */
function current_admin(): ?array
{
    start_session();
    $a = $_SESSION['admin'] ?? null;
    if (!is_array($a)) {
        return null;
    }
    $idle = (int) cfg('security.admin_idle_minutes') * 60;
    if (time() - (int) $a['last'] > $idle || !hash_equals((string) $a['fp'], client_fingerprint())) {
        $_SESSION = [];
        session_regenerate_id(true);
        flash('error', 'You were signed out. Sign in again to continue.');
        return null;
    }
    $_SESSION['admin']['last'] = time();
    return $a;
}

/** Gate for every admin page. Runs before any form is processed. */
function require_admin(): array
{
    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: no-store');
    $a = current_admin();
    if ($a === null) {
        redirect(url('admin/login.php'));
    }
    return $a;
}

/** Record an admin action (who, what, where from). */
function audit(string $action, string $entity, ?int $entityId, string $description): void
{
    $adminId = $_SESSION['admin']['id'] ?? null;
    run(
        'INSERT INTO audit_log (admin_id, action, entity, entity_id, description, ip_address) VALUES (?, ?, ?, ?, ?, ?)',
        [$adminId, $action, $entity, $entityId, mb_substr($description, 0, 255), client_ip()]
    );
}
