<?php
// child_header.php - top bar for Child Mode
// the page must set $page_title, $active and $bg before including this file
$current = get_active_child();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($page_title) ?> | Early Support</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="child bg-<?= $bg ?>">
<header class="c-top">
  <span class="logo"><b>ES</b><span><strong>Early Support</strong><small>Autism early screening &amp; support</small></span></span>
  <nav class="c-nav">
    <a class="<?= active_class($active, 'home') ?>" href="home.php">🏠 Home</a>
    <a class="<?= active_class($active, 'tasks') ?>" href="tasks.php">📋 Tasks</a>
    <a class="<?= active_class($active, 'rewards') ?>" href="rewards.php">⭐ Rewards</a>
  </nav>
  <div class="c-right">
    <a class="chip-mode" href="../index.php">Child mode</a>
    <a class="c-avatar" href="home.php"><?= show_avatar($current) ?></a>
  </div>
</header>
<main class="c-main">
