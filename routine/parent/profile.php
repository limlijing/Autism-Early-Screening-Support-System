<?php
include "../includes/functions.php";

$infoErrors = [];
$passwordErrors = [];

$parent = getParent();
$name = $parent["name"];
$email = $parent["email"];
$phone = $parent["phone"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Form 1: personal information
    if (($_POST["action"] ?? "") === "info") {

        $name = trim($_POST["name"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $phone = trim($_POST["phone"] ?? "");

        // Validate name
        if (empty($name)) {
            $infoErrors[] = "Full name is required.";
        }

        // Validate email
        if (empty($email)) {
            $infoErrors[] = "Email is required.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $infoErrors[] = "Please enter a valid email address.";
        }

        if (empty($infoErrors)) {
            $_SESSION["parent"]["name"] = $name;
            $_SESSION["parent"]["email"] = $email;
            $_SESSION["parent"]["phone"] = $phone;
            setMessage("Profile updated.");
            redirect("profile.php");
        }
    }

    // Form 2: change password
    if (($_POST["action"] ?? "") === "password") {

        $oldPassword = $_POST["oldPassword"] ?? "";
        $newPassword = $_POST["newPassword"] ?? "";
        $confirmPassword = $_POST["confirmPassword"] ?? "";

        // Validate passwords
        if (!password_verify($oldPassword, $parent["password"])) {
            $passwordErrors[] = "Current password is incorrect.";
        }
        if (strlen($newPassword) < 8) {
            $passwordErrors[] = "New password must be at least 8 characters.";
        }
        if ($newPassword !== $confirmPassword) {
            $passwordErrors[] = "New password and confirmation do not match.";
        }

        if (empty($passwordErrors)) {
            $_SESSION["parent"]["password"] = password_hash($newPassword, PASSWORD_DEFAULT);
            setMessage("Password changed.");
            redirect("profile.php");
        }
    }
}

$pageTitle = "Profile";
$pageCss = "parent_profile.css";
$active = "profile";
$breadcrumb = '<a href="home.php">Parent Home</a> / Profile';
include "../includes/parent_header.php";
?>

<h1>Profile</h1>

<div class="two-columns">

    <div class="card">
        <h3>Personal information</h3>

        <?php if (!empty($infoErrors)): ?>
            <div class="message message-error">
                <ul class="error-list">
                    <?php foreach ($infoErrors as $error): ?>
                        <li><?= h($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post">
            <input type="hidden" name="action" value="info">

            <label class="form-group">Full name
                <input type="text" name="name" value="<?= h($name) ?>">
            </label>

            <label class="form-group">Email
                <input type="email" name="email" value="<?= h($email) ?>">
            </label>

            <label class="form-group">Phone
                <input type="text" name="phone" value="<?= h($phone) ?>">
            </label>

            <button class="button">Save changes</button>
        </form>
    </div>

    <div class="card">
        <h3>Change password</h3>

        <?php if (!empty($passwordErrors)): ?>
            <div class="message message-error">
                <ul class="error-list">
                    <?php foreach ($passwordErrors as $error): ?>
                        <li><?= h($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post">
            <input type="hidden" name="action" value="password">

            <label class="form-group">Current password
                <input type="password" name="oldPassword">
            </label>

            <label class="form-group">New password (at least 8 characters)
                <input type="password" name="newPassword">
            </label>

            <label class="form-group">Confirm new password
                <input type="password" name="confirmPassword">
            </label>

            <button class="button">Update password</button>
            <p><small>The demo password is parent123 until you change it.</small></p>
        </form>
    </div>

</div>

<?php include "../includes/parent_footer.php"; ?>
