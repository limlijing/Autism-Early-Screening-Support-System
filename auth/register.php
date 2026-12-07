<?php

// Connect to AESS MySQL Database
require_once __DIR__ . '/../includes/db.php';

$errors = [];
$successMessage = "";

$fullName = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Get form input
    $fullName = trim($_POST["full_name"] ?? "");
    $email = strtolower(trim($_POST["email"] ?? ""));
    $password = $_POST["password"] ?? "";
    $confirmPassword = $_POST["confirm_password"] ?? "";

    // =====================================
    // 1. VALIDATION
    // =====================================

    // Validate Full Name
    if ($fullName === "") {
        $errors[] = "Full Name is required.";
    }

    // Validate Email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }

    // Validate Password
    if (strlen($password) < 8) {
        $errors[] = "Password must contain at least 8 characters.";
    }

    // Confirm Password
    if ($password !== $confirmPassword) {
        $errors[] = "Passwords do not match.";
    }


    // =====================================
    // 2. CHECK DUPLICATE EMAIL
    // =====================================

    if (empty($errors)) {

        try {

            $checkEmail = $pdo->prepare(
                "SELECT user_id FROM users WHERE email = :email"
            );

            $checkEmail->execute([
                ':email' => $email
            ]);

            if ($checkEmail->fetch()) {
                $errors[] = "This email address is already registered.";
            }

        } catch (PDOException $e) {

            error_log($e->getMessage());

            $errors[] = "Unable to check your account. Please try again.";

        }
    }


    // =====================================
    // 3. SAVE PARENT ACCOUNT
    // =====================================

    if (empty($errors)) {

        try {

            // Start database transaction
            $pdo->beginTransaction();

            // Hash password before storing
            $hashedPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            // Insert account into USERS table
            $insertUser = $pdo->prepare(
                "INSERT INTO users
                (name, email, password_hash)
                VALUES
                (:name, :email, :password_hash)"
            );

            $insertUser->execute([
                ':name' => $fullName,
                ':email' => $email,
                ':password_hash' => $hashedPassword
            ]);

            // Get automatically generated user_id
            $userId = $pdo->lastInsertId();


            // Insert additional information into PARENTS table
            $insertParent = $pdo->prepare(
                "INSERT INTO parents (user_id)
                VALUES (:user_id)"
            );

            $insertParent->execute([
                ':user_id' => $userId
            ]);


            // Save both records
            $pdo->commit();

            $successMessage =
                "Your account has been created successfully! " .
                "Email verification will be completed in the next step.";

            // Clear form values
            $fullName = "";
            $email = "";


        } catch (PDOException $e) {

            // Undo database changes if something goes wrong
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log($e->getMessage());

            if ($e->getCode() === "23000") {
                $errors[] = "This email address is already registered.";
            } else {
                $errors[] = "Registration failed. Please try again later.";
            }

        }

    }

}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Create Your Account | Early Support</title>

    <link rel="stylesheet" href="../auth/css/register.css">
</head>

<body>

