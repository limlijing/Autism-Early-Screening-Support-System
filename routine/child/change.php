<?php
include "../includes/functions.php";

$now = getCurrentActivity();
if ($now === null) {
    redirect("home.php");
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $pick = $_POST["pick"] ?? "";
    $options = getChangeOptions();

    // The parent will answer this request
    if (isset($options[$pick])) {
        addRequest($now["id"], "Change Activity", $pick);
        $_SESSION["notice"] = "Your request was sent. Please wait for your parent.";
        redirect("home.php");
    }
}

$pageTitle = "Change Activity";
$pageCss = "child_change.css";
$active = "home";
$background = "blue";
include "../includes/child_header.php";
?>

<p class="back-link"><a href="break.php">← Back to break</a></p>

<h1>Change Activity</h1>
<p class="page-subtitle">Pick something else you would like to do.</p>

<form method="post" class="pick-grid">
    <?php foreach (getChangeOptions() as $name => $icon): ?>
        <button class="pick" name="pick" value="<?= h($name) ?>">
            <span><?= $icon ?></span>
            <?= h($name) ?>
        </button>
    <?php endforeach; ?>
</form>

<?php include "../includes/child_footer.php"; ?>
