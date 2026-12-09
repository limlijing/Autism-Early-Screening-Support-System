<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Reset Password | Early Support</title>

    <link rel="stylesheet" href="{{ asset('aess/auth/css/resetpassword.css') }}">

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
                src="{{ asset('aess/auth/css/js/images/family-support.png') }}"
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
            @if ($errors->any())

                <div class="message error-message">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>

            @endif


            <!-- SUCCESS MESSAGE -->
            @if (session('status'))

                <div class="message success-message">
                    {{ session('status') }}
                </div>

            @endif


            <!-- RESET PASSWORD FORM -->
            <form method="POST" action="{{ route('password.email') }}">

                @csrf
                <input
    type="hidden"
    name="role"
    value="{{ $role }}"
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
                        value="{{ old('email') }}"
                        autocomplete="email"
                        required
                    >

                </div>


                <button type="submit" class="reset-button">

                    Send Reset Link

                </button>

            </form>


            <a href="{{ $role === 'ngo' ? route('admin.login') : route('parent.login') }}" class="back-signin">
                {{ $role === 'ngo' ? 'Back to Admin Sign In' : 'Back to Sign In' }}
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
