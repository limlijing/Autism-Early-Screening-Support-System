<?php
include "../includes/functions.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id = (int)($_POST["id"] ?? 0);
    $action = $_POST["action"] ?? "";

    if ($action === "start") {
        changeStatus($id, "In Progress");
        redirect("task.php");
    }
    if ($action === "done") {
        changeStatus($id, "Completed");
        redirect("done.php");
    }
}

$now = getCurrentActivity();
if ($now === null) {
    redirect("home.php");
}
$next = getNextActivity($now["id"]);

// The timer: total seconds and how many seconds are left
$total = $now["duration"] * 60;
$remaining = $total;
$running = 0;

if ($now["status"] === "In Progress") {
    $running = 1;
    $remaining = $total - (time() - $now["startedAt"]);

    if ($remaining < 0) {
        $remaining = 0;
    }
}

$pageTitle = "Task";
$pageCss = "child_task.css";
$active = "tasks";
$background = "mint";
include "../includes/child_header.php";
?>

<p class="back-link"><a href="home.php">← Back to My Day</a></p>

<h1 class="task-title"><?= $now["icon"] ?> <?= h($now["name"]) ?></h1>

<div class="child-grid">

    <div class="box box-center">
        <div class="timer" id="timer" data-total="<?= $total ?>" data-remaining="<?= $remaining ?>" data-running="<?= $running ?>">
            <svg viewBox="0 0 120 120">
                <circle class="ring-back" cx="60" cy="60" r="52"></circle>
                <circle class="ring-front" id="ringFront" cx="60" cy="60" r="52"></circle>
            </svg>
            <div class="timer-text" id="timerText">--:--</div>
        </div>

        <p class="time-chip" id="timeChip">Time left</p>

        <?php if ($now["instructions"] !== ""): ?>
            <p><?= h($now["instructions"]) ?></p>
        <?php endif; ?>

        <form method="post">
            <input type="hidden" name="id" value="<?= $now["id"] ?>">
            <?php if ($running === 1): ?>
                <button class="big-button green" name="action" value="done">✔ I am done</button>
            <?php else: ?>
                <button class="big-button indigo" name="action" value="start">▶ Start</button>
            <?php endif; ?>
        </form>
    </div>

    <div class="box box-purple">
        <h3>Next up</h3>
        <div class="next-mini">
            <?php if ($next !== null): ?>
                <div class="big-picture"><?= $next["icon"] ?></div>
                <strong><?= h($next["name"]) ?></strong>
            <?php else: ?>
                <div class="big-picture">🏁</div>
                <strong>Last one!</strong>
            <?php endif; ?>
        </div>
    </div>

</div>

<div class="help-buttons">
    <a class="soft-button cyan" href="break.php">😴 I need a break</a>
    <a class="soft-button yellow" href="help.php">🙋 I need help</a>
</div>

<script src="../js/task.js"></script>

<?php include "../includes/child_footer.php"; ?>
