<?php
// parent_header.php - top bar and side menu for Parent Mode
// the page must set $page_title and $active before including this file
$parent = get_parent();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($page_title) ?> | Early Support</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="parent">
<header class="p-top">
  <span class="logo"><b>ES</b><span><strong>Early Support</strong><small>Autism early screening &amp; support</small></span></span>
  <a class="p-mode" href="../index.php">Parent Mode</a>
  <div class="p-right">
    <!-- Support and the bell are for other modules, the links will be added later -->
    <a href="#">Support</a>
    <a class="bell" href="#">🔔</a>
    <a class="who" href="profile.php"><i><?= h(initials($parent['name'])) ?></i> <?= h($parent['name']) ?></a>
  </div>
</header>

<div class="p-shell">
  <aside class="p-side">
    <p class="side-h">Your workspace</p>
    <nav>
      <a class="<?= active_class($active, 'home') ?>" href="home.php">🏠 Home</a>
      <a class="<?= active_class($active, 'routine') ?>" href="routine.php">📅 Daily Routine</a>
      <!-- TODO Module 4 (Sufiyah): Report -->
      <a href="#">📊 Report</a>
      <a class="<?= active_class($active, 'children') ?>" href="children.php">👧 My Children</a>
      <a class="<?= active_class($active, 'profile') ?>" href="profile.php">👤 Profile</a>
      <!-- TODO Module 2 (Farah): Notifications -->
      <a href="#">🔔 Notifications</a>
    </nav>
    <div class="side-help"><strong>Need support?</strong><small>Visit our help centre.</small>
      <a href="../child/home.php" target="_blank">Open Child Mode</a></div>
  </aside>
  <main class="p-main">
    <?php if (isset($crumb)) { ?><p class="crumbs no-print"><?= $crumb ?></p><?php } ?>
    <?php show_message(); ?>
