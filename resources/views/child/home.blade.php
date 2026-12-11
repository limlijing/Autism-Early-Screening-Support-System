{{-- Was routine/child/home.php --}}
@extends('child.layout', ['pageTitle' => 'Home', 'pageCss' => 'child_home.css', 'active' => 'home', 'background' => 'blue'])

@section('content')
<h1 class="hello">Hello {{ $child->child_name }} 👋</h1>

@if (session('notice'))
    <div class="notice">{{ session('notice') }}</div>
@endif

<div class="child-grid">

    <div>
        @if ($now)

            <div class="now-next">
                <div class="now-card">
                    {{-- If the activity already started, the card goes back to the timer --}}
                    @if ($now->status === 'In Progress')
                        <form method="get" action="{{ route('child.task') }}">
                    @else
                        <form method="post" action="{{ route('child.start') }}">
                            @csrf
                    @endif
                        <button>
                            <em class="tag">NOW</em>
                            <div class="big-picture">{{ $now->icon }}</div>
                            <strong>{{ $now->activity_name }}</strong>
                            <small>{{ $now->status === 'In Progress' ? 'Tap to continue' : 'Tap to start' }}</small>
                        </button>
                    </form>
                </div>

                <div class="next-card">
                    <em class="tag">NEXT</em>
                    @if ($next)
                        <div class="big-picture">{{ $next->icon }}</div>
                        <strong>{{ $next->activity_name }}</strong>
                    @else
                        <div class="big-picture">🏁</div>
                        <strong>Last one!</strong>
                    @endif
                </div>
            </div>

            <div class="help-buttons">
                <a class="soft-button cyan" href="{{ route('child.break') }}">😴 I need a break</a>
                <a class="soft-button yellow" href="{{ route('child.help') }}">🙋 I need help</a>
            </div>

        @else

            <div class="box box-center">
                <div class="big-emoji">🎉</div>
                @if ($count['total'] > 0)
                    <h2>All done for today!</h2>
                    <p>You have ⭐ {{ $child->stars }} stars.</p>
                @else
                    <h2>No activities yet</h2>
                    <p>Ask your parent to add some.</p>
                @endif
            </div>

        @endif
    </div>

    <div>
        <div class="box">
            <h3>My Day</h3>
            <div class="mini-bar"><div style="width: {{ $count['percent'] }}%"></div></div>
            <small>{{ $count['Completed'] }}/{{ $count['total'] }} tasks</small>
            <p>One little step at a time.</p>
        </div>

        <div class="box mascot">
            <span>🐻</span>
            <p><strong>Great job!</strong><br>You are doing great. Keep going!</p>
        </div>
    </div>

</div>
@endsection
