@extends('layouts.ngo')

@section('title', 'Notifications | AESS NGO Mode')

@section('content')
@php
    $items = collect($notifications ?? [])->map(function ($n) {
        $type = $n->notification_type ?? 'SystemUpdate';
        $category = match (true) {
            $type === 'HighRiskAlert' => 'high_risk',
            $type === 'ScreeningResult' => 'screening',
            default => 'system',
        };

        $title = match ($type) {
            'HighRiskAlert' => 'New High Risk Screening Case',
            'ScreeningResult' => 'Screening Result Submitted',
            default => preg_replace('/(?<!^)([A-Z])/', ' $1', $type),
        };

        $createdAt = isset($n->NotificationDate) ? \Carbon\Carbon::parse($n->NotificationDate) : now();
        $id = $n->NotificationID;

        $caseParams = array_filter([
            'child_id' => $n->child_id ?? null,
            'screening_id' => $n->screening_id ?? null,
        ]);
        $caseUrl = !empty($caseParams)
            ? route('admin.history', $caseParams)
            : route('admin.records');

        return [
            'id' => $id,
            'category' => $category,
            'title' => $title,
            'message' => $n->NotificationMessage,
            'time' => $createdAt->isToday() ? $createdAt->format('g:i A') : $createdAt->format('d M, g:i A'),
            'full_time' => ($createdAt->isToday() ? 'Today, ' : $createdAt->format('d M Y, ')) . $createdAt->format('g:i A'),
            'unread' => !($n->is_read ?? false),
            'child_name' => $n->child_name ?? null,
            'screening_date' => $createdAt->format('j M Y, g:i A'),
            'risk_level' => $n->risk_level ?? null,
            'detail_note' => isset($n->score)
                ? "The M-CHAT-R screening result scored {$n->score}/20 ({$n->risk_level}). {$n->NotificationMessage}"
                : $n->NotificationMessage,
            'case_url' => $caseUrl,
            'read_url' => route('admin.notifications.read', $id),
            'delete_url' => route('admin.notifications.destroy', $id),
        ];
    });
@endphp

