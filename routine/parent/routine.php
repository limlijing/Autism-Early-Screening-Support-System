<?php
require_once __DIR__ . '/../includes/layout.php';
$s = stats(); $c = db()['child'];
parent_head('Daily Routine Management', 'routine', [['Parent Home', 'home.php'], ['Daily Routine']]);
?>
<h1 class="pg">Daily Routine Management</h1>
<p class="sub">Manage your child's routine.</p>
<div class="grid-2">
  <div>
    <section class="panel child-card">
      <span class="av">👧</span>
      <div><h3><?= e($c['name']) ?></h3><small><?= e($c['info']) ?></small></div>
      <span class="tag-soft">⭐ <?= (int)db()['stars'] ?> stars</span>
    </section>
    <section class="stat-card">
      <p>Today's Routine</p>
      <strong><?= $s['Completed'] ?> / <?= $s['total'] ?></strong>
      <small>Completed</small>
      <div class="bar-w"><div class="bar-w-in" style="width:<?= $s['percent'] ?>%"></div></div>
    </section>
  </div>
  <div class="rowlinks">
    <a class="rowlink" href="daily.php"><i>📋</i><span><strong>View Routine</strong><small>Check today's activities</small></span><em>›</em></a>
    <a class="rowlink" href="customise.php"><i>✏️</i><span><strong>Customize Routine</strong><small>Add, remove or reorder activities</small></span><em>›</em></a>
    <a class="rowlink" href="requests.php"><i>💬</i><span><strong>Change Requests</strong><small>Approve or decline requests<?php if (pending_count()): ?> · <?= pending_count() ?> waiting<?php endif; ?></small></span><em>›</em></a>
    <a class="rowlink" href="progress.php"><i>📈</i><span><strong>Progress Monitoring</strong><small>Track daily progress</small></span><em>›</em></a>
  </div>
</div>
<?php parent_foot(); ?>
