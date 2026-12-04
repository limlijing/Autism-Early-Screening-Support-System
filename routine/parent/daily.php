<?php
require_once __DIR__ . '/../includes/layout.php';
$d = sel_date();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'complete') {
    set_status((int)$_POST['id'], 'Completed');
    flash('Marked as completed.');
    go('daily.php?d=' . $d);
}
$acts = day_activities($d); $s = stats($d);
parent_head('Daily Routine', 'routine', [['Parent Home', 'home.php'], ['Daily Routine', 'routine.php'], ['View Routine']]);
?>
<h1 class="pg">Daily Routine</h1>
<?php day_tabs('daily.php', $d); ?>
<div class="grid-2 wide-left">
  <section class="panel">
    <div class="panel-h"><h3><?= $d === today() ? "Today's" : e(date('D j M', strtotime($d))) ?> Activities</h3>
      <span class="tag-soft"><?= $s['Completed'] ?>/<?= $s['total'] ?> completed</span></div>
    <?php if (!$acts): ?><p class="empty">No activities for this day. Use Customize Routine to add some.</p><?php endif; ?>
    <?php foreach ($acts as $a): ?>
      <div class="act-row">
        <small class="time"><?= e(date('h:i A', strtotime($a['time']))) ?></small>
        <span class="act-ic"><?= pic_html($a) ?></span>
        <strong><?= e($a['name']) ?></strong>
        <?php if (is_open($a)): ?>
          <form method="post" class="inl"><input type="hidden" name="action" value="complete"><input type="hidden" name="d" value="<?= e($d) ?>"><input type="hidden" name="id" value="<?= $a['id'] ?>">
            <button class="mini-btn" title="Mark as done">Mark done</button></form>
        <?php endif; ?>
        <?php if ($a['status'] === 'Completed'): ?><span class="chk on" title="Completed">✓</span>
        <?php elseif ($a['status'] === 'Skipped'): ?><span class="chk skip" title="Skipped">✕</span>
        <?php elseif ($a['status'] === 'In Progress'): ?><span class="chk prog" title="In progress">…</span>
        <?php else: ?><span class="chk" title="Upcoming"></span><?php endif; ?>
      </div>
    <?php endforeach; ?>
  </section>
  <section class="stat-card">
    <p><?= $d === today() ? "Today's" : '' ?> Routine</p>
    <strong><?= $s['Completed'] ?> / <?= $s['total'] ?></strong><small>Completed</small>
    <div class="bar-w"><div class="bar-w-in" style="width:<?= $s['percent'] ?>%"></div></div>
  </section>
</div>
<?php parent_foot(); ?>
