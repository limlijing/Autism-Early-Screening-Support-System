<?php
include "../includes/functions.php";

$errors = [];

// If there is an id we are editing, if not we are adding a new child
$id = (int)($_GET["id"] ?? $_POST["id"] ?? 0);
$child = null;
if (isset($_SESSION["children"][$id])) {
    $child = $_SESSION["children"][$id];
}

// The form starts empty (or with the old values when editing)
$name = "";
$dob = "";
$gender = "Female";
$diagnosis = "";
$notes = "";

if ($child !== null) {
    $name = $child["name"];
    $dob = $child["dob"];
    $gender = $child["gender"];
    $diagnosis = $child["diagnosis"];
    $notes = $child["notes"];
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST["name"] ?? "");
    $dob = trim($_POST["dob"] ?? "");
    $gender = $_POST["gender"] ?? "Female";
    $diagnosis = $_POST["diagnosis"] ?? "";
    $notes = trim($_POST["notes"] ?? "");

    // Validate name
    if (empty($name)) {
        $errors[] = "Child name is required.";
    }

    // Validate date of birth
    if (!isValidDate($dob)) {
        $errors[] = "Please choose a valid date of birth.";
    } elseif ($dob > today()) {
        $errors[] = "Date of birth cannot be in the future.";
    }

    // Validate photo (it is optional)
    $photo = uploadPhoto("photo");
    if ($photo === "error") {
        $errors[] = "Photo must be JPG, PNG, GIF or WEBP and smaller than 2 MB.";
    }

    // Save the child if there is no error
    if (empty($errors)) {
        if ($child !== null) {
            updateChild($id, $name, $dob, $gender, $diagnosis, $notes, $photo);
            setMessage("Child profile saved.");
        } else {
            $newId = addChild($name, $dob, $gender, $diagnosis, $notes, $photo);
            $_SESSION["activeChild"] = $newId;
            setMessage("Child profile added and set as the active child.");
        }
        redirect("children.php");
    }
}

$title = "Add Child";
if ($child !== null) {
    $title = "Edit Child";
}
$diagnosisList = ["Autism Spectrum Disorder", "Under screening", "No diagnosis", "Other"];

$pageTitle = $title;
$pageCss = "parent_child_form.css";
$active = "children";
$breadcrumb = '<a href="home.php">Parent Home</a> / <a href="children.php">My Children</a> / ' . $title;
include "../includes/parent_header.php";
?>

<h1><?= $title ?></h1>

<?php if (!empty($errors)): ?>
    <div class="message message-error">
        <ul class="error-list">
            <?php foreach ($errors as $error): ?>
                <li><?= h($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="two-columns">
    <input type="hidden" name="id" value="<?= $id ?>">

    <div class="card">
        <h3>Photo</h3>

        <div class="preview-box" id="previewBox">
            <?= $child !== null ? getAvatar($child) : "📷" ?>
        </div>

        <label class="form-group">Add photo (optional)
            <input type="file" name="photo" id="photoInput" accept="image/*">
        </label>
    </div>

    <div class="card">
        <h3>Child details</h3>

        <label class="form-group">Name
            <input type="text" name="name" maxlength="100" value="<?= h($name) ?>">
        </label>

        <div class="form-row">
            <label class="form-group">Date of birth
                <input type="date" name="dob" max="<?= today() ?>" value="<?= h($dob) ?>">
            </label>

            <label class="form-group">Gender
                <select name="gender">
                    <option <?= $gender === "Female" ? "selected" : "" ?>>Female</option>
                    <option <?= $gender === "Male" ? "selected" : "" ?>>Male</option>
                </select>
            </label>
        </div>

        <label class="form-group">Diagnosis
            <select name="diagnosis">
                <?php foreach ($diagnosisList as $item): ?>
                    <option <?= $item === $diagnosis ? "selected" : "" ?>><?= $item ?></option>
                <?php endforeach; ?>
            </select>
        </label>

        <label class="form-group">Additional notes
            <textarea name="notes" rows="3" maxlength="255"><?= h($notes) ?></textarea>
        </label>

        <div class="form-buttons">
            <a class="button button-outline" href="children.php">Cancel</a>
            <button class="button">Save</button>
        </div>
    </div>
</form>

<script src="../js/child_form.js"></script>

<?php include "../includes/parent_footer.php"; ?>
