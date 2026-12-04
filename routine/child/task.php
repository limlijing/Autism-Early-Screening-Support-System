<?php
require_once __DIR__ . '/../includes/layout.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    if (($_POST['action'] ?? '') === 'start') { set_status($id, 'In Progress'); go('task.php'); }
    if (($_POST['action'] ?? '') === 'done')  { set_status($id, 'Completed'); go('done.php'); }
}
$now = current_activity();
if (!$now) go('home.php');
$next = next_activity($now['id']);
$total = $now['duration'] * 60; $remaining = $total; $running = $now['status'] === 'In Progress';
if ($running && $now['started_at']) $remaining = max(0, $total - (time() - $now['started_at']));
child_head('Task', 'tasks', 'mint');
?>
<p class="back"><a href="home.php">← Back to My Day</a></p>
<h1 class="task-title"><span><?= pic_html($now) ?></span> <?= e($now['name']) ?></h1>
<div class="c-grid">
  <div>
    <div class="c-card timer-card">
      <div class="timer" id="timer" data-remaining="<?= $remaining ?>" data-total="<?= $total ?>" data-running="<?= $running ? 1 : 0 ?>">
        <svg viewBox="0 0 120 120" aria-hidden="true"><circle class="ring-bg" cx="60" cy="60" r="52"/><circle class="ring" id="ring" cx="60" cy="60" r="52"/></svg>
        <div class="time-text" id="timeText">--:--</div>
      </div>
      <p class="time-chip" id="timeLeft">Time left</p>
      <?php if ($now['instructions']): ?><p class="mut"><?= e($now['instructions']) ?></p><?php endif; ?>
      <form method="post">
        <input type="hidden" name="id" value="<?= $now['id'] ?>">
        <?php if ($running): ?><button class="big-btn green" name="action" value="done">✔ I am done</button>
        <?php else: ?><button class="big-btn indigo" name="action" value="start">▶ Start</button><?php endif; ?>
      </form>
    </div>
  </div>
  <aside class="c-card purple">
    <h3>Next up</h3>
    <div class="next-mini">
      <?php if ($next): ?><span class="nn-pic"><?= pic_html($next) ?></span><strong><?= e($next['name']) ?></strong>
      <?php else: ?><span class="nn-pic">🏁</span><strong>Last one!</strong><?php endif; ?>
    </div>
  </aside>
</div>
<div class="help-row">
  <a class="soft-btn cyan" href="break.php">😴 I need a break <i>›</i></a>
  <a class="soft-btn yellow" href="help.php">🙋 I need help <i>›</i></a>
</div>
<?php child_foot(); ?>
