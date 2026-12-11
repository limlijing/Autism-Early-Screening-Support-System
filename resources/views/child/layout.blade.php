{{-- Child Mode layout: same markup as routine/includes/child_header.php + child_footer.php --}}
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $pageTitle }} | Early Support</title>
    <link rel="stylesheet" href="{{ asset('aess/routine/css/common.css') }}">
    <link rel="stylesheet" href="{{ asset('aess/routine/css/child_layout.css') }}">
    <link rel="stylesheet" href="{{ asset('aess/routine/css/' . $pageCss) }}">
</head>

<body class="child-page bg-{{ $background }}">

    <header class="child-header">
        @include('parent.partials.logo')

        <nav class="child-nav">
            <a class="{{ $active === 'home' ? 'active' : '' }}" href="{{ route('parent.child-mode') }}">🏠 Home</a>
            <a class="{{ $active === 'tasks' ? 'active' : '' }}" href="{{ route('child.tasks') }}">📋 Tasks</a>
            <a class="{{ $active === 'rewards' ? 'active' : '' }}" href="{{ route('child.rewards') }}">⭐ Rewards</a>
        </nav>

        <div class="child-header-right">
            {{-- the parent goes back to the page where the mode is chosen --}}
            <span class="parent-name">Parent: {{ auth()->user()->name }}</span>
            <a class="mode-chip" href="{{ route('parent.mode') }}">Child mode</a>
            <a class="child-avatar" href="{{ route('parent.child-mode') }}">@include('parent.partials.child-avatar', ['child' => $child])</a>
        </div>
    </header>

    <main class="child-main">
        @yield('content')
    </main>

    @stack('scripts')
</body>

</html>
