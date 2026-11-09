<?php
/** Sign out. POST only, with a CSRF token, so a link on another site cannot log the admin out. */
declare(strict_types=1);
require dirname(__DIR__) . '/includes/init.php';
require dirname(__DIR__) . '/includes/admin_layout.php';

if (!is_post()) {
    redirect(url('admin/login.php'));
}
require_csrf();
admin_logout();
redirect(url('admin/login.php'));
