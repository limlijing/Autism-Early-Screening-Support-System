@extends('layouts.ngo', ['pageTitle' => 'Report Management', 'activePage' => 'accounts'])

@php
    $riskColours = ['Low' => 'success', 'Moderate' => 'warning', 'High' => 'danger'];
@endphp

@section('tabs')
<div class="mb-3 d-flex gap-2 no-print">
    <a href="{{ route('admin.accounts') }}" class="btn btn-light border border-dark rounded-pill px-4">Account Management</a>
    <a href="{{ route('admin.dashboard') }}" class="btn btn-link text-dark text-decoration-none px-4">Statistics</a>
</div>
@endsection

@section('content')
<a href="{{ route('admin.accounts') }}" class="btn btn-outline-secondary btn-sm mb-3">&larr; Back to accounts</a>

@if ($parent)
    <div class="card p-4 mb-4" style="max-width:820px">
        <h5>Parent account <span class="badge text-bg-danger">Parent</span></h5>
        <table class="table table-sm mb-0">
            <tr><th style="width:200px">Name</th><td>{{ $parent['Pname'] }}</td></tr>
            <tr><th>Email</th><td>{{ $parent['Pemail'] }}</td></tr>
            <tr><th>Email verified</th><td>{{ !empty($parent['Pemailverified']) ? 'Yes' : 'No' }}</td></tr>
            <tr><th>Number of children</th><td>{{ count($children) }}</td></tr>
        </table>
    </div>

    <div class="card p-3">
        <h6>Children of this parent</h6>
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Child ID</th>
                    <th>Name</th>
                    <th>Age</th>
                    <th>Gender</th>
                    <th>Screenings</th>
                    <th>Latest risk</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            @forelse ($children as $c)
                <tr>
                    <td>{{ (int) $c['ChildID'] }}</td>
                    <td>{{ $c['Cname'] }}</td>
                    <td>{{ $repo->ageText($c['Cdateofbirth'] ?? null) }}</td>
                    <td>{{ $c['Cgender'] }}</td>
                    <td>{{ (int) $c['screenings'] }}</td>
                    <td>
                        @if (!empty($c['latest_risk']))
                            <span class="badge text-bg-{{ $riskColours[$c['latest_risk']] ?? 'secondary' }}">{{ $c['latest_risk'] }}</span>
                        @else
                            <span class="text-muted">-</span>
                        @endif
                    </td>
                    <td>
                        <a class="btn btn-sm btn-outline-dark rounded-pill"
                           href="{{ route('admin.accounts.view', ['type' => 'child', 'id' => (int) $c['ChildID']]) }}">View</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-muted">No child registered.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@else
    <div class="card p-4 mb-4" style="max-width:820px">
        <h5>Child profile <span class="badge text-bg-primary">Child</span></h5>
        <table class="table table-sm mb-3">
            <tr><th style="width:200px">Child ID</th><td>{{ (int) $child['ChildID'] }}</td></tr>
            <tr><th>Name</th><td>{{ $child['Cname'] }}</td></tr>
            <tr>
                <th>Date of birth</th>
                <td>{{ ($child['Cdateofbirth'] ?? '') ?: '-' }} ({{ $repo->ageText($child['Cdateofbirth'] ?? null) }})</td>
            </tr>
            <tr><th>Gender</th><td>{{ ($child['Cgender'] ?? '') ?: '-' }}</td></tr>
            <tr><th>MyKid</th><td>{{ $repo->maskMykad($child['CMykad'] ?? '') }}</td></tr>
            <tr>
                <th>Parent</th>
                <td>
                    <a href="{{ route('admin.accounts.view', ['type' => 'parent', 'id' => $child['Pemail']]) }}">{{ $child['Pname'] }}</a>
                    <small class="text-muted">({{ $child['Pemail'] }})</small>
                </td>
            </tr>
            <tr><th>Screenings completed</th><td>{{ (int) $child['screenings'] }}</td></tr>
            <tr>
                <th>Latest result</th>
                <td>
                    @if (!empty($latest))
                        <span class="badge text-bg-{{ $riskColours[$latest['SRriskLevel']] ?? 'secondary' }}">{{ $latest['SRriskLevel'] }}</span>
                        score {{ (int) $latest['SRscore'] }} / 20 on {{ $latest['SscreeningDate'] }}
                    @else
                        <span class="text-muted">No screening yet</span>
                    @endif
                </td>
            </tr>
        </table>
        <div class="d-flex gap-2">
            <a class="btn btn-outline-primary" href="{{ route('admin.history', ['child_id' => (int) $child['ChildID']]) }}">Screening history</a>
            @if (!empty($latest))
                <a class="btn btn-danger" href="{{ route('admin.notes', ['screening_id' => (int) $latest['ScreeningID']]) }}">Write recommendation note</a>
            @endif
        </div>
    </div>
@endif
@endsection