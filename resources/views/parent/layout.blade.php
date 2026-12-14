{{-- Parent Mode layout: same markup as routine/includes/parent_header.php + parent_footer.php --}}
@php($parent = auth()->user())
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $pageTitle }} | Early Support</title>
    <link rel="stylesheet" href="{{ asset('aess/routine/css/common.css') }}">
    <link rel="stylesheet" href="{{ asset('aess/routine/css/parent_layout.css') }}">
    <link rel="stylesheet" href="{{ asset('aess/routine/css/' . $pageCss) }}">
</head>

<body class="parent-page">

    <header class="site-header">
        @include('parent.partials.logo')

        <a class="header-mode" href="{{ route('parent.mode') }}">Parent Mode</a>

        <div class="header-links">
            <!-- Support and the bell are not finished yet -->
            <a href="#">Support</a>
            <a href="{{ route('parent.notifications') }}">🔔</a>
            <a href="{{ route('parent.profile') }}">
                <span class="initials">{{ \App\Http\Controllers\ParentController::initials($parent->name) }}</span>
                {{ $parent->name }}
            </a>
            <a href="{{ route('logout') }}"
               onclick="event.preventDefault(); document.getElementById('logout-form').submit();">Sign Out</a>
            <form id="logout-form" method="POST" action="{{ route('logout') }}" hidden>
                @csrf
            </form>
        </div>
    </header>

    <div class="layout">

        <aside class="sidebar">
            <p class="sidebar-title">Your workspace</p>

            <a class="{{ $active === 'home' ? 'active' : '' }}" href="{{ route('parent.home') }}">🏠 Home</a>
            <a class="{{ $active === 'routine' ? 'active' : '' }}" href="{{ route('parent.routine') }}">📅 Daily Routine</a>
            <!-- Report page is not finished yet -->
            <a class="{{ ($active ?? '') === 'report' ? 'active' : '' }}" href="{{ route('parent.report') }}">📊 Report</a>
            <a class="{{ $active === 'children' ? 'active' : '' }}" href="{{ route('parent.children') }}">👧 My Children</a>
            <a class="{{ $active === 'oku' ? 'active' : '' }}" href="{{ route('parent.oku') }}">📋 BPPOKU Form</a>
            <a class="{{ $active === 'profile' ? 'active' : '' }}" href="{{ route('parent.profile') }}">👤 Profile</a>
            <!-- Notifications page is not finished yet -->
            <a class="{{ $active === 'notifications' ? 'active' : '' }}" href="{{ route('parent.notifications') }}">🔔 Notifications</a>

            <div class="sidebar-box">
                <strong>Need support?</strong>
                <a href="{{ route('parent.child-mode') }}" target="_blank">Open Child Mode</a>
            </div>
        </aside>

        <main class="content">
            @isset($breadcrumb)
                <p class="breadcrumb">{!! $breadcrumb !!}</p>
            @endisset

            @if (session('message'))
                <div class="message message-{{ session('messageType', 'success') }}">{{ session('message') }}</div>
            @endif

            @yield('content')
        </main>
    </div>

</body>

</html>
