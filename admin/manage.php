<?php
/**
 * Admin: generic list / add / edit / delete for the simple tables
 * (skills, skill groups, education, courses, experience, headline numbers, project areas).
 * The entity comes from a fixed whitelist in includes/admin_entities.php.
 */
declare(strict_types=1);
require dirname(__DIR__) . '/includes/init.php';
require dirname(__DIR__) . '/includes/admin_layout.php';

$admin = require_admin();

$entities = admin_entities();
$key = (string) ($_GET['e'] ?? $_POST['e'] ?? '');
if (!isset($entities[$key])) {
    fatal_page(404, 'Unknown section', 'That admin section does not exist.');
}
$cfg = $entities[$key];
$base = 'admin/manage.php?e=' . $key;

// Which sidebar item to highlight.
$navFor = ['skills' => 'skills', 'skill_categories' => 'skills', 'education' => 'education', 'courses' => 'education',
           'experience' => 'experience', 'metrics' => 'metrics', 'project_categories' => 'projects'];

if (is_post() && ($_POST['action'] ?? '') === 'delete') {
    require_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    $row = $id > 0 ? entity_find($cfg, $id) : null;
    if (!$row) {
        flash('error', 'That ' . $cfg['singular'] . ' no longer exists.');
    } elseif (($err = entity_delete($cfg, $id)) !== null) {
        flash('error', $err);
    } else {
        $label = (string) ($row[$cfg['name_field']] ?? '#' . $id);
        audit('delete', $key, $id, 'Deleted ' . $cfg['singular'] . ' "' . $label . '"');
        flash('success', 'Deleted "' . $label . '".');
    }
    redirect(url($base));
}

$editing = isset($_GET['id']) || isset($_GET['new']) || (is_post() && ($_POST['action'] ?? '') === 'save');
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$errors = [];
$values = [];

if ($editing) {
    $existing = $id > 0 ? entity_find($cfg, $id) : null;
    if ($id > 0 && !$existing) {
        flash('error', 'That ' . $cfg['singular'] . ' no longer exists.');
        redirect(url($base));
    }
    foreach ($cfg['fields'] as $name => $f) {
        $values[$name] = $existing ? (string) ($existing[$name] ?? '') : (string) ($f['default'] ?? '');
    }

    if (is_post()) {
        require_csrf();
        [$clean, $errors] = entity_validate($cfg, $_POST);
        $values = array_merge($values, $clean);
        if (!$errors) {
            $savedId = entity_save($cfg, $id, $clean);
            $label = (string) ($clean[$cfg['name_field']] ?? '#' . $savedId);
            audit($id > 0 ? 'update' : 'create', $key, $savedId, ($id > 0 ? 'Updated ' : 'Added ') . $cfg['singular'] . ' "' . $label . '"');
            flash('success', ($id > 0 ? 'Saved changes to "' : 'Added "') . $label . '".');
            redirect(url($base));
        }
        http_response_code(422);
    }
}

admin_start($cfg['title'], $navFor[$key] ?? 'dashboard', $admin);

if ($editing):
?>
<p class="crumbs"><a href="<?= e(url($base)) ?>"><?= e($cfg['title']) ?></a></p>
<h1 class="admin-title"><?= $id > 0 ? 'Edit ' . e($cfg['singular']) : 'Add a ' . e($cfg['singular']) ?></h1>
<?php error_summary($errors); ?>
<form method="post" action="<?= e(url('admin/manage.php')) ?>" class="admin-form" novalidate>
  <?= csrf_field() ?>
  <input type="hidden" name="e" value="<?= e($key) ?>">
  <input type="hidden" name="id" value="<?= $id ?>">
  <input type="hidden" name="action" value="save">
  <fieldset class="form-block">
    <legend class="visually-hidden">Details</legend>
    <?php foreach ($cfg['fields'] as $name => $f) { render_field($name, $f, $values[$name] ?? '', $errors[$name] ?? null); } ?>
  </fieldset>
  <div class="form-actions">
    <button class="btn btn-signal" type="submit"><?= $id > 0 ? 'Save changes' : 'Add ' . e($cfg['singular']) ?></button>
    <a class="btn btn-text" href="<?= e(url($base)) ?>">Cancel</a>
  </div>
</form>
<?php
else:
    $rows = fetch_all($cfg['list']);
    $related = [
        'skills' => [['Skill groups', 'skill_categories']],
        'skill_categories' => [['Skills', 'skills']],
        'education' => [['Coursework', 'courses']],
        'courses' => [['Education', 'education']],
        'project_categories' => [['Projects', null]],
    ][$key] ?? [];
?>
<div class="admin-head">
  <div>
    <h1 class="admin-title"><?= e($cfg['title']) ?></h1>
    <p class="admin-lede"><?= count($rows) ?> in total.
      <?php foreach ($related as [$label, $ent]): ?>
        <a href="<?= e(url($ent === null ? 'admin/projects.php' : 'admin/manage.php?e=' . $ent)) ?>">Manage <?= e(strtolower($label)) ?></a>.
      <?php endforeach; ?>
    </p>
  </div>
  <a class="btn btn-signal" href="<?= e(url($base . '&new=1')) ?>">Add a <?= e($cfg['singular']) ?></a>
</div>

<?php if (!$rows): ?>
  <p class="admin-empty">Nothing here yet. Add the first <?= e($cfg['singular']) ?>.</p>
<?php else: ?>
<div class="table-wrap">
  <table class="data-table">
    <caption class="visually-hidden"><?= e($cfg['title']) ?></caption>
    <thead>
      <tr>
        <?php foreach ($cfg['columns'] as $label): ?><th scope="col"><?= e($label) ?></th><?php endforeach; ?>
        <th scope="col"><span class="visually-hidden">Actions</span></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($rows as $r): $first = true; ?>
        <tr>
          <?php foreach ($cfg['columns'] as $col => $label): ?>
            <?php $cell = $r[$col] ?? ''; if ($cell === null) { $cell = 'Present'; } if ($col === 'is_visible') { $cell = $cell ? 'Yes' : 'Hidden'; } ?>
            <?php if ($first): $first = false; ?>
              <th scope="row"><a href="<?= e(url($base . '&id=' . (int) $r['id'])) ?>"><?= e((string) $cell) ?></a></th>
            <?php else: ?>
              <td><?= e(str_replace('_', ' ', (string) $cell)) ?></td>
            <?php endif; ?>
          <?php endforeach; ?>
          <td class="row-actions">
            <a class="btn btn-line btn-sm" href="<?= e(url($base . '&id=' . (int) $r['id'])) ?>">Edit</a>
            <form method="post" action="<?= e(url('admin/manage.php')) ?>" data-confirm="Delete this <?= e($cfg['singular']) ?>? This cannot be undone.">
              <?= csrf_field() ?>
              <input type="hidden" name="e" value="<?= e($key) ?>">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
              <button class="btn btn-danger btn-sm" type="submit">Delete</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif;
endif;
admin_end();
