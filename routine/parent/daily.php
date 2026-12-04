<?php
include '../includes/functions.php';

$date = valid_date(get('d'), today());

// parent marks an activity as done
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    change_status((int)post('id'), 'Completed');
    set_message('Marked as completed.');
    redirect('daily.php?d=' . post('d'));
}

$activities = get_activities($date);
$count = count_activities($date, $date);

$page_title = 'Daily Routine';
$active = 'routine';
$crumb = '<a href="home.php">Parent Home</a> / <a href="routine.php">Daily Routine</a> / View Routine';
include '../includes/parent_header.php';
?>
<h1 class="pg">Daily Routine</h1>
<?php show_day_tabs('daily.php', $date); ?>

<div class="grid-2 wide-left">
  <section class="panel">
    <div class="panel-h">
      <h3><?= ($date == today()) ? "Today's" : date('D j M', strtotime($date)) ?> Activities</h3>
      <span class="tag-soft"><?= $count['Completed'] ?>/<?= $count['total'] ?> completed</span>
    </div>

    <?php if (count($activities) == 0) { ?>
      <p class="empty">No activities for this day. Use Customize Routine to add some.</p>
    <?php } ?>

    <?php foreach ($activities as $a) { ?>
      <div class="act-row">
        <small class="time"><?= date('h:i A', strtotime($a['time'])) ?></small>
        <span class="act-ic"><?php if ($a['picture'] != '') { ?><img src="../assets/uploads/<?= h($a['picture']) ?>" alt=""><?php } else { echo $a['icon']; } ?></span>
        <strong><?= h($a['name']) ?></strong>

        <?php if (is_open($a)) { ?>
          <form method="post" class="inl">
            <input type="hidden" name="id" value="<?= $a['id'] ?>">
            <input type="hidden" name="d" value="<?= $date ?>">
            <button class="mini-btn">Mark done</button>
          </form>
        <?php } ?>

        <?php if ($a['status'] == 'Completed') { ?><span class="chk on">✓</span>
        <?php } elseif ($a['status'] == 'Skipped') { ?><span class="chk skip">✕</span>
        <?php } elseif ($a['status'] == 'In Progress') { ?><span class="chk prog">…</span>
        <?php } else { ?><span class="chk"></span><?php } ?>
      </div>
    <?php } ?>
  </section>

  <section class="stat-card">
    <p>Routine</p>
    <strong><?= $count['Completed'] ?> / <?= $count['total'] ?></strong>
    <small>Completed</small>
    <div class="bar-w"><div class="bar-w-in" style="width:<?= $count['percent'] ?>%"></div></div>
  </section>
</div>
<?php include '../includes/parent_footer.php'; ?>
