<?php
include '../includes/functions.php';

// the child taps the NOW card to start the activity
if ($_SERVER['REQUEST_METHOD'] == 'POST' && post('action') == 'start') {
    change_status((int)post('id'), 'In Progress');
    redirect('task.php');
}

$child = get_active_child();
$now = get_current_activity();
$next = null;
if ($now != null) {
    $next = get_next_activity($now['id']);
}
$count = count_activities(today(), today());

// small message after the child sends a request
$sent = '';
if (isset($_SESSION['sent'])) {
    $sent = $_SESSION['sent'];
    unset($_SESSION['sent']);
}

$page_title = 'Home';
$active = 'home';
$bg = 'blue';
include '../includes/child_header.php';
?>
<h1 class="hallo">Hallo <?= h($child['name']) ?> 👋</h1>
<?php if ($sent != '') { ?><div class="notice"><?= h($sent) ?></div><?php } ?>

<div class="c-grid">
  <div>
    <?php if ($now != null) { ?>
    <div class="nn-row">
      <?php if ($now['status'] == 'In Progress') { ?>
        <form method="get" action="task.php" class="nn now">
      <?php } else { ?>
        <form method="post" class="nn now">
          <input type="hidden" name="action" value="start">
          <input type="hidden" name="id" value="<?= $now['id'] ?>">
      <?php } ?>
        <button>
          <em class="nn-tag">NOW</em>
          <span class="nn-pic"><?php if ($now['picture'] != '') { ?><img src="../assets/uploads/<?= h($now['picture']) ?>" alt=""><?php } else { echo $now['icon']; } ?></span>
          <strong><?= h($now['name']) ?></strong>
          <small><?= ($now['status'] == 'In Progress') ? 'Tap to continue' : 'Tap to start' ?></small>
        </button>
      </form>

      <div class="nn next">
        <em class="nn-tag">NEXT</em>
        <?php if ($next != null) { ?>
          <span class="nn-pic"><?php if ($next['picture'] != '') { ?><img src="../assets/uploads/<?= h($next['picture']) ?>" alt=""><?php } else { echo $next['icon']; } ?></span>
          <strong><?= h($next['name']) ?></strong>
        <?php } else { ?>
          <span class="nn-pic">🏁</span><strong>Last one!</strong>
        <?php } ?>
      </div>
    </div>

    <div class="help-row">
      <a class="soft-btn cyan" href="break.php">😴 I need a break <i>›</i></a>
      <a class="soft-btn yellow" href="help.php">🙋 I need help <i>›</i></a>
    </div>

    <?php } else { ?>
    <div class="c-card center">
      <div class="mega">🎉</div>
      <?php if ($count['total'] > 0) { ?>
        <h2>All done for today!</h2>
        <p>You have ⭐ <?= $child['stars'] ?> stars.</p>
      <?php } else { ?>
        <h2>No activities yet</h2>
        <p>Ask your parent to add some.</p>
      <?php } ?>
    </div>
    <?php } ?>
  </div>

  <aside>
    <div class="c-card">
      <h3>My Day</h3>
      <div class="bar-c"><div style="width:<?= $count['percent'] ?>%"></div></div>
      <small><?= $count['Completed'] ?>/<?= $count['total'] ?> tasks</small>
      <p class="mut">One little step at a time.</p>
    </div>
    <div class="c-card mascot"><span>🐻</span><p>Great job!<br><small>You are doing great. Keep going!</small></p></div>
  </aside>
</div>
<?php include '../includes/child_footer.php'; ?>
