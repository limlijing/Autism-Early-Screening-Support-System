@php
    $mainMenu = [
        'dashboard' => [route('admin.dashboard'), 'Dashboard',            'bi-grid-1x2'],
        'accounts'  => [route('admin.accounts'),  'Account Management',   'bi-people'],
        'records'   => [route('admin.records'),   'Screening Records',    'bi-clipboard2-pulse'],
        'history'   => [route('admin.history'),   'Screening History',    'bi-clock-history'],
        'notes'      => [route('admin.notes'),      'Recommendation Notes',  'bi-chat-left-text'],
        'therapists' => [route('admin.therapists'), 'Therapists & Progress', 'bi-heart-pulse'],
        'reports'    => [route('admin.report'),     'Reports',               'bi-file-earmark-bar-graph'],
    ];

    $adminMenu = [
        'questions'     => [route('admin.questions'),     'Screening Questions', 'bi-list-check'],
        'notifications' => [route('admin.notifications'), 'Notifications',       'bi-bell'],
    ];

    $adminUsername = auth()->user()?->administrator?->Ausername ?? 'admin';
    $adminInitial  = strtoupper(mb_substr($adminUsername, 0, 1));
    $notifCount    = auth()->id()
        ? \Illuminate\Support\Facades\DB::table('Notification')->where('UserID', auth()->id())->count()
        : 0;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $pageTitle ?? 'NGO Mode' }} | AESS NGO Mode</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('aess/ngo/ngo.css') }}" rel="stylesheet">
</head>
<body>
    <div class="ngo-shell">
        <!-- Solid Left Sidebar -->
        <aside class="side-menu no-print">
            <a href="{{ route('admin.dashboard') }}" class="sidebar-brand">
                <span class="sidebar-brand-icon"><i class="bi bi-heart-pulse"></i></span>
                <span>Early Support</span>
            </a>

            @foreach ($mainMenu as $key => [$link, $label, $icon])
                <a href="{{ $link }}" class="menu-link {{ ($activePage ?? '') === $key ? 'active' : '' }}">
                    <i class="bi {{ $icon }}"></i>
                    <span>{{ $label }}</span>
                </a>
            @endforeach

            <div class="sidebar-section-label">Administration</div>
            @foreach ($adminMenu as $key => [$link, $label, $icon])
                <a href="{{ $link }}" class="menu-link {{ ($activePage ?? '') === $key ? 'active' : '' }}">
                    <i class="bi {{ $icon }}"></i>
                    <span>{{ $label }}</span>
                </a>
            @endforeach

            <div class="sidebar-footer">
                <form method="POST" action="{{ route('logout') }}" class="m-0">
                    @csrf
                    <button type="submit" class="menu-link border-0 bg-transparent">
                        <i class="bi bi-box-arrow-left"></i>
                        <span>Logout</span>
                    </button>
                </form>
            </div>
        </aside>

        <!-- Right Content Column -->
        <div class="ngo-main-wrap">
            <header class="top-bar no-print">
                <form method="GET" action="{{ route('admin.dashboard') }}" class="top-search m-0">
                    <i class="bi bi-search"></i>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Search child or parent...">
                </form>

                <div class="top-actions">
                    <a href="{{ route('admin.notes') }}" class="icon-btn" title="Recommendation Notes">
                        <i class="bi bi-envelope"></i>
                    </a>
                    <a href="{{ route('admin.notifications') }}" class="icon-btn" title="Notifications">
                        <i class="bi bi-bell"></i>
                        @if($notifCount > 0)
                            <span class="icon-badge">{{ $notifCount > 99 ? '99+' : $notifCount }}</span>
                        @endif
                    </a>
                    <div class="admin-chip">
                        <span class="admin-avatar">{{ $adminInitial }}</span>
                        <span class="d-none d-sm-inline">{{ $adminUsername }}</span>
                    </div>
                </div>
            </header>

            <main class="ngo-content">
                @yield('content')
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
    @yield('scripts')
</body>
</html>