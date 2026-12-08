<?php
include "../includes/functions.php";

$date = getSelectedDate();
$activities = getActivities($date);
$count = countActivities($date, $date);

$pageTitle = "Daily Routine";
$pageCss = "parent_daily.css";
$active = "routine";
$breadcrumb = '<a href="home.php">Parent Home</a> / <a href="routine.php">Daily Routine</a> / View Routine';
include "../includes/parent_header.php";
?>

<h1>Daily Routine</h1>

<?php showDayTabs("daily.php", $date); ?>

<div class="two-columns">

    <div class="card">
        <div class="card-title-row">
            <h3><?= $date === today() ? "Today's" : date("D j M", strtotime($date)) ?> Activities</h3>
            <span class="badge"><?= $count["Completed"] ?>/<?= $count["total"] ?> completed</span>
        </div>

        <?php if (empty($activities)): ?>
            <p class="empty-text">No activities for this day. Use Customize Routine to add some.</p>
        <?php endif; ?>

        <?php foreach ($activities as $activity): ?>
            <div class="activity-row">
                <span class="time-text"><?= date("h:i A", strtotime($activity["time"])) ?></span>
                <span class="activity-icon"><?= $activity["icon"] ?></span>
                <strong><?= h($activity["name"]) ?></strong>

                <?php if ($activity["status"] === "Completed"): ?>
                    <span class="check done">✓</span>
                <?php elseif ($activity["status"] === "Skipped"): ?>
                    <span class="check skipped">✕</span>
                <?php elseif ($activity["status"] === "In Progress"): ?>
                    <span class="check doing">…</span>
                <?php else: ?>
                    <span class="check"></span>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="progress-card">
        <p>Routine</p>
        <strong><?= $count["Completed"] ?> / <?= $count["total"] ?></strong>
        <small>Completed</small>
        <div class="progress-bar">
            <div class="progress-fill" style="width: <?= $count["percent"] ?>%"></div>
        </div>
    </div>

</div>

<?php include "../includes/parent_footer.php"; ?>
