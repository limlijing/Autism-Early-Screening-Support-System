<?php
include '../includes/functions.php';

$parent = get_parent();
$child = get_child();
$today = count_activities(today(), today());

$page_title = 'Parent Home';
$active = 'home';
$crumb = 'Parent Home';
include '../includes/parent_header.php';
?>
<h1 class="pg">Home</h1>

<section class="banner">
  <div>
    <p class="eyebrow">Parent home</p>
    <h2>Hello, <?= h($parent['name']) ?>! 👋</h2>
    <p>Let's help <?= h($child['name']) ?> grow and thrive. Today: <?= $today['Completed'] ?>/<?= $today['total'] ?> activities done.</p>
  </div>
  <div class="banner-art">👧</div>
</section>

<div class="rowlinks">
  <!-- TODO Module 2 (Farah): link to the M-CHAT-R screening -->
  <a class="rowlink" href="#"><i>📝</i><span><strong>M-CHAT-R Screening</strong><small>Start or review an early screening</small></span><em>›</em></a>

  <!-- our module -->
  <a class="rowlink" href="routine.php"><i>📅</i><span><strong>Daily Routine Management</strong><small>Manage your child's routine</small></span><em>›</em></a>

  <!-- TODO Module 1 (Li Jing): link to the children profile -->
  <a class="rowlink" href="#"><i>👧</i><span><strong>Children Profile</strong><small>Add or update your children</small></span><em>›</em></a>
</div>
<?php include '../includes/parent_footer.php'; ?>
