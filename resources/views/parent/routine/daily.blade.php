{{-- Was routine/parent/daily.php --}}
@extends('parent.layout', ['pageTitle' => 'Daily Routine', 'pageCss' => 'parent_daily.css', 'active' => 'routine', 'breadcrumb' => '<a href="' . route('parent.home') . '">Parent Home</a> / <a href="' . route('parent.routine') . '">Daily Routine</a> / View Routine'])

@section('content')
<h1>Daily Routine</h1>

@include('parent.partials.day-tabs', ['tabRoute' => 'parent.routine.daily'])

<div class="two-columns">

    <div class="card">
        <div class="card-title-row">
            <h3>{{ $date === today()->toDateString() ? "Today's" : \Illuminate\Support\Carbon::parse($date)->format('D j M') }} Activities</h3>
            <span class="badge">{{ $count['Completed'] }}/{{ $count['total'] }} completed</span>
        </div>

        @if ($activities->isEmpty())
            <p class="empty-text">No activities for this day. Use Customize Routine to add some.</p>
        @endif

        @foreach ($activities as $activity)
            <div class="activity-row">
                <span class="time-text">{{ \Illuminate\Support\Carbon::parse($activity->ScheduledTime)->format('h:i A') }}</span>
                <span class="activity-icon">{{ $activity->icon }}</span>
                <strong>{{ $activity->ActivityName }}</strong>

                @if ($activity->status === 'Completed')
                    <span class="check done">✓</span>
                @elseif ($activity->status === 'Skipped')
                    <span class="check skipped">✕</span>
                @elseif ($activity->status === 'In Progress')
                    <span class="check doing">…</span>
                @else
                    <span class="check"></span>
                @endif
            </div>
        @endforeach
    </div>

    <div class="progress-card">
        <p>Routine</p>
        <strong>{{ $count['Completed'] }} / {{ $count['total'] }}</strong>
        <small>Completed</small>
        <div class="progress-bar">
            <div class="progress-fill" style="width: {{ $count['percent'] }}%"></div>
        </div>
    </div>

</div>
@endsection
