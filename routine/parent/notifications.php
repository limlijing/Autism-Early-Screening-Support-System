<?php
include '../includes/functions.php';

$tab = 'all';
if (get('tab') == 'unread') {
    $tab = 'unread';
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = post('action');
    $id = (int)post('id');

    if ($action == 'read') {
        foreach ($_SESSION['notifications'] as $k => $n) {
            if ($n['id'] == $id) {
                $_SESSION['notifications'][$k]['is_read'] = true;
            }
        }
    }
    if ($action == 'read_all') {
        foreach ($_SESSION['notifications'] as $k => $n) {
            $_SESSION['notifications'][$k]['is_read'] = true;
        }
        set_message('All notifications marked as read.');
    }
    if ($action == 'delete') {
        foreach ($_SESSION['notifications'] as $k => $n) {
            if ($n['id'] == $id) {
                unset($_SESSION['notifications'][$k]);
            }
        }
    }
    if ($action == 'clear') {
        $_SESSION['notifications'] = array();
        set_message('Notifications cleared.');
    }
    redirect('notifications.php' . (post('tab') == 'unread' ? '?tab=unread' : ''));
}

// newest first, and only unread ones if that tab is chosen
$list = array();
foreach (array_reverse($_SESSION['notifications']) as $n) {
    if ($tab == 'all' || $n['is_read'] == false) {
        $list[] = $n;
    }
}

$page_title = 'Notifications';
$active = 'notif';
$crumb = '<a href="home.php">Parent Home</a> / Notifications';
include '../includes/parent_header.php';
?>
<div class="pg-row">
  <h1 class="pg">Notifications</h1>
  <div class="inl-actions">
    <form method="post"><input type="hidden" name="action" value="read_all"><button class="btn ghost sm">Mark all as read</button></form>
    <form method="post" onsubmit="return confirm('Clear all notifications?')"><input type="hidden" name="action" value="clear"><button class="btn light sm">Clear all</button></form>
  </div>
</div>

<div class="tabs">
  <a class="tab <?= ($tab == 'all') ? 'on' : '' ?>" href="notifications.php">All</a>
  <a class="tab <?= ($tab == 'unread') ? 'on' : '' ?>" href="notifications.php?tab=unread">Unread (<?= count_unread() ?>)</a>
</div>

<?php if (count($list) == 0) { ?><p class="empty">You're all caught up.</p><?php } ?>

<?php foreach ($list as $n) { ?>
  <div class="note <?= ($n['is_read'] == false) ? 'unread' : '' ?>">
    <span class="note-ic"><?= $n['icon'] ?></span>
    <div class="grow"><strong><?= h($n['text']) ?></strong><small><?= $n['time'] ?></small></div>
    <form method="post" class="inl-actions">
      <input type="hidden" name="id" value="<?= $n['id'] ?>">
      <input type="hidden" name="tab" value="<?= $tab ?>">
      <?php if ($n['link'] != '') { ?><a class="btn ghost sm" href="<?= $n['link'] ?>">Open</a><?php } ?>
      <?php if ($n['is_read'] == false) { ?><button class="btn ghost sm" name="action" value="read">Mark read</button><?php } ?>
      <button class="icon-btn" name="action" value="delete">🗑️</button>
    </form>
  </div>
<?php } ?>
<?php include '../includes/parent_footer.php'; ?>
