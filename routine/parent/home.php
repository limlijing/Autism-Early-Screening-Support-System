<?php
include "../includes/functions.php";

$parent = getParent();
$child = getChild();
$today = countActivities(today(), today());

$pageTitle = "Parent Home";
$pageCss = "parent_home.css";
$active = "home";
$breadcrumb = "Parent Home";
include "../includes/parent_header.php";
?>

<h1>Home</h1>

<div class="banner">
    <div>
        <p class="banner-small-title">PARENT HOME</p>
        <h2>Hello, <?= h($parent["name"]) ?>! 👋</h2>
        <p>Let's help <?= h($child["name"]) ?> grow and thrive. Today: <?= $today["Completed"] ?>/<?= $today["total"] ?> activities done.</p>
    </div>
    <div class="banner-picture"><?= getAvatar($child) ?></div>
</div>

<div class="link-list">
    <!-- M-CHAT-R screening is not finished yet -->
    <a href="../../screening/start.php">
        <span class="link-icon">📝</span>
        <span class="link-text"><strong>M-CHAT-R Screening</strong><small>Start or review an early screening</small></span>
        <span>›</span>
    </a>

    <a href="routine.php">
        <span class="link-icon">📅</span>
        <span class="link-text"><strong>Daily Routine Management</strong><small>Manage your child's routine</small></span>
        <span>›</span>
    </a>

    <a href="children.php">
        <span class="link-icon">👧</span>
        <span class="link-text"><strong>Children Profile</strong><small>Add or update your children</small></span>
        <span>›</span>
    </a>
</div>

<?php include "../includes/parent_footer.php"; ?>