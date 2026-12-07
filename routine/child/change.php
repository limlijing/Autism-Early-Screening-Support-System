<?php
include '../includes/functions.php';

$now = get_current_activity();
if ($now == null) {
    redirect('home.php');
}

if ($_SERVER['REQUE

ST_METHOD'] == 'POST') {
    $pick = post('pick');
    $options = change_options();
    if (isset($options[$pick])) {
        add_request($now['id'], 'Change Activity', $pick);
        $_SESSION['sent'] = 'Your request was sent. Please wait for your parent.';
        redirect('home.php');
    }
}

$page_title = 'Change Activity';
$active = 'home';
$bg = 'blue';
include '../includes/child_header.php';
?>
<p class="back"><a href="break.php">← Back to break</a></p>
<h1>Change Activity</h1>
<p class="mut">Pick something else you would like to do.</p>

<form method="post" class="pick-grid">
  <?php foreach (change_options() as $name => $icon) { ?>
    <button class="pick" name="pick" value="<?= h($name) ?>"><span><?= $icon ?></span><strong><?= h($name) ?></strong></button>
  <?php } ?>
</form>
<?php include '../includes/child_footer.php'; ?>
