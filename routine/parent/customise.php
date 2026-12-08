<?php
include "../includes/functions.php";

$date = getSelectedDate();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "";

    // Delete one activity
    if ($action === "delete") {
        deleteActivity((int)($_POST["id"] ?? 0));
        setMessage("Activity removed.");
    }

    // Save the new order (it comes as text like "3,1,2")
    if ($action === "saveOrder") {
        $ids = [];
        foreach (explode(",", $_POST["order"] ?? "") as $id) {
            if ($id !== "") {
                $ids[] = (int)$id;
            }
        }
        reorderActivities($ids);
        setMessage("Routine saved.");
    }

    redirect("customise.php?d=" . $date);
}

$activities = getActivities($date);

$pageTitle = "Customize Routine";
$pageCss = "parent_customise.css";
$active = "routine";
$breadcrumb = '<a href="home.php">Parent Home</a> / <a href="routine.php">Daily Routine</a> / Customize Routine';
include "../includes/parent_header.php";
?>

<div class="title-row">
    <h1>Customize Routine</h1>

    <form method="post">
        <input type="hidden" name="action" value="saveOrder">
        <input type="hidden" name="d" value="<?= $date ?>">
        <input type="hidden" name="order" id="orderInput">
        <button class="button">Save</button>
    </form>
</div>

<?php showDayTabs("customise.php", $date); ?>

<div class="card">
    <p class="page-subtitle">Drag the ⋮⋮ handle to change the order, then press Save.</p>

    <?php if (empty($activities)): ?>
        <p class="empty-text">No activities yet. Press "Add Activity" to create the first one.</p>
    <?php endif; ?>

    <ul class="sort-list" id="sortList">
        <?php foreach ($activities as $activity): ?>
            <li data-id="<?= $activity["id"] ?>">
                <span class="handle">⋮⋮</span>
                <span class="activity-icon"><?= $activity["icon"] ?></span>

                <span class="sort-text">
                    <strong><?= h($activity["name"]) ?></strong>
                    <small><?= date("h:i A", strtotime($activity["time"])) ?> · <?= $activity["duration"] ?> min</small>
                </span>

                <form method="post" onsubmit="return confirm('Remove this activity?')">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="d" value="<?= $date ?>">
                    <input type="hidden" name="id" value="<?= $activity["id"] ?>">
                    <button class="icon-button">🗑️</button>
                </form>
            </li>
        <?php endforeach; ?>
    </ul>

    <div class="add-row">
        <a class="button button-outline" href="add_activity.php?d=<?= $date ?>">+ Add Activity</a>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
<script src="../js/customise.js"></script>

<?php include "../includes/parent_footer.php"; ?>
