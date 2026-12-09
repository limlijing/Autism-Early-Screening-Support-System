{{-- Was routine/parent/progress.php --}}
@extends('parent.layout', ['pageTitle' => 'Progress Monitoring', 'pageCss' => 'parent_progress.css', 'active' => 'routine', 'breadcrumb' => '<a href="' . route('parent.home') . '">Parent Home</a> / <a href="' . route('parent.routine') . '">Daily Routine</a> / Progress Monitoring'])

@section('content')
<h1>Progress Monitoring</h1>

<div class="tabs">
    <a class="tab {{ $view === 'daily' ? 'active' : '' }}" href="{{ route('parent.routine.progress', ['view' => 'daily']) }}">Daily</a>
    <a class="tab {{ $view === 'weekly' ? 'active' : '' }}" href="{{ route('parent.routine.progress', ['view' => 'weekly']) }}">Weekly</a>
    <a class="tab {{ $view === 'monthly' ? 'active' : '' }}" href="{{ route('parent.routine.progress', ['view' => 'monthly']) }}">Monthly</a>
</div>

<div class="two-columns">

    <div class="card card-center">
        <h3>{{ $child->child_name }} · {{ $label }}</h3>

        <div class="ring" style="--percent: {{ $count['percent'] }}">
            <strong>{{ $count['percent'] }}%</strong>
        </div>

        <p>{{ $count['Completed'] }} / {{ $count['total'] }} completed</p>
    </div>

    <div class="card">
        <h3>Activity Status</h3>

        <div class="status-row green"><span class="check done">✓</span><strong>Completed</strong><b>{{ $count['Completed'] }}</b></div>
        <div class="status-row purple"><span class="check doing">…</span><strong>In Progress</strong><b>{{ $count['In Progress'] }}</b></div>
        <div class="status-row yellow"><span class="check"></span><strong>Upcoming</strong><b>{{ $count['Not Started'] }}</b></div>
        <div class="status-row red"><span class="check skipped">✕</span><strong>Skipped</strong><b>{{ $count['Skipped'] }}</b></div>
    </div>

</div>
@endsection
