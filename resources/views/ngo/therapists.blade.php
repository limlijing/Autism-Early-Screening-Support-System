@extends('layouts.ngo', ['pageTitle' => 'Therapists & Progress', 'activePage' => 'therapists'])

@php
    $riskColours = ['Low' => 'success', 'Moderate' => 'warning', 'High' => 'danger'];
    $progressColours = [
        'Improving'       => 'success',
        'Stable'          => 'primary',
        'Needs Attention' => 'danger',
    ];
    $form = [
        'id'             => $editingTherapist ? (int) $editingTherapist['TherapistID'] : 0,
        'name'           => old('name', $editingTherapist['Tname'] ?? ''),
        'specialization' => old('specialization', $editingTherapist['Tspecialization'] ?? $specializations[0]),
        'email'          => old('email', $editingTherapist['Temail'] ?? ''),
        'phone'          => old('phone', $editingTherapist['Tphone'] ?? ''),
        'status'         => old('status', $editingTherapist['Tstatus'] ?? 'Active'),
    ];
@endphp

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h3 class="page-title mb-1">Therapists &amp; Progress</h3>
        <p class="text-muted small mb-0">Manage NGO therapists, assign autistic children, and monitor therapy progress.</p>
    </div>
    <div class="d-flex gap-2 no-print">
        <a href="{{ route('admin.therapists', ['tab' => 'therapists']) }}"
           class="btn {{ $tab === 'therapists' ? 'btn-danger' : 'btn-outline-secondary' }} rounded-pill px-4">
            Manage Therapists
        </a>
        <a href="{{ route('admin.therapists', ['tab' => 'assignments']) }}"
           class="btn {{ $tab === 'assignments' ? 'btn-danger' : 'btn-outline-secondary' }} rounded-pill px-4">
            Child Assignments &amp; Progress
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
                <div class="kpi-label">Assigned Children</div>
                <div class="stat-number">{{ $assignedChildrenCount }}</div>
                <div class="kpi-sub">Under therapist care</div>
            </div>
            <div class="kpi-icon kpi-icon-green">👧</div>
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
@else
    <!-- Assign Child to Therapist Form -->
    <div class="card p-4 mb-4" style="max-width:860px">
        <h5 class="mb-3">Assign Autistic Child to Therapist</h5>
        <form method="post" action="{{ route('admin.therapists.assign') }}" class="row g-3">
            @csrf
            <div class="col-md-6">
                <label class="form-label">Child</label>
                <select name="child_id" class="form-select" required>
                    <option value="">-- Select child --</option>
                    @foreach ($children as $c)
                        <option value="{{ (int) $c['ChildID'] }}" @selected((int) old('child_id') === (int) $c['ChildID'])>
                            #{{ (int) $c['ChildID'] }} {{ $c['Cname'] }} (Parent: {{ $c['Pname'] }})
                            @if (!empty($c['latest_risk']))
                                — {{ $c['latest_risk'] }} Risk
                            @endif
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Therapist</label>
                <select name="therapist_id" class="form-select" required>
                    <option value="">-- Select active therapist --</option>
                    @foreach ($activeTherapists as $t)
                        <option value="{{ (int) $t['TherapistID'] }}" @selected((int) old('therapist_id') === (int) $t['TherapistID'])>
                            {{ $t['Tname'] }} ({{ $t['Tspecialization'] }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-12">
                <label class="form-label">Assignment Note / Focus Area (optional)</label>
                <input type="text" name="assignment_note" class="form-control" maxlength="255"
                       placeholder="e.g. Focus on eye contact, communication cues, and daily routine adherence"
                       value="{{ old('assignment_note', '') }}">
            </div>
            <div class="col-12">
                <button class="btn btn-danger" @disabled(empty($activeTherapists) || empty($children))>
                    Assign Child
                </button>
                @if (empty($activeTherapists))
                    <small class="text-muted ms-2">Add an active therapist in the "Manage Therapists" tab first.</small>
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
                                      onsubmit="return confirm('Remove this assignment and its therapy progress logs?');">
                                    @csrf
                                    <input type="hidden" name="id" value="{{ (int) $a['AssignmentID'] }}">
                                    <input type="hidden" name="action" value="delete">
                                    <button class="btn btn-sm btn-outline-danger">Remove</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-muted">No child assignments found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection
