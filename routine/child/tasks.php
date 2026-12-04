<?php
require_once __DIR__ . '/../includes/layout.php';
$acts = day_activities(); $s = stats();
$now = current_activity();
child_head('My Tasks', 'tasks', 'mint');
?>
<h1>📋 My Tasks</h1>
<div class="c-grid">
  <section class="c-card">
    <?php if (!$acts): ?><p class="empty">No tasks yet.</p><?php endif; ?>
    <?php foreach ($acts as $a): ?>
      <div class="task-row">
        <span class="act-ic"><?= pic_html($a) ?></span><strong><?= e($a['name']) ?></strong>
        <?php if ($a['status'] === 'Completed'): ?><span class="chk on">✓</span>
        <?php elseif ($a['status'] === 'Skipped'): ?><span class="chk skip">✕</span>
        <?php else: ?><span class="chk"></span><?php endif; ?>
      </div>
    <?php endforeach; ?>
  </section>
  <aside>
    <div class="c-card">
      <h3>My Day</h3>
      <div class="bar-c"><div style="width:<?= $s['percent'] ?>%"></div></div>
      <small><?= $s['Completed'] ?>/<?= $s['total'] ?> tasks</small>
      <p><strong><?= $s['Completed'] ?> little win<?= $s['Completed'] === 1 ? '' : 's' ?> today.</strong></p>
    </div>
    <div class="c-card green-soft">
      <small>NEXT UP</small>
      <?php if ($now): ?><h3><?= e($now['name']) ?></h3><a class="big-btn indigo inline" href="home.php">Go</a>
      <?php else: ?><h3>All done!</h3><?php endif; ?>
    </div>
  </aside>
</div>
<?php child_foot(); ?>
