<?php
include '../includes/functions.php';

$now = get_current_activity();
if ($now == null) {
    redirect('home.php');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (post('action') == 'continue') {
        redirect('task.php');
    }
    if (post('action') == 'giveup') {
        change_status($now['id'], 'Skipped');
        add_request($now['id'], 'Give Up', '');
        $_SESSION['sent'] = 'Okay. Your parent knows you need a break.';
        redirect('home.php');
    }
}

$page_title = 'Take a break';
$active = 'home';
$bg = 'blue';
include '../includes/child_header.php';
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
<?php include '../includes/child_footer.php'; ?>
