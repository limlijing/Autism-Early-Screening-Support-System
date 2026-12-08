<?php
include "../includes/functions.php";

$child = getChild();
$today = countActivities(today(), today());

$pageTitle = "Daily Routine Management";
$pageCss = "parent_routine.css";
$active = "routine";
$breadcrumb = '<a href="home.php">Parent Home</a> / Daily Routine';
include "../includes/parent_header.php";
?>

<h1>Daily Routine Management</h1>
<p class="page-subtitle">Manage your child's routine.</p>

<div class="two-columns">

    <div>
        <div class="card profile-card">
            <div class="avatar"><?= getAvatar($child) ?></div>
            <div class="profile-text">
                <h3><?= h($child["name"]) ?></h3>
                <small><?= h(getChildInfo($child)) ?></small>
            </div>
            <span class="badge">⭐ <?= $child["stars"] ?> stars</span>
        </div>

        <div class="progress-card">
            <p>Today's Routine</p>
            <strong><?= $today["Completed"] ?> / <?= $today["total"] ?></strong>
            <small>Completed</small>
            <div class="progress-bar">
                <div class="progress-fill" style="width: <?= $today["percent"] ?>%"></div>
            </div>
        </div>
    </div>

    <div class="link-list">
        <a href="daily.php">
            <span class="link-icon">📋</span>
            <span class="link-text"><strong>View Routine</strong><small>Check today's activities</small></span>
            <span>›</span>
        </a>
        <a href="customise.php">
            <span class="link-icon">✏️</span>
            <span class="link-text"><strong>Customize Routine</strong><small>Add, remove or reorder activities</small></span>
            <span>›</span>
        </a>
        <a href="requests.php">
            <span class="link-icon">💬</span>
            <span class="link-text"><strong>Change Requests</strong><small><?= countPending() ?> waiting for your answer</small></span>
            <span>›</span>
        </a>
        <a href="progress.php">
            <span class="link-icon">📈</span>
            <span class="link-text"><strong>Progress Monitoring</strong><small>Track daily, weekly and monthly progress</small></span>
            <span>›</span>
        </a>
    </div>

</div>

<?php include "../includes/parent_footer.php"; ?>
