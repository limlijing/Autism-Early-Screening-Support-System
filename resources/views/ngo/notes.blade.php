@extends('layouts.ngo', ['pageTitle' => 'Recommendation Notes', 'activePage' => 'notes'])

@php
    $riskColours   = ['Low' => 'success', 'Moderate' => 'warning', 'High' => 'danger'];
    $statusColours = ['Sent' => 'primary', 'Read' => 'success', 'Failed' => 'danger'];
    $selectedScreening = (int) old('screening_id', $preselect);
@endphp

@section('content')
@foreach (session('form_errors', []) as $error)
    <div class="alert alert-danger">{{ $error }}</div>
@endforeach

<div class="card p-4 mb-4" style="max-width:820px">
    <h5>Write a recommendation note</h5>
    <form method="post" action="{{ route('admin.notes.action') }}">
        @csrf
        <input type="hidden" name="action" value="send">
        <div class="mb-3">
            <label class="form-label">Screening record</label>
            <select name="screening_id" class="form-select" required>
                <option value="">-- choose a screening record --</option>
                @foreach ($screeningList as $s)
                    <option value="{{ (int) $s['ScreeningID'] }}" @selected($selectedScreening === (int) $s['ScreeningID'])>
                        #{{ (int) $s['ScreeningID'] }} | {{ $s['SscreeningDate'] }} | {{ $s['Cname'] }} (parent: {{ $s['Pname'] }}) | {{ $s['SRriskLevel'] ?? '-' }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label">Note for the parent</label>
            <textarea name="note_message" rows="4" maxlength="1000" class="form-control" required>{{ old('note_message', '') }}</textarea>
            <div class="form-text">The parent will see this note at the end of the M-CHAT-R result.</div>
        </div>
        <button class="btn btn-danger">Send note</button>
    </form>
</div>

<form method="get" action="{{ route('admin.notes') }}" class="row g-2 align-items-end mb-3">
    <div class="col-auto">
        <label class="form-label mb-0">Parent</label>
        <select name="parent" class="form-select">
            <option value="">All parents</option>
            @foreach ($parents as $p)
                <option value="{{ $p['Pemail'] }}" @selected($fParent === $p['Pemail'])>{{ $p['Pname'] }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-auto">
        <label class="form-label mb-0">Delivery status</label>
        <select name="status" class="form-select">
            <option value="">All</option>
            @foreach (['Sent', 'Read', 'Failed'] as $st)
                <option value="{{ $st }}" @selected($fStatus === $st)>{{ $st }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-auto"><button class="btn btn-outline-danger">Filter</button></div>
    <div class="col-auto"><a href="{{ route('admin.notes') }}" class="btn btn-outline-secondary">Reset</a></div>
</form>

<div class="card p-3">
    <table class="table align-middle mb-0">
        <thead>
            <tr>
                <th>Sent</th>
                <th>Parent</th>
                <th>Child / Screening</th>
                <th>Note</th>
                <th>Status</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
        @forelse ($notes as $n)
            <tr>
                <td>{{ $n['SentDateTime'] }}</td>
                <td>
                    {{ $n['Pname'] }}<br>
                    <small class="text-muted">{{ $n['NPemail'] }}</small>
                </td>
                <td>
                    {{ $n['Cname'] }}<br>
                    <small class="text-muted">
                        #{{ (int) $n['NScreeningID'] }} | {{ $n['SscreeningDate'] }}
                        @if (!empty($n['SRriskLevel']))
                            <span class="badge text-bg-{{ $riskColours[$n['SRriskLevel']] ?? 'secondary' }}">{{ $n['SRriskLevel'] }}</span>
                        @endif
                    </small>
                </td>
                <td style="max-width:320px">{!! nl2br(e($n['NoteMessage'])) !!}</td>
                <td>
                    <span class="badge text-bg-{{ $statusColours[$n['DeliveryStatus']] ?? 'secondary' }}">{{ $n['DeliveryStatus'] }}</span>
                </td>
                <td>
                    @if ($n['DeliveryStatus'] === 'Failed')
                        <form method="post" action="{{ route('admin.notes.action') }}" onsubmit="return confirm('Delete this note?');">
                            @csrf
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="{{ (int) $n['NoteID'] }}">
                            <button class="btn btn-sm btn-outline-danger">Delete</button>
                        </form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-muted">No recommendation notes found.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection