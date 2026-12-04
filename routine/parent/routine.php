<?php
include '../includes/functions.php';

$child = get_active_child();
$today = count_activities(today(), today());

$page_title = 'Daily Routine Management';
$active = 'routine';
$crumb = '<a href="home.php">Parent Home</a> / Daily Routine';
include '../includes/parent_header.php';
?>
<h1 class="pg">Daily Routine Management</h1>
<p class="sub">Manage your child's routine.</p>

<div class="grid-2">
  <div>
    <section class="panel child-card">
      <span class="av"><?= show_avatar($child) ?></span>
      <div><h3><?= h($child['name']) ?></h3><small><?= h(child_info($child)) ?></small></div>
      <span class="tag-soft">⭐ <?= $child['stars'] ?> stars</span>
    </section>

    <section class="stat-card">
      <p>Today's Routine</p>
      <strong><?= $today['Completed'] ?> / <?= $today['total'] ?></strong>
      <small>Completed</small>
      <div class="bar-w"><div class="bar-w-in" style="width:<?= $today['percent'] ?>%"></div></div>
    </section>
  </div>

  <div class="rowlinks">
    <a class="rowlink" href="daily.php"><i>📋</i><span><strong>View Routine</strong><small>Check today's activities</small></span><em>›</em></a>
    <a class="rowlink" href="customise.php"><i>✏️</i><span><strong>Customize Routine</strong><small>Add, edit, remove or reorder activities</small></span><em>›</em></a>
    <a class="rowlink" href="requests.php"><i>💬</i><span><strong>Change Requests</strong><small>Approve or decline requests (<?= count_pending() ?> waiting)</small></span><em>›</em></a>
    <a class="rowlink" href="progress.php"><i>📈</i><span><strong>Progress Monitoring</strong><small>Track daily, weekly and monthly progress</small></span><em>›</em></a>
  </div>
</div>
<?php include '../includes/parent_footer.php'; ?>
