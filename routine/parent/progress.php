<?php
include "../includes/functions.php";

$child = getChild();

// Choose daily, weekly or monthly
$view = $_GET["view"] ?? "daily";

if ($view === "weekly") {
    $from = date("Y-m-d", strtotime("monday this week"));
    $to = date("Y-m-d", strtotime("sunday this week"));
    $label = "This week";
} elseif ($view === "monthly") {
    $from = date("Y-m-01");
    $to = date("Y-m-t");
    $label = date("F Y");
} else {
    $view = "daily";
    $from = today();
    $to = today();
    $label = "Today";
}

$count = countActivities($from, $to);

$pageTitle = "Progress Monitoring";
$pageCss = "parent_progress.css";
$active = "routine";
$breadcrumb = '<a href="home.php">Parent Home</a> / <a href="routine.php">Daily Routine</a> / Progress Monitoring';
include "../includes/parent_header.php";
?>

<h1>Progress Monitoring</h1>

<div class="tabs">
    <a class="tab <?= $view === "daily" ? "active" : "" ?>" href="progress.php?view=daily">Daily</a>
    <a class="tab <?= $view === "weekly" ? "active" : "" ?>" href="progress.php?view=weekly">Weekly</a>
    <a class="tab <?= $view === "monthly" ? "active" : "" ?>" href="progress.php?view=monthly">Monthly</a>
</div>

<div class="two-columns">

    <div class="card card-center">
        <h3><?= h($child["name"]) ?> · <?= $label ?></h3>

        <div class="ring" style="--percent: <?= $count["percent"] ?>">
            <strong><?= $count["percent"] ?>%</strong>
        </div>

        <p><?= $count["Completed"] ?> / <?= $count["total"] ?> completed</p>
    </div>

    <div class="card">
        <h3>Activity Status</h3>

        <div class="status-row green"><span class="check done">✓</span><strong>Completed</strong><b><?= $count["Completed"] ?></b></div>
        <div class="status-row purple"><span class="check doing">…</span><strong>In Progress</strong><b><?= $count["In Progress"] ?></b></div>
        <div class="status-row yellow"><span class="check"></span><strong>Upcoming</strong><b><?= $count["Not Started"] ?></b></div>
        <div class="status-row red"><span class="check skipped">✕</span><strong>Skipped</strong><b><?= $count["Skipped"] ?></b></div>
    </div>

</div>

<?php include "../includes/parent_footer.php"; ?>
