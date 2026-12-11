{{-- Was routine/child/task.php --}}
@extends('child.layout', ['pageTitle' => 'Task', 'pageCss' => 'child_task.css', 'active' => 'tasks', 'background' => 'mint'])

@section('content')
<p class="back-link"><a href="{{ route('parent.child-mode') }}">← Back to My Day</a></p>

<h1 class="task-title">{{ $now->icon }} {{ $now->activity_name }}</h1>

<div class="child-grid">

    <div class="box box-center">
        <div class="timer" id="timer" data-total="{{ $total }}" data-remaining="{{ $left }}" data-running="{{ $now->status === 'In Progress' ? 1 : 0 }}">
            <svg viewBox="0 0 120 120">
                <circle class="ring-back" cx="60" cy="60" r="52"></circle>
                <circle class="ring-front" id="ringFront" cx="60" cy="60" r="52"></circle>
            </svg>
            <div class="timer-text" id="timerText">--:--</div>
        </div>

        <p class="time-chip" id="timeChip">Time left</p>

        @if ($now->instructions)
            <p>{{ $now->instructions }}</p>
        @endif

        @if ($now->status === 'In Progress')
            <form method="post" action="{{ route('child.finish') }}">
                @csrf
                <button class="big-button green">✔ I am done</button>
            </form>
        @else
            <form method="post" action="{{ route('child.start') }}">
                @csrf
                <button class="big-button indigo">▶ Start</button>
            </form>
        @endif
    </div>

    <div class="box box-purple">
        <h3>Next up</h3>
        <div class="next-mini">
            @if ($next)
                <div class="big-picture">{{ $next->icon }}</div>
                <strong>{{ $next->activity_name }}</strong>
            @else
                <div class="big-picture">🏁</div>
                <strong>Last one!</strong>
            @endif
        </div>
    </div>

</div>

<div class="help-buttons">
    <a class="soft-button cyan" href="{{ route('child.break') }}">😴 I need a break</a>
    <a class="soft-button yellow" href="{{ route('child.help') }}">🙋 I need help</a>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('aess/routine/js/task.js') }}"></script>
@endpush
