<?php
require_once __DIR__ . '/../includes/layout.php';
$s = stats(); $c = db()['child'];
parent_head('Progress Monitoring', 'routine', [['Parent Home', 'home.php'], ['Daily Routine', 'routine.php'], ['Progress Monitoring']]);
?>
<h1 class="pg">Progress Monitoring</h1>
<div class="tabs">
  <a class="tab on" href="progress.php">Daily</a>
  <span class="tab off" title="Not part of this prototype">Weekly</span>
  <span class="tab off" title="Not part of this prototype">Monthly</span>
</div>
<div class="grid-2 narrow-left">
  <section class="panel center">
    <h3><?= e($c['name']) ?></h3>
    <div class="ring-chart" style="--p:<?= $s['percent'] ?>"><strong><?= $s['percent'] ?>%</strong></div>
    <p><?= $s['Completed'] ?> / <?= $s['total'] ?> completed</p>
  </section>
  <section class="panel">
    <h3>Activity Status</h3>
    <div class="status-row s-green"><span class="chk on">✓</span><strong>Completed</strong><b><?= $s['Completed'] ?></b></div>
    <div class="status-row s-purple"><span class="chk prog">…</span><strong>In Progress</strong><b><?= $s['In Progress'] ?></b></div>
    <div class="status-row s-yellow"><span class="chk"></span><strong>Upcoming</strong><b><?= $s['Not Started'] ?></b></div>
    <div class="status-row s-red"><span class="chk skip">✕</span><strong>Skipped</strong><b><?= $s['Skipped'] ?></b></div>
  </section>
</div>
<?php parent_foot(); ?>
