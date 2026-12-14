{{-- Was routine/child/help.php --}}
@extends('child.layout', ['pageTitle' => 'Urgent help', 'pageCss' => 'child_help.css', 'active' => 'home', 'background' => 'yellow'])

@section('content')
{{-- go back to the task if there is one, if not go home --}}
@php($backLink = $now ? route('child.task') : route('parent.child-mode'))

<p class="back-link"><a href="{{ $backLink }}">← Back to controls</a></p>

<div class="help-page">
    <div class="phone">📞</div>

    <div>
        <h1>URGENT HELP</h1>

        @if ($helpSent)
            <p class="help-done">Help is on the way. Your parent was told.</p>
            <a class="big-button indigo inline" href="{{ $backLink }}">Back</a>
        @else
            <p class="page-subtitle">You don't have to do this alone.</p>
            <form method="post" action="{{ route('child.help.send') }}">
                @csrf
                <button class="big-button white">🔊 HELP</button>
            </form>
        @endif
    </div>
</div>
@endsection
