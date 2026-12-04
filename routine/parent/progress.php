<?php
include '../includes/functions.php';

$child = get_active_child();
$view = 'daily';
if (get('view') == 'weekly' || get('view') == 'monthly') {
    $view = get('view');
}
$date = valid_date(get('d'), today());

// choose the dates for each tab
if ($view == 'weekly') {
    $from = date('Y-m-d', strtotime('monday this week'));
    $to = date('Y-m-d', strtotime('sunday this week'));
    $label = 'This week';
} elseif ($view == 'monthly') {
    $from = date('Y-m-01');
    $to = date('Y-m-t');
    $label = date('F Y');
} else {
    $from = $date;
    $to = $date;
    $label = ($date == today()) ? 'Today' : date('D j M Y', strtotime($date));
}
$count = count_activities($from, $to);

$page_title = 'Progress Monitoring';
$active = 'routine';
$crumb = '<a href="home.php">Parent Home</a> / <a href="routine.php">Daily Routine</a> / Progress Monitoring';
include '../includes/parent_header.php';
?>
<h1 class="pg">Progress Monitoring</h1>
<div class="tabs">
  <a class="tab <?= ($view == 'daily') ? 'on' : '' ?>" href="progress.php">Daily</a>
  <a class="tab <?= ($view == 'weekly') ? 'on' : '' ?>" href="progress.php?view=weekly">Weekly</a>
  <a class="tab <?= ($view == 'monthly') ? 'on' : '' ?>" href="progress.php?view=monthly">Monthly</a>
  <?php if ($view == 'daily') { ?>
    <form class="tab-date" method="get" action="progress.php">
      <input type="date" name="d" value="<?= $date ?>"> <button class="btn ghost sm">Go</button>
    </form>
  <?php } ?>
</div>

<div class="grid-2 narrow-left">
  <section class="panel center">
    <h3><?= h($child['name']) ?> · <?= $label ?></h3>
    <div class="ring-chart" style="--p:<?= $count['percent'] ?>"><strong><?= $count['percent'] ?>%</strong></div>
    <p><?= $count['Completed'] ?> / <?= $count['total'] ?> completed</p>
    <small>⭐ <?= $child['stars'] ?> stars available</small>
  </section>

  <section class="panel">
    <h3>Activity Status</h3>
    <div class="status-row s-green"><span class="chk on">✓</span><strong>Completed</strong><b><?= $count['Completed'] ?></b></div>
    <div class="status-row s-purple"><span class="chk prog">…</span><strong>In Progress</strong><b><?= $count['In Progress'] ?></b></div>
    <div class="status-row s-yellow"><span class="chk"></span><strong>Upcoming</strong><b><?= $count['Not Started'] ?></b></div>
    <div class="status-row s-red"><span class="chk skip">✕</span><strong>Skipped</strong><b><?= $count['Skipped'] ?></b></div>
  </section>
</div>

<?php if ($view != 'daily') { ?>
<section class="panel">
  <h3>Day by day</h3>
  <?php if (count($count['days']) == 0) { ?>
    <p class="empty">No activities in this period yet.</p>
  <?php } else { ?>
  <div class="table-wrap">
  <table>
    <tr><th>Date</th><th>Activities</th><th>Completed</th><th>Skipped</th><th>Progress</th></tr>
    <?php foreach ($count['days'] as $day => $x) {
        $percent = 0;
        if ($x['total'] > 0) {
            $percent = round($x['Completed'] / $x['total'] * 100);
        }
    ?>
    <tr>
      <td><?= date('D j M', strtotime($day)) ?></td>
      <td><?= $x['total'] ?></td>
      <td><?= $x['Completed'] ?></td>
      <td><?= $x['Skipped'] ?></td>
      <td><div class="bar-w small"><div class="bar-w-in" style="width:<?= $percent ?>%"></div></div> <?= $percent ?>%</td>
    </tr>
    <?php } ?>
  </table>
  </div>
  <?php } ?>
</section>
<?php } ?>
<?php include '../includes/parent_footer.php'; ?>
