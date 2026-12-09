
<?php

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/mail.php';

$errors = [];
$email = "";
$message = "";

// This reset flow is for Parent accounts only.
// NGO Admin currently has no registered email address.
$role = $_POST["role"] ?? $_GET["role"] ?? "parent";

if (!in_array($role, ["parent", "ngo"], true)) {
    $role = "parent";
}

$backUrl = ($role === "ngo")
    ? "admin_login.php"
    : "parentlogin.php";

$backText = ($role === "ngo")
    ? "Back to Admin Sign In"
    : "Back to Sign In";


if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = strtolower(trim($_POST["email"] ?? ""));

    if ($role === "ngo") {

        $message = "Admin password reset is currently unavailable. Please contact the system administrator.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $errors[] = "Please enter a valid email address.";

    } else {

        try {

            // Find a verified Parent account
            $stmt = $pdo->prepare(
                "SELECT u.user_id, u.name, u.email
                 FROM users u
                 INNER JOIN parents p
                    ON u.user_id = p.user_id
                 INNER JOIN email_verifications ev
                    ON u.user_id = ev.user_id
                 WHERE u.email = :email
                   AND ev.verified_at IS NOT NULL
                 LIMIT 1"
            );

            $stmt->execute([
                ':email' => $email
            ]);

            $parent = $stmt->fetch();

            // Use a general message to avoid revealing
            // whether an email address has an account.
            $message = "If a verified Parent account exists with this email address, a password reset link will be sent.";

            if ($parent) {

                // Generate a secure random token
                $token = bin2hex(random_bytes(32));

                // Store only the SHA-256 hash
                $tokenHash = hash('sha256', $token);

                // Link expires in 30 minutes
                $expiresAt = date(
                    'Y-m-d H:i:s',
                    time() + 1800
                );

                // Remove previous reset tokens
                $deleteOld = $pdo->prepare(
                    "DELETE FROM password_reset_tokens
                     WHERE user_id = :user_id"
                );

                $deleteOld->execute([
                    ':user_id' => $parent["user_id"]
                ]);

                // Save new reset token
                $insertToken = $pdo->prepare(
                    "INSERT INTO password_reset_tokens
                     (user_id, token_hash, expires_at)
                     VALUES
                     (:user_id, :token_hash, :expires_at)"
                );

                $insertToken->execute([
                    ':user_id' => $parent["user_id"],
                    ':token_hash' => $tokenHash,
                    ':expires_at' => $expiresAt
                ]);

                // Local development URL
                $resetUrl =
                    "http://localhost/Autism-Early-Screening-Support-System/auth/newpassword.php?token="
                    . urlencode($token);

                $safeName = htmlspecialchars(
                    $parent["name"],
                    ENT_QUOTES,
                    'UTF-8'
                );

                $emailBody = "
                    <div style='font-family: Arial, sans-serif; line-height:1.6;'>
                        <h2>Password Reset Request</h2>

                        <p>Hello {$safeName},</p>

                        <p>We received a request to reset your AESS account password.</p>

                        <p>
                            <a href='{$resetUrl}'
                               style='background:#6B8F71;
                                      color:white;
                                      padding:12px 22px;
                                      text-decoration:none;
                                      border-radius:6px;'>
                                Reset My Password
                            </a>
                        </p>

                        <p>This link expires in 30 minutes.</p>

                        <p>If you did not request this,
                        please ignore this email.</p>

                        <p>AESS Support Team</p>
                    </div>
                ";

                try {

                    sendAessEmail(
                        $parent["email"],
                        $parent["name"],
                        "Reset Your AESS Password",
                        $emailBody,
                        "Reset your AESS password using this link: "
                        . $resetUrl
                    );

                } catch (Throwable $mailError) {

                    // Invalidate the token if sending failed
                    $deleteToken = $pdo->prepare(
                        "DELETE FROM password_reset_tokens
                         WHERE user_id = :user_id"
                    );

                    $deleteToken->execute([
                        ':user_id' => $parent["user_id"]
                    ]);

                    error_log($mailError->getMessage());

                    $message = "Unable to send the reset email right now. Please try again later.";
                }
            }

        } catch (Throwable $e) {

            error_log($e->getMessage());

            $errors[] = "Something went wrong. Please try again later.";

        }
    }
}

?>


<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Reset Password | Early Support</title>

    <link rel="stylesheet" href="css/resetpassword.css">

</head>

<body>

<div class="page-shell">

    <!-- HEADER -->
    <header class="site-header">

        <a href="#" class="logo">

            <span class="logo-icon">

                <svg viewBox="0 0 24 24">

                    <path
                        d="M20.8 8.8c0 4.2-8.8 10-8.8 10S3.2 13 3.2 8.8a4.3 4.3 0 0 1 8.8-1.2 4.3 4.3 0 0 1 8.8 1.2Z"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.6"
                    />

                    <path
                        d="m8.5 11 2.1 2 4.8-4.5"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.5"
                    />

                </svg>

            </span>

            <span class="logo-text">

                <strong>Early Support</strong>

                <small>SCREEN • SUPPORT • GROW</small>

            </span>

        </a>


        <nav class="navigation">

            <a href="#">About</a>

            <a href="#">Support</a>

        </nav>


        <a href="#" class="help-link">
            Need a little help? ↗
        </a>

    </header>


    <!-- MAIN CONTENT -->
    <main class="registration-layout">


        <!-- LEFT PANEL -->
        <section class="hero-panel">

            <p class="hero-eyebrow">
                EARLY SCREENING, BETTER SUPPORT
            </p>

            <h1>
                Every little step<br>
                starts with support.
            </h1>

            <img
                src="../auth/css/js/images/family-support.png"
                alt="Family reading a book together"
                class="family-image"
            >

            <p class="safety-message">

                <span class="shield-icon">♧</span>

                A safe space for your family to grow.

            </p>

        </section>


        <!-- RIGHT RESET PASSWORD PANEL -->
        <section class="reset-panel">

            <p class="reset-eyebrow">
                LET'S GET YOU BACK IN
            </p>


            <h2>RESET PASSWORD</h2>


            <p class="reset-description">

                Enter your registered email and we'll send
                you a reset link.

            </p>


            <!-- ERROR MESSAGES -->
            <?php if (!empty($errors)): ?>

                <div class="message error-message">

                    <?php foreach ($errors as $error): ?>

                        <p>
                            <?= htmlspecialchars($error) ?>
                        </p>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>


            <!-- SUCCESS MESSAGE -->
            <?php if ($message !== ""): ?>

                <div class="message success-message">

                    <?= htmlspecialchars($message) ?>

                </div>

            <?php endif; ?>


            <!-- RESET PASSWORD FORM -->
            <form method="POST" action="">
                <input
    type="hidden"
    name="role"
    value="<?= htmlspecialchars($role) ?>"
>

                <div class="form-group">

                    <label for="email">

                        <svg viewBox="0 0 24 24">

                            <rect
                                x="3"
                                y="5"
                                width="18"
                                height="14"
                                rx="1"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.5"
                            />

                            <path
                                d="m4 7 8 6 8-6"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.5"
                            />

                        </svg>

                        Email

                    </label>


                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="Email"
                        value="<?= htmlspecialchars($email) ?>"
                        autocomplete="email"
                        required
                    >

                </div>


                <button type="submit" class="reset-button">

                    Send Reset Link

                </button>

            </form>


            <a href="<?= htmlspecialchars($backUrl) ?>" class="back-signin">
    <?= htmlspecialchars($backText) ?>
</a>

        </section>

    </main>


    <!-- FOOTER -->
    <footer class="site-footer">

        <span>
            Autism Early Screening Support System
        </span>

        <div>

            <a href="#">Privacy policy</a>

            <a href="#">Terms of use</a>

        </div>

    </footer>

</div>

</body>
</html>
