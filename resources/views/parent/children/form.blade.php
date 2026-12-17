{{-- Add / Edit Child Profile (Child table: ChildID, Cname, Cdateofbirth, Cgender, Cnotes, Cphoto, CMykad, Crace) --}}
@php($title = $child ? 'Edit Child' : 'Add Child')
@php($name = old('name', $child?->Cname ?? ''))
@php($dob = old('dob', $child?->Cdateofbirth?->format('Y-m-d') ?? ''))
@php($gender = old('gender', $child?->Cgender ?? 'Female'))
@php($mykad = old('mykad', $child?->CMykad ?? ''))
@php($race = old('race', $child?->Crace ?? ''))
@php($notes = old('notes', $child?->Cnotes ?? ''))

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
      action="{{ $child ? route('parent.children.update', $child->ChildID) : route('parent.children.store') }}">
    @csrf
    <input type="hidden" name="id" value="{{ $child?->ChildID ?? 0 }}">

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

        <div class="form-row">
            <label class="form-group">MyKad / MyKid (optional, 12 digits)
                <input type="text" name="mykad" maxlength="12" value="{{ $mykad }}">
            </label>

            <label class="form-group">Race (optional)
                <select name="race">
                    <option value="">-- Select --</option>
                    @foreach (\App\Services\ParentModeService::RACE_LIST as $item)
                        <option value="{{ $item }}" {{ $item === $race ? 'selected' : '' }}>{{ $item }}</option>
                    @endforeach
                </select>
            </label>
        </div>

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
