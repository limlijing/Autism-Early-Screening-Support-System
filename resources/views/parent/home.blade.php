{{-- Was routine/parent/home.php --}}
@extends('parent.layout', ['pageTitle' => 'Parent Home', 'pageCss' => 'parent_home.css', 'active' => 'home', 'breadcrumb' => 'Parent Home'])

@section('content')
<h1>Home</h1>

<div class="banner">
    <div>
        <p class="banner-small-title">PARENT HOME</p>
        <h2>Hello, {{ $parent->name }}! 👋</h2>
        <p>Let's help {{ $child?->child_name ?? 'your child' }} grow and thrive. Today: {{ $today['Completed'] }}/{{ $today['total'] }} activities done.</p>
    </div>
    <div class="banner-picture">@include('parent.partials.child-avatar', ['child' => $child])</div>
</div>

<div class="link-list">
    <!-- M-CHAT-R screening is not finished yet -->
    <a href="{{ route('parent.screening.start') }}">
        <span class="link-icon">📝</span>
        <span class="link-text"><strong>M-CHAT-R Screening</strong><small>Start or review an early screening</small></span>
        <span>›</span>
    </a>

    <a href="{{ route('parent.report') }}">
        <span class="link-icon">📊</span>
        <span class="link-text"><strong>Screening Report</strong><small>View your child's screening history and reports</small></span>
        <span>›</span>
    </a>

    <a href="{{ route('parent.routine') }}">
        <span class="link-icon">📅</span>
        <span class="link-text"><strong>Daily Routine Management</strong><small>Manage your child's routine</small></span>
        <span>›</span>
    </a>

    <a href="{{ $child ? route('parent.oku.edit', $child->child_id) : route('parent.oku') }}">
        <span class="link-icon">📋</span>
        <span class="link-text">
            <strong>BPPOKU Form <span class="oku-pill oku-pill-{{ $oku['class'] }}">{{ $oku['label'] }}</span></strong>
            <small>Borang Permohonan Pendaftaran OKU &ndash; Bahagian A. Your details are filled in for you.</small>
        </span>
        <span>›</span>
    </a>

    <a href="{{ route('parent.children') }}">
        <span class="link-icon">👧</span>
        <span class="link-text"><strong>Children Profile</strong><small>Add or update your children</small></span>
        <span>›</span>
    </a>
</div>
@endsection
