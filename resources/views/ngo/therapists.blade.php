@extends('layouts.ngo', ['pageTitle' => 'Therapists & Progress', 'activePage' => 'therapists'])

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
    $form = [
        'id'             => $editingTherapist ? (int) $editingTherapist['TherapistID'] : 0,
        'name'           => old('name', $editingTherapist['Tname'] ?? ''),
        'specialization' => old('specialization', $editingTherapist['Tspecialization'] ?? $specializations[0]),
        'email'          => old('email', $editingTherapist['Temail'] ?? ''),
        'phone'          => old('phone', $editingTherapist['Tphone'] ?? ''),
        'status'         => old('status', $editingTherapist['Tstatus'] ?? 'Active'),
    ];
    $defaultDate = now()->addDay()->format('Y-m-d');
    $formatTimeRange = static function (string $startDt, ?string $endTime): string {
        $startStr = date('h:i A', strtotime($startDt));
        if (!empty($endTime)) {
            $endStr = date('h:i A', strtotime(date('Y-m-d', strtotime($startDt)) . ' ' . $endTime));
            return $startStr . ' - ' . $endStr;
        }
        return $startStr;
    };
@endphp

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h3 class="page-title mb-1">Therapists &amp; Progress</h3>
        <p class="text-muted small mb-0">Manage NGO therapists, assign autistic children with their first therapy session, manage appointments, and monitor progress.</p>
    </div>
    <div class="d-flex flex-wrap gap-2 no-print">
        <a href="{{ route('admin.therapists', ['tab' => 'therapists']) }}"
           class="btn {{ $tab === 'therapists' ? 'btn-danger' : 'btn-outline-secondary' }} rounded-pill px-4">
            Manage Therapists
        </a>
        <a href="{{ route('admin.therapists', ['tab' => 'assignments']) }}"
           class="btn {{ $tab === 'assignments' ? 'btn-danger' : 'btn-outline-secondary' }} rounded-pill px-4">
            Child Assignments &amp; Progress
        </a>
        <a href="{{ route('admin.therapists', ['tab' => 'appointments']) }}"
           class="btn {{ $tab === 'appointments' ? 'btn-danger' : 'btn-outline-secondary' }} rounded-pill px-4">
            Therapy Appointments
        </a>
    </div>
</div>
@foreach (session('form_errors', []) as $error)
    <div class="alert alert-danger">{{ $error }}</div>
@endforeach

<!-- KPI Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card kpi-card">
            <div>
                <div class="kpi-label">Registered Therapists</div>
                <div class="stat-number">{{ $totalTherapists }}</div>
                <div class="kpi-sub">{{ count($activeTherapists) }} active</div>
            </div>
            <div class="kpi-icon kpi-icon-primary">🩺</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card kpi-card">
            <div>
                <div class="kpi-label">Active Assignments</div>
                <div class="stat-number">{{ $activeAssignments }}</div>
                <div class="kpi-sub">Ongoing therapy cases</div>
            </div>
            <div class="kpi-icon kpi-icon-blue">📋</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card kpi-card">
            <div>
                <div class="kpi-label">Scheduled Appointments</div>
                <div class="stat-number">{{ $scheduledAppointments }}</div>
                <div class="kpi-sub">Upcoming therapy sessions</div>
            </div>
            <div class="kpi-icon kpi-icon-green">📅</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card kpi-card">
            <div>
                <div class="kpi-label">Progress Logs</div>
                <div class="stat-number">{{ $totalProgressLogs }}</div>
                <div class="kpi-sub">Recorded sessions</div>
            </div>
            <div class="kpi-icon kpi-icon-amber">📈</div>
        </div>
    </div>
</div>

