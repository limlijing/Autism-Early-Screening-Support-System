<?php
session_start();

// Get the parent's name after login.
// A default value is used for the UI preview.
$parentName = $_SESSION["parent_name"] ?? "XXXXX";
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Welcome | Early Support</title>

    <link rel="stylesheet" href="css/welcome.css?v=1">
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
    <main class="welcome-layout">

        <!-- LEFT WELCOME IMAGE CARD -->
        <section class="welcome-image-card">

            <img
                src="../auth/css/js/images/welcome-child.png"
                alt="A happy child holding a teddy bear"
                class="welcome-image"
            >

            <p class="image-caption">
                Small steps. Meaningful beginnings.
            </p>

        </section>


        <!-- RIGHT WELCOME CONTENT -->
        <section class="welcome-content">

            <h1>Welcome !</h1>

            <h2>
                Early screening helps identify
                developmental needs earlier.
            </h2>


            <a href="child_profile.php?mode=create"
               class="create-profile-button">

                Create Your Child Profile →

            </a>


            <p class="security-message">
                <span class="security-icon">♧</span>
                Your information is safe and secure.
            </p>


           <a href="../routine/parent/home.php" class="skip-link">
            Skip →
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