<?php
include "../includes/functions.php";

$now = getCurrentActivity();
$helpSent = isset($_GET["sent"]);

// The HELP button tells the parent
if ($_SERVER["REQUEST_METHOD"] === "POST" && $now !== null) {
    addRequest($now["id"], "Help", "");
    redirect("help.php?sent=1");
}

$backPage = "home.php";
if ($now !== null) {
    $backPage = "task.php";
}

$pageTitle = "Urgent help";
$pageCss = "child_help.css";
$active = "home";
$background = "yellow";
include "../includes/child_header.php";
?>

<p class="back-link"><a href="<?= $backPage ?>">← Back to controls</a></p>

<div class="help-page">
    <div class="phone">📞</div>

    <div>
        <h1>URGENT HELP</h1>

        <?php if ($helpSent): ?>
            <p class="help-done">Help is on the way. Your parent was told.</p>
            <a class="big-button indigo inline" href="<?= $backPage ?>">Back</a>
        <?php else: ?>
            <p class="page-subtitle">You don't have to do this alone.</p>
            <form method="post">
                <button class="big-button white">🔊 HELP</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php include "../includes/child_footer.php"; ?>
