@php
    $menu = [
        'accounts'  => [route('admin.accounts'),  'Account Management'],
        'dashboard' => [route('admin.dashboard'), 'Statistics'],
        'records'   => [route('admin.records'),   'Screening Records'],
        'history'   => [route('admin.history'),   'Screening History'],
        'reports'   => [route('admin.report'),    'Reports'],
        'notes'     => [route('admin.notes'),     'Recommendation Notes'],
        'questions' => [route('admin.questions'), 'Screening Questions'],
        'notifications' => [route('admin.notifications'), 'Notifications'],
    ];
    $adminUsername = auth()->user()?->administrator?->Ausername ?? auth()->user()?->name ?? 'Admin';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $pageTitle ?? 'NGO Mode' }} | AESS NGO Mode</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('aess/ngo/ngo.css') }}" rel="stylesheet">
</head>
<body>
<nav class="navbar top-bar px-3">
    <span class="navbar-brand mb-0 fw-bold">Early Support <small class="text-muted fw-normal">| NGO Mode</small></span>
    <span class="text-muted small">Logged in as <strong>{{ $adminUsername }}</strong></span>
</nav>
<div class="container-fluid">
    <div class="row">
        <!-- Left menu -->
        <aside class="col-md-3 col-lg-2 side-menu py-3 no-print">
            @foreach ($menu as $key => [$link, $label])
                <a href="{{ $link }}" class="menu-link {{ ($activePage ?? '') === $key ? 'active' : '' }}">{{ $label }}</a>
            @endforeach
            <hr>
            <form method="POST" action="{{ route('logout') }}" class="m-0">
                @csrf
                <button type="submit" class="menu-link border-0 bg-transparent w-100 text-start">Logout</button>
            </form>
        </aside>

        <!-- Page content starts here -->
        <main class="col-md-9 col-lg-10 py-4 px-4">
            <h2 class="page-title mb-3">{{ $pageTitle ?? 'NGO Mode' }}</h2>

            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if (session('warning'))
                <div class="alert alert-warning alert-dismissible fade show" role="alert">
                    {{ session('warning') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @yield('tabs')
            @yield('content')
        </main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>