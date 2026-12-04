<?php
require_once __DIR__ . '/../includes/layout.php';
$now = current_activity();
$sent = isset($_GET['sent']);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $now) {
    add_request($now['id'], 'Help');
    go('help.php?sent=1');
}
child_head('Urgent help', 'home', 'yellow');
?>
<p class="back"><a href="<?= $now ? 'task.php' : 'home.php' ?>">← Back to controls</a></p>
<div class="help-hero">
  <div class="phone-circle">📞</div>
  <div>
    <h1>URGENT HELP</h1>
    <?php if ($sent): ?>
      <p class="help-done">Help is on the way. Your parent was told.</p>
      <a class="big-btn indigo inline" href="<?= $now ? 'task.php' : 'home.php' ?>">Back</a>
    <?php else: ?>
      <p>You don't have to do this alone.</p>
      <form method="post"><button class="big-btn white">🔊 HELP</button></form>
    <?php endif; ?>
  </div>
</div>
<?php child_foot(); ?>
