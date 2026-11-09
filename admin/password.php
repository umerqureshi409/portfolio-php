<?php
/** Admin: change password. */
declare(strict_types=1);
require dirname(__DIR__) . '/includes/init.php';
require dirname(__DIR__) . '/includes/admin_layout.php';

$admin = require_admin();
$errors = [];

if (is_post()) {
    require_csrf();
    $current = (string) ($_POST['current'] ?? '');
    $new = (string) ($_POST['new'] ?? '');
    $confirm = (string) ($_POST['confirm'] ?? '');

    $row = fetch_one('SELECT password_hash FROM admins WHERE id = ?', [$admin['id']]);
    if (!$row || !password_verify($current, $row['password_hash'])) {
        $errors['current'] = 'Your current password is not correct.';
    }
    if (mb_strlen($new) < 10) {
        $errors['new'] = 'Use at least 10 characters.';
    } elseif (mb_strlen($new) > 200) {
        $errors['new'] = 'Use at most 200 characters.';
    } elseif ($new === $current) {
        $errors['new'] = 'Choose a password different from the current one.';
    }
    if ($new !== $confirm) {
        $errors['confirm'] = 'The two new passwords do not match.';
    }

    if (!$errors) {
        run('UPDATE admins SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_BCRYPT, ['cost' => 12]), $admin['id']]);
        session_regenerate_id(true);
        audit('update', 'admin', (int) $admin['id'], 'Changed password');
        flash('success', 'Password changed.');
        redirect(url('admin/password.php'));
    }
    http_response_code(422);
}

admin_start('Account', 'account', $admin);
?>
<h1 class="admin-title">Account</h1>
<p class="admin-lede">Signed in as <strong><?= e($admin['user']) ?></strong>. Passwords are stored as bcrypt hashes.</p>
<?php error_summary($errors); ?>
<form method="post" action="<?= e(url('admin/password.php')) ?>" class="admin-form admin-form--narrow" novalidate autocomplete="off">
  <?= csrf_field() ?>
  <fieldset class="form-block">
    <legend>Change password</legend>
    <div class="field">
      <label for="f-current" class="form-label">Current password</label>
      <input class="form-control<?= isset($errors['current']) ? ' is-invalid' : '' ?>" type="password" id="f-current" name="current" required autocomplete="current-password"<?= isset($errors['current']) ? ' aria-invalid="true" aria-describedby="e-current"' : '' ?>>
      <?php if (isset($errors['current'])): ?><p class="field__error" id="e-current"><?= e($errors['current']) ?></p><?php endif; ?>
    </div>
    <div class="field">
      <label for="f-new" class="form-label">New password</label>
      <input class="form-control<?= isset($errors['new']) ? ' is-invalid' : '' ?>" type="password" id="f-new" name="new" required minlength="10" autocomplete="new-password" aria-describedby="h-new<?= isset($errors['new']) ? ' e-new' : '' ?>"<?= isset($errors['new']) ? ' aria-invalid="true"' : '' ?>>
      <p class="field__hint" id="h-new">At least 10 characters. A few random words work well.</p>
      <?php if (isset($errors['new'])): ?><p class="field__error" id="e-new"><?= e($errors['new']) ?></p><?php endif; ?>
    </div>
    <div class="field">
      <label for="f-confirm" class="form-label">Repeat the new password</label>
      <input class="form-control<?= isset($errors['confirm']) ? ' is-invalid' : '' ?>" type="password" id="f-confirm" name="confirm" required autocomplete="new-password"<?= isset($errors['confirm']) ? ' aria-invalid="true" aria-describedby="e-confirm"' : '' ?>>
      <?php if (isset($errors['confirm'])): ?><p class="field__error" id="e-confirm"><?= e($errors['confirm']) ?></p><?php endif; ?>
    </div>
  </fieldset>
  <div class="form-actions"><button class="btn btn-signal" type="submit">Change password</button></div>
</form>
<?php
admin_end();
