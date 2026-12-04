<?php
require_once __DIR__ . '/../includes/layout.php';
$c = cur_child();
$from = valid_date($_GET['from'] ?? '', date('Y-m-01'));
$to   = valid_date($_GET['to'] ?? '', date('Y-m-d', strtotime('+3 days')));
if ($from > $to) { $t = $from; $from = $to; $to = $t; }
$acts = range_activities($from, $to);

if (isset($_GET['csv'])) {   // download as CSV (opens in Excel)
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="routine-report-' . $from . '-to-' . $to . '.csv"');
    $o = fopen('php://output', 'w');
    fputcsv($o, ['Date', 'Child', 'Activity', 'Time', 'Duration (min)', 'Status'], ',', '"', '\\');
    foreach ($acts as $a) fputcsv($o, [$a['date'], $c['name'], $a['name'], $a['time'], $a['duration'], $a['status']], ',', '"', '\\');
    exit;
}
$s = range_stats($from, $to);
$scr = child_screenings($c['id']);
parent_head('Report', 'report', [['Parent Home', 'home.php'], ['Report']]);
?>
<div class="pg-row"><h1 class="pg">Report</h1>
  <div class="no-print"><button class="btn ghost" type="button" onclick="window.print()">Print / Save as PDF</button>
  <a class="btn" href="report.php?csv=1&from=<?= e($from) ?>&to=<?= e($to) ?>">Download CSV</a></div></div>
<form method="get" class="filter no-print">
  <label>From <input type="date" name="from" value="<?= e($from) ?>"></label>
  <label>To <input type="date" name="to" value="<?= e($to) ?>"></label>
  <button class="btn">Apply</button>
</form>
<p class="sub">Routine report for <strong><?= e($c['name']) ?></strong>, <?= e(date('j M Y', strtotime($from))) ?> to <?= e(date('j M Y', strtotime($to))) ?>.</p>

<div class="kpis">
  <div class="kpi"><strong><?= $s['total'] ?></strong><small>Activities</small></div>
  <div class="kpi"><strong><?= $s['Completed'] ?></strong><small>Completed</small></div>
  <div class="kpi"><strong><?= $s['Skipped'] ?></strong><small>Skipped</small></div>
  <div class="kpi"><strong><?= $s['percent'] ?>%</strong><small>Completion</small></div>
  <div class="kpi"><strong>⭐ <?= (int)$c['stars'] ?></strong><small>Stars now</small></div>
</div>

<section class="panel">
  <h3>Activities</h3>
  <?php if (!$acts): ?><p class="empty">No activities in this period.</p><?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Date</th><th>Activity</th><th>Time</th><th>Duration</th><th>Status</th></tr></thead>
    <tbody>
    <?php foreach ($acts as $a): ?>
      <tr><td><?= e(date('D j M', strtotime($a['date']))) ?></td><td><?= e($a['name']) ?></td><td><?= e(date('h:i A', strtotime($a['time']))) ?></td><td><?= (int)$a['duration'] ?> min</td><td><?= e($a['status']) ?></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
  <?php endif; ?>
</section>

<section class="panel">
  <h3>Screening history</h3>
  <?php if (!$scr): ?><p class="empty">No M-CHAT-R screening yet. <a href="screening.php">Start one</a>.</p><?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Date</th><th>Score</th><th>Risk</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($scr as $x): ?>
      <tr><td><?= e($x['date']) ?></td><td><?= $x['score'] ?>/20</td><td><span class="risk risk-<?= strtolower($x['risk']) ?>"><?= e($x['risk']) ?></span></td><td class="no-print"><a href="screening_result.php?id=<?= $x['id'] ?>">View</a></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
  <?php endif; ?>
  <small>Screening results are not a medical diagnosis.</small>
</section>
<?php parent_foot(); ?>
