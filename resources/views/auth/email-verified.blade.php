<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Email Verified | Early Support</title>

    <link rel="stylesheet" href="{{ asset('aess/auth/css/email_verified.css') }}">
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
                A little confirmation.<br>
                A new beginning.
            </h1>

            <img
                src="{{ asset('aess/auth/css/js/images/family-support.png') }}"
                alt="Family reading a book together"
                class="family-image"
            >

            <p class="safety-message">
                <span class="shield-icon">♧</span>
                A safe space for your family to grow.
            </p>

        </section>


        <!-- RIGHT EMAIL VERIFIED PANEL -->
        <section class="verified-panel">

            <!-- VERIFIED BADGE -->
            <div class="verified-icon">

                <svg viewBox="0 0 100 110">

                    <!-- Shield -->
                    <path
                        d="M50 5
                           C38 11 25 13 15 14
                           L15 48
                           C15 70 31 86 50 97
                           C69 86 85 70 85 48
                           L85 14
                           C75 13 62 11 50 5Z"
                        fill="#dfe3e9"
                        stroke="#20242d"
                        stroke-width="3"
                    />

                    <path
                        d="M50 15
                           C40 20 31 21 23 22
                           L23 47
                           C23 65 36 77 50 86
                           C64 77 77 65 77 47
                           L77 22
                           C69 21 60 20 50 15Z"
                        fill="#f8fafc"
                        stroke="#20242d"
                        stroke-width="2"
                    />

                    <!-- Green Check -->
                    <path
                        d="M36 46 L46 57 L66 35"
                        fill="none"
                        stroke="#8cc63f"
                        stroke-width="8"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    />

                    <!-- Verified Ribbon -->
                    <path
                        d="M15 67 L85 67 L80 88 L20 88 Z"
                        fill="#65b7ed"
                        stroke="#20242d"
                        stroke-width="2"
                    />

                    <text
                        x="50"
                        y="82"
                        text-anchor="middle"
                        font-size="12"
                        font-weight="bold"
                        fill="#172b4d"
                    >
                        VERIFIED
                    </text>

                </svg>

            </div>


            <h2>Email verified !</h2>

            <p class="verified-description">
                Your email has been successfully verified.
                You can now sign in to your account.
            </p>


            <a href="{{ route('parent.login') }}" class="signin-button">
                Go to Sign In
            </a>


            <p class="ready-message">
                Your account is ready when you are.
            </p>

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