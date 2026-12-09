
<?php
session_start();

require_once __DIR__ . '/../includes/db.php';

$errors = [];
$email = "";
$loginMessage = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }

    // Validate password
    if (empty($password)) {
        $errors[] = "Password is required.";
    }

    
    // Temporary validation only.
    // Database authentication will be connected later.
    if (empty($errors)) {

        $_SESSION["parent_email"] = $email;

        // First login: show Welcome page
        if (!isset($_SESSION["welcome_shown"])) {

            $_SESSION["welcome_shown"] = true;

            header("Location: welcome.php");
            exit;

        } else {

            // Subsequent login: go directly to Parent Dashboard
            header("Location: ../routine/parent/home.php");
            exit;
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

    <title>Parent Sign In | Early Support</title>

    <link rel="stylesheet" href="css/parentlogin.css?v=1">

</head>

<body>

<div class="page-shell">

    <!-- =================================
         HEADER
    ================================== -->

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


    <!-- =================================
         MAIN CONTENT
    ================================== -->

    <main class="registration-layout">

        <!-- LEFT PANEL -->

        <section class="hero-panel">

            <p class="hero-eyebrow">
                AUTISM EARLY SCREENING SUPPORT SYSTEM
            </p>

            <h1>
                Early Screening,<br>
                Better Support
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


        <!-- RIGHT LOGIN PANEL -->

        <section class="login-panel">

            <a href="choosemode.php" class="back-link">
                ← Change sign-in mode
            </a>

            <p class="form-eyebrow">
                PARENT ACCESS
            </p>

            <h2>Sign In</h2>

            <p class="login-description">
                Welcome back. Let's take the next step together.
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


            <!-- TEMPORARY MESSAGE -->

            <?php if ($loginMessage !== ""): ?>

                <div class="message success-message">

                    <?= htmlspecialchars($loginMessage) ?>

                </div>

            <?php endif; ?>


            <!-- LOGIN FORM -->

            <form method="POST" action="">

                <!-- Email -->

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


                <!-- Password -->

                <div class="form-group">

                    <label for="password">

                        <svg viewBox="0 0 24 24">

                            <rect
                                x="5"
                                y="10"
                                width="14"
                                height="11"
                                rx="1"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.5"
                            />

                            <path
                                d="M8 10V7a4 4 0 0 1 8 0v3"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.5"
                            />

                        </svg>

                        Password

                    </label>


                    <div class="password-wrapper">

                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Password"
                            autocomplete="current-password"
                            required
                        >

                        <button
                            type="button"
                            class="toggle-password"
                            aria-label="Show password"
                            data-target="password"
                        >

                            <svg viewBox="0 0 24 24">

                                <path
                                    d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.5"
                                />

                                <circle
                                    cx="12"
                                    cy="12"
                                    r="3"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.5"
                                />

                            </svg>

                        </button>

                    </div>

                </div>


                <!-- Forgot Password -->

                <div class="forgot-password">

                    <a href="resetpassword.php?role=parent">
                     Forgot password?
                    </a>

                </div>


                <!-- Sign In Button -->

                <button type="submit" class="signin-button">

                    Sign In

                </button>

            </form>


            <!-- Sign Up Link -->

            <p class="signup-text">

                Don't have an account?

                <a href="register.php">
                    Sign Up
                </a>

            </p>

        </section>

    </main>


    <!-- =================================
         FOOTER
    ================================== -->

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


<!-- PASSWORD VISIBILITY -->

<script>

document.querySelectorAll(".toggle-password").forEach(button => {

    button.addEventListener("click", () => {

        const target = button.dataset.target;

        const passwordInput = document.getElementById(target);

        passwordInput.type =
            passwordInput.type === "password"
                ? "text"
                : "password";

    });

});

</script>

</body>
</html>
