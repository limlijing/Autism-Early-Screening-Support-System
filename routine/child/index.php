<?php
require_once __DIR__ . '/../includes/store.php';

/* ---------- child actions ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    switch ($_POST['action'] ?? '') {
        case 'start':    set_status($id, 'In Progress'); break;
        case 'done':     set_status($id, 'Completed'); $_SESSION['celebrate'] = 1; break;
        case 'continue': break;   // child keeps going, nothing to change
        case 'giveup':   set_status($id, 'Skipped'); add_request($id, 'Give Up'); break;
        case 'change':   add_request($id, 'Change Activity'); $_SESSION['sent'] = 'Your request was sent to your parent.'; break;
        case 'help':     add_request($id, 'Help'); $_SESSION['sent'] = 'Help is coming. Your parent was told.'; break;
    }
    go('index.php');
}

$acts = get_activities();
$cur  = current_index();
$nxt  = $cur >= 0 ? next_index($cur) : -1;
$now  = $cur >= 0 ? $acts[$cur] : null;
$next = $nxt >= 0 ? $acts[$nxt] : null;
$celebrate = !empty($_SESSION['celebrate']); unset($_SESSION['celebrate']);
$sent = $_SESSION['sent'] ?? ''; unset($_SESSION['sent']);

$total = $now ? $now['duration'] * 60 : 0;
$remaining = $total;
if ($now && $now['status'] === 'In Progress' && $now['started_at'])
    $remaining = max(0, $total - (time() - $now['started_at']));

function pic($a) {
    if ($a['picture']) return '<img src="' . BASE . '/assets/uploads/' . e($a['picture']) . '" alt="">';
    return e($a['icon']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>My day</title>
<link rel="stylesheet" href="<?= BASE ?>/assets/css/style.css">
</head>
<body class="child">
<header class="kid-top">
  <a href="<?= BASE ?>/index.php" class="back">Home</a>
  <div class="kid-stars">⭐ <?= (int)db()['stars'] ?></div>
</header>

<main class="kid-main">
<?php if ($celebrate): ?><div class="celebrate">⭐ Great job! You earned a star!</div><?php endif; ?>
<?php if ($sent): ?><div class="celebrate soft"><?= e($sent) ?></div><?php endif; ?>

<?php if (!$now): ?>
  <div class="now-card done-all">
    <div class="big-icon">🎉</div>
    <h1><?= $acts ? 'All done for today!' : 'No activities yet' ?></h1>
    <?php if ($acts): ?><p>You have ⭐ <?= (int)db()['stars'] ?> stars.</p><?php else: ?><p>Ask your parent to add some.</p><?php endif; ?>
  </div>
<?php else: ?>
  <section class="now-card">
    <p class="tag">Now</p>
    <div class="big-icon"><?= pic($now) ?></div>
    <h1><?= e($now['name']) ?></h1>
    <?php if ($now['instructions']): ?><p class="instr"><?= e($now['instructions']) ?></p><?php endif; ?>

    <div class="timer" id="timer" data-remaining="<?= $remaining ?>" data-total="<?= $total ?>"
         data-running="<?= $now['status'] === 'In Progress' ? 1 : 0 ?>">
      <svg viewBox="0 0 120 120" aria-hidden="true">
        <circle class="ring-bg" cx="60" cy="60" r="52"/>
        <circle class="ring" id="ring" cx="60" cy="60" r="52"/>
      </svg>
      <div class="time-text" id="timeText">--:--</div>
    </div>

    <?php if ($now['status'] === 'Not Started'): ?>
      <form method="post"><input type="hidden" name="id" value="<?= $now['id'] ?>">
        <button class="kid-btn go" name="action" value="start">▶ Start</button></form>
    <?php else: ?>
      <form method="post"><input type="hidden" name="id" value="<?= $now['id'] ?>">
        <button class="kid-btn done" name="action" value="done">✔ I am done</button></form>
    <?php endif; ?>
  </section>

  <section class="next-card">
    <p class="tag">Next</p>
    <?php if ($next): ?>
      <span class="next-icon"><?= pic($next) ?></span><strong><?= e($next['name']) ?></strong>
    <?php else: ?><strong>Nothing after this</strong><?php endif; ?>
  </section>

  <section class="help-zone">
    <button class="kid-btn rest" id="restBtn" type="button">😮‍💨 I need rest</button>
    <form method="post"><input type="hidden" name="id" value="<?= $now['id'] ?>">
      <button class="kid-btn help" name="action" value="help">🙋 I need help</button></form>
  </section>

  <div class="rest-panel" id="restPanel" hidden>
    <form method="post"><input type="hidden" name="id" value="<?= $now['id'] ?>">
      <button class="kid-btn go" name="action" value="continue">▶ Continue</button>
      <button class="kid-btn change" name="action" value="change">🔄 Change activity</button>
      <button class="kid-btn quit" name="action" value="giveup" onclick="return confirm('Stop this activity?')">⏹ Give up</button>
    </form>
  </div>
<?php endif; ?>
</main>
<script src="<?= BASE ?>/assets/js/app.js"></script>
</body>
</html>
