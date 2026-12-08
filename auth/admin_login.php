
<?php

session_start();

require_once __DIR__ . '/../includes/db.php';

$errors = [];
$loginMessage = "";
$username = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Get form input
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    // =====================================
    // 1. VALIDATION
    // =====================================

    if ($username === "") {
        $errors[] = "Username is required.";
    }

    if ($password === "") {
        $errors[] = "Password is required.";
    }


    // =====================================
    // 2. VERIFY ADMIN ACCOUNT
    // =====================================

    if (empty($errors)) {

        try {

            // Find admin account and its password hash
            $stmt = $pdo->prepare(
                "SELECT
                    u.user_id,
                    u.name,
                    u.password_hash,
                    u.is_active,
                    a.username,
                    a.admin_role
                 FROM administrators a
                 INNER JOIN users u
                    ON a.user_id = u.user_id
                 WHERE a.username = :username
                 LIMIT 1"
            );

            $stmt->execute([
                ':username' => $username
            ]);

            $admin = $stmt->fetch();


            // Check username and password
            if (
                $admin &&
                password_verify($password, $admin["password_hash"]) &&
                (int)$admin["is_active"] === 1
            ) {

                // Regenerate session ID after login
                session_regenerate_id(true);

                // Save admin session
                $_SESSION["admin_id"] = $admin["user_id"];
                $_SESSION["admin_name"] = $admin["name"];
                $_SESSION["admin_username"] = $admin["username"];
                $_SESSION["admin_role"] = $admin["admin_role"];
                $_SESSION["user_type"] = "admin";

                // Redirect to NGO Admin Dashboard
                header("Location: ../admin/dashboard.php");
                exit;

            } else {

                $errors[] = "Invalid username or password.";

            }

        } catch (PDOException $e) {

            error_log($e->getMessage());

            $errors[] = "Unable to sign in. Please try again later.";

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

    <title>Admin Login | Early Support</title>

    <link rel="stylesheet" href="../auth/css/admin_login.css?v=1">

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

        <!-- LEFT HERO PANEL -->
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


        <!-- RIGHT ADMIN LOGIN PANEL -->
        <section class="admin-login-panel">

            <a href="choosemode.php" class="back-link">
                ← Back to sign-in mode
            </a>


            <p class="form-eyebrow">
                NGO ADMINISTRATOR ACCESS
            </p>


            <h2>Admin Login</h2>


            <p class="login-description">
                Welcome back. Please sign in to manage the AESS platform.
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


            <!-- TEMPORARY SUCCESS MESSAGE -->
            <?php if ($loginMessage !== ""): ?>

                <div class="message success-message">

                    <?= htmlspecialchars($loginMessage) ?>

                </div>

            <?php endif; ?>


            <!-- ADMIN LOGIN FORM -->
            <form method="POST" action="">

                <!-- Username -->
                <div class="form-group">

                    <label for="username">

                        <svg viewBox="0 0 24 24">

                            <circle
                                cx="12"
                                cy="8"
                                r="4"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.5"
                            />

                            <path
                                d="M4 21c0-4.2 3.6-7 8-7s8 2.8 8 7"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.5"
                            />

                        </svg>

                        Username

                    </label>


                    <input
                        type="text"
                        id="username"
                        name="username"
                        placeholder="Username"
                        value="<?= htmlspecialchars($username) ?>"
                        autocomplete="username"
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
                            data-target="password"
                            aria-label="Show password"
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

                    <a href="resetpassword.php?role=ngo">
                     Forgot password?
                    </a>

                </div>


                <!-- Login Button -->
                <button type="submit" class="admin-login-button">

                    Sign In

                </button>

            </form>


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
