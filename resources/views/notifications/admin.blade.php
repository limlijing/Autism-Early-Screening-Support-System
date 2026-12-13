<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Screening Notifications | Early Support</title>
    <link rel="stylesheet" href="{{ asset('aess/routine/css/screening.css') }}">
</head>
<body>
    <header class="topbar">
        <a href="{{ route('admin.dashboard') }}" class="brand">
            <div class="brand-icon">ES</div>
            <div class="brand-text">
                <strong>Early Support</strong>
                <span>ADMIN MODE • SCREENING ALERTS</span>
            </div>
        </a>
        <nav class="topbar-nav">
            <a href="{{ route('admin.dashboard') }}">Dashboard</a>
            <a href="{{ route('admin.notifications') }}" class="active notif-bell">
                🔔@if ($unreadCount > 0)<span class="notif-badge">{{ $unreadCount }}</span>@endif
            </a>
        </nav>
    </header>

    <main class="page-container">
        <div class="breadcrumb">Admin Mode &gt; <span>Notifications</span></div>

        <div class="page-header">
            <div>
                <h1>Screening Notifications</h1>
                <p>Monitor parent M-CHAT-R screening submissions and high-risk alerts.</p>
            </div>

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
                <h3 style="margin-bottom:6px;">No notifications yet</h3>
                <p style="color: var(--text-muted); font-size: 14px;">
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
                    <div class="card" style="display:flex; justify-content:space-between; align-items:center; gap:16px; flex-wrap:wrap; border-left: 4px solid {{ $isHighRisk ? '#ef4444' : ($isUnread ? 'var(--primary)' : '#e5e7eb') }}; opacity: {{ $isUnread ? '1' : '0.78' }};">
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
    </main>
</body>
</html>