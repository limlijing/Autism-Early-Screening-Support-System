{{-- Was routine/parent/customise.php --}}
@extends('parent.layout', ['pageTitle' => 'Customize Routine', 'pageCss' => 'parent_customise.css', 'active' => 'routine', 'breadcrumb' => '<a href="' . route('parent.home') . '">Parent Home</a> / <a href="' . route('parent.routine') . '">Daily Routine</a> / Customize Routine'])

@section('content')
<div class="title-row">
    <h1>Customize Routine</h1>

    <form method="post" action="{{ route('parent.routine.customise.save') }}">
        @csrf
        <input type="hidden" name="action" value="saveOrder">
        <input type="hidden" name="d" value="{{ $date }}">
        <input type="hidden" name="order" id="orderInput">
        <button class="button">Save</button>
    </form>
</div>

@include('parent.partials.day-tabs', ['tabRoute' => 'parent.routine.customise'])

<div class="card">
    <p class="page-subtitle">Drag the ⋮⋮ handle to change the order, then press Save.</p>

    @if ($activities->isEmpty())
        <p class="empty-text">No activities yet. Press "Add Activity" to create the first one.</p>
    @endif

    <ul class="sort-list" id="sortList">
        @foreach ($activities as $activity)
            <li data-id="{{ $activity->activity_id }}">
                <span class="handle">⋮⋮</span>
                <span class="activity-icon">{{ $activity->icon }}</span>

                <span class="sort-text">
                    <strong>{{ $activity->activity_name }}</strong>
                    <small>{{ \Illuminate\Support\Carbon::parse($activity->start_time)->format('h:i A') }} · {{ $activity->duration }} min</small>
                </span>

                <form method="post" action="{{ route('parent.routine.customise.save') }}" onsubmit="return confirm('Remove this activity?')">
                    @csrf
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="d" value="{{ $date }}">
                    <input type="hidden" name="id" value="{{ $activity->activity_id }}">
                    <button class="icon-button">🗑️</button>
                </form>
            </li>
        @endforeach
    </ul>

    <div class="add-row">
        <a class="button button-outline" href="{{ route('parent.routine.activities.create', ['d' => $date]) }}">+ Add Activity</a>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
<script src="{{ asset('aess/routine/js/customise.js') }}"></script>
@endsection
