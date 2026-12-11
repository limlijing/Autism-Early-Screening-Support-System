{{-- Was routine/child/tasks.php --}}
@extends('child.layout', ['pageTitle' => 'My Tasks', 'pageCss' => 'child_tasks.css', 'active' => 'tasks', 'background' => 'mint'])

@section('content')
<h1>📋 My Tasks</h1>

<div class="child-grid">

    <div class="box">
        @if ($activities->isEmpty())
            <p class="empty-text">No tasks yet.</p>
        @endif

        @foreach ($activities as $activity)
            <div class="task-row">
                <span class="activity-icon">{{ $activity->icon }}</span>
                <strong>{{ $activity->activity_name }}</strong>

                @if ($activity->status === 'Completed')
                    <span class="check done">✓</span>
                @elseif ($activity->status === 'Skipped')
                    <span class="check skipped">✕</span>
                @else
                    <span class="check"></span>
                @endif
            </div>
        @endforeach
    </div>

    <div>
        <div class="box">
            <h3>My Day</h3>
            <div class="mini-bar"><div style="width: {{ $count['percent'] }}%"></div></div>
            <small>{{ $count['Completed'] }}/{{ $count['total'] }} tasks</small>
            <p><strong>{{ $count['Completed'] }} little win(s) today.</strong></p>
        </div>

        <div class="box box-green">
            <small>NEXT UP</small>
            @if ($now)
                <h3>{{ $now->activity_name }}</h3>
                <a class="big-button indigo inline" href="{{ route('parent.child-mode') }}">Go</a>
            @else
                <h3>All done!</h3>
            @endif
        </div>
    </div>

</div>
@endsection
