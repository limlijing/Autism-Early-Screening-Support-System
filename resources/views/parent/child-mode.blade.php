{{-- Child Mode is part of the Daily Routine module and is not migrated to Laravel yet. --}}
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Child Mode | Early Support</title>
    <link rel="stylesheet" href="{{ asset('aess/routine/css/common.css') }}">
    <link rel="stylesheet" href="{{ asset('aess/routine/css/index.css') }}">
</head>

<body class="landing-page">

    <div class="choose-box">
        @include('parent.partials.logo')

        <h1>Child Mode is coming soon</h1>

        <div class="choose-row">
            <a class="choose-card choose-child" href="{{ route('parent.mode') }}">
                <span>@include('parent.partials.child-avatar', ['child' => $child])</span>
                {{ $child?->child_name ?? 'Back' }}
            </a>
        </div>

        <a class="reset-link" href="{{ route('parent.mode') }}">← Back to choose a mode</a>
    </div>

</body>

</html>
