<?php
include "../includes/functions.php";

$errors = [];
$date = getSelectedDate();

// The form starts empty
$name = "";
$time = "";
$duration = 10;
$icon = "⭐";
$instructions = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST["name"] ?? "");
    $time = trim($_POST["time"] ?? "");
    $duration = (int)($_POST["duration"] ?? 10);
    $icon = $_POST["icon"] ?? "⭐";
    $instructions = trim($_POST["instructions"] ?? "");

    // Validate name
    if (empty($name)) {
        $errors[] = "Activity name is required.";
    }

    // Validate time
    if (empty($time)) {
        $errors[] = "Scheduled time is required.";
    }

    // Save the activity if there is no error
    if (empty($errors)) {
        addActivity($name, $time, $duration, $icon, $instructions, $date);
        setMessage("Activity added.");
        redirect("customise.php?d=" . $date);
    }
}

$pageTitle = "Add Activity";
$pageCss = "parent_add_activity.css";
$active = "routine";
$breadcrumb = '<a href="home.php">Parent Home</a> / <a href="routine.php">Daily Routine</a> / <a href="customise.php?d=' . $date . '">Customize Routine</a> / Add Activity';
include "../includes/parent_header.php";
?>

<h1>Add Activity</h1>

<?php if (!empty($errors)): ?>
    <div class="message message-error">
        <ul class="error-list">
            <?php foreach ($errors as $error): ?>
                <li><?= h($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" class="two-columns">
    <input type="hidden" name="d" value="<?= $date ?>">

    <div class="card">
        <h3>Activity Image</h3>

        <div class="preview-box" id="previewBox"><?= $icon ?></div>

        <p class="page-subtitle">Choose a preset</p>
        <div class="icon-grid">
            <?php foreach (getIconList() as $presetIcon): ?>
                <label>
                    <input type="radio" name="icon" value="<?= $presetIcon ?>" <?= $presetIcon === $icon ? "checked" : "" ?>>
                    <span><?= $presetIcon ?></span>
                </label>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="card">
        <h3>Activity details</h3>

        <label class="form-group">Activity Name
            <input type="text" name="name" maxlength="100" placeholder="e.g. Take a nap" value="<?= h($name) ?>">
        </label>

        <div class="form-row">
            <label class="form-group">Time
                <input type="time" name="time" value="<?= h($time) ?>">
            </label>

            <label class="form-group">Duration
                <select name="duration">
                    <?php foreach ([3, 5, 10, 15, 20, 30, 45, 60] as $minutes): ?>
                        <option value="<?= $minutes ?>" <?= $minutes === $duration ? "selected" : "" ?>><?= $minutes ?> min</option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>

        <label class="form-group">Instructions (optional)
            <textarea name="instructions" rows="3" maxlength="255"><?= h($instructions) ?></textarea>
        </label>

        <div class="form-buttons">
            <a class="button button-outline" href="customise.php?d=<?= $date ?>">Cancel</a>
            <button class="button">Save</button>
        </div>
    </div>
</form>

<script src="../js/add_activity.js"></script>

<?php include "../includes/parent_footer.php"; ?>
