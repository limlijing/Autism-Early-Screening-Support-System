<?php
include "../includes/functions.php";

$activities = getActivities(today());
$count = countActivities(today(), today());
$now = getCurrentActivity();

$pageTitle = "My Tasks";
$pageCss = "child_tasks.css";
$active = "tasks";
$background = "mint";
include "../includes/child_header.php";
?>

<h1>📋 My Tasks</h1>

<div class="child-grid">

    <div class="box">
        <?php if (empty($activities)): ?>
            <p class="empty-text">No tasks yet.</p>
        <?php endif; ?>

        <?php foreach ($activities as $activity): ?>
            <div class="task-row">
                <span class="activity-icon"><?= $activity["icon"] ?></span>
                <strong><?= h($activity["name"]) ?></strong>

                <?php if ($activity["status"] === "Completed"): ?>
                    <span class="check done">✓</span>
                <?php elseif ($activity["status"] === "Skipped"): ?>
                    <span class="check skipped">✕</span>
                <?php else: ?>
                    <span class="check"></span>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <div>
        <div class="box">
            <h3>My Day</h3>
            <div class="mini-bar"><div style="width: <?= $count["percent"] ?>%"></div></div>
            <small><?= $count["Completed"] ?>/<?= $count["total"] ?> tasks</small>
            <p><strong><?= $count["Completed"] ?> little win(s) today.</strong></p>
        </div>

        <div class="box box-green">
            <small>NEXT UP</small>
            <?php if ($now !== null): ?>
                <h3><?= h($now["name"]) ?></h3>
                <a class="big-button indigo inline" href="home.php">Go</a>
            <?php else: ?>
                <h3>All done!</h3>
            <?php endif; ?>
        </div>
    </div>

</div>

<?php include "../includes/child_footer.php"; ?>
