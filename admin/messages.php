<?php
/** Admin: contact-form inbox. */
declare(strict_types=1);
require dirname(__DIR__) . '/includes/init.php';
require dirname(__DIR__) . '/includes/admin_layout.php';

$admin = require_admin();

if (is_post()) {
    require_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    $action = (string) ($_POST['action'] ?? '');
    $m = $id > 0 ? fetch_one('SELECT id, subject FROM messages WHERE id = ?', [$id]) : null;
    if ($m && $action === 'delete') {
        run('DELETE FROM messages WHERE id = ?', [$id]);
        audit('delete', 'message', $id, 'Deleted message "' . $m['subject'] . '"');
        flash('success', 'Message deleted.');
    } elseif ($m && in_array($action, ['read', 'unread'], true)) {
        run('UPDATE messages SET is_read = ? WHERE id = ?', [$action === 'read' ? 1 : 0, $id]);
        flash('success', 'Marked as ' . $action . '.');
    }
    redirect(url('admin/messages.php' . ($action === 'unread' || $action === 'read' ? '' : '')));
}

$viewId = (int) ($_GET['id'] ?? 0);
$open = $viewId > 0 ? fetch_one('SELECT * FROM messages WHERE id = ?', [$viewId]) : null;
if ($open && !$open['is_read']) {
    run('UPDATE messages SET is_read = 1 WHERE id = ?', [$viewId]);   // opening a message reads it
}
$rows = fetch_all('SELECT id, name, email, subject, is_read, created_at FROM messages ORDER BY created_at DESC, id DESC LIMIT 200');

admin_start('Messages', 'messages', $admin);
?>
<h1 class="admin-title">Messages</h1>
<p class="admin-lede">Sent through the contact form. Replies go from your own inbox.</p>

<?php if ($open): ?>
  <article class="message">
    <p class="crumbs"><a href="<?= e(url('admin/messages.php')) ?>">All messages</a></p>
    <h2 class="message__subject"><?= e($open['subject']) ?></h2>
    <p class="message__meta">
      From <strong><?= e($open['name']) ?></strong>
      (<a href="mailto:<?= e($open['email']) ?>?subject=<?= e(rawurlencode('Re: ' . $open['subject'])) ?>"><?= e($open['email']) ?></a>)
      on <?= e(date('j M Y, H:i', strtotime($open['created_at']))) ?> from IP <span class="readout"><?= e($open['ip_address']) ?></span>
    </p>
    <div class="message__body"><?= paragraphs($open['message']) ?></div>
    <div class="form-actions">
      <a class="btn btn-signal" href="mailto:<?= e($open['email']) ?>?subject=<?= e(rawurlencode('Re: ' . $open['subject'])) ?>">Reply by email</a>
      <form method="post" action="<?= e(url('admin/messages.php')) ?>">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $open['id'] ?>"><input type="hidden" name="action" value="unread">
        <button class="btn btn-line" type="submit">Mark as unread</button>
      </form>
      <form method="post" action="<?= e(url('admin/messages.php')) ?>" data-confirm="Delete this message? This cannot be undone.">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $open['id'] ?>"><input type="hidden" name="action" value="delete">
        <button class="btn btn-danger" type="submit">Delete</button>
      </form>
    </div>
  </article>
<?php elseif ($viewId > 0): ?>
  <p class="admin-empty">That message no longer exists. <a href="<?= e(url('admin/messages.php')) ?>">Back to all messages</a>.</p>
<?php endif; ?>

<?php if (!$rows): ?>
  <p class="admin-empty">No messages yet. They appear here when someone uses the contact form.</p>
<?php else: ?>
<div class="table-wrap">
  <table class="data-table">
    <caption class="visually-hidden">Inbox</caption>
    <thead><tr><th scope="col">Subject</th><th scope="col">From</th><th scope="col">Received</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
        <tr class="<?= $r['is_read'] ? '' : 'is-unread' ?>">
          <th scope="row">
            <a href="<?= e(url('admin/messages.php?id=' . (int) $r['id'])) ?>"><?= e(truncate($r['subject'], 70)) ?></a>
            <?php if (!$r['is_read']): ?><span class="tag tag--new">New</span><?php endif; ?>
          </th>
          <td><?= e($r['name']) ?> <span class="muted">&lt;<?= e($r['email']) ?>&gt;</span></td>
          <td class="muted"><?= e(date('j M Y, H:i', strtotime($r['created_at']))) ?></td>
          <td class="row-actions">
            <a class="btn btn-line btn-sm" href="<?= e(url('admin/messages.php?id=' . (int) $r['id'])) ?>">Open</a>
            <form method="post" action="<?= e(url('admin/messages.php')) ?>" data-confirm="Delete this message? This cannot be undone.">
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="action" value="delete">
              <button class="btn btn-danger btn-sm" type="submit">Delete</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif;
admin_end();
