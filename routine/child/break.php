<?php
require_once __DIR__ . '/../includes/layout.php';
$now = current_activity();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $now) {
    $a = $_POST['action'] ?? '';
    if ($a === 'continue') go('task.php');
    if ($a === 'giveup') {
        set_status($now['id'], 'Skipped');
        add_request($now['id'], 'Give Up');
        $_SESSION['sent'] = 'Okay. Your parent knows you need a break.';
        go('home.php');
    }
}
if (!$now) go('home.php');
child_head('Take a break', 'home');
?>
<p class="back"><a href="task.php">← Back to activity</a></p>
<div class="break-grid">
  <div class="c-card break-art"><div class="mega">😺</div><p>It's okay to pause.</p></div>
  <div class="c-card">
    <h1>Take a break</h1>
    <p class="mut">Take your time. Choose what feels right.</p>
    <form method="post" class="opt-list">
      <button class="opt" name="action" value="continue"><span>⏩</span> Continue <i>›</i></button>
      <button class="opt" name="action" value="giveup" onclick="return confirm('Stop this activity?')"><span>🏳️</span> Give Up <i>›</i></button>
      <a class="opt" href="change.php"><span>🔄</span> Change Activity <i>›</i></a>
    </form>
  </div>
</div>
<?php child_foot(); ?>
