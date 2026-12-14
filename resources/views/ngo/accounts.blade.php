@extends('layouts.ngo', ['pageTitle' => 'Report Management', 'activePage' => 'accounts'])

@section('tabs')
<div class="mb-3 d-flex gap-2 no-print">
    <a href="{{ route('admin.accounts') }}" class="btn btn-light border border-dark rounded-pill px-4">Account Management</a>
    <a href="{{ route('admin.dashboard') }}" class="btn btn-link text-dark text-decoration-none px-4">Statistics</a>
</div>
@endsection

@section('content')
<form method="get" action="{{ route('admin.accounts') }}" class="row g-2 align-items-center mb-3">
    <div class="col-md-5">
        <input type="text" name="q" class="form-control rounded-pill" placeholder="Name or Child ID" value="{{ $q }}">
    </div>
    <div class="col-auto">
        <select name="role" class="form-select rounded-pill">
            <option value="">All roles</option>
            <option value="Parent" @selected($role === 'Parent')>Parent</option>
            <option value="Child" @selected($role === 'Child')>Child</option>
        </select>
    </div>
    <div class="col-auto"><button class="btn btn-danger rounded-pill px-4">Search</button></div>
    <div class="col-auto"><a href="{{ route('admin.accounts') }}" class="btn btn-outline-secondary rounded-pill">Reset</a></div>
</form>

<div class="card p-3">
    <p class="text-muted mb-2">
        Registered: <strong>{{ (int) $totalParents }}</strong> parent(s) and <strong>{{ (int) $totalChildren }}</strong> child(ren).
        Showing {{ count($accounts) }} result(s).
    </p>
    <table class="table align-middle mb-0">
        <thead>
            <tr>
                <th style="width:60px">#</th>
                <th>Name</th>
                <th>Role</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
        @forelse ($accounts as $i => $a)
            @php
                $isParent = ($a['acc_role'] === 'Parent');
                $link = route('admin.accounts.view', [
                    'type' => $isParent ? 'parent' : 'child',
                    'id'   => $a['acc_ref'],
                ]);
            @endphp
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>
                    <span style="display:inline-flex;width:34px;height:34px;border-radius:50%;align-items:center;justify-content:center;
                                 background:{{ $isParent ? '#f8c9d4' : '#cfe2ff' }};font-weight:600;margin-right:8px;">
                        {{ mb_substr((string) $a['acc_name'], 0, 1) }}
                    </span>
                    {{ $a['acc_name'] }}
                    @if (!$isParent)
                        <small class="text-muted">(ID {{ (int) $a['acc_child_id'] }})</small>
                    @endif
                </td>
                <td><span class="badge text-bg-{{ $isParent ? 'danger' : 'primary' }}">{{ $a['acc_role'] }}</span></td>
                <td><a class="btn btn-sm btn-outline-dark rounded-pill px-3" href="{{ $link }}">View</a></td>
            </tr>
        @empty
            <tr><td colspan="4" class="text-muted">No account found.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection