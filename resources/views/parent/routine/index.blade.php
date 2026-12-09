{{-- Was routine/parent/routine.php --}}
@extends('parent.layout', ['pageTitle' => 'Daily Routine Management', 'pageCss' => 'parent_routine.css', 'active' => 'routine', 'breadcrumb' => '<a href="' . route('parent.home') . '">Parent Home</a> / Daily Routine'])

@section('content')
<h1>Daily Routine Management</h1>
<p class="page-subtitle">Manage your child's routine.</p>

<div class="two-columns">

    <div>
        <div class="card profile-card">
            <div class="avatar">{{ \App\Services\ParentModeService::avatar($child) }}</div>
            <div class="profile-text">
                <h3>{{ $child->child_name }}</h3>
                <small>{{ \App\Services\ParentModeService::childInfo($child) }}</small>
            </div>
            <span class="badge">⭐ {{ (int) $child->stars }} stars</span>
        </div>

        <div class="progress-card">
            <p>Today's Routine</p>
            <strong>{{ $today['Completed'] }} / {{ $today['total'] }}</strong>
            <small>Completed</small>
            <div class="progress-bar">
                <div class="progress-fill" style="width: {{ $today['percent'] }}%"></div>
            </div>
        </div>
    </div>

    <div class="link-list">
        <a href="{{ route('parent.routine.daily') }}">
            <span class="link-icon">📋</span>
            <span class="link-text"><strong>View Routine</strong><small>Check today's activities</small></span>
            <span>›</span>
        </a>
        <a href="{{ route('parent.routine.customise') }}">
            <span class="link-icon">✏️</span>
            <span class="link-text"><strong>Customize Routine</strong><small>Add, remove or reorder activities</small></span>
            <span>›</span>
        </a>
        <a href="{{ route('parent.routine.requests') }}">
            <span class="link-icon">💬</span>
            <span class="link-text"><strong>Change Requests</strong><small>{{ $pending }} waiting for your answer</small></span>
            <span>›</span>
        </a>
        <a href="{{ route('parent.routine.progress') }}">
            <span class="link-icon">📈</span>
            <span class="link-text"><strong>Progress Monitoring</strong><small>Track daily, weekly and monthly progress</small></span>
            <span>›</span>
        </a>
    </div>

</div>
@endsection
