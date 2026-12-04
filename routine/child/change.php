<?php
require_once __DIR__ . '/../includes/layout.php';
$now = current_activity();
if (!$now) go('home.php');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pick = $_POST['pick'] ?? '';
    if (isset(change_options()[$pick])) {
        add_request($now['id'], 'Change Activity', $pick);
        $_SESSION['sent'] = 'Your request was sent. Please wait for your parent.';
        go('home.php');
    }
}
child_head('Change Activity', 'home');
?>
<p class="back"><a href="break.php">← Back to break</a></p>
<h1>Change Activity</h1>
<p class="mut">Pick something else you would like to do.</p>
<form method="post" class="pick-grid">
  <?php foreach (change_options() as $name => $ic): ?>
    <button class="pick" name="pick" value="<?= e($name) ?>"><span><?= $ic ?></span><strong><?= e($name) ?></strong></button>
  <?php endforeach; ?>
</form>
<?php child_foot(); ?>
