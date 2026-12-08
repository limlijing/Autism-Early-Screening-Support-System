<?php
include "../includes/functions.php";

// The parent answers a request
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $decision = $_POST["decision"] ?? "";

    if ($decision === "approve" || $decision === "dismiss" || $decision === "seen") {
        reviewRequest((int)($_POST["id"] ?? 0), $decision);

        if ($decision === "approve") {
            setMessage("Request approved. The routine was updated.");
        } elseif ($decision === "dismiss") {
            setMessage("Request dismissed. The routine was not changed.");
        } else {
            setMessage("Done. Thank you!");
        }
    }
    redirect("requests.php");
}

$tab = "pending";
if (($_GET["tab"] ?? "") === "history") {
    $tab = "history";
}

// Split the requests into pending and history (newest first)
$pending = [];
$history = [];
foreach (array_reverse($_SESSION["requests"]) as $request) {
    if ($request["status"] === "Pending" || $request["status"] === "New") {
        $pending[] = $request;
    } else {
        $history[] = $request;
    }
}

// The sentence shown on each card
function getRequestText($request)
{
    $name = $_SESSION["children"][$request["childId"]]["name"];

    if ($request["type"] === "Change Activity") {
        return $name . " wants to do a different activity (" . strtolower($request["detail"]) . ").";
    }
    if ($request["type"] === "Give Up") {
        return $name . " feels tired and wants a break. " . $request["activityName"] . " was skipped.";
    }
    if ($request["type"] === "Reward") {
        return $name . " redeemed a reward: " . $request["detail"] . ". Please give it to your child.";
    }
    return $name . " needs help with " . strtolower($request["activityName"]) . ".";
}

function getRequestIcon($type)
{
    if ($type === "Change Activity") {
        return "🍀";
    }
    if ($type === "Give Up") {
        return "😴";
    }
    if ($type === "Reward") {
        return "🎁";
    }
    return "🆘";
}

function getRequestColor($type)
{
    if ($type === "Change Activity") {
        return "purple";
    }
    if ($type === "Give Up") {
        return "yellow";
    }
    if ($type === "Reward") {
        return "green";
    }
    return "red";
}

$pageTitle = "Change Requests";
$pageCss = "parent_requests.css";
$active = "routine";
$breadcrumb = '<a href="home.php">Parent Home</a> / <a href="routine.php">Daily Routine</a> / Change Requests';
include "../includes/parent_header.php";
?>

<h1>Change Requests</h1>

<div class="tabs">
    <a class="tab <?= $tab === "pending" ? "active" : "" ?>" href="requests.php">Pending (<?= count($pending) ?>)</a>
    <a class="tab <?= $tab === "history" ? "active" : "" ?>" href="requests.php?tab=history">History</a>
</div>

<?php if ($tab === "pending"): ?>

    <?php if (empty($pending)): ?>
        <p class="empty-text">No pending requests. New ones from your child will appear here.</p>
    <?php endif; ?>

    <div class="request-grid">
        <?php foreach ($pending as $request): ?>
            <div class="request-card <?= getRequestColor($request["type"]) ?>">
                <span class="request-icon"><?= getRequestIcon($request["type"]) ?></span>
                <div>
                    <strong><?= h(getRequestText($request)) ?></strong>
                    <small>Requested at <?= $request["time"] ?></small>

                    <form method="post">
                        <input type="hidden" name="id" value="<?= $request["id"] ?>">
                        <?php if ($request["type"] === "Change Activity"): ?>
                            <button class="button" name="decision" value="approve">Approve</button>
                            <button class="button button-light" name="decision" value="dismiss">Not Now</button>
                        <?php elseif ($request["type"] === "Reward"): ?>
                            <button class="button" name="decision" value="seen">Give reward</button>
                        <?php else: ?>
                            <button class="button" name="decision" value="seen">Got it</button>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

<?php else: ?>

    <?php if (empty($history)): ?>
        <p class="empty-text">No past requests yet.</p>
    <?php endif; ?>

    <div class="request-grid">
        <?php foreach ($history as $request): ?>
            <div class="request-card <?= getRequestColor($request["type"]) ?>">
                <span class="request-icon"><?= getRequestIcon($request["type"]) ?></span>
                <div>
                    <strong><?= h(getRequestText($request)) ?></strong>
                    <small><?= $request["created"] ?> · <?= $request["status"] ?></small>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

<?php endif; ?>

<?php include "../includes/parent_footer.php"; ?>
