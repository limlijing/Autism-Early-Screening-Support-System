@extends('layouts.ngo', ['pageTitle' => 'Screening Questions', 'activePage' => 'questions'])

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <p class="text-muted mb-0">
        Only <strong>Active</strong> questions are shown to parents in a new screening. Changes do not affect screenings that are already completed.
    </p>
    <a href="{{ route('admin.questions.form') }}" class="btn btn-danger">+ Add question</a>
</div>

<div class="card p-3">
    <table class="table align-middle mb-0">
        <thead>
            <tr>
                <th>No.</th>
                <th>Question</th>
                <th>Status</th>
                <th>Used in answers</th>
                <th>Maintained by</th>
                <th style="width:260px">Actions</th>
            </tr>
        </thead>
        <tbody>
        @forelse ($questions as $q)
            <tr>
                <td>{{ (int) $q['SQquestionNumber'] }}</td>
                <td>{{ $q['SQquestionText'] }}</td>
                <td>
                    <span class="badge text-bg-{{ $q['SQactiveStatus'] === 'Active' ? 'success' : 'secondary' }}">
                        {{ $q['SQactiveStatus'] }}
                    </span>
                </td>
                <td>{{ (int) $q['used_count'] }}</td>
                <td>{{ $q['SQAusername'] }}</td>
                <td class="d-flex gap-1">
                    <a class="btn btn-sm btn-outline-primary"
                       href="{{ route('admin.questions.form', ['id' => (int) $q['QuestionID']]) }}">Edit</a>

                    <form method="post" action="{{ route('admin.questions.action') }}">
                        @csrf
                        <input type="hidden" name="action" value="toggle">
                        <input type="hidden" name="id" value="{{ (int) $q['QuestionID'] }}">
                        <button class="btn btn-sm btn-outline-secondary">
                            {{ $q['SQactiveStatus'] === 'Active' ? 'Set Inactive' : 'Set Active' }}
                        </button>
                    </form>

                    <form method="post" action="{{ route('admin.questions.action') }}" onsubmit="return confirm('Delete this question?');">
                        @csrf
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="{{ (int) $q['QuestionID'] }}">
                        <button class="btn btn-sm btn-outline-danger" @disabled((int) $q['used_count'] > 0)
                                title="{{ (int) $q['used_count'] > 0 ? 'Already used in answers' : '' }}">Delete</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-muted">No questions yet. Click "Add question".</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection