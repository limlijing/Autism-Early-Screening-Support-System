<?php
require_once __DIR__ . '/includes/store.php';
if (isset($_GET['reset'])) { $_SESSION['aess'] = seed(); go(BASE . '/index.php'); }
$child = cur_child();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Early Support</title>
<link rel="stylesheet" href="<?= BASE ?>/assets/css/style.css">
</head>
<body class="landing">
<div class="choose">
  <span class="logo big"><b>ES</b><span><strong>Early Support</strong><small>Daily Routine Management</small></span></span>
  <h1>Who is using the app?</h1>
  <div class="choose-row">
    <a class="big-choice" href="<?= BASE ?>/parent/home.php"><span>👩</span>Parent Mode</a>
    <a class="big-choice kid" href="<?= BASE ?>/child/home.php"><span><?= child_avatar($child) ?></span>Child Mode<small><?= e($child['name']) ?>'s day</small></a>
  </div>
  <a class="reset" href="?reset=1">Reset demo data</a>
</div>
</body>
</html>
