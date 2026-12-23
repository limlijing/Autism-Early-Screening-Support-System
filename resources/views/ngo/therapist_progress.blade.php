@extends('layouts.ngo', ['pageTitle' => 'Child Therapy Progress Monitoring', 'activePage' => 'therapists'])

@php
    $riskColours = ['Low' => 'success', 'Moderate' => 'warning', 'High' => 'danger'];
    $progressColours = [
        'Improving'       => 'success',
        'Stable'          => 'primary',
        'Needs Attention' => 'danger',
    ];
    $appointmentColours = [
        'Scheduled' => 'primary',
        'Completed' => 'success',
        'Cancelled' => 'secondary',
    ];
    $totalRoutine = $activityStats['Completed'] + $activityStats['In Progress'] + $activityStats['Skipped'];
@endphp

@section('content')
<a href="{{ route('admin.therapists', ['tab' => 'assignments']) }}" class="btn btn-outline-secondary btn-sm mb-3">
    &larr; Back to Child Assignments
</a>

@foreach (session('form_errors', []) as $error)
    <div class="alert alert-danger">{{ $error }}</div>
@endforeach

<!-- Assignment & Child Overview -->
<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card p-4 h-100">
            <h5 class="mb-3">Child &amp; Therapist Assignment</h5>
            <table class="table table-sm mb-0">
                <tr><th style="width:170px">Child Name</th><td><strong>{{ $record['Cname'] }}</strong> (ID #{{ (int) $record['ChildID'] }})</td></tr>
                <tr><th>Age / Gender</th><td>{{ $repo->ageText($record['Cdateofbirth'] ?? null) }} &middot; {{ $record['Cgender'] }}</td></tr>
                <tr><th>Parent</th><td>{{ $record['Pname'] }} <small class="text-muted">({{ $record['Pemail'] }})</small></td></tr>
                <tr><th>Assigned Therapist</th><td><strong>{{ $record['Tname'] }}</strong> ({{ $record['Tspecialization'] }})</td></tr>
                <tr><th>Status</th><td><span class="badge text-bg-{{ $record['AssignmentStatus'] === 'Active' ? 'success' : 'secondary' }}">{{ $record['AssignmentStatus'] }}</span></td></tr>
                <tr><th>Assigned Date</th><td>{{ $record['AssignedDate'] }} <small class="text-muted">by {{ $record['Ausername'] }}</small></td></tr>
                @if (!empty($record['AssignmentNote']))
                    <tr><th>Focus Note</th><td>{{ $record['AssignmentNote'] }}</td></tr>
                @endif
            </table>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card p-4 h-100">
            <h5 class="mb-3">Child Daily Routine &amp; Screening Summary</h5>
            <div class="row g-2 mb-3">
                <div class="col-4">
                    <div class="p-3 rounded-3 bg-light text-center">
                        <div class="small text-muted">Completed</div>
                        <div class="fs-4 fw-bold text-success">{{ $activityStats['Completed'] }}</div>
                    </div>
                </div>
                <div class="col-4">
                    <div class="p-3 rounded-3 bg-light text-center">
                        <div class="small text-muted">In Progress</div>
                        <div class="fs-4 fw-bold text-primary">{{ $activityStats['In Progress'] }}</div>
                    </div>
                </div>
                <div class="col-4">
                    <div class="p-3 rounded-3 bg-light text-center">
                        <div class="small text-muted">Skipped</div>
                        <div class="fs-4 fw-bold text-danger">{{ $activityStats['Skipped'] }}</div>
                    </div>
                </div>
            </div>

            <h6 class="mt-2">M-CHAT-R Screening History ({{ count($screenings) }})</h6>
            @if (empty($screenings))
                <p class="text-muted small mb-0">No M-CHAT-R screenings completed yet.</p>
            @else
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Score</th>
                            <th>Risk Level</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach (array_slice($screenings, 0, 5) as $s)
                        <tr>
                            <td>{{ $s['SscreeningDate'] }}</td>
                            <td>{{ (int) $s['SRscore'] }} / 20</td>
                            <td><span class="badge text-bg-{{ $riskColours[$s['SRriskLevel']] ?? 'secondary' }}">{{ $s['SRriskLevel'] }}</span></td>
                            <td>
                                <a href="{{ route('admin.history', ['child_id' => (int) $record['ChildID'], 'screening_id' => (int) $s['ScreeningID']]) }}"
                                   class="btn btn-sm btn-outline-dark">View</a>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>
</div>

<!-- Scheduled Therapy Appointments for this Assignment -->
<div class="card p-3 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h5 class="mb-0">Appointment History ({{ count($childAppointments) }})</h5>
        <a href="{{ route('admin.therapists', ['tab' => 'appointments', 'follow_up' => 1]) }}" class="btn btn-sm btn-outline-danger">
            + Schedule Follow-up Session
        </a>
    </div>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead>
                <tr>
                    <th>Date &amp; Time</th>
                    <th>Therapy Type</th>
                    <th>Location</th>
                    <th>Status</th>
                    <th>Notes</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            @forelse ($childAppointments as $ap)
                @php
                    $apStart = date('d M Y, h:i A', strtotime($ap['AppointmentDateTime']));
                    $apRange = !empty($ap['EndTime'])
                        ? $apStart . ' - ' . date('h:i A', strtotime(date('Y-m-d', strtotime($ap['AppointmentDateTime'])) . ' ' . $ap['EndTime']))
                        : $apStart;
                @endphp
                <tr>
                    <td><strong>{{ $apRange }}</strong></td>
                    <td>{{ $ap['TherapyType'] ?: $record['Tspecialization'] }}</td>
                    <td>{{ !empty($ap['Location']) ? $ap['Location'] : '-' }}</td>
                    <td>
                        <span class="badge text-bg-{{ $appointmentColours[$ap['AppointmentStatus']] ?? 'secondary' }}">
                            {{ $ap['AppointmentStatus'] }}
                        </span>
                    </td>
                    <td>{{ !empty($ap['AppointmentNote']) ? $ap['AppointmentNote'] : '-' }}</td>
                    <td>
                        @if ($ap['AppointmentStatus'] !== 'Completed')
                            <a href="{{ route('admin.therapists', ['tab' => 'appointments', 'reschedule' => (int) $ap['AppointmentID']]) }}"
                               class="btn btn-sm btn-outline-primary">Reschedule</a>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-muted">No therapy appointments recorded for this assignment yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Add Therapy Progress Update Form -->
<div class="card p-4 mb-4" style="max-width:860px">
    <h5 class="mb-3">Record Therapy Progress Update</h5>
    <form method="post" action="{{ route('admin.therapists.progress.store', (int) $record['AssignmentID']) }}" class="row g-3">
        @csrf
        <div class="col-md-4">
            <label class="form-label">Session Date</label>
            <input type="date" name="session_date" class="form-control" required
                   value="{{ old('session_date', date('Y-m-d')) }}">
        </div>
        <div class="col-md-4">
            <label class="form-label">Progress Status</label>
            <select name="progress_status" class="form-select" required>
                @foreach ($progressStatuses as $st)
                    <option value="{{ $st }}" @selected(old('progress_status', 'Improving') === $st)>{{ $st }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12">
            <label class="form-label">Progress Observation &amp; Therapist Notes</label>
            <textarea name="progress_note" rows="4" maxlength="2000" class="form-control" required
                      placeholder="Describe communication progress, behaviour observations, and recommended next steps...">{{ old('progress_note', '') }}</textarea>
        </div>
        <div class="col-12">
            <button class="btn btn-danger">Save Progress Log</button>
        </div>
    </form>
</div>

<!-- Therapy Progress Timeline -->
<div class="card p-3">
    <h5 class="mb-3">Therapy Progress History ({{ count($progressLogs) }})</h5>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Session Date</th>
                    <th>Status</th>
                    <th>Observation / Notes</th>
                    <th>Recorded By</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            @forelse ($progressLogs as $log)
                <tr>
                    <td>{{ $log['SessionDate'] }}</td>
                    <td>
                        <span class="badge text-bg-{{ $progressColours[$log['ProgressStatus']] ?? 'secondary' }}">
                            {{ $log['ProgressStatus'] }}
                        </span>
                    </td>
                    <td style="max-width:460px">{!! nl2br(e($log['ProgressNote'])) !!}</td>
                    <td>
                        {{ $log['RecordedByAusername'] }}<br>
                        <small class="text-muted">{{ $log['UpdatedDateTime'] }}</small>
                    </td>
                    <td>
                        <form method="post" action="{{ route('admin.therapists.progress.store', (int) $record['AssignmentID']) }}"
                              onsubmit="return confirm('Delete this progress log?');" class="m-0">
                            @csrf
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="progress_id" value="{{ (int) $log['TherapyProgressID'] }}">
                            <button class="btn btn-sm btn-outline-danger">Delete</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-muted">No therapy progress logs recorded yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
