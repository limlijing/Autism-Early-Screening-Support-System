<?php
require_once __DIR__ . '/../includes/layout.php';
$p = parent_info(); $c = cur_child(); $s = stats();
parent_head('Parent Home', 'home', [['Parent Home']]);
?>
<h1 class="pg">Home</h1>
<section class="banner">
  <div>
    <p class="eyebrow">Parent home</p>
    <h2>Hello, <?= e($p['name']) ?>! 👋</h2>
    <p>Let's help <?= e($c['name']) ?> grow and thrive. Today: <?= $s['Completed'] ?>/<?= $s['total'] ?> activities done.</p>
  </div>
  <div class="banner-art"><?= child_avatar($c) ?></div>
</section>
<div class="rowlinks">
  <a class="rowlink" href="screening.php"><i>📝</i><span><strong>M-CHAT-R Screening</strong><small>Start or review an early screening</small></span><em>›</em></a>
  <a class="rowlink" href="routine.php"><i>📅</i><span><strong>Daily Routine Management</strong><small>Manage your child's routine</small></span><em>›</em></a>
  <a class="rowlink" href="children.php"><i>👧</i><span><strong>Children Profile</strong><small>Add or update your children</small></span><em>›</em></a>
  <a class="rowlink" href="report.php"><i>📊</i><span><strong>Report</strong><small>Review progress and download a report</small></span><em>›</em></a>
</div>
<?php parent_foot(); ?>
