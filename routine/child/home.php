<?php
require_once __DIR__ . '/../includes/layout.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'start') {
    set_status((int)$_POST['id'], 'In Progress');
    go('task.php');
}
$now = current_activity(); $next = $now ? next_activity($now['id']) : null;
$s = stats(); $c = cur_child();
$sent = $_SESSION['sent'] ?? ''; unset($_SESSION['sent']);
child_head('Home', 'home');
?>
<h1 class="hallo">Hallo <?= e($c['name']) ?> 👋</h1>
<?php if ($sent): ?><div class="notice"><?= e($sent) ?></div><?php endif; ?>
<div class="c-grid">
  <div>
    <?php if ($now): ?>
    <div class="nn-row">
      <form method="<?= $now['status'] === 'In Progress' ? 'get' : 'post' ?>" action="<?= $now['status'] === 'In Progress' ? 'task.php' : '' ?>" class="nn now">
        <input type="hidden" name="id" value="<?= $now['id'] ?>">
        <button <?= $now['status'] === 'In Progress' ? '' : 'name="action" value="start"' ?>>
          <em class="nn-tag">NOW</em><span class="nn-pic"><?= pic_html($now) ?></span><strong><?= e($now['name']) ?></strong>
          <small><?= $now['status'] === 'In Progress' ? 'Tap to continue' : 'Tap to start' ?></small>
        </button>
      </form>
      <div class="nn next">
        <em class="nn-tag">NEXT</em>
        <?php if ($next): ?><span class="nn-pic"><?= pic_html($next) ?></span><strong><?= e($next['name']) ?></strong>
        <?php else: ?><span class="nn-pic">🏁</span><strong>Last one!</strong><?php endif; ?>
      </div>
    </div>
    <div class="help-row">
      <a class="soft-btn cyan" href="break.php">😴 I need a break <i>›</i></a>
      <a class="soft-btn yellow" href="help.php">🙋 I need help <i>›</i></a>
    </div>
    <?php else: ?>
    <div class="c-card center">
      <div class="mega">🎉</div>
      <h2><?= $s['total'] ? 'All done for today!' : 'No activities yet' ?></h2>
      <p><?= $s['total'] ? 'You have ⭐ ' . (int)$c['stars'] . ' stars.' : 'Ask your parent to add some.' ?></p>
    </div>
    <?php endif; ?>
  </div>
  <aside>
    <div class="c-card">
      <h3>My Day</h3>
      <div class="bar-c"><div style="width:<?= $s['percent'] ?>%"></div></div>
      <small><?= $s['Completed'] ?>/<?= $s['total'] ?> tasks</small>
      <p class="mut">One little step at a time.</p>
    </div>
    <div class="c-card mascot"><span>🐻</span><p>Great job!<br><small>You are doing great. Keep going!</small></p></div>
  </aside>
</div>
<?php child_foot(); ?>