@if ($tab === 'therapists')
    <!-- Add / Edit Therapist Form -->
    <div class="card p-4 mb-4" style="max-width:860px">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0">{{ $form['id'] > 0 ? 'Edit Therapist' : 'Add New Therapist' }}</h5>
            @if ($form['id'] > 0)
                <a href="{{ route('admin.therapists') }}" class="btn btn-sm btn-outline-secondary">Cancel Edit</a>
            @endif
        </div>
        <form method="post" action="{{ route('admin.therapists.save') }}" class="row g-3">
            @csrf
            <input type="hidden" name="id" value="{{ $form['id'] }}">

            <div class="col-md-6">
                <label class="form-label">Therapist Name</label>
                <input type="text" name="name" class="form-control" maxlength="100" required
                       placeholder="e.g. Dr. Nurul Huda" value="{{ $form['name'] }}">
            </div>
            <div class="col-md-6">
                <label class="form-label">Specialization</label>
                <select name="specialization" class="form-select" required>
                    @foreach ($specializations as $spec)
                        <option value="{{ $spec }}" @selected($form['specialization'] === $spec)>{{ $spec }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-5">
                <label class="form-label">Email (optional)</label>
                <input type="email" name="email" class="form-control" maxlength="255"
                       placeholder="therapist@ngo.org" value="{{ $form['email'] }}">
            </div>
            <div class="col-md-4">
                <label class="form-label">Phone (optional)</label>
                <input type="text" name="phone" class="form-control" maxlength="20"
                       placeholder="012-3456789" value="{{ $form['phone'] }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="Active" @selected($form['status'] === 'Active')>Active</option>
                    <option value="Inactive" @selected($form['status'] === 'Inactive')>Inactive</option>
                </select>
            </div>
            <div class="col-12">
                <button class="btn btn-danger">{{ $form['id'] > 0 ? 'Save Changes' : 'Add Therapist' }}</button>
            </div>
        </form>
    </div>

    <!-- Therapists Table -->
    <div class="card p-3">
        <h5 class="mb-3">Registered Therapists</h5>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Name</th>
                        <th>Specialization</th>
                        <th>Contact</th>
                        <th>Active Children</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($therapists as $i => $t)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>
                            <strong>{{ $t['Tname'] }}</strong><br>
                            <small class="text-muted">Managed by {{ $t['Ausername'] }}</small>
                        </td>
                        <td>{{ $t['Tspecialization'] }}</td>
                        <td>
                            @if (!empty($t['Temail']))
                                <div>{{ $t['Temail'] }}</div>
                            @endif
                            @if (!empty($t['Tphone']))
                                <small class="text-muted">{{ $t['Tphone'] }}</small>
                            @endif
                            @if (empty($t['Temail']) && empty($t['Tphone']))
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td>
                            <a href="{{ route('admin.therapists', ['tab' => 'assignments', 'therapist_id' => (int) $t['TherapistID']]) }}"
                               class="badge text-bg-primary text-decoration-none">
                                {{ (int) $t['active_children'] }} assigned
                            </a>
                        </td>
                        <td>
                            <span class="badge text-bg-{{ $t['Tstatus'] === 'Active' ? 'success' : 'secondary' }}">
                                {{ $t['Tstatus'] }}
                            </span>
                        </td>
                        <td>
                            <div class="d-flex gap-1 flex-wrap">
                                <a href="{{ route('admin.therapists', ['edit' => (int) $t['TherapistID']]) }}"
                                   class="btn btn-sm btn-outline-dark">Edit</a>
                                <form method="post" action="{{ route('admin.therapists.action') }}" class="m-0">
                                    @csrf
                                    <input type="hidden" name="id" value="{{ (int) $t['TherapistID'] }}">
                                    <input type="hidden" name="action" value="toggle">
                                    <button class="btn btn-sm btn-outline-secondary">
                                        {{ $t['Tstatus'] === 'Active' ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </form>
                                <form method="post" action="{{ route('admin.therapists.action') }}" class="m-0"
                                      onsubmit="return confirm('Delete this therapist?');">
                                    @csrf
                                    <input type="hidden" name="id" value="{{ (int) $t['TherapistID'] }}">
                                    <input type="hidden" name="action" value="delete">
                                    <button class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-muted">No therapists added yet. Use the form above to add one.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

@elseif ($tab === 'assignments')
    <!-- Combined Child Assignment & First Therapy Appointment Form -->
    <div class="card p-4 mb-4">
        <div class="mb-3">
            <h5 class="mb-1">Assign Autistic Child &amp; Schedule First Therapy Appointment</h5>
            <p class="text-muted small mb-0">Assign a child to an active therapist and book their first therapy session in one step. Both the parent and therapist will be notified by email automatically.</p>
        </div>

        <form method="post" action="{{ route('admin.therapists.assign') }}">
            @csrf

            <!-- Section 1: Child & Therapist Information -->
            <div class="p-3 rounded-3 bg-light border mb-3">
                <div class="fw-semibold text-uppercase small text-muted mb-3">1. Child &amp; Therapist Information</div>
                <div class="row g-3">
                    <div class="col-md-5">
                        <label class="form-label">Select Child</label>
                        <select name="child_id" class="form-select" required>
                            <option value="">-- Select child --</option>
                            @foreach ($children as $c)
                                <option value="{{ (int) $c['ChildID'] }}" @selected((int) old('child_id') === (int) $c['ChildID'])>
                                    #{{ (int) $c['ChildID'] }} {{ $c['Cname'] }} (Parent: {{ $c['Pname'] }})
                                    &mdash; {{ !empty($c['latest_risk']) ? $c['latest_risk'] . ' Risk' : 'No Screening Yet' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Select Active Therapist</label>
                        <select name="therapist_id" id="assign-therapist-select" class="form-select" required>
                            <option value="">-- Select active therapist --</option>
                            @foreach ($activeTherapists as $t)
                                <option value="{{ (int) $t['TherapistID'] }}"
                                        data-spec="{{ $t['Tspecialization'] }}"
                                        @selected((int) old('therapist_id') === (int) $t['TherapistID'])>
                                    {{ $t['Tname'] }} ({{ $t['Tspecialization'] }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Assignment Date</label>
                        <input type="text" class="form-control bg-white" value="{{ now()->format('d M Y') }} (Auto)" readonly>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Assignment Note / Focus Area (optional)</label>
                        <input type="text" name="assignment_note" class="form-control" maxlength="255"
                               placeholder="e.g. Focus on eye contact, communication cues, and daily routine adherence"
                               value="{{ old('assignment_note', '') }}">
                    </div>
                </div>
            </div>

            <!-- Section 2: First Therapy Appointment -->
            <div class="p-3 rounded-3 bg-light border mb-3">
                <div class="fw-semibold text-uppercase small text-muted mb-3">2. First Therapy Appointment</div>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Appointment Date</label>
                        <input type="date" name="appointment_date" class="form-control" required
                               value="{{ old('appointment_date', $defaultDate) }}">
                    </div>
                    <div class="col-sm-6 col-md-4">
                        <label class="form-label">Start Time</label>
                        <input type="time" name="start_time" class="form-control" required
                               value="{{ old('start_time', '09:00') }}">
                    </div>
                    <div class="col-sm-6 col-md-4">
                        <label class="form-label">End Time</label>
                        <input type="time" name="end_time" class="form-control" required
                               value="{{ old('end_time', '10:00') }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Therapy Type</label>
                        <select name="therapy_type" id="assign-therapy-type" class="form-select" required>
                            @foreach ($specializations as $spec)
                                <option value="{{ $spec }}" @selected(old('therapy_type', $specializations[0]) === $spec)>{{ $spec }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Location / Online Meeting Link</label>
                        <input type="text" name="location" class="form-control" maxlength="255"
                               placeholder="e.g. NGO Therapy Room B or Google Meet link"
                               value="{{ old('location', '') }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Session Note (optional)</label>
                        <input type="text" name="appointment_note" class="form-control" maxlength="255"
                               placeholder="e.g. Initial assessment with parent present"
                               value="{{ old('appointment_note', '') }}">
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-3">
                <button class="btn btn-danger px-4" @disabled(empty($activeTherapists) || empty($children))>
                    Assign Child &amp; Schedule Appointment
                </button>
                @if (empty($activeTherapists))
                    <small class="text-muted">Add an active therapist in the "Manage Therapists" tab first.</small>
                @else
                    <small class="text-muted">Creates the assignment, schedules the first appointment, and emails both the parent and therapist.</small>
                @endif
            </div>
        </form>
    </div>

    <!-- Filter Assignments -->
    <form method="get" action="{{ route('admin.therapists') }}" class="row g-2 align-items-end mb-3">
        <input type="hidden" name="tab" value="assignments">
        <div class="col-auto">
            <label class="form-label mb-0">Therapist</label>
            <select name="therapist_id" class="form-select">
                <option value="0">All therapists</option>
                @foreach ($therapists as $t)
                    <option value="{{ (int) $t['TherapistID'] }}" @selected($filterTherapist === (int) $t['TherapistID'])>
                        {{ $t['Tname'] }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-auto">
            <label class="form-label mb-0">Status</label>
            <select name="status" class="form-select">
                <option value="">All</option>
                <option value="Active" @selected($filterStatus === 'Active')>Active</option>
                <option value="Completed" @selected($filterStatus === 'Completed')>Completed</option>
            </select>
        </div>
        <div class="col-auto"><button class="btn btn-outline-danger">Filter</button></div>
        <div class="col-auto"><a href="{{ route('admin.therapists', ['tab' => 'assignments']) }}" class="btn btn-outline-secondary">Reset</a></div>
    </form>

    <!-- Assignments Table -->
    <div class="card p-3">
        <h5 class="mb-3">Assigned Children &amp; Progress Overview</h5>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Child</th>
                        <th>Therapist</th>
                        <th>Latest Risk</th>
                        <th>Appointments</th>
                        <th>Progress Status</th>
                        <th>Assignment</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($assignments as $a)
                    <tr>
                        <td>
                            <strong>{{ $a['Cname'] }}</strong> <small class="text-muted">(ID {{ (int) $a['ChildID'] }})</small><br>
                            <small class="text-muted">Parent: {{ $a['Pname'] }}</small>
                            @if (!empty($a['AssignmentNote']))
                                <div class="small text-muted mt-1">{{ $a['AssignmentNote'] }}</div>
                            @endif
                        </td>
                        <td>
                            <strong>{{ $a['Tname'] }}</strong><br>
                            <small class="text-muted">{{ $a['Tspecialization'] }}</small>
                        </td>
                        <td>
                            @if (!empty($a['latest_risk']))
                                <span class="badge text-bg-{{ $riskColours[$a['latest_risk']] ?? 'secondary' }}">
                                    {{ $a['latest_risk'] }}
                                </span>
                            @else
                                <span class="text-muted">No screening</span>
                            @endif
                        </td>
                        <td>
                            @if (!empty($a['next_appointment_dt']))
                                <div class="small fw-semibold">{{ date('d M Y, h:i A', strtotime($a['next_appointment_dt'])) }}</div>
                            @endif
                            <a href="{{ route('admin.therapists', ['tab' => 'appointments', 'child_id' => (int) $a['ChildID']]) }}"
                               class="small text-decoration-none">
                                {{ (int) ($a['appointment_count'] ?? 0) }} session(s)
                            </a>
                        </td>
                        <td>
                            @if (!empty($a['latest_progress_status']))
                                <span class="badge text-bg-{{ $progressColours[$a['latest_progress_status']] ?? 'secondary' }}">
                                    {{ $a['latest_progress_status'] }}
                                </span><br>
                            @endif
                            <small class="text-muted">{{ (int) $a['progress_count'] }} log(s)</small>
                        </td>
                        <td>
                            <span class="badge text-bg-{{ $a['AssignmentStatus'] === 'Active' ? 'success' : 'secondary' }}">
                                {{ $a['AssignmentStatus'] }}
                            </span><br>
                            <small class="text-muted">{{ date('d M Y', strtotime($a['AssignedDate'])) }}</small>
                        </td>
                        <td>
                            <div class="d-flex gap-1 flex-wrap">
                                <a href="{{ route('admin.therapists.progress', (int) $a['AssignmentID']) }}"
                                   class="btn btn-sm btn-danger">Monitor Progress</a>
                                <form method="post" action="{{ route('admin.therapists.assignment.action') }}" class="m-0">
                                    @csrf
                                    <input type="hidden" name="id" value="{{ (int) $a['AssignmentID'] }}">
                                    <input type="hidden" name="action" value="{{ $a['AssignmentStatus'] === 'Active' ? 'complete' : 'reactivate' }}">
                                    <button class="btn btn-sm btn-outline-secondary">
                                        {{ $a['AssignmentStatus'] === 'Active' ? 'Mark Done' : 'Reactivate' }}
                                    </button>
                                </form>
                                <form method="post" action="{{ route('admin.therapists.assignment.action') }}" class="m-0"
                                      onsubmit="return confirm('Remove this assignment and its therapy appointments & progress logs?');">
                                    @csrf
                                    <input type="hidden" name="id" value="{{ (int) $a['AssignmentID'] }}">
                                    <input type="hidden" name="action" value="delete">
                                    <button class="btn btn-sm btn-outline-danger">Remove</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-muted">No child assignments found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <script>
        (function () {
            const therapistSelect = document.getElementById('assign-therapist-select');
            const typeSelect = document.getElementById('assign-therapy-type');
            if (!therapistSelect || !typeSelect) return;
            therapistSelect.addEventListener('change', function () {
                const selected = therapistSelect.options[therapistSelect.selectedIndex];
                const spec = selected ? selected.getAttribute('data-spec') : '';
                if (spec) {
                    for (const opt of typeSelect.options) {
                        if (opt.value === spec) {
                            typeSelect.value = spec;
                            break;
                        }
                    }
                }
            });
        })();
    </script>

@else
    <!-- Reschedule Existing Appointment Card (shown only when clicking Reschedule) -->
    @if ($reschedulingAppointment)
        @php
            $rsDate = old('appointment_date', date('Y-m-d', strtotime($reschedulingAppointment['AppointmentDateTime'])));
            $rsStart = old('start_time', date('H:i', strtotime($reschedulingAppointment['AppointmentDateTime'])));
            $rsEnd = old('end_time', !empty($reschedulingAppointment['EndTime'])
                ? substr((string) $reschedulingAppointment['EndTime'], 0, 5)
                : date('H:i', strtotime($reschedulingAppointment['AppointmentDateTime'] . ' +1 hour')));
            $rsType = old('therapy_type', $reschedulingAppointment['TherapyType'] ?: $reschedulingAppointment['Tspecialization']);
        @endphp
        <div class="card p-4 mb-4 border-danger">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h5 class="mb-0">Reschedule Therapy Appointment</h5>
                    <small class="text-muted">
                        Child: <strong>{{ $reschedulingAppointment['Cname'] }}</strong> &middot;
                        Therapist: <strong>{{ $reschedulingAppointment['Tname'] }}</strong>
                    </small>
                </div>
                <a href="{{ route('admin.therapists', ['tab' => 'appointments']) }}" class="btn btn-sm btn-outline-secondary">Cancel</a>
            </div>
            <form method="post" action="{{ route('admin.therapists.appointments.reschedule') }}" class="row g-3">
                @csrf
                <input type="hidden" name="appointment_id" value="{{ (int) $reschedulingAppointment['AppointmentID'] }}">

                <div class="col-md-4">
                    <label class="form-label">New Appointment Date</label>
                    <input type="date" name="appointment_date" class="form-control" required value="{{ $rsDate }}">
                </div>
                <div class="col-sm-6 col-md-4">
                    <label class="form-label">Start Time</label>
                    <input type="time" name="start_time" class="form-control" required value="{{ $rsStart }}">
                </div>
                <div class="col-sm-6 col-md-4">
                    <label class="form-label">End Time</label>
                    <input type="time" name="end_time" class="form-control" required value="{{ $rsEnd }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Therapy Type</label>
                    <select name="therapy_type" class="form-select" required>
                        @foreach ($specializations as $spec)
                            <option value="{{ $spec }}" @selected($rsType === $spec)>{{ $spec }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Location / Online Meeting Link</label>
                    <input type="text" name="location" class="form-control" maxlength="255"
                           value="{{ old('location', $reschedulingAppointment['Location'] ?? '') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Session Note (optional)</label>
                    <input type="text" name="appointment_note" class="form-control" maxlength="255"
                           value="{{ old('appointment_note', $reschedulingAppointment['AppointmentNote'] ?? '') }}">
                </div>
                <div class="col-12">
                    <button class="btn btn-danger">Save Reschedule &amp; Notify</button>
                    <small class="text-muted ms-2">Updated details will be emailed to both the parent and therapist.</small>
                </div>
            </form>
        </div>
    @endif

    <!-- Collapsible Follow-up Appointment Panel (for existing active assignments only) -->
    <div class="collapse {{ $showFollowUp ? 'show' : '' }} mb-4" id="followUpAppointmentPanel">
        <div class="card p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h5 class="mb-0">Schedule Follow-up Appointment</h5>
                    <small class="text-muted">Book a subsequent session for an existing active child&ndash;therapist assignment (initial sessions are created when assigning a child).</small>
                </div>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#followUpAppointmentPanel">Close</button>
            </div>
            <form method="post" action="{{ route('admin.therapists.appointments.store') }}" class="row g-3">
                @csrf
                <div class="col-md-6">
                    <label class="form-label">Existing Active Assignment</label>
                    <select name="assignment_id" class="form-select" required>
                        <option value="">-- Select active assignment --</option>
                        @foreach ($activeAssignmentOptions as $opt)
                            <option value="{{ (int) $opt['AssignmentID'] }}" @selected((int) old('assignment_id') === (int) $opt['AssignmentID'])>
                                {{ $opt['Cname'] }} &mdash; {{ $opt['Tname'] }} ({{ $opt['Tspecialization'] }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Therapy Type</label>
                    <select name="therapy_type" class="form-select" required>
                        @foreach ($specializations as $spec)
                            <option value="{{ $spec }}" @selected(old('therapy_type', $specializations[0]) === $spec)>{{ $spec }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Appointment Date</label>
                    <input type="date" name="appointment_date" class="form-control" required
                           value="{{ old('appointment_date', $defaultDate) }}">
                </div>
                <div class="col-sm-6 col-md-4">
                    <label class="form-label">Start Time</label>
                    <input type="time" name="start_time" class="form-control" required
                           value="{{ old('start_time', '09:00') }}">
                </div>
                <div class="col-sm-6 col-md-4">
                    <label class="form-label">End Time</label>
                    <input type="time" name="end_time" class="form-control" required
                           value="{{ old('end_time', '10:00') }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Location / Online Meeting Link</label>
                    <input type="text" name="location" class="form-control" maxlength="255"
                           placeholder="e.g. NGO Therapy Room B or Google Meet link"
                           value="{{ old('location', '') }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Session Note (optional)</label>
                    <input type="text" name="appointment_note" class="form-control" maxlength="255"
                           placeholder="e.g. Follow-up communication review"
                           value="{{ old('appointment_note', '') }}">
                </div>
                <div class="col-12">
                    <button class="btn btn-danger" @disabled(empty($activeAssignmentOptions))>
                        Schedule Follow-up &amp; Notify
                    </button>
                    @if (empty($activeAssignmentOptions))
                        <small class="text-muted ms-2">Assign a child in "Child Assignments &amp; Progress" first.</small>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Filter Existing Appointments -->
    <form method="get" action="{{ route('admin.therapists') }}" class="row g-2 align-items-end mb-3">
        <input type="hidden" name="tab" value="appointments">
        <div class="col-sm-6 col-md-auto">
            <label class="form-label mb-0">Therapist</label>
            <select name="therapist_id" class="form-select">
                <option value="0">All therapists</option>
                @foreach ($therapists as $t)
                    <option value="{{ (int) $t['TherapistID'] }}" @selected($filterTherapist === (int) $t['TherapistID'])>
                        {{ $t['Tname'] }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-sm-6 col-md-auto">
            <label class="form-label mb-0">Child</label>
            <select name="child_id" class="form-select">
                <option value="0">All children</option>
                @foreach ($children as $c)
                    <option value="{{ (int) $c['ChildID'] }}" @selected($filterChild === (int) $c['ChildID'])>
                        {{ $c['Cname'] }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-sm-6 col-md-auto">
            <label class="form-label mb-0">Date</label>
            <input type="date" name="app_date" class="form-control" value="{{ $filterAppDate }}">
        </div>
        <div class="col-sm-6 col-md-auto">
            <label class="form-label mb-0">Status</label>
            <select name="app_status" class="form-select">
                <option value="">All</option>
                <option value="Scheduled" @selected($filterAppStatus === 'Scheduled')>Scheduled</option>
                <option value="Completed" @selected($filterAppStatus === 'Completed')>Completed</option>
                <option value="Cancelled" @selected($filterAppStatus === 'Cancelled')>Cancelled</option>
            </select>
        </div>
        <div class="col-auto"><button class="btn btn-outline-danger">Filter</button></div>
        <div class="col-auto"><a href="{{ route('admin.therapists', ['tab' => 'appointments']) }}" class="btn btn-outline-secondary">Reset</a></div>
        <div class="col-auto ms-md-auto">
            <button type="button" class="btn btn-danger" data-bs-toggle="collapse" data-bs-target="#followUpAppointmentPanel"
                    @disabled(empty($activeAssignmentOptions))>
                + Schedule Follow-up Session
            </button>
        </div>
    </form>

    <!-- Existing Appointments & History Table -->
    <div class="card p-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h5 class="mb-0">Therapy Appointments &amp; History ({{ count($appointments) }})</h5>
                <small class="text-muted">Manage scheduled sessions, reschedule, mark completed, cancel, or review appointment history.</small>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Date &amp; Time</th>
                        <th>Child &amp; Parent</th>
                        <th>Therapist &amp; Type</th>
                        <th>Location &amp; Notes</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($appointments as $ap)
                    <tr>
                        <td>
                            <strong>{{ date('d M Y', strtotime($ap['AppointmentDateTime'])) }}</strong><br>
                            <small class="text-muted">{{ $formatTimeRange($ap['AppointmentDateTime'], $ap['EndTime'] ?? null) }}</small>
                        </td>
                        <td>
                            <strong>{{ $ap['Cname'] }}</strong> <small class="text-muted">(ID {{ (int) $ap['ChildID'] }})</small><br>
                            <small class="text-muted">Parent: {{ $ap['Pname'] }}</small>
                        </td>
                        <td>
                            <strong>{{ $ap['Tname'] }}</strong><br>
                            <small class="text-muted">{{ $ap['TherapyType'] ?: $ap['Tspecialization'] }}</small>
                        </td>
                        <td style="max-width:260px">
                            <div>{{ !empty($ap['Location']) ? $ap['Location'] : '-' }}</div>
                            @if (!empty($ap['AppointmentNote']))
                                <small class="text-muted">{{ $ap['AppointmentNote'] }}</small>
                            @endif
                        </td>
                        <td>
                            <span class="badge text-bg-{{ $appointmentColours[$ap['AppointmentStatus']] ?? 'secondary' }}">
                                {{ $ap['AppointmentStatus'] }}
                            </span><br>
                            <small class="text-muted">by {{ $ap['ScheduledByAusername'] }}</small>
                        </td>
                        <td>
                            <div class="d-flex gap-1 flex-wrap">
                                @if ($ap['AppointmentStatus'] !== 'Completed')
                                    <a href="{{ route('admin.therapists', ['tab' => 'appointments', 'reschedule' => (int) $ap['AppointmentID']]) }}"
                                       class="btn btn-sm btn-outline-primary">Reschedule</a>
                                @endif
                                @if ($ap['AppointmentStatus'] === 'Scheduled')
                                    <form method="post" action="{{ route('admin.therapists.appointments.action') }}" class="m-0">
                                        @csrf
                                        <input type="hidden" name="id" value="{{ (int) $ap['AppointmentID'] }}">
                                        <input type="hidden" name="action" value="complete">
                                        <button class="btn btn-sm btn-outline-success">Complete</button>
                                    </form>
                                    <form method="post" action="{{ route('admin.therapists.appointments.action') }}" class="m-0"
                                          onsubmit="return confirm('Cancel this therapy appointment and notify parent & therapist?');">
                                        @csrf
                                        <input type="hidden" name="id" value="{{ (int) $ap['AppointmentID'] }}">
                                        <input type="hidden" name="action" value="cancel">
                                        <button class="btn btn-sm btn-outline-warning">Cancel</button>
                                    </form>
                                @endif
                                <a href="{{ route('admin.therapists.progress', (int) $ap['AssignmentID']) }}"
                                   class="btn btn-sm btn-outline-dark">Progress</a>
                                <form method="post" action="{{ route('admin.therapists.appointments.action') }}" class="m-0"
                                      onsubmit="return confirm('Delete this appointment record?');">
                                    @csrf
                                    <input type="hidden" name="id" value="{{ (int) $ap['AppointmentID'] }}">
                                    <input type="hidden" name="action" value="delete">
                                    <button class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-muted">No therapy appointments found. Assign a child in "Child Assignments &amp; Progress" to schedule their first session.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection
