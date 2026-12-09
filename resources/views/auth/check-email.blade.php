<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Check Your Email | Early Support</title>
    <link rel="stylesheet" href="{{ asset('aess/auth/css/register.css') }}">
    <link rel="stylesheet" href="{{ asset('aess/auth/css/check_email.css') }}">
</head>
<body>
<div class="page-shell">
    <header class="site-header">
        <a href="{{ route('register') }}" class="logo">
            <span class="logo-icon">♥</span>
            <span class="logo-text">
                <strong>Early Support</strong>
                <small>SCREEN • SUPPORT • GROW</small>
            </span>
        </a>
        <nav class="navigation">
            <a href="#">About</a>
            <a href="#">Support</a>
        </nav>
        <a href="#" class="help-link">Need a little help? ↗</a>
    </header>

    <main class="registration-layout">
        <section class="hero-panel">
            <p class="hero-eyebrow">EARLY SCREENING, BETTER SUPPORT</p>
            <h1>Every little step<br>starts with support.</h1>
            <img src="{{ asset('aess/auth/css/js/images/family-support.png') }}"
                 alt="A family reading a book together" class="family-image">
            <p class="safety-message">
                <span class="shield-icon">♧</span>
                A safe space for your family to grow.
            </p>
        </section>

        <section class="verification-panel">
            <div class="email-illustration">
                <img src="{{ asset('aess/auth/css/js/images/email-verification.png') }}"
                     alt="Email verification illustration">
            </div>

            <h2>Check Your Email</h2>
            <p class="verification-description">We've sent a verification link to</p>
            <p class="display-email">{{ $displayEmail }}</p>
            <p class="instruction">
                Please check your inbox or spam and click the link to verify your account.
            </p>

            @if (session('success'))
                <div class="notice">{{ session('success') }}</div>
            @endif

            @if (session('warning'))
                <div class="notice">{{ session('warning') }}</div>
            @endif

            @if (session('error'))
                <div class="notice">{{ session('error') }}</div>
            @endif

            {{-- Resend is intentionally disabled until its Laravel route and controller action are implemented. --}}
            <button type="button" class="resend-button" disabled aria-disabled="true">
                Resend Email
            </button>

            <p class="instruction">Resending a verification email will be available shortly.</p>
            <a href="{{ route('register') }}" class="change-email">Change Email</a>
        </section>
    </main>

    <footer class="site-footer">
        <span>Autism Early Screening Support System</span>
        <div>
            <a href="#">Privacy policy</a>
            <a href="#">Terms of use</a>
        </div>
    </footer>
</div>
</body>
</html>
