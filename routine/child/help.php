<?php
include '../includes/functions.php';

$now = get_current_activity();
$sent = (get('sent') == '1');

if ($_SERVER['REQUEST_METHOD'] == 'POST' && $now != null) {
    add_request($now['id'], 'Help', '');
    redirect('help.php?sent=1');
}

$back_link = 'home.php';
if ($now != null) {
    $back_link = 'task.php';
}

$page_title = 'Urgent help';
$active = 'home';
$bg = 'yellow';
include '../includes/child_header.php';
?>
<p class="back"><a href="<?= $back_link ?>">← Back to controls</a></p>

<div class="help-hero">
  <div class="phone-circle">📞</div>
  <div>
    <h1>URGENT HELP</h1>
    <?php if ($sent) { ?>
      <p class="help-done">Help is on the way. Your parent was told.</p>
      <a class="big-btn indigo inline" href="<?= $back_link ?>">Back</a>
    <?php } else { ?>
      <p>You don't have to do this alone.</p>
      <form method="post"><button class="big-btn white">🔊 HELP</button></form>
    <?php } ?>
  </div>
</div>
<?php include '../includes/child_footer.php'; ?>
