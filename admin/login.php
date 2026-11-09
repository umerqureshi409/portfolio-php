<?php
/** Admin sign-in. Generic error text, per-IP lockout, CSRF-protected. */
declare(strict_types=1);
require dirname(__DIR__) . '/includes/init.php';
require dirname(__DIR__) . '/includes/admin_layout.php';

header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');

if (current_admin() !== null) {
    redirect(url('admin/index.php'));
}

$error = '';
$locked = login_locked(client_ip());

if (is_post()) {
    require_csrf();
    [$ok, $error] = attempt_login(clean_text((string) ($_POST['username'] ?? '')), (string) ($_POST['password'] ?? ''));
    if ($ok) {
        redirect(url('admin/index.php'));
    }
    $locked = login_locked(client_ip());
    http_response_code($locked ? 429 : 401);
}

admin_start('Sign in', '', null);
?>
<div class="login">
  <div class="panel login__panel">
    <a class="brand" href="<?= e(url('')) ?>">
      <img src="<?= e(asset('img/mark.svg')) ?>" width="30" height="30" alt="">
      <span class="brand__name">Admin</span>
    </a>
    <h1 class="login__title">Sign in</h1>
    <?php foreach (take_flash() as $f): ?>
      <div class="notice notice--error" role="alert"><p><?= e($f['message']) ?></p></div>
    <?php endforeach; ?>
    <?php if ($error !== ''): ?>
      <div class="notice notice--error" role="alert"><p><?= e($error) ?></p></div>
    <?php endif; ?>
    <form method="post" action="<?= e(url('admin/login.php')) ?>" autocomplete="on">
      <?= csrf_field() ?>
      <div class="field">
        <label for="f-username" class="form-label">Username</label>
        <input class="form-control" type="text" id="f-username" name="username" required maxlength="40" autocomplete="username" autofocus>
      </div>
      <div class="field">
        <label for="f-password" class="form-label">Password</label>
        <input class="form-control" type="password" id="f-password" name="password" required maxlength="200" autocomplete="current-password">
      </div>
      <button class="btn btn-signal w-100" type="submit"<?= $locked ? ' disabled' : '' ?>>Sign in</button>
    </form>
    <p class="login__back"><a href="<?= e(url('')) ?>">Back to the portfolio</a></p>
  </div>
</div>
<?php
admin_end(false);
