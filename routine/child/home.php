<?php
include "../includes/functions.php";

// The child taps the NOW card to start the activity
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    changeStatus((int)($_POST["id"] ?? 0), "In Progress");
    redirect("task.php");
}

$child = getChild();
$now = getCurrentActivity();
$next = null;
if ($now !== null) {
    $next = getNextActivity($now["id"]);
}
$count = countActivities(today(), today());

// A small message after the child sends a request
$notice = "";
if (isset($_SESSION["notice"])) {
    $notice = $_SESSION["notice"];
    unset($_SESSION["notice"]);
}

$pageTitle = "Home";
$pageCss = "child_home.css";
$active = "home";
$background = "blue";
include "../includes/child_header.php";
?>

<h1 class="hello">Hallo <?= h($child["name"]) ?> 👋</h1>

<?php if ($notice !== ""): ?>
    <div class="notice"><?= h($notice) ?></div>
<?php endif; ?>

<div class="child-grid">

    <div>
        <?php if ($now !== null): ?>

            <div class="now-next">
                <div class="now-card">
                    <!-- If the activity already started, the button goes back to the timer -->
                    <form method="post" action="<?= $now["status"] === "In Progress" ? "task.php" : "home.php" ?>">
                        <input type="hidden" name="id" value="<?= $now["id"] ?>">
                        <button>
                            <em class="tag">NOW</em>
                            <div class="big-picture"><?= $now["icon"] ?></div>
                            <strong><?= h($now["name"]) ?></strong>
                            <small><?= $now["status"] === "In Progress" ? "Tap to continue" : "Tap to start" ?></small>
                        </button>
                    </form>
                </div>

                <div class="next-card">
                    <em class="tag">NEXT</em>
                    <?php if ($next !== null): ?>
                        <div class="big-picture"><?= $next["icon"] ?></div>
                        <strong><?= h($next["name"]) ?></strong>
                    <?php else: ?>
                        <div class="big-picture">🏁</div>
                        <strong>Last one!</strong>
                    <?php endif; ?>
                </div>
            </div>

            <div class="help-buttons">
                <a class="soft-button cyan" href="break.php">😴 I need a break</a>
                <a class="soft-button yellow" href="help.php">🙋 I need help</a>
            </div>

        <?php else: ?>

            <div class="box box-center">
                <div class="big-emoji">🎉</div>
                <?php if ($count["total"] > 0): ?>
                    <h2>All done for today!</h2>
                    <p>You have ⭐ <?= $child["stars"] ?> stars.</p>
                <?php else: ?>
                    <h2>No activities yet</h2>
                    <p>Ask your parent to add some.</p>
                <?php endif; ?>
            </div>

        <?php endif; ?>
    </div>

    <div>
        <div class="box">
            <h3>My Day</h3>
            <div class="mini-bar"><div style="width: <?= $count["percent"] ?>%"></div></div>
            <small><?= $count["Completed"] ?>/<?= $count["total"] ?> tasks</small>
            <p>One little step at a time.</p>
        </div>

        <div class="box mascot">
            <span>🐻</span>
            <p><strong>Great job!</strong><br>You are doing great. Keep going!</p>
        </div>
    </div>

</div>

<?php include "../includes/child_footer.php"; ?>
