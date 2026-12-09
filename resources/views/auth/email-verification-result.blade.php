<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Verification | AESS</title>
    <link rel="stylesheet" href="{{ asset('aess/auth/css/register.css') }}">
    <link rel="stylesheet" href="{{ asset('aess/auth/css/email_verified.css') }}">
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
    </header>

    <main class="registration-layout">
        <section class="hero-panel">
            <p class="hero-eyebrow">EARLY SCREENING, BETTER SUPPORT</p>
            <h1>Every little step<br>starts with support.</h1>
            <img src="{{ asset('aess/auth/css/js/images/family-support.png') }}"
                 alt="A family reading a book together" class="family-image">
            <p class="safety-message">A safe space for your family to grow.</p>
        </section>

        <section class="verified-panel">
            <h2>Email Verification</h2>
            <p class="verified-description">{{ $message ?? 'We could not verify this email address.' }}</p>
            <a href="{{ route('register') }}" class="signin-button">Back to Registration</a>
            <p class="ready-message">
                Already have an account? <a href="{{ route('parent.login') }}">Sign in</a>
            </p>
        </section>
    </main>

    <footer class="site-footer">
        <span>Autism Early Screening Support System</span>
    </footer>
</div>
</body>
</html>
