<?php
require_once __DIR__ . '/../includes/layout.php';
$d = sel_date();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'delete') { delete_activity((int)$_POST['id']); flash('Activity removed.'); }
    if ($action === 'save_order') {
        $ids = array_filter(explode(',', $_POST['order'] ?? ''), 'strlen');
        reorder_activities(array_map('intval', $ids));
        flash('Routine saved.');
    }
    go('customise.php?d=' . $d);
}
$acts = day_activities($d);
parent_head('Customize Routine', 'routine', [['Parent Home', 'home.php'], ['Daily Routine', 'routine.php'], ['Customize Routine']]);
?>
<div class="pg-row">
  <h1 class="pg">Customize Routine</h1>
  <form id="orderForm" method="post">
    <input type="hidden" name="action" value="save_order"><input type="hidden" name="d" value="<?= e($d) ?>">
    <input type="hidden" name="order" id="orderInput">
    <button class="btn" type="submit">Save</button>
  </form>
</div>
<?php day_tabs('customise.php', $d); ?>
<section class="panel">
  <p class="sub">Drag the handle to reorder, then press Save.</p>
  <?php if (!$acts): ?><p class="empty">No activities yet. Press "Add Activity" to create the first one.</p><?php endif; ?>
  <ul id="sortlist" class="sortlist">
    <?php foreach ($acts as $a): ?>
    <li data-id="<?= $a['id'] ?>">
      <span class="handle" title="Drag to reorder">⋮⋮</span>
      <span class="act-ic"><?= pic_html($a) ?></span>
      <span class="grow"><strong><?= e($a['name']) ?></strong>
        <small><?= e(date('h:i A', strtotime($a['time']))) ?> · <?= (int)$a['duration'] ?> min</small></span>
      <a class="icon-btn" href="add_activity.php?id=<?= $a['id'] ?>" title="Edit" aria-label="Edit <?= e($a['name']) ?>">✏️</a>
      <form method="post" onsubmit="return confirm('Remove this activity?')">
        <input type="hidden" name="action" value="delete"><input type="hidden" name="d" value="<?= e($d) ?>"><input type="hidden" name="id" value="<?= $a['id'] ?>">
        <button class="icon-btn" aria-label="Delete <?= e($a['name']) ?>">🗑️</button>
      </form>
    </li>
    <?php endforeach; ?>
  </ul>
  <div class="add-row"><a class="btn ghost" href="add_activity.php?d=<?= e($d) ?>">+ Add Activity</a></div>
</section>
<?php parent_foot(); ?>