<div class="page-shell">

    <!-- Navigation Bar -->
    <header class="site-header">

        <a href="#" class="logo">

            <span class="logo-icon">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M20.8 8.8c0 4.2-8.8 10-8.8 10S3.2 13 3.2 8.8a4.3 4.3 0 0 1 8.8-1.2 4.3 4.3 0 0 1 8.8 1.2Z"
                          fill="none" stroke="currentColor"
                          stroke-width="1.6" stroke-linejoin="round"/>
                    <path d="m8.5 11 2.1 2 4.8-4.5"
                          fill="none" stroke="currentColor"
                          stroke-width="1.5" stroke-linecap="round"/>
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


    <!-- Main Registration Section -->
    <main class="registration-layout">

        <!-- Left Illustration Panel -->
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


        <!-- Right Registration Form -->
        <section class="form-panel">

            <p class="form-eyebrow">
                A WARM WELCOME
            </p>

            <h2>CREATE YOUR ACCOUNT</h2>


            <!-- Error Messages -->
            <?php if (!empty($errors)): ?>

                <div class="message error-message">

                    <?php foreach ($errors as $error): ?>

                        <p>
                            <?= htmlspecialchars($error) ?>
                        </p>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>


            <!-- Success Message -->
            <?php if ($successMessage !== ""): ?>

                <div class="message success-message">
                    <?= htmlspecialchars($successMessage) ?>
                </div>

            <?php endif; ?>


            <form method="POST" action="">

                <!-- Full Name -->
                <div class="form-group">

                    <label for="full_name">

                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="12" cy="8" r="4"
                                    fill="none" stroke="currentColor"
                                    stroke-width="1.5"/>
                            <path d="M4 21c0-4.2 3.6-7 8-7s8 2.8 8 7"
                                  fill="none" stroke="currentColor"
                                  stroke-width="1.5"/>
                        </svg>

                        Full Name

                    </label>

                    <input
                        type="text"
                        id="full_name"
                        name="full_name"
                        placeholder="Full Name"
                        value="<?= htmlspecialchars($fullName) ?>"
                        autocomplete="name"
                        required
                    >

                </div>


                <!-- Email -->
                <div class="form-group">

                    <label for="email">

                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <rect x="3" y="5" width="18" height="14"
                                  rx="1" fill="none"
                                  stroke="currentColor"
                                  stroke-width="1.5"/>
                            <path d="m4 7 8 6 8-6"
                                  fill="none"
                                  stroke="currentColor"
                                  stroke-width="1.5"/>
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

                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <rect x="5" y="10" width="14" height="11"
                                  rx="1" fill="none"
                                  stroke="currentColor"
                                  stroke-width="1.5"/>
                            <path d="M8 10V7a4 4 0 0 1 8 0v3"
                                  fill="none"
                                  stroke="currentColor"
                                  stroke-width="1.5"/>
                        </svg>

                        Password

                    </label>

                    <div class="password-wrapper">

                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Password"
                            autocomplete="new-password"
                            required
                        >

                        <button
                            type="button"
                            class="toggle-password"
                            data-target="password"
                            aria-label="Show password"
                        >
                            <svg viewBox="0 0 24 24">
                                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"
                                      fill="none" stroke="currentColor"
                                      stroke-width="1.5"/>
                                <circle cx="12" cy="12" r="3"
                                        fill="none" stroke="currentColor"
                                        stroke-width="1.5"/>
                            </svg>
                        </button>

                    </div>

                </div>


                <!-- Confirmation Password -->
                <div class="form-group">

                    <label for="confirm_password">

                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <rect x="5" y="10" width="14" height="11"
                                  rx="1" fill="none"
                                  stroke="currentColor"
                                  stroke-width="1.5"/>
                            <path d="M8 10V7a4 4 0 0 1 8 0v3"
                                  fill="none"
                                  stroke="currentColor"
                                  stroke-width="1.5"/>
                        </svg>

                        Confirmation Password

                    </label>

                    <div class="password-wrapper">

                        <input
                            type="password"
                            id="confirm_password"
                            name="confirm_password"
                            placeholder="Confirmation Password"
                            autocomplete="new-password"
                            required
                        >

                        <button
                            type="button"
                            class="toggle-password"
                            data-target="confirm_password"
                            aria-label="Show confirmation password"
                        >
                            <svg viewBox="0 0 24 24">
                                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"
                                      fill="none" stroke="currentColor"
                                      stroke-width="1.5"/>
                                <circle cx="12" cy="12" r="3"
                                        fill="none" stroke="currentColor"
                                        stroke-width="1.5"/>
                            </svg>
                        </button>

                    </div>

                </div>


                <!-- Submit Button -->
                <button type="submit" class="submit-button">
                    Sign up &amp; Verify Email
                </button>

            </form>


            <!-- Sign In Link -->
            <p class="signin-text">

                Already have an account?

                <a href="login.php">Sign In</a>

            </p>

        </section>

    </main>


    <!-- Footer -->
    <footer class="site-footer">

        <span>Autism Early Screening Support System</span>

        <div>
            <a href="#">Privacy policy</a>
            <a href="#">Terms of use</a>
        </div>

    </footer>

</div>


<script>
    // Show / hide password
    document.querySelectorAll(".toggle-password").forEach(button => {

        button.addEventListener("click", () => {

            const targetId = button.dataset.target;
            const input = document.getElementById(targetId);

            input.type =
                input.type === "password" ? "text" : "password";

        });

    });
</script>

</body>
</html>
