<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Set New Password | AESS</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f5f6f3;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
        }

        .reset-card {
            background: white;
            padding: 35px;
            border-radius: 14px;
            width: min(400px, calc(100% - 48px));
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        }

        h2 {
            color: #344b3c;
        }

        input {
            width: 100%;
            box-sizing: border-box;
            padding: 12px;
            margin: 8px 0 18px;
            border: 1px solid #ccc;
            border-radius: 7px;
        }

        button {
            width: 100%;
            padding: 13px;
            background: #6B8F71;
            color: white;
            border: none;
            border-radius: 7px;
            cursor: pointer;
        }

        .error {
            color: #b42318;
        }

        .success {
            color: #287a43;
        }
    </style>
</head>

<body>

<div class="reset-card">

    <h2>Set New Password</h2>

    @foreach ($errors->all() as $error)
        <p class="error">
            {{ $error }}
        </p>
    @endforeach

    @if ($successMessage !== '')

        <p class="success">
            {{ $successMessage }}
        </p>

        <a href="{{ route('parent.login') }}">Back to Sign In</a>

    @elseif ($validToken)

        <form method="POST" action="{{ route('password.update') }}">

            @csrf

            <input type="hidden" name="token" value="{{ $token }}">
            <input type="hidden" name="email" value="{{ $email }}">

            <label>New Password</label>

            <input
                type="password"
                name="password"
                minlength="8"
                required
                autocomplete="new-password"
            >

            <label>Confirm New Password</label>

            <input
                type="password"
                name="confirm_password"
                minlength="8"
                required
                autocomplete="new-password"
            >

            <button type="submit">
                Reset Password
            </button>

        </form>

    @else

        <p>This reset link is invalid or has expired.</p>

        <a href="{{ route('password.request', ['role' => 'parent']) }}">
            Request a new reset link
        </a>

    @endif

</div>

</body>
</html>
