<?php
// parent_header.php - top bar and side menu for Parent Mode
// the page must set $page_title and $active before including this file
$parent = get_parent();
$kids = $_SESSION['children'];
$current = get_active_child();
$unread = count_unread();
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
    <a href="support.php">Support</a>
    <a class="bell" href="notifications.php">🔔<?php if ($unread > 0) { ?><b class="dot"><?= $unread ?></b><?php } ?></a>
    <a class="who" href="profile.php"><i><?= h(initials($parent['name'])) ?></i> <?= h($parent['name']) ?></a>
  </div>
</header>

<div class="p-shell">
  <aside class="p-side">
    <form method="post" action="children.php" class="switcher">
      <label>Active child
        <select name="child" onchange="this.form.submit()">
          <?php foreach ($kids as $kid) { ?>
            <option value="<?= $kid['id'] ?>" <?php if ($kid['id'] == $current['id']) { echo 'selected'; } ?>><?= h($kid['name']) ?></option>
          <?php } ?>
        </select>
      </label>
      <input type="hidden" name="action" value="activate">
      <input type="hidden" name="back" value="<?= h(basename($_SERVER['PHP_SELF'])) ?>">
    </form>
    <nav>
      <a class="<?= active_class($active, 'home') ?>" href="home.php">🏠 Home</a>
      <a class="<?= active_class($active, 'routine') ?>" href="routine.php">📅 Daily Routine</a>
      <a class="<?= active_class($active, 'report') ?>" href="report.php">📊 Report</a>
      <a class="<?= active_class($active, 'children') ?>" href="children.php">👧 My Children</a>
      <a class="<?= active_class($active, 'profile') ?>" href="profile.php">👤 Profile</a>
      <a class="<?= active_class($active, 'notif') ?>" href="notifications.php">🔔 Notifications<?php if ($unread > 0) { ?><b class="dot"><?= $unread ?></b><?php } ?></a>
    </nav>
    <div class="side-help"><strong>Need support?</strong><small>Visit our help centre.</small>
      <a href="support.php">Get support</a>
      <a href="../child/home.php" target="_blank">Open Child Mode</a></div>
  </aside>
  <main class="p-main">
    <?php if (isset($crumb)) { ?><p class="crumbs no-print"><?= $crumb ?></p><?php } ?>
    <?php show_message(); ?>
