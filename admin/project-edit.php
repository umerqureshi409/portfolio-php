<?php
/** Admin: create or edit a project (including its technology list). */
declare(strict_types=1);
require dirname(__DIR__) . '/includes/init.php';
require dirname(__DIR__) . '/includes/admin_layout.php';

$admin = require_admin();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$existing = $id > 0 ? fetch_one('SELECT * FROM projects WHERE id = ?', [$id]) : null;
if ($id > 0 && $existing === null) {
    flash('error', 'That project no longer exists.');
    redirect(url('admin/projects.php'));
}

$categories = [];
foreach (fetch_all('SELECT id, name FROM project_categories ORDER BY sort_order, id') as $c) {
    $categories[(string) $c['id']] = $c['name'];
}
$statuses = ['production' => 'In production', 'shipped' => 'Shipped', 'prototype' => 'Prototype', 'research' => 'Research', 'in_development' => 'In development'];

$values = $existing ?? [
    'title' => '', 'slug' => '', 'tagline' => '', 'summary' => '', 'details' => '', 'category_id' => array_key_first($categories),
    'status' => 'shipped', 'year_label' => '', 'live_url' => '', 'repo_url' => '', 'highlight_value' => '', 'highlight_label' => '',
    'is_featured' => 0, 'is_visible' => 1, 'sort_order' => 100,
];
$values['technologies'] = $existing ? project_tech_string($id) : '';
$errors = [];

if (is_post()) {
    require_csrf();
    [$clean, $errors] = project_validate($_POST, $id);
    $values = array_merge($values, $clean, ['technologies' => (string) ($_POST['technologies'] ?? '')]);
    if (!$errors) {
        $newId = project_save($id, $clean);
        audit($id > 0 ? 'update' : 'create', 'project', $newId, ($id > 0 ? 'Updated' : 'Created') . ' project "' . $clean['title'] . '"');
        flash('success', ($id > 0 ? 'Saved changes to "' : 'Added "') . $clean['title'] . '".');
        redirect(url('admin/projects.php'));
    }
    http_response_code(422);
}

$f = static fn(string $k): string => (string) ($values[$k] ?? '');
admin_start($id > 0 ? 'Edit project' : 'Add project', 'projects', $admin);
?>
<p class="crumbs"><a href="<?= e(url('admin/projects.php')) ?>">Projects</a></p>
<h1 class="admin-title"><?= $id > 0 ? 'Edit ' . e($existing['title']) : 'Add a project' ?></h1>

<?php error_summary($errors); ?>

<form method="post" action="<?= e(url('admin/project-edit.php')) ?>" class="admin-form" novalidate>
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= $id ?>">

  <fieldset class="form-block">
    <legend>Basics</legend>
    <?php render_field('title', ['label' => 'Title', 'type' => 'text'], $f('title'), $errors['title'] ?? null); ?>
    <?php render_field('slug', ['label' => 'Address slug', 'type' => 'text', 'help' => 'Lowercase letters, numbers and hyphens. Used for links like projects.php#my-project.'], $f('slug'), $errors['slug'] ?? null); ?>
    <?php render_field('tagline', ['label' => 'Tagline', 'type' => 'text', 'help' => 'One line shown on the card (up to 200 characters).'], $f('tagline'), $errors['tagline'] ?? null); ?>
    <?php render_field('summary', ['label' => 'Summary', 'type' => 'textarea', 'rows' => 3, 'help' => 'Two sentences at the top of the project dialog (up to 500 characters).'], $f('summary'), $errors['summary'] ?? null); ?>
    <?php render_field('details', ['label' => 'Details, one point per line', 'type' => 'textarea', 'rows' => 9, 'help' => 'Each line becomes a bullet in the dialog.'], $f('details'), $errors['details'] ?? null); ?>
  </fieldset>

  <fieldset class="form-block">
    <legend>Classification</legend>
    <div class="form-grid">
      <?php render_field('category_id', ['label' => 'Area', 'type' => 'select', 'options' => $categories], $f('category_id'), $errors['category_id'] ?? null); ?>
      <?php render_field('status', ['label' => 'Status', 'type' => 'select', 'options' => $statuses], $f('status'), $errors['status'] ?? null); ?>
      <?php render_field('year_label', ['label' => 'Year or period', 'type' => 'text', 'help' => 'For example: 2026, or 2025 to now.'], $f('year_label'), $errors['year_label'] ?? null); ?>
      <?php render_field('sort_order', ['label' => 'Sort order', 'type' => 'number', 'help' => 'Lower numbers come first.'], $f('sort_order'), $errors['sort_order'] ?? null); ?>
    </div>
    <?php render_field('technologies', ['label' => 'Technologies, separated by commas', 'type' => 'text', 'help' => 'For example: PHP, MySQL, Bootstrap. New names are created automatically.'], $f('technologies'), $errors['technologies'] ?? null); ?>
  </fieldset>

  <fieldset class="form-block">
    <legend>Links and highlight</legend>
    <div class="form-grid">
      <?php render_field('live_url', ['label' => 'Live site URL', 'type' => 'url'], $f('live_url'), $errors['live_url'] ?? null); ?>
      <?php render_field('repo_url', ['label' => 'Source code URL', 'type' => 'url'], $f('repo_url'), $errors['repo_url'] ?? null); ?>
      <?php render_field('highlight_value', ['label' => 'Highlight value', 'type' => 'text', 'help' => 'A short number, like 25 or 200 Hz.'], $f('highlight_value'), $errors['highlight_value'] ?? null); ?>
      <?php render_field('highlight_label', ['label' => 'Highlight label', 'type' => 'text', 'help' => 'What the number measures.'], $f('highlight_label'), $errors['highlight_label'] ?? null); ?>
    </div>
  </fieldset>

  <fieldset class="form-block">
    <legend>Visibility</legend>
    <?php render_field('is_visible', ['label' => 'Show on the public site', 'type' => 'checkbox'], $f('is_visible') === '1' ? '1' : '0'); ?>
    <?php render_field('is_featured', ['label' => 'Feature on the home page', 'type' => 'checkbox'], $f('is_featured') === '1' ? '1' : '0'); ?>
  </fieldset>

  <div class="form-actions">
    <button class="btn btn-signal" type="submit"><?= $id > 0 ? 'Save changes' : 'Add project' ?></button>
    <a class="btn btn-text" href="<?= e(url('admin/projects.php')) ?>">Cancel</a>
  </div>
</form>
<?php
admin_end();
