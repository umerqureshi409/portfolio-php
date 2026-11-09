<?php
/** Admin: project list and delete (POST). Add/edit lives in project-edit.php. */
declare(strict_types=1);
require dirname(__DIR__) . '/includes/init.php';
require dirname(__DIR__) . '/includes/admin_layout.php';

$admin = require_admin();

if (is_post()) {
    require_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    if (($_POST['action'] ?? '') === 'delete' && $id > 0) {
        $p = fetch_one('SELECT id, title FROM projects WHERE id = ?', [$id]);
        if ($p) {
            project_delete($id);
            audit('delete', 'project', $id, 'Deleted project "' . $p['title'] . '"');
            flash('success', 'Deleted "' . $p['title'] . '".');
        } else {
            flash('error', 'That project no longer exists.');
        }
    }
    redirect(url('admin/projects.php'));
}

$q = clean_text(substr((string) ($_GET['q'] ?? ''), 0, 80));
$rows = $q === ''
    ? fetch_all('SELECT p.id, p.title, p.slug, p.status, p.is_featured, p.is_visible, p.updated_at, c.name AS category
                   FROM projects p JOIN project_categories c ON c.id = p.category_id ORDER BY p.sort_order, p.id')
    : fetch_all('SELECT p.id, p.title, p.slug, p.status, p.is_featured, p.is_visible, p.updated_at, c.name AS category
                   FROM projects p JOIN project_categories c ON c.id = p.category_id
                  WHERE p.title LIKE ? OR p.slug LIKE ? ORDER BY p.sort_order, p.id',
                ['%' . addcslashes($q, '%_\\') . '%', '%' . addcslashes($q, '%_\\') . '%']);

admin_start('Projects', 'projects', $admin);
?>
<div class="admin-head">
  <div>
    <h1 class="admin-title">Projects</h1>
    <p class="admin-lede"><?= count($rows) ?> <?= $q === '' ? 'in total' : 'matching "' . e($q) . '"' ?>.</p>
  </div>
  <a class="btn btn-signal" href="<?= e(url('admin/project-edit.php')) ?>">Add a project</a>
</div>

<form class="admin-search" method="get" role="search">
  <label for="q" class="visually-hidden">Search projects by title</label>
  <input class="form-control" type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Search by title or slug" maxlength="80">
  <button class="btn btn-line" type="submit">Search</button>
  <?php if ($q !== ''): ?><a class="btn btn-text" href="<?= e(url('admin/projects.php')) ?>">Clear</a><?php endif; ?>
</form>

<?php if (!$rows): ?>
  <p class="admin-empty">No projects found.</p>
<?php else: ?>
<div class="table-wrap">
  <table class="data-table">
    <caption class="visually-hidden">All projects</caption>
    <thead><tr><th scope="col">Title</th><th scope="col">Area</th><th scope="col">Status</th><th scope="col">Shown</th><th scope="col">Updated</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <th scope="row">
            <a href="<?= e(url('admin/project-edit.php?id=' . (int) $r['id'])) ?>"><?= e($r['title']) ?></a>
            <?= $r['is_featured'] ? '<span class="tag">Featured</span>' : '' ?>
          </th>
          <td><?= e($r['category']) ?></td>
          <td><?= e(status_label($r['status'])) ?></td>
          <td><?= $r['is_visible'] ? 'Yes' : '<span class="muted">Hidden</span>' ?></td>
          <td class="muted"><?= e(date('j M Y', strtotime($r['updated_at']))) ?></td>
          <td class="row-actions">
            <a class="btn btn-line btn-sm" href="<?= e(url('admin/project-edit.php?id=' . (int) $r['id'])) ?>">Edit<span class="visually-hidden"> <?= e($r['title']) ?></span></a>
            <form method="post" action="<?= e(url('admin/projects.php')) ?>" data-confirm="Delete &quot;<?= e($r['title']) ?>&quot;? This cannot be undone.">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
              <button class="btn btn-danger btn-sm" type="submit">Delete<span class="visually-hidden"> <?= e($r['title']) ?></span></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif;
admin_end();
