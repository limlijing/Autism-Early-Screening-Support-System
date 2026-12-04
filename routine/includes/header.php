<?php
require_once __DIR__ . '/store.php';
$title = $title ?? 'Daily Routine';
$active = $active ?? '';
$badge = pending_count();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | AESS</title>
<link rel="stylesheet" href="<?= BASE ?>/assets/css/style.css">
</head>
<body class="parent">
<header class="topbar">
  <a class="brand" href="<?= BASE ?>/parent/dashboard.php">AESS Parent Mode</a>
  <nav>
    <a class="<?= $active==='dash'?'on':'' ?>" href="<?= BASE ?>/parent/dashboard.php">Dashboard</a>
    <a class="<?= $active==='custom'?'on':'' ?>" href="<?= BASE ?>/parent/customise.php">Customise routine</a>
    <a class="<?= $active==='view'?'on':'' ?>" href="<?= BASE ?>/parent/view.php">View routine</a>
    <a class="<?= $active==='req'?'on':'' ?>" href="<?= BASE ?>/parent/requests.php">Requests<?php if ($badge): ?><span class="badge"><?= $badge ?></span><?php endif; ?></a>
    <a href="<?= BASE ?>/index.php">Switch mode</a>
  </nav>
</header>
<main class="wrap">
<?php show_flash(); ?>
