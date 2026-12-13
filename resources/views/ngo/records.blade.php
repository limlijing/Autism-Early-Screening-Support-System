@extends('layouts.ngo', ['pageTitle' => 'Screening Records', 'activePage' => 'records'])

@php
    $riskColours = ['Low' => 'success', 'Moderate' => 'warning', 'High' => 'danger'];
@endphp

@section('content')
<form method="get" action="{{ route('admin.records') }}" class="row g-2 align-items-end mb-4">
    <div class="col-auto">
        <label class="form-label mb-0">From</label>
        <input type="date" name="start" class="form-control" value="{{ $start }}">
    </div>
    <div class="col-auto">
        <label class="form-label mb-0">To</label>
        <input type="date" name="end" class="form-control" value="{{ $end }}">
    </div>
    <div class="col-auto">
        <label class="form-label mb-0">Risk level</label>
        <select name="risk" class="form-select">
            <option value="">All</option>
            @foreach (['Low', 'Moderate', 'High'] as $level)
                <option value="{{ $level }}" @selected($risk === $level)>{{ $level }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-auto"><button class="btn btn-danger">Filter</button></div>
    <div class="col-auto"><a href="{{ route('admin.records') }}" class="btn btn-outline-secondary">Reset</a></div>
</form>

<div class="card p-3">
    <p class="text-muted">{{ count($records) }} record(s) found.</p>
    <table class="table align-middle mb-0">
        <thead>
            <tr>
                <th>Screening ID</th>
                <th>Date</th>
                <th>Child</th>
                <th>Parent</th>
                <th>Score</th>
                <th>Risk level</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
        @forelse ($records as $r)
            <tr>
                <td>#{{ (int) $r['ScreeningID'] }}</td>
                <td>{{ $r['SscreeningDate'] }}</td>
                <td>{{ $r['Cname'] }}</td>
                <td>{{ $r['Pname'] }}</td>
                <td>{{ (int) $r['SRscore'] }} / 20</td>
                <td>
                    <span class="badge text-bg-{{ $riskColours[$r['SRriskLevel']] ?? 'secondary' }}">{{ $r['SRriskLevel'] }}</span>
                </td>
                <td class="d-flex gap-1">
                    <a class="btn btn-sm btn-outline-primary"
                       href="{{ route('admin.history', ['child_id' => (int) $r['ChildID'], 'screening_id' => (int) $r['ScreeningID']]) }}">View history</a>
                    <a class="btn btn-sm btn-outline-danger"
                       href="{{ route('admin.notes', ['screening_id' => (int) $r['ScreeningID']]) }}">Write note</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-muted">No screening data available for the selected criteria.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection