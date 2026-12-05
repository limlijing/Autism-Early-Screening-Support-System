
<?php
session_start();

// Get the registered email from session
$email = $_SESSION['pending_email'] ?? 'xxx@example.com';

// Hide part of the email address
function maskEmail($email) {

    $parts = explode("@", $email);

    if (count($parts) !== 2) {
        return $email;
    }

    $name = $parts[0];
    $domain = $parts[1];

    if (strlen($name) <= 2) {
        $maskedName = substr($name, 0, 1) . "***";
    } else {
        $maskedName = substr($name, 0, 1)
                    . "****"
                    . substr($name, -1);
    }

    return $maskedName . "@" . $domain;
}

$displayEmail = maskEmail($email);

$notice = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (isset($_POST["resend"])) {

        // Actual email sending will be implemented later
        $notice = "Email delivery is not configured yet.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Check Your Email | Early Support</title>

    <link rel="stylesheet" href="../auth/css/register.css">
    <link rel="stylesheet" href="../auth/css/check_email.css">

</head>

<body>

<div class="page-shell">

    <!-- Navigation -->
    <header class="site-header">

        <a href="#" class="logo">

            <span class="logo-icon">
                ♥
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


    <!-- Main Content -->
    <main class="registration-layout">

        <!-- Left Panel -->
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
                alt="A family reading a book together"
                class="family-image"
            >

            <p class="safety-message">

                <span class="shield-icon">♧</span>

                A safe space for your family to grow.

            </p>

        </section>


        <!-- Right Panel -->
        <section class="verification-panel">

            <!-- Email Illustration -->
            <div class="email-illustration">

    <img
        src="../auth/css/js/images/email-verification.png"
        alt="Email verification illustration"
    >

</div>


            <h2>Check Your Email</h2>

            <p class="verification-description">

                We've sent a verification link to

            </p>

            <p class="display-email">
                <?= htmlspecialchars($displayEmail) ?>
            </p>

            <p class="instruction">

                Please check your inbox or spam and click
                the link to verify your account.

            </p>


            <?php if ($notice !== ""): ?>

                <div class="notice">
                    <?= htmlspecialchars($notice) ?>
                </div>

            <?php endif; ?>


            <!-- Resend Email -->
            <form method="POST">

                <button
                    type="submit"
                    name="resend"
                    class="resend-button"
                >

                    Resend Email

                </button>

            </form>


            <!-- Change Email -->
            <a href="register.php" class="change-email">

                Change Email

            </a>

        </section>

    </main>


    <!-- Footer -->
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
