<?php
include "../includes/functions.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "";
    $childId = (int)($_POST["id"] ?? 0);

    // Choose the active child (the routine pages show this child)
    if ($action === "activate" && isset($_SESSION["children"][$childId])) {
        $_SESSION["activeChild"] = $childId;
        setMessage($_SESSION["children"][$childId]["name"] . " is now the active child.");
    }

    // Remove a child
    if ($action === "delete") {
        if (deleteChild($childId)) {
            setMessage("Child profile removed.");
        } else {
            setMessage("You need at least one child profile.", "error");
        }
    }

    redirect("children.php");
}

$children = $_SESSION["children"];
$activeChild = getChild();

$pageTitle = "My Children";
$pageCss = "parent_children.css";
$active = "children";
$breadcrumb = '<a href="home.php">Parent Home</a> / My Children';
include "../includes/parent_header.php";
?>

<div class="title-row">
    <div>
        <h1>My Children</h1>
        <p class="page-subtitle">Manage your children's profiles.</p>
    </div>
    <a class="button" href="child_form.php">+ Add Child</a>
</div>

<?php foreach ($children as $child): ?>
    <div class="card profile-card">
        <div class="avatar"><?= getAvatar($child) ?></div>

        <div class="profile-text">
            <h3>
                <?= h($child["name"]) ?>
                <?php if ($child["id"] === $activeChild["id"]): ?>
                    <span class="badge">Active</span>
                <?php endif; ?>
            </h3>
            <small><?= h(getChildInfo($child)) ?> · <?= $child["gender"] ?></small>
        </div>

        <div class="card-buttons">
            <?php if ($child["id"] !== $activeChild["id"]): ?>
                <form method="post">
                    <input type="hidden" name="action" value="activate">
                    <input type="hidden" name="id" value="<?= $child["id"] ?>">
                    <button class="button button-outline button-small">Set active</button>
                </form>
            <?php endif; ?>

            <a class="button button-outline button-small" href="child_form.php?id=<?= $child["id"] ?>">Edit</a>

            <form method="post" onsubmit="return confirm('Remove this child and all of their routines and requests?')">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= $child["id"] ?>">
                <button class="button button-light button-small">Remove</button>
            </form>
        </div>
    </div>
<?php endforeach; ?>

<?php include "../includes/parent_footer.php"; ?>
