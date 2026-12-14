@extends('parent.layout', ['pageTitle' => 'BPPOKU Form', 'pageCss' => 'parent_oku.css', 'active' => 'oku', 'breadcrumb' => '<a href="' . route('parent.home') . '">Parent Home</a> / BPPOKU Form'])

@section('content')
<div class="title-row">
    <div>
        <h1>BPPOKU Form</h1>
        <p class="page-subtitle">Borang Permohonan Pendaftaran OKU (Pindaan 2019) &ndash; Bahagian A: Biodata Pemohon. One form for each child.</p>
    </div>
</div>

<div class="info-note">
    Information we already have (your child's profile and your own profile) is filled in for you.
    Please check it, add what is missing and save. You can come back and edit it at any time.
</div>

@forelse ($rows as $row)
    <div class="card profile-card">
        <div class="avatar">{{ \App\Services\ParentModeService::avatar($row->child) }}</div>

        <div class="profile-text">
            <h3>{{ $row->child->child_name }}</h3>
            <small>{{ \App\Services\ParentModeService::childInfo($row->child) }}</small>

            <div class="status-line">
                @if (!$row->application)
                    <span class="status status-new">Not filled yet</span>
                @elseif ($row->application->isCompleted())
                    <span class="status status-done">Completed</span>
                    <small>Last saved {{ $row->application->updated_at->diffForHumans() }}</small>
                @else
                    <span class="status status-draft">Draft &middot; {{ $row->percent }}%</span>
                    <small>Last saved {{ $row->application->updated_at->diffForHumans() }}</small>
                @endif
            </div>

            @if ($row->application)
                <div class="progress"><span style="width: {{ $row->percent }}%"></span></div>
            @endif
        </div>

        <div class="card-buttons">
            <a class="button button-small" href="{{ route('parent.oku.edit', $row->child->child_id) }}">
                {{ $row->application ? 'Edit' : 'Fill in' }}
            </a>
        </div>
    </div>
@empty
    <p class="empty-text">Add a child profile first, then you can fill in the BPPOKU form.
        <a href="{{ route('parent.child-profile.create') }}">Add Child</a></p>
@endforelse
@endsection
