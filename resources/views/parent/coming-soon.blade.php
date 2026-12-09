{{-- Placeholder inside the Parent Mode layout for Routine-module pages that are not migrated to Laravel yet. --}}
@extends('parent.layout', ['pageCss' => 'parent_home.css', 'breadcrumb' => '<a href="' . route('parent.home') . '">Parent Home</a> / ' . e($pageTitle)])

@section('content')
<h1>{{ $pageTitle }}</h1>

<div class="banner">
    <div>
        <p class="banner-small-title">COMING SOON</p>
        <h2>This page is being moved to the new system.</h2>
        <p>It will be available here once the Daily Routine module is migrated to Laravel.</p>
    </div>
</div>
@endsection
