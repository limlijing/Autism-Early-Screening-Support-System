{{-- Was routine/parent/requests.php --}}
@extends('parent.layout', ['pageTitle' => 'Change Requests', 'pageCss' => 'parent_requests.css', 'active' => 'routine', 'breadcrumb' => '<a href="' . route('parent.home') . '">Parent Home</a> / <a href="' . route('parent.routine') . '">Daily Routine</a> / Change Requests'])

@php($pm = \App\Services\ParentModeService::class)

@section('content')
<h1>Change Requests</h1>

<div class="tabs">
    <a class="tab {{ $tab === 'pending' ? 'active' : '' }}" href="{{ route('parent.routine.requests') }}">Pending ({{ $pending->count() }})</a>
    <a class="tab {{ $tab === 'history' ? 'active' : '' }}" href="{{ route('parent.routine.requests', ['tab' => 'history']) }}">History</a>
</div>

@if ($tab === 'pending')

    @if ($pending->isEmpty())
        <p class="empty-text">No pending requests. New ones from your child will appear here.</p>
    @endif

    <div class="request-grid">
        @foreach ($pending as $request)
            <div class="request-card {{ $pm::requestColor($request->request_type) }}">
                <span class="request-icon">{{ $pm::requestIcon($request->request_type) }}</span>
                <div>
                    <strong>{{ $pm::requestText($request) }}</strong>
                    <small>Requested at {{ \Illuminate\Support\Carbon::parse($request->request_date)->format('h:i A') }}</small>

                    <form method="post" action="{{ route('parent.routine.requests.answer') }}">
                        @csrf
                        <input type="hidden" name="id" value="{{ $request->request_id }}">
                        @if ($request->request_type === 'Change Activity')
                            <button class="button" name="decision" value="approve">Approve</button>
                            <button class="button button-light" name="decision" value="dismiss">Not Now</button>
                        @elseif ($request->request_type === 'Reward')
                            <button class="button" name="decision" value="seen">Give reward</button>
                        @else
                            <button class="button" name="decision" value="seen">Got it</button>
                        @endif
                    </form>
                </div>
            </div>
        @endforeach
    </div>

@else

    @if ($history->isEmpty())
        <p class="empty-text">No past requests yet.</p>
    @endif

    <div class="request-grid">
        @foreach ($history as $request)
            <div class="request-card {{ $pm::requestColor($request->request_type) }}">
                <span class="request-icon">{{ $pm::requestIcon($request->request_type) }}</span>
                <div>
                    <strong>{{ $pm::requestText($request) }}</strong>
                    <small>{{ \Illuminate\Support\Carbon::parse($request->request_date)->format('d M Y, h:i A') }} · {{ $request->request_status }}</small>
                </div>
            </div>
        @endforeach
    </div>

@endif
@endsection
