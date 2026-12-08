<?php
include "../includes/functions.php";

// The child spends stars on a reward
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (redeemReward($_POST["item"] ?? "")) {
        $_SESSION["notice"] = "Reward redeemed. Enjoy!";
    } else {
        $_SESSION["notice"] = "You need more stars for that one.";
    }
    redirect("rewards.php");
}

$child = getChild();
$stars = $child["stars"];

$notice = "";
if (isset($_SESSION["notice"])) {
    $notice = $_SESSION["notice"];
    unset($_SESSION["notice"]);
}

$pageTitle = "Rewards";
$pageCss = "child_rewards.css";
$active = "rewards";
$background = "lavender";
include "../includes/child_header.php";
?>

<div class="title-row">
    <h1>Rewards</h1>
    <span class="star-chip">⭐ <?= $stars ?> stars</span>
</div>

<?php if ($notice !== ""): ?>
    <div class="notice"><?= h($notice) ?></div>
<?php endif; ?>

<div class="star-banner">
    <span>🌟</span>
    <div>
        <h2>You have <?= $stars ?> stars!</h2>
        <p>Keep doing little steps and collect more for your favourite rewards.</p>
    </div>
</div>

<div class="box">
    <h3>🎁 Reward Shop</h3>

    <form method="post" class="shop">
        <?php foreach (getRewardList() as $key => $reward): ?>
            <div class="shop-item">
                <span><?= $reward[1] ?></span>
                <strong><?= h($reward[0]) ?></strong>
                <small>⭐ <?= $reward[2] ?></small>
                <button class="big-button indigo" name="item" value="<?= $key ?>" <?= $stars < $reward[2] ? "disabled" : "" ?>>Redeem</button>
            </div>
        <?php endforeach; ?>
    </form>
</div>

<?php include "../includes/child_footer.php"; ?>
