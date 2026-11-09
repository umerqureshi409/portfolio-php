<?php
/**
 * Chrome and form helpers for the admin screens.
 */
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/admin_repo.php';
require_once __DIR__ . '/admin_entities.php';
require_once __DIR__ . '/layout.php';   // icon()

function admin_nav(): array
{
    return [
        'dashboard' => ['Dashboard',        'admin/index.php'],
        'projects'  => ['Projects',         'admin/projects.php'],
        'skills'    => ['Skills',           'admin/manage.php?e=skills'],
        'education' => ['Education',        'admin/manage.php?e=education'],
        'experience'=> ['Experience',       'admin/manage.php?e=experience'],
        'metrics'   => ['Headline numbers', 'admin/manage.php?e=metrics'],
        'messages'  => ['Messages',         'admin/messages.php'],
        'settings'  => ['Site text',        'admin/settings.php'],
        'account'   => ['Account',          'admin/password.php'],
    ];
}

function admin_start(string $title, string $active, ?array $admin = null): void
{
    $unread = $admin ? unread_message_count() : 0;
    ?>
<!doctype html>
<html lang="en" data-theme="dark" data-bs-theme="dark">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title) ?> | Portfolio admin</title>
<link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(asset('css/main.css')) ?>">
<script nonce="<?= e(nonce()) ?>">
(function(){try{var t=localStorage.getItem('theme');if(t!=='light'&&t!=='dark'){t=matchMedia('(prefers-color-scheme: light)').matches?'light':'dark';}
var d=document.documentElement;d.dataset.theme=t;d.dataset.bsTheme=t;}catch(e){}d=document.documentElement;d.classList.add('js');})();
</script>
</head>
<body class="admin-body">
<a class="skip-link" href="#main">Skip to content</a>
<?php if ($admin): ?>
<div class="admin">
  <aside class="admin-side" id="admin-side">
    <a class="brand" href="<?= e(url('admin/index.php')) ?>">
      <img src="<?= e(asset('img/mark.svg')) ?>" width="30" height="30" alt="">
      <span class="brand__name">Admin</span>
    </a>
    <nav aria-label="Admin">
      <ul class="admin-menu">
        <?php foreach (admin_nav() as $key => [$label, $href]): ?>
          <li>
            <a href="<?= e(url($href)) ?>" class="<?= $key === $active ? 'is-active' : '' ?>"<?= $key === $active ? ' aria-current="page"' : '' ?>>
              <?= e($label) ?>
              <?php if ($key === 'messages' && $unread > 0): ?><span class="count-badge"><?= $unread ?><span class="visually-hidden"> unread</span></span><?php endif; ?>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    </nav>
    <div class="admin-side__foot">
      <a class="admin-link" href="<?= e(url('')) ?>" target="_blank" rel="noopener"><?= icon('external', 15) ?> View the site</a>
      <p class="admin-who">Signed in as <strong><?= e($admin['name']) ?></strong></p>
      <form method="post" action="<?= e(url('admin/logout.php')) ?>">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-line btn-sm">Sign out</button>
      </form>
    </div>
  </aside>
  <div class="admin-main">
    <header class="admin-top">
      <button type="button" class="tool-btn admin-burger" data-admin-menu aria-controls="admin-side" aria-expanded="false" aria-label="Open admin menu">
        <span class="navbar-toggler__bars" aria-hidden="true"><i></i><i></i></span>
      </button>
      <button type="button" class="tool-btn" data-theme-toggle aria-label="Switch colour theme">
        <span class="theme-icon theme-icon--moon"><?= icon('moon') ?></span>
        <span class="theme-icon theme-icon--sun"><?= icon('sun') ?></span>
      </button>
    </header>
    <main id="main" tabindex="-1" class="admin-content">
      <?php foreach (take_flash() as $f): ?>
        <div class="notice notice--<?= $f['type'] === 'error' ? 'error' : 'success' ?>" role="<?= $f['type'] === 'error' ? 'alert' : 'status' ?>"><p><?= e($f['message']) ?></p></div>
      <?php endforeach; ?>
