
<?php

require_once __DIR__ . '/../includes/db.php';

$errors = [];
$successMessage = "";

$token = trim($_GET["token"] ?? "");

$validToken = false;
$tokenRecord = null;

// Check token format
if (preg_match('/^[a-f0-9]{64}$/', $token)) {

    $tokenHash = hash('sha256', $token);

    try {

        $stmt = $pdo->prepare(
            "SELECT reset_id, user_id, expires_at
             FROM password_reset_tokens
             WHERE token_hash = :token_hash
             LIMIT 1"
        );

        $stmt->execute([
            ':token_hash' => $tokenHash
        ]);

        $tokenRecord = $stmt->fetch();

        if (
            $tokenRecord &&
            strtotime($tokenRecord["expires_at"]) > time()
        ) {
            $validToken = true;
        }

    } catch (PDOException $e) {

        error_log($e->getMessage());

        $errors[] = "Unable to verify your reset link.";

    }
} else {

    $errors[] = "Invalid password reset link.";

}


// Process new password
if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    $validToken
) {

    $password = $_POST["password"] ?? "";
    $confirmPassword = $_POST["confirm_password"] ?? "";

    if (strlen($password) < 8) {
        $errors[] = "Password must contain at least 8 characters.";
    }

    if ($password !== $confirmPassword) {
        $errors[] = "Passwords do not match.";
    }

    if (empty($errors)) {

        try {

            $pdo->beginTransaction();

            // Hash new password
            $hashedPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            // Update parent password
            $update = $pdo->prepare(
                "UPDATE users
                 SET password_hash = :password_hash
                 WHERE user_id = :user_id"
            );

            $update->execute([
                ':password_hash' => $hashedPassword,
                ':user_id' => $tokenRecord["user_id"]
            ]);

            // Delete used token
            $delete = $pdo->prepare(
                "DELETE FROM password_reset_tokens
                 WHERE reset_id = :reset_id"
            );

            $delete->execute([
                ':reset_id' => $tokenRecord["reset_id"]
            ]);

            $pdo->commit();

            $successMessage =
                "Your password has been reset successfully!";

            $validToken = false;

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log($e->getMessage());

            $errors[] = "Unable to reset your password. Please try again.";

        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Set New Password | AESS</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f5f6f3;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
        }

        .reset-card {
            background: white;
            padding: 35px;
            border-radius: 14px;
            width: min(400px, calc(100% - 48px));
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        }

        h2 {
            color: #344b3c;
        }

        input {
            width: 100%;
            box-sizing: border-box;
            padding: 12px;
            margin: 8px 0 18px;
            border: 1px solid #ccc;
            border-radius: 7px;
        }

        button {
            width: 100%;
            padding: 13px;
            background: #6B8F71;
            color: white;
            border: none;
            border-radius: 7px;
            cursor: pointer;
        }

        .error {
            color: #b42318;
        }

        .success {
            color: #287a43;
        }
    </style>
</head>

<body>

<div class="reset-card">

    <h2>Set New Password</h2>

    <?php foreach ($errors as $error): ?>
        <p class="error">
            <?= htmlspecialchars($error) ?>
        </p>
    <?php endforeach; ?>

    <?php if ($successMessage !== ""): ?>

        <p class="success">
            <?= htmlspecialchars($successMessage) ?>
        </p>

        <a href="parentlogin.php">Back to Sign In</a>

    <?php elseif ($validToken): ?>

        <form method="POST">

            <label>New Password</label>

            <input
                type="password"
                name="password"
                minlength="8"
                required
                autocomplete="new-password"
            >

            <label>Confirm New Password</label>

            <input
                type="password"
                name="confirm_password"
                minlength="8"
                required
                autocomplete="new-password"
            >

            <button type="submit">
                Reset Password
            </button>

        </form>

    <?php else: ?>

        <p>This reset link is invalid or has expired.</p>

        <a href="resetpassword.php?role=parent">
            Request a new reset link
        </a>

    <?php endif; ?>

</div>

</body>
</html>
