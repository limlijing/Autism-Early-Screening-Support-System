<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Dashboard' }} | AESS</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f5f6f3; display: flex;
               justify-content: center; align-items: center; min-height: 100vh; margin: 0; }
        .card { background: #fff; padding: 35px; border-radius: 14px;
                width: min(460px, calc(100% - 48px)); box-shadow: 0 4px 20px rgba(0,0,0,.08); }
        h1 { color: #344b3c; font-size: 1.4rem; margin-top: 0; }
        p { color: #4a4f4c; line-height: 1.6; }
        button { padding: 12px 22px; background: #6B8F71; color: #fff; border: 0;
                 border-radius: 7px; cursor: pointer; font-size: 1rem; }
    </style>
</head>
<body>
<div class="card">
    <h1>{{ $title ?? 'Dashboard' }}</h1>
    <p>Signed in as <strong>{{ auth()->user()->name }}</strong>.</p>
    <p>This page will be replaced when the module is migrated to Laravel.</p>

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit">Sign Out</button>
    </form>
</div>
</body>
</html>
