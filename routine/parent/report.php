<?php
include '../includes/functions.php';

$child = get_active_child();
$from = valid_date(get('from'), date('Y-m-01'));
$to = valid_date(get('to'), date('Y-m-d', strtotime('+3 days')));
if ($from > $to) {
    $temp = $from;
    $from = $to;
    $to = $temp;
}
$activities = get_activities_in_range($from, $to);

// download as CSV file (can be opened in Excel)
if (get('csv') == '1') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="routine-report.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, array('Date', 'Child', 'Activity', 'Time', 'Duration (min)', 'Status'), ',', '"', '\\');
    foreach ($activities as $a) {
        fputcsv($out, array($a['date'], $child['name'], $a['name'], $a['time'], $a['duration'], $a['status']), ',', '"', '\\');
    }
    exit;
}

$count = count_activities($from, $to);
$screenings = get_child_screenings($child['id']);

$page_title = 'Report';
$active = 'report';
$crumb = '<a href="home.php">Parent Home</a> / Report';
include '../includes/parent_header.php';
?>
<div class="pg-row">
  <h1 class="pg">Report</h1>
  <div class="no-print">
    <button class="btn ghost" type="button" onclick="window.print()">Print / Save as PDF</button>
    <a class="btn" href="report.php?csv=1&from=<?= $from ?>&to=<?= $to ?>">Download CSV</a>
  </div>
</div>

<form method="get" class="filter no-print">
  <label>From <input type="date" name="from" value="<?= $from ?>"></label>
  <label>To <input type="date" name="to" value="<?= $to ?>"></label>
  <button class="btn">Apply</button>
</form>
<p class="sub">Routine report for <strong><?= h($child['name']) ?></strong>, <?= date('j M Y', strtotime($from)) ?> to <?= date('j M Y', strtotime($to)) ?>.</p>

<div class="kpis">
  <div class="kpi"><strong><?= $count['total'] ?></strong><small>Activities</small></div>
  <div class="kpi"><strong><?= $count['Completed'] ?></strong><small>Completed</small></div>
  <div class="kpi"><strong><?= $count['Skipped'] ?></strong><small>Skipped</small></div>
  <div class="kpi"><strong><?= $count['percent'] ?>%</strong><small>Completion</small></div>
  <div class="kpi"><strong>⭐ <?= $child['stars'] ?></strong><small>Stars now</small></div>
</div>

<section class="panel">
  <h3>Activities</h3>
  <?php if (count($activities) == 0) { ?>
    <p class="empty">No activities in this period.</p>
  <?php } else { ?>
  <div class="table-wrap">
  <table>
    <tr><th>Date</th><th>Activity</th><th>Time</th><th>Duration</th><th>Status</th></tr>
    <?php foreach ($activities as $a) { ?>
    <tr>
      <td><?= date('D j M', strtotime($a['date'])) ?></td>
      <td><?= h($a['name']) ?></td>
      <td><?= date('h:i A', strtotime($a['time'])) ?></td>
      <td><?= $a['duration'] ?> min</td>
      <td><?= $a['status'] ?></td>
    </tr>
    <?php } ?>
  </table>
  </div>
  <?php } ?>
</section>

<section class="panel">
  <h3>Screening history</h3>
  <?php if (count($screenings) == 0) { ?>
    <p class="empty">No M-CHAT-R screening yet. <a href="screening.php">Start one</a>.</p>
  <?php } else { ?>
  <div class="table-wrap">
  <table>
    <tr><th>Date</th><th>Score</th><th>Risk</th><th class="no-print"></th></tr>
    <?php foreach ($screenings as $s) { ?>
    <tr>
      <td><?= $s['date'] ?></td>
      <td><?= $s['score'] ?>/20</td>
      <td><span class="risk risk-<?= strtolower($s['risk']) ?>"><?= $s['risk'] ?></span></td>
      <td class="no-print"><a href="screening_result.php?id=<?= $s['id'] ?>">View</a></td>
    </tr>
    <?php } ?>
  </table>
  </div>
  <?php } ?>
  <small>Screening results are not a medical diagnosis.</small>
</section>
<?php include '../includes/parent_footer.php'; ?>
