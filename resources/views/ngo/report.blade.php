@extends('layouts.ngo', ['pageTitle' => 'Reports', 'activePage' => 'reports'])

@section('content')
@foreach (session('form_errors', []) as $error)
    <div class="alert alert-danger">{{ $error }}</div>
@endforeach

<div class="card p-4 mb-4" style="max-width:820px">
    <h5>Generate a new report</h5>
    <form method="post" action="{{ route('admin.report.action') }}" class="row g-3">
        @csrf
        <input type="hidden" name="action" value="generate">
        <div class="col-md-6">
            <label class="form-label">Report type</label>
            <select name="type" class="form-select">
                @foreach ($reportTypes as $type)
                    <option value="{{ $type }}" @selected($form['type'] === $type)>{{ $type }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label">Format</label>
            <select name="format" class="form-select">
                <option value="PDF" @selected($form['format'] === 'PDF')>PDF</option>
                <option value="Excel" @selected($form['format'] === 'Excel')>Excel</option>
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label">From</label>
            <input type="date" name="start" class="form-control" value="{{ $form['start'] }}" required>
        </div>
        <div class="col-md-6">
            <label class="form-label">To</label>
            <input type="date" name="end" class="form-control" value="{{ $form['end'] }}" required>
        </div>
        <div class="col-12">
            <button class="btn btn-danger">Generate report</button>
        </div>
    </form>
</div>

<div class="card p-3">
    <h5>Reports you generated</h5>
    <table class="table align-middle mb-0">
        <thead>
            <tr>
                <th>ID</th>
                <th>Type</th>
                <th>Format</th>
                <th>Date range</th>
                <th>Generated</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
        @forelse ($reports as $r)
            <tr>
                <td>#{{ (int) $r['ReportID'] }}</td>
                <td>{{ $r['ReportType'] }}</td>
                <td><span class="badge text-bg-secondary">{{ $r['ReportFormat'] }}</span></td>
                <td>{{ $r['StartDate'] }} to {{ $r['EndDate'] }}</td>
                <td>{{ $r['GeneratedDateTime'] }}</td>
                <td class="d-flex gap-1">
                    <a class="btn btn-sm btn-outline-primary"
                       href="{{ route('admin.report.view', ['id' => (int) $r['ReportID']]) }}">View / PDF</a>
                    <a class="btn btn-sm btn-outline-success"
                       href="{{ route('admin.report.export', ['id' => (int) $r['ReportID']]) }}">Excel</a>
                    <form method="post" action="{{ route('admin.report.action') }}" onsubmit="return confirm('Delete this report record?');">
                        @csrf
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="{{ (int) $r['ReportID'] }}">
                        <button class="btn btn-sm btn-outline-danger">Delete</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-muted">You have not generated any report yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection