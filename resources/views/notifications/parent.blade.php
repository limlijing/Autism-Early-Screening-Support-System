@extends('parent.layout', [
    'pageTitle' => 'Notifications',
    'pageCss' => 'screening.css',
    'active' => 'notifications',
    'breadcrumb' => 'Parent Mode &gt; <span>Notifications</span>',
])

@section('content')
<div class="page-header">
    <div>
        <h1>Notifications ({{ $unreadCount }} Unread)</h1>
        <p>Stay updated with your child's screening results and alerts.</p>
    </div>
    @if ($unreadCount > 0)
        <form method="POST" action="{{ route('parent.notifications.read-all') }}">
            @csrf
            <button type="submit" class="btn btn-outline">Mark All as Read</button>
        </form>
    @endif
</div>

@if ($notifications->isEmpty())
    <div class="card">
        <p style="color: var(--text-muted);">No notifications available.</p>
    </div>
@else
    @foreach ($notifications as $notif)
        @php $isUnread = is_null($notif->read_at); @endphp
        <div class="notif-card {{ $isUnread ? 'unread' : '' }}">
            <div>
                <p style="font-weight: 600; margin-bottom: 4px;">
                    @if ($isUnread)
                        <span class="risk-pill risk-high" style="margin-right: 6px; margin-bottom: 0;">NEW</span>
                    @endif
                    {{ $notif->message }}
                </p>
                <small style="color: var(--text-muted);">
                    {{ $notif->created_at?->format('d M Y, h:i A') }}
                </small>
            </div>

            <div class="notif-actions">
                @if ($isUnread)
                    <form method="POST" action="{{ route('parent.notifications.read', ['notification' => $notif->notification_id]) }}">
                        @csrf
                        <button type="submit" class="btn btn-primary">Mark as Read</button>
                    </form>
                @endif

                <form method="POST" action="{{ route('parent.notifications.destroy', ['notification' => $notif->notification_id]) }}"
                      onsubmit="return confirm('Delete this notification?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger-outline">Delete</button>
                </form>
            </div>
        </div>
    @endforeach
@endif

<div style="margin-top: 20px;">
    <a href="{{ route('parent.screening.start') }}" class="btn btn-outline">Back to Screening</a>
</div>
@endsection