@extends('layouts.ngo', ['activePage' => 'notifications', 'pageTitle' => 'Screening Notifications'])

@section('content')
<link rel="stylesheet" href="{{ asset('aess/routine/css/screening.css') }}">

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <p class="text-muted mb-0">Monitor parent M-CHAT-R screening submissions and high-risk alerts.</p>

    <div style="display:flex; gap:10px; flex-wrap:wrap;">
        <a href="{{ route('admin.notifications') }}" class="btn {{ $filter === 'all' ? 'btn-primary' : 'btn-outline' }}">All</a>
        <a href="{{ route('admin.notifications', ['filter' => 'unread']) }}" class="btn {{ $filter === 'unread' ? 'btn-primary' : 'btn-outline' }}">
            Unread ({{ $unreadCount }})
        </a>
        @if ($unreadCount > 0)
            <form method="POST" action="{{ route('admin.notifications.read-all') }}" style="margin:0;">
                @csrf
                <button type="submit" class="btn btn-outline">Mark All Read</button>
            </form>
        @endif
    </div>
</div>

@if ($notifications->isEmpty())
    <div class="card" style="text-align:center; padding: 36px 20px;">
        <h5 style="margin-bottom:6px;">No notifications yet</h5>
        <p style="color: var(--text-muted); font-size: 14px; margin:0;">
            {{ $filter === 'unread' ? 'You have read all incoming screening alerts.' : 'Alerts will appear here when parents complete an M-CHAT-R screening.' }}
        </p>
    </div>
@else
    <div style="display:flex; flex-direction:column; gap:12px;">
        @foreach ($notifications as $item)
            @php
                $isUnread = is_null($item->read_at);
                $isHighRisk = ($item->notification_type === 'HighRiskAlert') || stripos($item->message, 'High Risk') !== false;
            @endphp
            <div class="card" style="display:flex; flex-direction:row; justify-content:space-between; align-items:center; gap:16px; flex-wrap:wrap; padding:16px 20px; border-left: 4px solid {{ $isHighRisk ? '#ef4444' : ($isUnread ? 'var(--primary)' : '#e5e7eb') }}; opacity: {{ $isUnread ? '1' : '0.78' }};">
                <div>
                    <div style="display:flex; align-items:center; gap:8px; margin-bottom:6px;">
                        @if ($isHighRisk)
                            <span class="risk-pill risk-high">High Risk Alert</span>
                        @else
                            <span class="risk-pill risk-moderate">Screening Update</span>
                        @endif

                        @if ($isUnread)
                            <span style="font-size:12px; font-weight:600; color:var(--primary);">• New</span>
                        @endif
                    </div>

                    <p style="font-size:15px; font-weight: {{ $isUnread ? '600' : '400' }}; margin-bottom:4px;">
                        {{ $item->message }}
                    </p>
                    <small style="color: var(--text-muted);">
                        {{ $item->created_at?->format('d M Y, h:i A') }}
                    </small>
                </div>

                @if ($isUnread)
                    <form method="POST" action="{{ route('admin.notifications.read', ['notification' => $item->notification_id]) }}" style="margin:0;">
                        @csrf
                        <button type="submit" class="btn btn-outline">Mark as Read</button>
                    </form>
                @endif
            </div>
        @endforeach
    </div>
@endif
@endsection