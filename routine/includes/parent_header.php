<?php
// parent_header.php - top bar and side menu of Parent Mode.
// The page must set $pageTitle, $pageCss and $active before including this file.
$parent = getParent();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($pageTitle) ?> | Early Support</title>
    <link rel="stylesheet" href="../css/common.css">
    <link rel="stylesheet" href="../css/parent_layout.css">
    <link rel="stylesheet" href="../css/<?= $pageCss ?>">
</head>

<body class="parent-page">

    <header class="site-header">
        <?php include __DIR__ . "/logo.php"; ?>

        <a class="header-mode" href="../index.php">Parent Mode</a>

        <div class="header-links">
            <!-- Support and the bell are not finished yet -->
            <a href="#">Support</a>
            <a href="#">🔔</a>
            <a href="profile.php">
                <span class="initials"><?= h(getInitials($parent["name"])) ?></span>
                <?= h($parent["name"]) ?>
            </a>
        </div>
    </header>

    <div class="layout">

        <aside class="sidebar">
            <p class="sidebar-title">Your workspace</p>

            <a class="<?= $active === "home" ? "active" : "" ?>" href="home.php">🏠 Home</a>
            <a class="<?= $active === "routine" ? "active" : "" ?>" href="routine.php">📅 Daily Routine</a>
            
            
            
            <!-- Report page---> 
             <?php
            $reportParams = [
                'parent'   => $parent['email'] ?? $parent['Pemail'] ?? 'lee@example.com',
                'home_url' => '../../routine/parent/home.php',
            ];
            $activeChildId = (int)($child['ChildID'] ?? $child['id'] ?? $_SESSION['child_id'] ?? $_SESSION['selected_child_id'] ?? 0);
            if ($activeChildId > 0) {
                $reportParams['child_id'] = $activeChildId;
            }
        ?>
        <a class="<?= ($active ?? '') === 'report' ? 'active' : '' ?>" href="../../ngo_analysed/parent_side/screening_report.php?<?= h(http_build_query($reportParams)) ?>">📊 Report</a>
            
            <a class="<?= $active === "children" ? "active" : "" ?>" href="children.php">👧 My Children</a>
            <a class="<?= $active === "profile" ? "active" : "" ?>" href="profile.php">👤 Profile</a>
           
           
            <!-- Notifications page is not finished yet -->
            <a href="#">🔔 Notifications</a>

            <div class="sidebar-box">
                <strong>Need support?</strong>
                <a href="../child/home.php" target="_blank">Open Child Mode</a>
            </div>
        </aside>

        <main class="content">
            <?php if (isset($breadcrumb)): ?>
                <p class="breadcrumb"><?= $breadcrumb ?></p>
            <?php endif; ?>

            <?php showMessage(); ?>
