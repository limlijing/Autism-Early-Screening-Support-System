{{-- Was routine/child/break.php --}}
@extends('child.layout', ['pageTitle' => 'Take a break', 'pageCss' => 'child_break.css', 'active' => 'home', 'background' => 'blue'])

@section('content')
<p class="back-link"><a href="{{ route('child.task') }}">← Back to activity</a></p>

<div class="break-grid">

    <div class="box break-picture">
        <div class="big-emoji">😺</div>
        <p>It's okay to pause.</p>
    </div>

    <div class="box">
        <h1>Take a break</h1>
        <p>Take your time. Choose what feels right.</p>

        <form method="post" action="{{ route('child.giveup') }}" class="option-list">
            @csrf
            <a class="option" href="{{ route('child.task') }}">⏩ Continue</a>
            <button class="option" onclick="return confirm('Stop this activity?')">🏳️ Give Up</button>
            <a class="option" href="{{ route('child.change') }}">🔄 Change Activity</a>
        </form>
    </div>

</div>
@endsection
