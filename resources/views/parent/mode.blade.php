{{-- Was routine/index.php: choose Parent Mode or Child Mode --}}
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Early Support</title>
    <link rel="stylesheet" href="{{ asset('aess/routine/css/common.css') }}">
    <link rel="stylesheet" href="{{ asset('aess/routine/css/index.css') }}">
</head>

<body class="landing-page">

    <div class="choose-box">
        @include('parent.partials.logo')

        <h1>Who is using the app?</h1>

        <div class="choose-row">
            <a class="choose-card" href="{{ route('parent.home') }}">
                <span>👩</span>
                Parent Mode
            </a>
            <a class="choose-card choose-child" href="{{ route('parent.child-mode') }}">
                <span>@include('parent.partials.child-avatar', ['child' => $child])</span>
                Child Mode
            </a>
        </div>
    </div>

</body>

</html>
