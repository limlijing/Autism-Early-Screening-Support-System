<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Choose Sign-in Mode | AESS</title>
    <link rel="stylesheet" href="{{ asset('aess/auth/css/choosemode.css') }}">
</head>
<body>

<div class="page-shell">

    <main class="auth-layout">

        <!-- Left Hero Section -->
        <section class="hero-panel">

            <p class="hero-eyebrow">EARLY SCREENING, BETTER SUPPORT</p>

            <h1>
                Every little step<br>
                starts with support.
            </h1>

            <img
                src="{{ asset('aess/auth/css/js/images/family-support.png') }}"
                alt="Family supporting their child"
                class="family-image"
            >

            <p class="safety-message">
                ♧ &nbsp; A safe space for your family to grow.
            </p>

        </section>


        <!-- Right Sign-in Selection -->
        <section class="mode-panel">

            <p class="form-eyebrow">WELCOME TO AESS</p>

            <h2>Choose Sign-in Mode</h2>

            <p class="description">
                Please select your account type to continue.
            </p>

            <!-- Parent Login -->
            <a href="{{ route('parent.login') }}" class="mode-option">

                <div class="mode-icon">👨‍👩‍👧</div>

                <div class="mode-text">
                    <h3>Parent</h3>
                    <p>Access your family account and manage your child's profile.</p>
                </div>

                <span class="arrow">›</span>

            </a>


            <!-- NGO Admin Login -->
            <a href="{{ route('admin.login') }}" class="mode-option">

                <div class="mode-icon">🏢</div>

                <div class="mode-text">
                    <h3>NGO Administrator</h3>
                    <p>Manage the AESS platform and administrative activities.</p>
                </div>

                <span class="arrow">›</span>

            </a>


        </section>

    </main>

</div>

</body>
</html>