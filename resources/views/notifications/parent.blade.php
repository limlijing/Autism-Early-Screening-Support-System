@extends('parent.layout', [
    'pageTitle' => 'Notifications',
    'pageCss' => 'screening.css',
    'active' => 'notifications',
    'breadcrumb' => 'Parent Mode &gt; <span>Notifications</span>',
])

@section('content')
<div class="page-header">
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
        <p>Stay updated with your child's screening results, therapist updates, and appointment alerts.</p>
    </div>
    @if ($unreadCount > 0)
        <form method="POST" action="{{ route('parent.notifications.read-all') }}">
            @csrf
            <button type="submit" class="btn btn-outline">Mark All as Read</button>
        </form>
    @endif
</div>

<form method="GET" action="{{ route('parent.notifications') }}"
      style="display: flex; flex-wrap: wrap; gap: 12px; align-items: center; margin-bottom: 18px;">
    <label style="display: flex; align-items: center; gap: 6px; font-weight: 500;">
        Type:
        <select name="type" onchange="this.form.submit()" class="btn btn-outline" style="padding: 6px 10px;">
            <option value="all" {{ ($type ?? 'all') === 'all' ? 'selected' : '' }}>All</option>
            <option value="screening" {{ ($type ?? 'all') === 'screening' ? 'selected' : '' }}>Screening</option>
            <option value="appointment" {{ ($type ?? 'all') === 'appointment' ? 'selected' : '' }}>Appointment</option>
            <option value="therapist" {{ ($type ?? 'all') === 'therapist' ? 'selected' : '' }}>Therapist</option>
        </select>
    </label>

    <label style="display: flex; align-items: center; gap: 6px; font-weight: 500;">
        Status:
        <select name="status" onchange="this.form.submit()" class="btn btn-outline" style="padding: 6px 10px;">
            <option value="all" {{ ($status ?? 'all') === 'all' ? 'selected' : '' }}>All</option>
            <option value="unread" {{ ($status ?? 'all') === 'unread' ? 'selected' : '' }}>Unread</option>
            <option value="read" {{ ($status ?? 'all') === 'read' ? 'selected' : '' }}>Read</option>
        </select>
    </label>

    <label style="display: flex; align-items: center; gap: 6px; font-weight: 500;">
        Sort by Date:
        <select name="sort" onchange="this.form.submit()" class="btn btn-outline" style="padding: 6px 10px;">
            <option value="newest" {{ ($sort ?? 'newest') === 'newest' ? 'selected' : '' }}>Newest First</option>
            <option value="oldest" {{ ($sort ?? 'newest') === 'oldest' ? 'selected' : '' }}>Oldest First</option>
        </select>
    </label>

    @if (($type ?? 'all') !== 'all' || ($status ?? 'all') !== 'all' || ($sort ?? 'newest') !== 'newest')
        <a href="{{ route('parent.notifications') }}" class="btn btn-outline" style="padding: 6px 12px;">Reset</a>
    @endif
</form>


@if ($notifications->isEmpty())
    <div class="card">
        <p style="color: var(--text-muted);">No notifications found for the selected filter.</p>
    </div>
@else
    @foreach ($notifications as $notif)
        @php $isUnread = !($notif->is_read ?? false); @endphp
        <div class="notif-card {{ $isUnread ? 'unread' : '' }}">
            <div>
                <p style="font-weight: 600; margin-bottom: 4px;">
                    @if ($isUnread)
                        <span class="risk-pill risk-high" style="margin-right: 6px; margin-bottom: 0;">NEW</span>
                    @endif
                    {{ $notif->NotificationMessage }}
                </p>
                <small style="color: var(--text-muted);">
                    {{ $notif->NotificationDate?->format('d M Y, h:i A') }}
                </small>
            </div>

            <div class="notif-actions">
                @if ($isUnread)
                    <form method="POST" action="{{ route('parent.notifications.read', ['notification' => $notif->NotificationID]) }}">
                        @csrf
                        <button type="submit" class="btn btn-primary">Mark as Read</button>
                    </form>
                @endif

                <form method="POST" action="{{ route('parent.notifications.destroy', ['notification' => $notif->NotificationID]) }}"
                      onsubmit="return confirm('Delete this notification?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger-outline">Delete</button>
                </form>
            </div>
        </div>
    @endforeach
@endif
@endsection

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
        @php $isUnread = !($notif->is_read ?? false); @endphp
        <div class="notif-card {{ $isUnread ? 'unread' : '' }}">
            <div>
                <p style="font-weight: 600; margin-bottom: 4px;">
                    @if ($isUnread)
                        <span class="risk-pill risk-high" style="margin-right: 6px; margin-bottom: 0;">NEW</span>
                    @endif
                    {{ $notif->NotificationMessage }}
                </p>
                <small style="color: var(--text-muted);">
                    {{ $notif->NotificationDate?->format('d M Y, h:i A') }}
                </small>
            </div>

            <div class="notif-actions">
                @if ($isUnread)
                    <form method="POST" action="{{ route('parent.notifications.read', ['notification' => $notif->NotificationID]) }}">
                        @csrf
                        <button type="submit" class="btn btn-primary">Mark as Read</button>
                    </form>
                @endif

                <form method="POST" action="{{ route('parent.notifications.destroy', ['notification' => $notif->NotificationID]) }}"
                      onsubmit="return confirm('Delete this notification?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger-outline">Delete</button>
                </form>
            </div>
        </div>
    @endforeach
@endif
@endsection