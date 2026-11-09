<?php
/** Admin dashboard: counts, newest messages, recent changes. */
declare(strict_types=1);
require dirname(__DIR__) . '/includes/init.php';
require dirname(__DIR__) . '/includes/admin_layout.php';

$admin = require_admin();

$counts = [
    ['Projects',          (int) fetch_value('SELECT COUNT(*) FROM projects'), url('admin/projects.php'),
        (int) fetch_value('SELECT COUNT(*) FROM projects WHERE is_visible = 1') . ' visible'],
    ['Skills',            (int) fetch_value('SELECT COUNT(*) FROM skills'), url('admin/manage.php?e=skills'),
        (int) fetch_value('SELECT COUNT(*) FROM skill_categories') . ' groups'],
    ['Education and roles', (int) fetch_value('SELECT COUNT(*) FROM education') + (int) fetch_value('SELECT COUNT(*) FROM experience'), url('admin/manage.php?e=experience'), 'entries'],
    ['Unread messages',   unread_message_count(), url('admin/messages.php'),
        (int) fetch_value('SELECT COUNT(*) FROM messages') . ' in total'],
];
$messages = fetch_all('SELECT id, name, subject, is_read, created_at FROM messages ORDER BY created_at DESC, id DESC LIMIT 5');
$activity = fetch_all(
    'SELECT a.action, a.entity, a.description, a.created_at, d.username
       FROM audit_log a LEFT JOIN admins d ON d.id = a.admin_id
   ORDER BY a.id DESC LIMIT 8'
);

admin_start('Dashboard', 'dashboard', $admin);
?>
<h1 class="admin-title">Dashboard</h1>
<p class="admin-lede">Changes you make here appear on the public pages immediately.</p>

<ul class="stat-row">
  <?php foreach ($counts as [$label, $n, $href, $sub]): ?>
    <li class="stat">
      <a href="<?= e($href) ?>">
        <span class="stat__n readout"><?= $n ?></span>
        <span class="stat__label"><?= e($label) ?></span>
        <span class="stat__sub"><?= e($sub) ?></span>
      </a>
    </li>
  <?php endforeach; ?>
</ul>

<div class="admin-actions">
  <a class="btn btn-signal" href="<?= e(url('admin/project-edit.php')) ?>">Add a project</a>
  <a class="btn btn-line" href="<?= e(url('admin/manage.php?e=skills&new=1')) ?>">Add a skill</a>
  <a class="btn btn-line" href="<?= e(url('admin/settings.php')) ?>">Edit site text</a>
</div>

<div class="row g-4 mt-1">
  <section class="col-xl-6" aria-labelledby="msg-h">
    <h2 id="msg-h" class="admin-h2">Newest messages</h2>
    <?php if (!$messages): ?>
      <p class="admin-empty">No messages yet. They appear here when someone uses the contact form.</p>
    <?php else: ?>
      <ul class="feed">
        <?php foreach ($messages as $m): ?>
          <li class="feed__item<?= $m['is_read'] ? '' : ' is-unread' ?>">
            <a href="<?= e(url('admin/messages.php?id=' . (int) $m['id'])) ?>"><?= e(truncate($m['subject'], 60)) ?></a>
            <span class="feed__meta"><?= e($m['name']) ?> &middot; <?= e(date('j M, H:i', strtotime($m['created_at']))) ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
  <section class="col-xl-6" aria-labelledby="act-h">
    <h2 id="act-h" class="admin-h2">Recent changes</h2>
    <ul class="feed">
      <?php foreach ($activity as $a): ?>
        <li class="feed__item">
          <span><?= e($a['description']) ?></span>
          <span class="feed__meta"><?= e($a['username'] ?? 'unknown') ?> &middot; <?= e(date('j M, H:i', strtotime($a['created_at']))) ?></span>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
</div>
<?php
admin_end();
