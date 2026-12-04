<?php
require_once __DIR__ . '/../includes/layout.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = $_POST['action'] ?? '';
    if ($a === 'read') mark_read((int)$_POST['id']);
    if ($a === 'read_all') { mark_all_read(); flash('All notifications marked as read.'); }
    if ($a === 'delete') delete_notification((int)$_POST['id']);
    if ($a === 'clear') { clear_notifications(); flash('Notifications cleared.'); }
    go('notifications.php' . (($_POST['tab'] ?? '') === 'unread' ? '?tab=unread' : ''));
}
$tab = ($_GET['tab'] ?? '') === 'unread' ? 'unread' : 'all';
$list = array_reverse(db()['notifications']);
if ($tab === 'unread') $list = array_values(array_filter($list, function ($n) { return !$n['read']; }));
parent_head('Notifications', 'notif', [['Parent Home', 'home.php'], ['Notifications']]);
?>
<div class="pg-row"><h1 class="pg">Notifications</h1>
  <div class="inl-actions">
    <form method="post"><input type="hidden" name="action" value="read_all"><button class="btn ghost sm">Mark all as read</button></form>
    <form method="post" onsubmit="return confirm('Clear all notifications?')"><input type="hidden" name="action" value="clear"><button class="btn light sm">Clear all</button></form>
  </div></div>
<div class="tabs">
  <a class="tab <?= $tab === 'all' ? 'on' : '' ?>" href="notifications.php">All</a>
  <a class="tab <?= $tab === 'unread' ? 'on' : '' ?>" href="notifications.php?tab=unread">Unread (<?= unread_count() ?>)</a>
</div>
<?php if (!$list): ?><p class="empty">You're all caught up.</p><?php endif; ?>
<?php foreach ($list as $n): ?>
  <div class="note <?= $n['read'] ? '' : 'unread' ?>">
    <span class="note-ic"><?= e($n['icon']) ?></span>
    <div class="grow"><strong><?= e($n['text']) ?></strong><small><?= e($n['time']) ?></small></div>
    <form method="post" class="inl-actions">
      <input type="hidden" name="id" value="<?= $n['id'] ?>"><input type="hidden" name="tab" value="<?= e($tab) ?>">
      <?php if ($n['link']): ?><a class="btn ghost sm" href="<?= e($n['link']) ?>">Open</a><?php endif; ?>
      <?php if (!$n['read']): ?><button class="btn ghost sm" name="action" value="read">Mark read</button><?php endif; ?>
      <button class="icon-btn" name="action" value="delete" aria-label="Delete">🗑️</button>
    </form>
  </div>
<?php endforeach; ?>
<?php parent_foot(); ?>
