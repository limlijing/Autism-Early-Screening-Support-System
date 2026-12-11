{{-- Was routine/parent/children.php --}}
@extends('parent.layout', ['pageTitle' => 'My Children', 'pageCss' => 'parent_children.css', 'active' => 'children', 'breadcrumb' => '<a href="' . route('parent.home') . '">Parent Home</a> / My Children'])

@section('content')
<div class="title-row">
    <div>
        <h1>My Children</h1>
        <p class="page-subtitle">Manage your children's profiles.</p>
    </div>
    <a class="button" href="{{ route('parent.child-profile.create') }}">+ Add Child</a>
</div>

@foreach ($children as $child)
    <div class="card profile-card">
        <div class="avatar">{{ \App\Services\ParentModeService::avatar($child) }}</div>

        <div class="profile-text">
            <h3>
                {{ $child->child_name }}
                @if ($child->child_id === $activeChild?->child_id)
                    <span class="badge">Active</span>
                @endif
            </h3>
            <small>{{ \App\Services\ParentModeService::childInfo($child) }} · {{ $child->gender }}</small>
            @if ($child->mykad_number)
                <br><small>MyKad ••••••••{{ substr($child->mykad_number, -4) }}</small>
            @endif
        </div>

        <div class="card-buttons">
            @if ($child->child_id !== $activeChild?->child_id)
                <form method="post" action="{{ route('parent.children.action') }}">
                    @csrf
                    <input type="hidden" name="action" value="activate">
                    <input type="hidden" name="id" value="{{ $child->child_id }}">
                    <button class="button button-outline button-small">Set active</button>
                </form>
            @endif

            <a class="button button-outline button-small" href="{{ route('parent.children.edit', $child->child_id) }}">Edit</a>

            <form method="post" action="{{ route('parent.children.action') }}" onsubmit="return confirm('Remove this child and all of their routines and requests?')">
                @csrf
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="{{ $child->child_id }}">
                <button class="button button-light button-small">Remove</button>
            </form>
        </div>
    </div>
@endforeach
@endsection
