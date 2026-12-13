@extends('layouts.ngo', ['pageTitle' => 'Screening Question', 'activePage' => 'questions'])

@section('content')
@foreach (session('form_errors', []) as $error)
    <div class="alert alert-danger">{{ $error }}</div>
@endforeach

<div class="card p-4" style="max-width: 720px">
    <h5>{{ $editing ? 'Edit question' : 'Add a new question' }}</h5>
    <form method="post" action="{{ route('admin.questions.form') }}">
        @csrf
        <input type="hidden" name="id" value="{{ (int) $id }}">
        <div class="mb-3">
            <label class="form-label">Question number</label>
            <input type="number" name="number" min="1" class="form-control" value="{{ $form['number'] }}" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Question text</label>
            <textarea name="text" rows="3" maxlength="500" class="form-control" required>{{ $form['text'] }}</textarea>
        </div>
        <div class="mb-3">
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
                <option value="Active" @selected($form['status'] === 'Active')>Active (shown to parents)</option>
                <option value="Inactive" @selected($form['status'] === 'Inactive')>Inactive (hidden)</option>
            </select>
        </div>
        <button class="btn btn-danger">Save</button>
        <a href="{{ route('admin.questions') }}" class="btn btn-outline-secondary">Cancel</a>
    </form>
</div>
@endsection