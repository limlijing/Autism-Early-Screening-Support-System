{{-- Was routine/parent/add_activity.php --}}
@extends('parent.layout', ['pageTitle' => 'Add Activity', 'pageCss' => 'parent_add_activity.css', 'active' => 'routine', 'breadcrumb' => '<a href="' . route('parent.home') . '">Parent Home</a> / <a href="' . route('parent.routine') . '">Daily Routine</a> / <a href="' . route('parent.routine.customise', ['d' => $date]) . '">Customize Routine</a> / Add Activity'])

@php($icon = old('icon', '⭐'))
@php($duration = (int) old('duration', 10))

@section('content')
<h1>Add Activity</h1>

@if ($errors->any())
    <div class="message message-error">
        <ul class="error-list">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="post" action="{{ route('parent.routine.activities.store') }}" class="two-columns">
    @csrf
    <input type="hidden" name="d" value="{{ $date }}">

    <div class="card">
        <h3>Activity Image</h3>

        <div class="preview-box" id="previewBox">{{ $icon }}</div>

        <p class="page-subtitle">Choose a preset</p>
        <div class="icon-grid">
            @foreach (\App\Services\ParentModeService::ICONS as $presetIcon)
                <label>
                    <input type="radio" name="icon" value="{{ $presetIcon }}" {{ $presetIcon === $icon ? 'checked' : '' }}>
                    <span>{{ $presetIcon }}</span>
                </label>
            @endforeach
        </div>
    </div>

    <div class="card">
        <h3>Activity details</h3>

        <label class="form-group">Activity Name
            <input type="text" name="name" maxlength="100" placeholder="e.g. Take a nap" value="{{ old('name') }}">
        </label>

        <div class="form-row">
            <label class="form-group">Time
                <input type="time" name="time" value="{{ old('time') }}">
            </label>

            <label class="form-group">Duration
                <select name="duration">
                    @foreach ([3, 5, 10, 15, 20, 30, 45, 60] as $minutes)
                        <option value="{{ $minutes }}" {{ $minutes === $duration ? 'selected' : '' }}>{{ $minutes }} min</option>
                    @endforeach
                </select>
            </label>
        </div>

        <label class="form-group">Instructions (optional)
            <textarea name="instructions" rows="3" maxlength="255">{{ old('instructions') }}</textarea>
        </label>

        <div class="form-buttons">
            <a class="button button-outline" href="{{ route('parent.routine.customise', ['d' => $date]) }}">Cancel</a>
            <button class="button">Save</button>
        </div>
    </div>
</form>

<script src="{{ asset('aess/routine/js/add_activity.js') }}"></script>
@endsection
