<?php
// child_header.php - top bar of Child Mode.
// The page must set $pageTitle, $pageCss, $active and $background before including this file.
$child = getChild();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($pageTitle) ?> | Early Support</title>
    <link rel="stylesheet" href="../css/common.css">
    <link rel="stylesheet" href="../css/child_layout.css">
    <link rel="stylesheet" href="../css/<?= $pageCss ?>">
</head>

<body class="child-page bg-<?= $background ?>">

    <header class="child-header">
        <?php include __DIR__ . "/logo.php"; ?>

        <nav class="child-nav">
            <a class="<?= $active === "home" ? "active" : "" ?>" href="home.php">🏠 Home</a>
            <a class="<?= $active === "tasks" ? "active" : "" ?>" href="tasks.php">📋 Tasks</a>
            <a class="<?= $active === "rewards" ? "active" : "" ?>" href="rewards.php">⭐ Rewards</a>
        </nav>

        <div class="child-header-right">
            <a class="mode-chip" href="../index.php">Child mode</a>
            <a class="child-avatar" href="home.php"><?= getAvatar($child) ?></a>
        </div>
    </header>

    <main class="child-main">
