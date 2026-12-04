<?php
include '../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = (int)post('id');
    if (post('action') == 'start') {
        change_status($id, 'In Progress');
        redirect('task.php');
    }
    if (post('action') == 'done') {
        change_status($id, 'Completed');
        redirect('done.php');
    }
}

$now = get_current_activity();
if ($now == null) {
    redirect('home.php');
}
$next = get_next_activity($now['id']);

// the timer: total seconds and how many are left
$total = $now['duration'] * 60;
$remaining = $total;
$running = 0;
if ($now['status'] == 'In Progress') {
    $running = 1;
    $remaining = $total - (time() - $now['started_at']);
    if ($remaining < 0) {
        $remaining = 0;
    }
}

$page_title = 'Task';
$active = 'tasks';
$bg = 'mint';
include '../includes/child_header.php';
?>
<p class="back"><a href="home.php">← Back to My Day</a></p>
<h1 class="task-title"><span><?php if ($now['picture'] != '') { ?><img src="../assets/uploads/<?= h($now['picture']) ?>" alt="" width="40"><?php } else { echo $now['icon']; } ?></span> <?= h($now['name']) ?></h1>

<div class="c-grid">
  <div>
    <div class="c-card timer-card">
      <div class="timer" id="timer" data-remaining="<?= $remaining ?>" data-total="<?= $total ?>" data-running="<?= $running ?>">
        <svg viewBox="0 0 120 120">
          <circle class="ring-bg" cx="60" cy="60" r="52"/>
          <circle class="ring" id="ring" cx="60" cy="60" r="52"/>
        </svg>
        <div class="time-text" id="timeText">--:--</div>
      </div>
      <p class="time-chip" id="timeLeft">Time left</p>
      <?php if ($now['instructions'] != '') { ?><p class="mut"><?= h($now['instructions']) ?></p><?php } ?>

      <form method="post">
        <input type="hidden" name="id" value="<?= $now['id'] ?>">
        <?php if ($running == 1) { ?>
          <button class="big-btn green" name="action" value="done">✔ I am done</button>
        <?php } else { ?>
          <button class="big-btn indigo" name="action" value="start">▶ Start</button>
        <?php } ?>
      </form>
    </div>
  </div>

  <aside class="c-card purple">
    <h3>Next up</h3>
    <div class="next-mini">
      <?php if ($next != null) { ?>
        <span class="nn-pic"><?php if ($next['picture'] != '') { ?><img src="../assets/uploads/<?= h($next['picture']) ?>" alt=""><?php } else { echo $next['icon']; } ?></span>
        <strong><?= h($next['name']) ?></strong>
      <?php } else { ?>
        <span class="nn-pic">🏁</span><strong>Last one!</strong>
      <?php } ?>
    </div>
  </aside>
</div>

<div class="help-row">
  <a class="soft-btn cyan" href="break.php">😴 I need a break <i>›</i></a>
  <a class="soft-btn yellow" href="help.php">🙋 I need help <i>›</i></a>
</div>
<?php include '../includes/child_footer.php'; ?>
