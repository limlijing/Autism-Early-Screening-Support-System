<?php
include "../includes/functions.php";

$now = getCurrentActivity();
if ($now === null) {
    redirect("home.php");
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "";

    // Continue the same activity
    if ($action === "continue") {
        redirect("task.php");
    }

    // Give up: the activity is skipped and the parent is told
    if ($action === "giveup") {
        changeStatus($now["id"], "Skipped");
        addRequest($now["id"], "Give Up", "");
        $_SESSION["notice"] = "Okay. Your parent knows you need a break.";
        redirect("home.php");
    }
}

$pageTitle = "Take a break";
$pageCss = "child_break.css";
$active = "home";
$background = "blue";
include "../includes/child_header.php";
?>

<p class="back-link"><a href="task.php">← Back to activity</a></p>

<div class="break-grid">

    <div class="box break-picture">
        <div class="big-emoji">😺</div>
        <p>It's okay to pause.</p>
    </div>

    <div class="box">
        <h1>Take a break</h1>
        <p>Take your time. Choose what feels right.</p>

        <form method="post" class="option-list">
            <button class="option" name="action" value="continue">⏩ Continue</button>
            <button class="option" name="action" value="giveup" onclick="return confirm('Stop this activity?')">🏳️ Give Up</button>
            <a class="option" href="change.php">🔄 Change Activity</a>
        </form>
    </div>

</div>

<?php include "../includes/child_footer.php"; ?>
