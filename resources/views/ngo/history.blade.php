@extends('layouts.ngo', ['pageTitle' => 'Screening History', 'activePage' => 'history'])

@php
    $riskColours = ['Low' => 'success', 'Moderate' => 'warning', 'High' => 'danger'];
@endphp

@section('content')
<form method="get" action="{{ route('admin.history') }}" class="row g-2 align-items-end mb-4">
    <div class="col-auto">
        <label class="form-label mb-0">Child</label>
        <select name="child_id" class="form-select" onchange="this.form.submit()">
            <option value="">-- choose a child --</option>
            @foreach ($children as $c)
                <option value="{{ (int) $c['ChildID'] }}" @selected($childId === (int) $c['ChildID'])>
                    {{ $c['Cname'] }} (parent: {{ $c['Pname'] }})
                </option>
            @endforeach
        </select>
    </div>
    <noscript><div class="col-auto"><button class="btn btn-danger">Show</button></div></noscript>
</form>

@if ($child)
    <div class="card p-3 mb-4">
        <h5>
            {{ $child['Cname'] }}
            <small class="text-muted">| Parent: {{ $child['Pname'] }} ({{ $child['Pemail'] }})</small>
        </h5>
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Screening ID</th>
                    <th>Date</th>
                    <th>Score</th>
                    <th>Risk level</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            @forelse ($screenings as $s)
                <tr @class(['table-active' => $screeningId === (int) $s['ScreeningID']])>
                    <td>#{{ (int) $s['ScreeningID'] }}</td>
                    <td>{{ $s['SscreeningDate'] }}</td>
                    <td>{{ (int) $s['SRscore'] }} / 20</td>
                    <td>
                        <span class="badge text-bg-{{ $riskColours[$s['SRriskLevel']] ?? 'secondary' }}">{{ $s['SRriskLevel'] }}</span>
                    </td>
                    <td>
                        <a class="btn btn-sm btn-outline-primary"
                           href="{{ route('admin.history', ['child_id' => $childId, 'screening_id' => (int) $s['ScreeningID']]) }}">View answers</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-muted">No previous screening history found for this child.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@elseif ($childId > 0)
    <div class="alert alert-warning">Child not found.</div>
@endif

@if ($screening && $answers !== null)
    <div class="card p-3">
        <div class="d-flex justify-content-between align-items-center">
            <h5 class="mb-0">
                Answers of screening #{{ (int) $screening['ScreeningID'] }} ({{ $screening['SscreeningDate'] }})
                <span class="badge text-bg-{{ $riskColours[$screening['SRriskLevel']] ?? 'secondary' }}">{{ $screening['SRriskLevel'] }}</span>
            </h5>
            <a class="btn btn-danger" href="{{ route('admin.notes', ['screening_id' => (int) $screening['ScreeningID']]) }}">Write recommendation note</a>
        </div>
        <table class="table table-sm mt-3 mb-0">
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Question</th>
                    <th>Answer</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($answers as $a)
                <tr>
                    <td>{{ (int) $a['num'] }}</td>
                    <td>{{ $a['text'] }}</td>
                    <td>
                        <span class="badge text-bg-{{ $a['answer'] === 'Yes' ? 'primary' : 'secondary' }}">{{ $a['answer'] }}</span>
                    </td>
                </tr>
            @empty
                <tr><td colspan="3" class="text-muted">No answers were saved for this screening.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endif
@endsection