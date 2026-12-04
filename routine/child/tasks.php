<?php
include '../includes/functions.php';

$activities = get_activities(today());
$count = count_activities(today(), today());
$now = get_current_activity();

$page_title = 'My Tasks';
$active = 'tasks';
$bg = 'mint';
include '../includes/child_header.php';
?>
<h1>📋 My Tasks</h1>

<div class="c-grid">
  <section class="c-card">
    <?php if (count($activities) == 0) { ?><p class="empty">No tasks yet.</p><?php } ?>
    <?php foreach ($activities as $a) { ?>
      <div class="task-row">
        <span class="act-ic"><?php if ($a['picture'] != '') { ?><img src="../assets/uploads/<?= h($a['picture']) ?>" alt=""><?php } else { echo $a['icon']; } ?></span>
        <strong><?= h($a['name']) ?></strong>
        <?php if ($a['status'] == 'Completed') { ?><span class="chk on">✓</span>
        <?php } elseif ($a['status'] == 'Skipped') { ?><span class="chk skip">✕</span>
        <?php } else { ?><span class="chk"></span><?php } ?>
      </div>
    <?php } ?>
  </section>

  <aside>
    <div class="c-card">
      <h3>My Day</h3>
      <div class="bar-c"><div style="width:<?= $count['percent'] ?>%"></div></div>
      <small><?= $count['Completed'] ?>/<?= $count['total'] ?> tasks</small>
      <p><strong><?= $count['Completed'] ?> little win(s) today.</strong></p>
    </div>
    <div class="c-card green-soft">
      <small>NEXT UP</small>
      <?php if ($now != null) { ?>
        <h3><?= h($now['name']) ?></h3>
        <a class="big-btn indigo inline" href="home.php">Go</a>
      <?php } else { ?>
        <h3>All done!</h3>
      <?php } ?>
    </div>
  </aside>
</div>
<?php include '../includes/child_footer.php'; ?>
