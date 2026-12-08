
<?php

require_once __DIR__ . '/../includes/db.php';

$message = "";
$success = false;

$token = trim($_GET["token"] ?? "");

// Validate token format
if (!preg_match('/^[a-f0-9]{64}$/', $token)) {

    $message = "Invalid verification link.";

} else {

    try {

        // Hash received token
        $tokenHash = hash('sha256', $token);

        // Find matching verification record
        $stmt = $pdo->prepare(
            "SELECT verification_id, user_id, expires_at, verified_at
             FROM email_verifications
             WHERE token_hash = :token_hash
             LIMIT 1"
        );

        $stmt->execute([
            ':token_hash' => $tokenHash
        ]);

        $verification = $stmt->fetch();

        if (!$verification) {

            $message = "Invalid or expired verification link.";

        } elseif ($verification["verified_at"] !== null) {

            $message = "Your email address has already been verified.";
            $success = true;

        } elseif (strtotime($verification["expires_at"]) < time()) {

            $message = "This verification link has expired. Please request a new one.";

        } else {

            // Mark email as verified
            $update = $pdo->prepare(
                "UPDATE email_verifications
                 SET verified_at = NOW()
                 WHERE verification_id = :verification_id"
            );

            $update->execute([
                ':verification_id' => $verification["verification_id"]
            ]);

            $message = "Your email address has been verified successfully!";
            $success = true;

        }

    } catch (Throwable $e) {

        error_log($e->getMessage());

        $message = "Something went wrong. Please try again later.";

    }

}

if ($success) {
    header("Location: email_verified.php");
    exit;
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Verification | AESS</title>
</head>

<body>

    <h2>Email Verification</h2>

    <p><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>

    <a href="parentlogin.php">Back to Sign In</a>

</body>
</html>
