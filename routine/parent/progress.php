<?php
require_once __DIR__ . '/../includes/layout.php';
$c = cur_child();
$view = in_array($_GET['view'] ?? '', ['weekly', 'monthly']) ? $_GET['view'] : 'daily';
$d = sel_date();
if ($view === 'weekly')      { $from = date('Y-m-d', strtotime('monday this week')); $to = date('Y-m-d', strtotime('sunday this week')); $label = 'This week'; }
elseif ($view === 'monthly') { $from = date('Y-m-01'); $to = date('Y-m-t'); $label = date('F Y'); }
else                         { $from = $to = $d; $label = $d === today() ? 'Today' : date('D j M Y', strtotime($d)); }
$s = range_stats($from, $to);
parent_head('Progress Monitoring', 'routine', [['Parent Home', 'home.php'], ['Daily Routine', 'routine.php'], ['Progress Monitoring']]);
?>
<h1 class="pg">Progress Monitoring</h1>
<div class="tabs">
  <a class="tab <?= $view === 'daily' ? 'on' : '' ?>" href="progress.php">Daily</a>
  <a class="tab <?= $view === 'weekly' ? 'on' : '' ?>" href="progress.php?view=weekly">Weekly</a>
  <a class="tab <?= $view === 'monthly' ? 'on' : '' ?>" href="progress.php?view=monthly">Monthly</a>
  <?php if ($view === 'daily'): ?>
  <form class="tab-date" method="get" action="progress.php"><input type="date" name="d" value="<?= e($d) ?>" aria-label="Pick a date"><button class="btn ghost sm">Go</button></form>
  <?php endif; ?>
</div>
<div class="grid-2 narrow-left">
  <section class="panel center">
    <h3><?= e($c['name']) ?> · <?= e($label) ?></h3>
    <div class="ring-chart" style="--p:<?= $s['percent'] ?>"><strong><?= $s['percent'] ?>%</strong></div>
    <p><?= $s['Completed'] ?> / <?= $s['total'] ?> completed</p>
    <small>⭐ <?= (int)$c['stars'] ?> stars available</small>
  </section>
  <section class="panel">
    <h3>Activity Status</h3>
    <div class="status-row s-green"><span class="chk on">✓</span><strong>Completed</strong><b><?= $s['Completed'] ?></b></div>
    <div class="status-row s-purple"><span class="chk prog">…</span><strong>In Progress</strong><b><?= $s['In Progress'] ?></b></div>
    <div class="status-row s-yellow"><span class="chk"></span><strong>Upcoming</strong><b><?= $s['Not Started'] ?></b></div>
    <div class="status-row s-red"><span class="chk skip">✕</span><strong>Skipped</strong><b><?= $s['Skipped'] ?></b></div>
  </section>
</div>
<?php if ($view !== 'daily'): ?>
<section class="panel">
  <h3>Day by day</h3>
  <?php if (!$s['days']): ?><p class="empty">No activities in this period yet.</p><?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Date</th><th>Activities</th><th>Completed</th><th>Skipped</th><th>Progress</th></tr></thead>
    <tbody>
    <?php foreach ($s['days'] as $date => $x): $pc = $x['total'] ? round($x['Completed'] / $x['total'] * 100) : 0; ?>
      <tr><td><?= e(date('D j M', strtotime($date))) ?></td><td><?= $x['total'] ?></td><td><?= $x['Completed'] ?></td><td><?= $x['Skipped'] ?></td>
        <td><div class="bar-w small"><div class="bar-w-in" style="width:<?= $pc ?>%"></div></div> <?= $pc ?>%</td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
  <?php endif; ?>
</section>
<?php endif; ?>
<?php parent_foot(); ?>