<?php else: ?>
<main id="main" tabindex="-1">
<?php endif;
}

function admin_end(bool $withChrome = true): void
{
    ?>
<?php if ($withChrome): ?>
    </main>
  </div>
</div>
<?php else: ?>
</main>
<?php endif; ?>
<dialog class="confirm" id="confirm-dialog" aria-labelledby="confirm-title">
  <form method="dialog" class="confirm__box">
    <h2 id="confirm-title" class="confirm__title">Are you sure?</h2>
    <p data-confirm-text></p>
    <div class="confirm__actions">
      <button value="cancel" class="btn btn-line">Keep it</button>
      <button value="ok" class="btn btn-danger" data-confirm-ok>Delete</button>
    </div>
  </form>
</dialog>
<script src="<?= e(asset('js/admin.js')) ?>" defer></script>
</body>
</html>
<?php
}

/** One form control with label, hint and error, wired for accessibility. */
function render_field(string $name, array $f, string $value, ?string $error = null): void
{
    $id = 'f-' . $name;
    $type = $f['type'];
    $desc = [];
    if (!empty($f['help'])) { $desc[] = 'h-' . $name; }
    if ($error) { $desc[] = 'e-' . $name; }
    $attrs = ' id="' . $id . '" name="' . e($name) . '"'
        . ($desc ? ' aria-describedby="' . e(implode(' ', $desc)) . '"' : '')
        . ($error ? ' aria-invalid="true"' : '');
    $cls = 'form-control' . ($error ? ' is-invalid' : '');

    echo '<div class="field' . ($type === 'checkbox' ? ' field--check' : '') . '">';
    if ($type === 'checkbox') {
        echo '<label class="check"><input type="checkbox"' . $attrs . ' value="1"' . ($value === '1' ? ' checked' : '') . '> <span>' . e($f['label']) . '</span></label>';
    } else {
        echo '<label for="' . $id . '" class="form-label">' . e($f['label']) . '</label>';
        if ($type === 'textarea') {
            echo '<textarea class="' . $cls . '" rows="' . (int) ($f['rows'] ?? 5) . '"' . $attrs . '>' . e($value) . '</textarea>';
        } elseif ($type === 'select') {
            echo '<select class="form-select' . ($error ? ' is-invalid' : '') . '"' . $attrs . '>';
            foreach (field_options($f) as $v => $label) {
                echo '<option value="' . e((string) $v) . '"' . ((string) $v === $value ? ' selected' : '') . '>' . e($label) . '</option>';
            }
            echo '</select>';
        } else {
            $htmlType = in_array($type, ['number', 'date', 'url'], true) ? $type : 'text';
            $extra = $type === 'number' ? ' step="' . e((string) ($f['step'] ?? '1')) . '" inputmode="decimal"' : '';
            echo '<input class="' . $cls . '" type="' . $htmlType . '"' . $attrs . $extra . ' value="' . e($value) . '">';
        }
    }
    if (!empty($f['help'])) { echo '<p class="field__hint" id="h-' . e($name) . '">' . e($f['help']) . '</p>'; }
    if ($error) { echo '<p class="field__error" id="e-' . e($name) . '">' . e($error) . '</p>'; }
    echo '</div>';
}

function error_summary(array $errors): void
{
    if (!$errors) { return; }
    echo '<div class="notice notice--error" role="alert" tabindex="-1" data-error-summary><p class="notice__title">Nothing was saved. Fix these fields and try again.</p><ul>';
    foreach ($errors as $field => $msg) {
        echo '<li><a href="#f-' . e($field) . '">' . e($msg) . '</a></li>';
    }
    echo '</ul></div>';
}

function pagination_window(): int { return 25; }
