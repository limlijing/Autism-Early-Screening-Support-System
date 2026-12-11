{{-- Was routine/parent/child_form.php --}}
@php($title = $child ? 'Edit Child' : 'Add Child')
@php($name = old('name', $child?->child_name ?? ''))
@php($mykad = old('mykad_number', $child?->mykad_number ?? ''))
@php($dob = old('dob', $child?->date_of_birth?->format('Y-m-d') ?? ''))
@php($gender = old('gender', $child?->gender ?? 'Female'))
@php($diagnosis = old('diagnosis', $child?->diagnosis_level ?? ''))
@php($notes = old('notes', $child?->notes ?? ''))

@extends('parent.layout', ['pageTitle' => $title, 'pageCss' => 'parent_child_form.css', 'active' => 'children', 'breadcrumb' => '<a href="' . route('parent.home') . '">Parent Home</a> / <a href="' . route('parent.children') . '">My Children</a> / ' . $title])

@section('content')
<h1>{{ $title }}</h1>

@if ($errors->any())
    <div class="message message-error">
        <ul class="error-list">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="post" enctype="multipart/form-data" class="two-columns"
      action="{{ $child ? route('parent.children.update', $child->child_id) : route('parent.children.store') }}">
    @csrf
    <input type="hidden" name="id" value="{{ $child?->child_id ?? 0 }}">

    <div class="card">
        <h3>Photo</h3>

        <div class="preview-box" id="previewBox">
            {{ $child ? \App\Services\ParentModeService::avatar($child) : '📷' }}
        </div>

        <label class="form-group">Add photo (optional)
            <input type="file" name="photo" id="photoInput" accept="image/*">
        </label>
    </div>

    <div class="card">
        <h3>Child details</h3>

        <label class="form-group">Name
            <input type="text" name="name" maxlength="100" value="{{ $name }}">
        </label>

        <label class="form-group">MyKad / MyKid number (12 digits, optional)
            <input type="text" name="mykad_number" inputmode="numeric" maxlength="14" placeholder="e.g. 210101011234" value="{{ $mykad }}">
        </label>

        <div class="form-row">
            <label class="form-group">Date of birth
                <input type="date" name="dob" max="{{ today()->toDateString() }}" value="{{ $dob }}">
            </label>

            <label class="form-group">Gender
                <select name="gender">
                    <option {{ $gender === 'Female' ? 'selected' : '' }}>Female</option>
                    <option {{ $gender === 'Male' ? 'selected' : '' }}>Male</option>
                </select>
            </label>
        </div>

        <label class="form-group">Diagnosis
            <select name="diagnosis">
                @foreach (\App\Services\ParentModeService::DIAGNOSIS_LIST as $item)
                    <option {{ $item === $diagnosis ? 'selected' : '' }}>{{ $item }}</option>
                @endforeach
            </select>
        </label>

        <label class="form-group">Additional notes
            <textarea name="notes" rows="3" maxlength="255">{{ $notes }}</textarea>
        </label>

        <div class="form-buttons">
            <a class="button button-outline" href="{{ route('parent.children') }}">Cancel</a>
            <button class="button">Save</button>
        </div>
    </div>
</form>

<script src="{{ asset('aess/routine/js/child_form.js') }}"></script>
@endsection
