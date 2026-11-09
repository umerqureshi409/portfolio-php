<?php
/** Admin: edit the site-wide copy stored in the settings table. */
declare(strict_types=1);
require dirname(__DIR__) . '/includes/init.php';
require dirname(__DIR__) . '/includes/admin_layout.php';

$admin = require_admin();

$defs = fetch_all('SELECT setting_key, setting_value, label, input_type FROM settings ORDER BY sort_order, setting_key');
$values = [];
foreach ($defs as $d) {
    $values[$d['setting_key']] = $d['setting_value'];
}
$errors = [];

if (is_post()) {
    require_csrf();
    $rules = [];
    $labels = [];
    foreach ($defs as $d) {
        $k = $d['setting_key'];
        $labels[$k] = $d['label'];
        $rules[$k] = match ($d['input_type']) {
            'email'    => 'required|email|max:160',
            'url'      => 'url|max:255',
            'textarea' => 'required|max:3000',
            default    => 'required|max:300',
        };
    }
    $rules['linkedin_url'] = 'url|max:255';
    $rules['resume_path'] = 'max:200';
    [$clean, $errors] = validate($_POST, $rules, $labels);

    // The résumé path becomes a download link: allow only files inside assets/files.
    if (!isset($errors['resume_path']) && $clean['resume_path'] !== '' && !preg_match('#^assets/files/[A-Za-z0-9._-]+$#', $clean['resume_path'])) {
        $errors['resume_path'] = 'Use a path like assets/files/my-resume.pdf.';
    }

    $values = array_merge($values, $clean);
    if (!$errors) {
        foreach ($defs as $d) {
            run('UPDATE settings SET setting_value = ? WHERE setting_key = ?', [$clean[$d['setting_key']], $d['setting_key']]);
        }
        audit('update', 'settings', null, 'Updated site text');
        flash('success', 'Site text saved.');
        redirect(url('admin/settings.php'));
    }
    http_response_code(422);
}

admin_start('Site text', 'settings', $admin);
?>
<h1 class="admin-title">Site text</h1>
<p class="admin-lede">Headlines, the about text and contact details used across the public pages.</p>
<?php error_summary($errors); ?>
<form method="post" action="<?= e(url('admin/settings.php')) ?>" class="admin-form" novalidate>
  <?= csrf_field() ?>
  <fieldset class="form-block">
    <legend class="visually-hidden">Site text</legend>
    <?php foreach ($defs as $d): $k = $d['setting_key']; ?>
      <?php render_field($k, ['label' => $d['label'], 'type' => $d['input_type'] === 'email' ? 'text' : $d['input_type'], 'rows' => 6], $values[$k] ?? '', $errors[$k] ?? null); ?>
    <?php endforeach; ?>
  </fieldset>
  <div class="form-actions">
    <button class="btn btn-signal" type="submit">Save site text</button>
  </div>
</form>
<?php
admin_end();
