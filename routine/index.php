<?php
include 'includes/functions.php';

// TEMPORARY page: it lets us choose Parent Mode or Child Mode while testing.
// Later the login page from Module 1 will send the user to the correct mode.

// index.php?reset=1 puts the demo data back to the start
if (get('reset') == '1') {
    reset_data();
    redirect('index.php');
}
$child = get_child();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Early Support</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="landing">
<div class="choose">
  <span class="logo big"><b>ES</b><span><strong>Early Support</strong><small>Daily Routine Management</small></span></span>
  <h1>Who is using the app?</h1>
  <div class="choose-row">
    <a class="big-choice" href="parent/home.php"><span>👩</span>Parent Mode</a>
    <a class="big-choice kid" href="child/home.php"><span><?= show_avatar($child, '') ?></span>Child Mode<small><?= h($child['name']) ?>'s day</small></a>
  </div>
  <a class="reset" href="index.php?reset=1">Reset demo data</a>
</div>
</body>
</html>