<style>
    .ngo-notif-wrap { padding: 4px 2px 28px; color: #1e293b; }
    .ngo-breadcrumb { font-size: 0.78rem; color: #64748b; margin-bottom: 4px; }
    .ngo-breadcrumb strong { color: #2563eb; font-weight: 600; }
    .ngo-page-title { font-size: 1.75rem; font-weight: 800; color: #172554; margin: 0 0 2px; }
    .ngo-page-sub { font-size: 0.88rem; color: #475569; margin-bottom: 12px; }
    .ngo-alert-flash {
        background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46;
        padding: 10px 14px; border-radius: 10px; font-size: 0.84rem; margin-bottom: 14px;
    }
    .ngo-toolbar {
        display: flex; flex-wrap: wrap; align-items: center;
        justify-content: space-between; gap: 12px; margin-bottom: 18px;
    }
    .ngo-filter-tabs { display: flex; flex-wrap: wrap; gap: 10px; }
    .ngo-filter-btn {
        display: inline-flex; align-items: center; gap: 8px;
        padding: 7px 14px; border-radius: 10px; border: 1px solid #e2e8f0;
        background: #ffffff; color: #334155; font-size: 0.84rem; font-weight: 600;
        cursor: pointer; transition: all 0.15s ease;
    }
    .ngo-filter-btn.active { border-color: #93c5fd; background: #eff6ff; color: #1d4ed8; }
    .ngo-count-pill {
        display: inline-flex; align-items: center; justify-content: center;
        min-width: 20px; height: 20px; padding: 0 6px; border-radius: 999px;
        font-size: 0.72rem; font-weight: 700;
    }
    .pill-blue { background: #2563eb; color: #ffffff; }
    .pill-red { background: #fee2e2; color: #dc2626; }
    .pill-sky { background: #dbeafe; color: #2563eb; }
    .pill-purple { background: #ede9fe; color: #7c3aed; }
    .ngo-mark-all-btn {
        display: inline-flex; align-items: center; gap: 6px;
        border: none; background: transparent; color: #2563eb;
        font-size: 0.84rem; font-weight: 600; cursor: pointer;
    }
    .ngo-mark-all-btn:hover { text-decoration: underline; }
    .ngo-split-grid {
        display: grid; grid-template-columns: minmax(0, 1.15fr) minmax(0, 0.85fr);
        gap: 20px; align-items: start;
    }
    @media (max-width: 992px) { .ngo-split-grid { grid-template-columns: 1fr; } }
    .ngo-list-col { display: flex; flex-direction: column; gap: 12px; }
    .ngo-notif-card {
        display: flex; align-items: flex-start; gap: 14px; padding: 15px 16px;
        border-radius: 14px; background: #ffffff; border: 1.5px solid #e2e8f0;
        cursor: pointer; transition: all 0.15s ease;
    }
    .ngo-notif-card:hover { border-color: #cbd5e1; box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04); }
    .ngo-notif-card.selected {
        border-color: #93c5fd; background: #f8fbff;
        box-shadow: 0 4px 14px rgba(37, 99, 235, 0.08);
    }
    .ngo-icon-circle {
        width: 40px; height: 40px; border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        flex-shrink: 0; font-weight: 700; font-size: 1rem;
    }

    .ngo-card-risk {
    font-size: 0.68rem; font-weight: 700; padding: 2px 8px;
    border-radius: 6px; background: #fee2e2; color: #dc2626;
}
.ngo-card-risk.low { background: #dcfce7; color: #15803d; }
.ngo-card-risk.moderate,
.ngo-risk-chip.moderate { background: #fef08a; color: #854d0e; }

    .icon-high_risk { background: #fee2e2; color: #ef4444; }
    .icon-screening { background: #dbeafe; color: #2563eb; }
    .icon-appointment { background: #fce7f3; color: #db2777; }
    .icon-system { background: #e0f2fe; color: #0284c7; }
    .ngo-card-body { flex: 1; min-width: 0; }
    .ngo-card-top {
        display: flex; align-items: center; justify-content: space-between;
        gap: 8px; margin-bottom: 4px;
    }
    .ngo-card-title-row { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
    .ngo-card-title { font-size: 0.93rem; font-weight: 700; color: #0f172a; }
    .ngo-new-badge {
        background: #f87171; color: #ffffff; font-size: 0.68rem;
        font-weight: 700; padding: 2px 8px; border-radius: 999px;
    }
    .ngo-card-time { font-size: 0.75rem; color: #64748b; white-space: nowrap; }
    .ngo-card-msg-row { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
    .ngo-card-msg { font-size: 0.83rem; color: #475569; line-height: 1.4; margin: 0; }
    .ngo-unread-dot { width: 8px; height: 8px; border-radius: 50%; background: #2563eb; flex-shrink: 0; }
    .ngo-detail-card {
        background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px;
        padding: 22px; box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
    }
    .ngo-detail-header { display: flex; align-items: center; gap: 14px; margin-bottom: 16px; }
    .ngo-detail-title { font-size: 1.05rem; font-weight: 800; color: #0f172a; margin: 0 0 2px; }
    .ngo-detail-time { font-size: 0.78rem; color: #64748b; }
    .ngo-meta-box {
        background: #fff5f5; border-radius: 12px; padding: 14px 16px;
        margin-bottom: 16px; display: flex; flex-direction: column; gap: 10px; font-size: 0.84rem;
    }
    .ngo-meta-row { display: grid; grid-template-columns: 130px 1fr; align-items: center; gap: 8px; }
    .ngo-meta-label { color: #475569; font-weight: 600; }
    .ngo-meta-val { color: #0f172a; font-weight: 600; }
    .ngo-risk-chip {
        display: inline-block; background: #fee2e2; color: #dc2626;
        font-size: 0.75rem; font-weight: 700; padding: 3px 10px; border-radius: 6px;
    }
    .ngo-risk-chip.low { background: #dcfce7; color: #15803d; }
    .ngo-detail-desc { font-size: 0.85rem; color: #334155; line-height: 1.55; margin-bottom: 20px; }
    .ngo-detail-actions { display: grid; grid-template-columns: 1.2fr 1fr auto; gap: 10px; }
    .ngo-btn-primary {
        display: inline-flex; align-items: center; justify-content: center; gap: 8px;
        padding: 10px 14px; border-radius: 10px; border: none; background: #1d4ed8;
        color: #ffffff; font-size: 0.85rem; font-weight: 600; text-decoration: none; cursor: pointer;
    }
    .ngo-btn-primary:hover { background: #1e40af; color: #ffffff; }
    .ngo-btn-outline {
        width: 100%; display: inline-flex; align-items: center; justify-content: center; gap: 6px;
        padding: 10px 14px; border-radius: 10px; border: 1px solid #cbd5e1;
        background: #ffffff; color: #1e293b; font-size: 0.85rem; font-weight: 600; cursor: pointer;
    }
    .ngo-btn-outline:hover:not(:disabled) { background: #f8fafc; }
    .ngo-btn-outline:disabled { opacity: 0.6; cursor: default; }
    .ngo-btn-danger {
        display: inline-flex; align-items: center; justify-content: center; gap: 6px;
        padding: 10px 14px; border-radius: 10px; border: 1px solid #fecaca;
        background: #fef2f2; color: #dc2626; font-size: 0.85rem; font-weight: 600; cursor: pointer;
    }
    .ngo-btn-danger:hover { background: #fee2e2; }
</style>

<div class="ngo-notif-wrap">
    <div class="ngo-breadcrumb">NGO Admin Panel / <strong>Notifications</strong></div>
    <h1 class="ngo-page-title">Notifications</h1>
    <p class="ngo-page-sub">Stay updated with important screening activities and alerts.</p>

    @if (session('message'))
        <div class="ngo-alert-flash">{{ session('message') }}</div>
    @endif

        <div class="ngo-toolbar">
        <div class="ngo-filter-tabs">
            <button type="button" class="ngo-filter-btn active" onclick="filterNotifs('all', this)">
                All <span class="ngo-count-pill pill-blue" id="countAll">0</span>
            </button>
            <button type="button" class="ngo-filter-btn" onclick="filterNotifs('high_risk', this)">
                High Risk Case <span class="ngo-count-pill pill-red" id="countHighRisk">0</span>
            </button>
            <button type="button" class="ngo-filter-btn" onclick="filterNotifs('screening', this)">
                Screening Result <span class="ngo-count-pill pill-sky" id="countScreening">0</span>
            </button>
            <button type="button" class="ngo-filter-btn" onclick="filterNotifs('system', this)">
                System <span class="ngo-count-pill pill-purple" id="countSystem">0</span>
            </button>
        </div>

        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 12px;">
            <form method="GET" action="{{ route('admin.notifications') }}"
                  style="display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin: 0;">
                <select name="status" onchange="this.form.submit()"
                        style="padding: 6px 10px; border-radius: 10px; border: 1px solid #e2e8f0; background: #ffffff; color: #334155; font-size: 0.82rem; font-weight: 600; cursor: pointer;">
                    <option value="all" {{ ($status ?? 'all') === 'all' ? 'selected' : '' }}>All Status</option>
                    <option value="unread" {{ ($status ?? 'all') === 'unread' ? 'selected' : '' }}>Unread</option>
                    <option value="read" {{ ($status ?? 'all') === 'read' ? 'selected' : '' }}>Read</option>
                </select>

                <select name="sort" onchange="this.form.submit()"
                        style="padding: 6px 10px; border-radius: 10px; border: 1px solid #e2e8f0; background: #ffffff; color: #334155; font-size: 0.82rem; font-weight: 600; cursor: pointer;">
                    <option value="newest" {{ ($sort ?? 'newest') === 'newest' ? 'selected' : '' }}>Newest First</option>
                    <option value="oldest" {{ ($sort ?? 'newest') === 'oldest' ? 'selected' : '' }}>Oldest First</option>
                </select>

                @if (($status ?? 'all') !== 'all' || ($sort ?? 'newest') !== 'newest')
                    <a href="{{ route('admin.notifications') }}"
                       style="font-size: 0.8rem; color: #64748b; text-decoration: none; font-weight: 600;">Reset</a>
                @endif
            </form>

            <form method="POST" action="{{ route('admin.notifications.readAll') }}" style="margin:0;">
                @csrf
                <button type="submit" class="ngo-mark-all-btn">&#10003; Mark all as read</button>
            </form>
        </div>
    </div>


    <div class="ngo-split-grid">
        <div class="ngo-list-col" id="notifList"></div>
        <div class="ngo-detail-card" id="notifDetailCard"></div>
    </div>
</div>

<script>
    const csrfToken = @json(csrf_token());
    const notifData = @json($items->values());
    let currentFilter = 'all';
    let selectedId = notifData.length ? notifData[0].id : null;

    function categorySymbol(cat) {
        if (cat === 'high_risk') return '!';
        if (cat === 'screening') return '&#128203;';
        return 'i';
    }

    function riskClass(level) {
        const l = (level || '').toLowerCase();
        if (l.includes('low')) return 'low';
        if (l.includes('mod')) return 'moderate';
        return '';
    }

    function updateCounters() {
        document.getElementById('countAll').textContent = notifData.filter(n => n.unread).length;
        document.getElementById('countHighRisk').textContent = notifData.filter(n => n.unread && n.category === 'high_risk').length;
        document.getElementById('countScreening').textContent = notifData.filter(n => n.unread && n.category === 'screening').length;
        document.getElementById('countSystem').textContent = notifData.filter(n => n.unread && n.category === 'system').length;
    }

    function renderList() {
        const listEl = document.getElementById('notifList');
        const filtered = currentFilter === 'all'
            ? notifData
            : notifData.filter(n => n.category === currentFilter);

        if (!filtered.length) {
            listEl.innerHTML = '<div class="ngo-notif-card"><p class="ngo-card-msg">No notifications found.</p></div>';
            return;
        }

        if (!filtered.some(n => n.id === selectedId)) {
            selectedId = filtered[0].id;
        }

        listEl.innerHTML = filtered.map(item => `
            <div class="ngo-notif-card ${item.id === selectedId ? 'selected' : ''}" onclick="selectNotif(${item.id})">
                <div class="ngo-icon-circle icon-${item.category}">${categorySymbol(item.category)}</div>
                <div class="ngo-card-body">
                    <div class="ngo-card-top">
                        <div class="ngo-card-title-row">
                            <span class="ngo-card-title">${item.title}</span>
                            ${item.unread ? '<span class="ngo-new-badge">New</span>' : ''}
                        </div>
                        <span class="ngo-card-time">${item.time}</span>
                    </div>
                    <div class="ngo-card-msg-row">
                        <p class="ngo-card-msg">${item.message}</p>
                        <div style="display:flex; align-items:center; gap:8px; flex-shrink:0;">
                            ${item.risk_level ? `<span class="ngo-card-risk ${riskClass(item.risk_level)}">${item.risk_level}</span>` : ''}
                            ${item.unread ? '<span class="ngo-unread-dot"></span>' : ''}
                        </div>
                    </div>
                </div>
            </div>
        `).join('');
    }

    function renderDetail() {
        const detailEl = document.getElementById('notifDetailCard');
        const item = notifData.find(n => n.id === selectedId) || notifData[0];
        if (!item) {
            detailEl.innerHTML = '<p class="ngo-card-msg">Select a notification to view details.</p>';
            return;
        }

        const hasMeta = item.child_name || item.screening_date || item.risk_level;
        const metaHtml = hasMeta ? `
            <div class="ngo-meta-box">
                ${item.child_name ? `
                    <div class="ngo-meta-row">
                        <span class="ngo-meta-label">&#128100; Child Name</span>
                        <span class="ngo-meta-val">: ${item.child_name}</span>
                    </div>` : ''}
                ${item.screening_date ? `
                    <div class="ngo-meta-row">
                        <span class="ngo-meta-label">&#128197; Screening Date</span>
                        <span class="ngo-meta-val">: ${item.screening_date}</span>
                    </div>` : ''}
                ${item.risk_level ? `
                    <div class="ngo-meta-row">
                        <span class="ngo-meta-label">&#128202; Risk Level</span>
                        <span class="ngo-meta-val">: <span class="ngo-risk-chip ${riskClass(item.risk_level)}">${item.risk_level}</span></span>
                    </div>` : ''}
            </div>
        ` : '';

        detailEl.innerHTML = `
            <div class="ngo-detail-header">
                <div class="ngo-icon-circle icon-${item.category}">${categorySymbol(item.category)}</div>
                <div>
                    <h2 class="ngo-detail-title">${item.title}</h2>
                    <div class="ngo-detail-time">${item.full_time}</div>
                </div>
            </div>
            ${metaHtml}
            <p class="ngo-detail-desc">${item.detail_note}</p>
            <div class="ngo-detail-actions">
                <a href="${item.case_url}" class="ngo-btn-primary">&#128197; View Case Details</a>
                <form method="POST" action="${item.read_url}" style="margin:0;">
                    <input type="hidden" name="_token" value="${csrfToken}">
                    <button type="submit" class="ngo-btn-outline" ${item.unread ? '' : 'disabled'}>
                        &#10003; ${item.unread ? 'Mark as Read' : 'Read'}
                    </button>
                </form>
                <form method="POST" action="${item.delete_url}" onsubmit="return confirm('Delete this notification?');" style="margin:0;">
                    <input type="hidden" name="_token" value="${csrfToken}">
                    <input type="hidden" name="_method" value="DELETE">
                    <button type="submit" class="ngo-btn-danger">&#128465; Delete</button>
                </form>
            </div>
        `;
    }

    function selectNotif(id) {
        selectedId = id;
        renderList();
        renderDetail();
    }

    function filterNotifs(filter, btn) {
        currentFilter = filter;
        document.querySelectorAll('.ngo-filter-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        renderList();
        renderDetail();
    }

    updateCounters();
    renderList();
    renderDetail();
</script>
@endsection