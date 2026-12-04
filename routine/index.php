<?php
require_once __DIR__ . '/includes/store.php';
// Temporary: reset demo data with index.php?reset=1
if (isset($_GET['reset'])) { $_SESSION['aess'] = seed(); go(BASE . '/index.php'); }
$child = db()['child'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>AESS Daily Routine</title>
<link rel="stylesheet" href="<?= BASE ?>/assets/css/style.css">
</head>
<body class="landing">
<div class="choose">
  <h1>Daily Routine</h1>
  <p>Who is using the app?</p>
  <div class="choose-row">
    <a class="big-choice" href="<?= BASE ?>/parent/dashboard.php"><span>👩‍👧</span>I am a parent</a>
    <a class="big-choice kid" href="<?= BASE ?>/child/index.php"><span>⭐</span><?= e($child['name']) ?>'s day</a>
  </div>
  <a class="reset" href="?reset=1">Reset demo data</a>
</div>
</body>
</html>
