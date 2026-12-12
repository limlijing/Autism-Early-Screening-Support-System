@extends('layouts.ngo', ['pageTitle' => 'Report Management', 'activePage' => 'dashboard'])

@php
    $riskColours = ['Low' => 'success', 'Moderate' => 'warning', 'High' => 'danger'];
@endphp

@section('tabs')
<div class="mb-3 d-flex gap-2 no-print">
    <a href="{{ route('admin.accounts') }}" class="btn btn-link text-dark text-decoration-none px-4">Account Management</a>
    <a href="{{ route('admin.dashboard') }}" class="btn btn-light border border-dark rounded-pill px-4">Statistics</a>
</div>
@endsection

@section('content')
<style>
    .kpi-card {
        border: 1px solid #eceef2;
        border-radius: 12px;
        transition: transform .15s ease, box-shadow .15s ease;
    }
    .kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 18px rgba(0, 0, 0, .06);
    }
    .kpi-value {
        font-size: 1.9rem;
        font-weight: 700;
        line-height: 1.15;
    }
    .activity-dot {
        width: 9px;
        height: 9px;
        border-radius: 50%;
        display: inline-block;
        flex-shrink: 0;
        margin-top: 6px;
    }
    .detail-modal-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, .55);
        z-index: 1050;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 1rem;
    }
    .detail-modal-backdrop.open {
        display: flex;
    }
    .detail-modal-box {
        background: #fff;
        border-radius: 14px;
        width: 100%;
        max-width: 820px;
        max-height: 90vh;
        display: flex;
        flex-direction: column;
        box-shadow: 0 20px 50px rgba(0, 0, 0, .2);
        overflow: hidden;
    }
    .detail-modal-body {
        overflow-y: auto;
        padding: 1.25rem 1.5rem;
    }
    @media print {
        .no-print, form, .btn, nav, .nav-tabs { display: none !important; }
        .card { border: 1px solid #ddd !important; box-shadow: none !important; break-inside: avoid; }
    }
</style>

<!-- Filter & Quick Export Bar -->
<form method="get" action="{{ route('admin.dashboard') }}" class="card p-3 mb-4 no-print">
    <div class="row g-2 align-items-end">
        <div class="col-6 col-md-2">
            <label class="form-label small text-muted mb-1">Risk Level</label>
            <select name="risk" class="form-select form-select-sm">
                <option value="">All Risk Levels</option>
                @foreach (['Low', 'Moderate', 'High'] as $lvl)
                    <option value="{{ $lvl }}" @selected($riskFilter === $lvl)>{{ $lvl }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small text-muted mb-1">Status</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">All Status</option>
                <option value="Completed" @selected($status === 'Completed')>Completed</option>
                <option value="Pending Review" @selected($status === 'Pending Review')>Pending Review</option>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small text-muted mb-1">From</label>
            <input type="date" name="start" class="form-control form-control-sm" value="{{ $start }}">
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small text-muted mb-1">To</label>
            <input type="date" name="end" class="form-control form-control-sm" value="{{ $end }}">
        </div>
        <div class="col-12 col-md-4 d-flex flex-wrap gap-2 justify-content-md-end">
            <button class="btn btn-sm btn-danger px-3">Apply</button>
            <a href="{{ route('admin.dashboard') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            <a href="{{ $exportCsvUrl }}" class="btn btn-sm btn-primary">Export CSV</a>
            <button type="button" class="btn btn-sm btn-success" onclick="window.print()">Export PDF</button>
        </div>
    </div>
</form>

<!-- 4 KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card kpi-card p-3 h-100">
            <div class="text-muted small">Total Users</div>
            <div class="kpi-value mt-1">{{ (int) $totalUsers }}</div>
            <div class="small text-muted mt-1">{{ (int) $totalParents }} parents &middot; {{ (int) $totalChildren }} children</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card kpi-card p-3 h-100">
            <div class="text-muted small">Completed Screenings</div>
            <div class="kpi-value mt-1">{{ (int) $totalScreenings }}</div>
            <div class="small text-muted mt-1">In selected date range</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card kpi-card p-3 h-100">
            <div class="text-muted small">Pending Reviews</div>
            <div class="kpi-value text-warning mt-1">{{ (int) $pendingReviewsCount }}</div>
            <div class="small text-muted mt-1">Moderate/High without note</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card kpi-card p-3 h-100">
            <div class="text-muted small">Flagged Cases</div>
            <div class="kpi-value text-danger mt-1">{{ (int) $risk['High'] }}</div>
            <div class="small text-muted mt-1">High-risk screenings</div>
        </div>
    </div>
</div>

<!-- Main 2-Column Layout -->
<div class="row g-3 mb-4">
    <!-- Left Column: Screening Summary Table -->
    <div class="col-lg-8">
        <div class="card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h5 class="mb-0">Screening Summary</h5>
                    <small class="text-muted">Showing {{ count($summaryRows) }} screening record(s). Click <strong>View</strong> to inspect full answers and notes.</small>
                </div>
                <a href="{{ route('admin.records') }}" class="btn btn-sm btn-outline-secondary no-print">Full Records</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Date</th>
                            <th>Child Name</th>
                            <th>Parent</th>
                            <th>Status</th>
                            <th>Risk Level</th>
                            <th class="no-print text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse ($summaryRows as $r)
                        <tr>
                            <td class="text-nowrap">{{ $r['SscreeningDate'] }}</td>
                            <td>
                                <strong>{{ $r['Cname'] }}</strong>
                                <div class="small text-muted">#{{ (int) $r['ScreeningID'] }} &middot; Score {{ (int) $r['SRscore'] }}/20</div>
                            </td>
                            <td>{{ $r['Pname'] }}</td>
                            <td>
                                @if ($r['ReviewStatus'] === 'Completed')
                                    <span class="badge text-bg-success">Completed</span>
                                @else
                                    <span class="badge text-bg-warning">Pending Review</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge text-bg-{{ $riskColours[$r['SRriskLevel']] ?? 'secondary' }}">{{ $r['SRriskLevel'] }}</span>
                            </td>
                            <td class="no-print text-end text-nowrap">
                                <button type="button" class="btn btn-sm btn-primary px-3" onclick="openScreeningModal({{ (int) $r['ScreeningID'] }})">View</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-muted text-center py-4">No screening records match your filter.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Right Column: Screening Trend, Risk Distribution, Activity Logs -->
    <div class="col-lg-4 d-flex flex-column gap-3">
        <!-- Screening Trend -->
        <div class="card p-3">
            <h6 class="mb-2">Screening Trend</h6>
            @if ($monthRows)
                <div id="monthChartWrap"></div>
            @else
                <p class="text-muted small mb-0">No monthly data for the selected dates.</p>
            @endif
        </div>

        <!-- Risk Distribution -->
        <div class="card p-3">
            <h6 class="mb-2">Risk Distribution</h6>
            @if ($totalScreenings > 0)
                <div id="riskChartWrap" style="max-width:220px;margin:0 auto;"></div>
                <ul class="list-unstyled small mt-3 mb-0">
                    @foreach ($riskPercent as $level => $percent)
                        <li class="d-flex justify-content-between align-items-center mb-1">
                            <span><span class="badge text-bg-{{ $riskColours[$level] ?? 'secondary' }}">{{ $level }}</span></span>
                            <span><strong>{{ $risk[$level] }}</strong> ({{ $percent }}%)</span>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="text-muted small mb-0">No screening data for the selected dates.</p>
            @endif
        </div>

        <!-- Activity Logs -->
        <div class="card p-3">
            <h6 class="mb-2">Activity Logs</h6>
            @if ($activityLogs)
                <ul class="list-unstyled mb-0 small">
                    @foreach ($activityLogs as $log)
                        <li class="d-flex gap-2 py-2 border-bottom">
                            <span class="activity-dot" style="background:{{ $log['color'] }};"></span>
                            <div>
                                <div>{{ $log['text'] }}</div>
                                <div class="text-muted" style="font-size:0.78rem;">{{ $log['label'] }}</div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="text-muted small mb-0">No recent activity.</p>
            @endif
        </div>
    </div>
</div>

<!-- Detailed Analytics Section -->
<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card p-3 h-100">
            <h6>Children with High risk in their latest screening</h6>
            <table class="table table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th>Child</th>
                        <th>Parent</th>
                        <th>Date</th>
                        <th>Score</th>
                        <th class="no-print"></th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($highRiskChildren as $row)
                    <tr>
                        <td>{{ $row['Cname'] }}</td>
                        <td>{{ $row['Pname'] }}</td>
                        <td>{{ $row['SscreeningDate'] }}</td>
                        <td>{{ (int) $row['SRscore'] }}</td>
                        <td class="no-print text-end text-nowrap">
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="openScreeningModal({{ (int) $row['ScreeningID'] }})">Details</button>
                            <a class="btn btn-sm btn-outline-danger" href="{{ route('admin.notes', ['screening_id' => (int) $row['ScreeningID']]) }}">Write note</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-muted">None.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card p-3 h-100">
            <h6>Children with no screening in the selected dates</h6>
            <table class="table table-sm mb-0">
                <thead>
                    <tr>
                        <th>Child</th>
                        <th>Parent</th>
                        <th class="no-print"></th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($notScreened as $row)
                    <tr>
                        <td>{{ $row['Cname'] }}</td>
                        <td>{{ $row['Pname'] }}</td>
                        <td class="no-print text-end">
                            <a class="btn btn-sm btn-outline-dark rounded-pill"
                               href="{{ route('admin.accounts.view', ['type' => 'child', 'id' => (int) $row['ChildID']]) }}">Profile</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="text-muted">Every child has been screened.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-4 d-flex flex-column gap-3">
        <div class="card p-3">
            <h6>Average total score per month</h6>
            @if ($monthRows)
                <div id="scoreChartWrap"></div>
            @else
                <p class="text-muted small mb-0">No data.</p>
            @endif
        </div>
        <div class="card p-3">
            <h6>Daily routine activities (all children)</h6>
            <table class="table table-sm mb-0">
                <thead><tr><th>Status</th><th>Total</th></tr></thead>
                <tbody>
                @forelse ($activityRows as $row)
                    <tr><td>{{ $row['status'] }}</td><td>{{ (int) $row['total'] }}</td></tr>
                @empty
                    <tr><td colspan="2" class="text-muted">No activity data.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card p-3 h-100">
            <h6>Yes / No answers for each M-CHAT-R question</h6>
            <div class="table-responsive" style="max-height:380px; overflow:auto;">
                <table class="table table-sm mb-0">
                    <thead><tr><th>No.</th><th>Question</th><th>Yes</th><th>No</th></tr></thead>
                    <tbody>
                    @foreach ($questionStats as $row)
                        <tr>
                            <td>{{ (int) $row['num'] }}</td>
                            <td>{{ $row['text'] }}</td>
                            <td>{{ (int) $row['yes_count'] }}</td>
                            <td>{{ (int) $row['no_count'] }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Interactive Screening Details Modal -->
<div id="screeningModalBackdrop" class="detail-modal-backdrop no-print" onclick="if (event.target === this) closeScreeningModal();">
    <div class="detail-modal-box" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
        <div class="d-flex justify-content-between align-items-center px-4 py-3 border-bottom">
            <div>
                <h5 id="modalTitle" class="mb-0">Screening Details</h5>
                <small id="modalSubtitle" class="text-muted"></small>
            </div>
            <button type="button" class="btn-close" aria-label="Close" onclick="closeScreeningModal()"></button>
        </div>
        <div class="detail-modal-body" id="modalContent"></div>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 px-4 py-3 border-top bg-light">
            <div class="d-flex flex-wrap gap-2">
                <a id="modalChildLink" href="#" class="btn btn-sm btn-outline-dark">Child Profile</a>
                <a id="modalHistoryLink" href="#" class="btn btn-sm btn-outline-primary">Full History</a>
                <a id="modalNoteLink" href="#" class="btn btn-sm btn-danger">Write Recommendation Note</a>
            </div>
            <button type="button" class="btn btn-sm btn-secondary" onclick="closeScreeningModal()">Close</button>
        </div>
    </div>
</div>

@push('scripts')
<script>
const riskData   = @json(array_values($risk));
const months     = @json(array_column($monthRows, 'ym'));
const monthly    = @json(array_map('intval', array_column($monthRows, 'total')));
const avgScores  = @json(array_map('floatval', array_column($monthRows, 'avg_score')));
const detailsMap = @json($detailsMap);

const routesConfig = {
    records: @json(route('admin.records')),
    accountView: @json(route('admin.accounts.view')),
    history: @json(route('admin.history')),
    notes: @json(route('admin.notes')),
};

function renderSvgDonut(container, values, colors) {
    const total = values.reduce((a, b) => a + b, 0);
    if (!container || total <= 0) return;
    const r = 52;
    const c = 2 * Math.PI * r;
    let offset = 0;
    let circles = '';
    values.forEach((val, idx) => {
        if (val <= 0) return;
        const len = (val / total) * c;
        circles += `<circle cx="75" cy="75" r="${r}" fill="none" stroke="${colors[idx]}" stroke-width="22"
            stroke-dasharray="${len.toFixed(2)} ${c.toFixed(2)}"
            stroke-dashoffset="${(-offset).toFixed(2)}"
            transform="rotate(-90 75 75)" />`;
        offset += len;
    });
    container.innerHTML = `
        <svg viewBox="0 0 150 150" style="width:100%;max-width:190px;display:block;margin:0 auto;">
            ${circles}
            <text x="75" y="72" text-anchor="middle" font-size="20" font-weight="700" fill="#1f1f24">${total}</text>
            <text x="75" y="89" text-anchor="middle" font-size="10" fill="#6c757d">Screenings</text>
        </svg>`;
}

function renderSvgLineChart(container, labels, values, strokeColor, fillColor, forcedMax) {
    if (!container || !labels.length) return;
    const w = 360, h = 175;
    const padL = 28, padR = 16, padT = 20, padB = 28;
    const plotW = w - padL - padR;
    const plotH = h - padT - padB;
    const maxVal = forcedMax ? forcedMax : Math.max(1, ...values);

    let grid = '';
    const steps = 4;
    for (let i = 0; i <= steps; i++) {
        const y = padT + (plotH * i) / steps;
        const gridVal = Math.round(maxVal * (1 - i / steps));
        grid += `<line x1="${padL}" y1="${y.toFixed(1)}" x2="${w - padR}" y2="${y.toFixed(1)}" stroke="#eceef2" stroke-width="1"/>`;
        grid += `<text x="${padL - 6}" y="${(y + 3).toFixed(1)}" text-anchor="end" font-size="9" fill="#8a93a2">${gridVal}</text>`;
    }

    const pts = values.map((v, i) => {
        const x = labels.length === 1 ? padL + plotW / 2 : padL + (plotW * i) / (labels.length - 1);
        const y = padT + plotH - (v / maxVal) * plotH;
        return { x, y, v, label: labels[i] };
    });

    const linePts = pts.map(p => `${p.x.toFixed(1)},${p.y.toFixed(1)}`).join(' ');
    const areaPts = `${pts[0].x.toFixed(1)},${(padT + plotH).toFixed(1)} ${linePts} ${pts[pts.length - 1].x.toFixed(1)},${(padT + plotH).toFixed(1)}`;

    let dotsAndLabels = '';
    const showEvery = labels.length > 8 ? 2 : 1;
    pts.forEach((p, idx) => {
        dotsAndLabels += `<circle cx="${p.x.toFixed(1)}" cy="${p.y.toFixed(1)}" r="3.8" fill="${strokeColor}" stroke="#fff" stroke-width="1.5"/>`;
        dotsAndLabels += `<text x="${p.x.toFixed(1)}" y="${(p.y - 7).toFixed(1)}" text-anchor="middle" font-size="9.5" font-weight="600" fill="#334155">${p.v}</text>`;
        if (idx % showEvery === 0) {
            const shortLbl = p.label.length === 7 ? p.label.slice(2) : p.label;
            dotsAndLabels += `<text x="${p.x.toFixed(1)}" y="${h - 8}" text-anchor="middle" font-size="9" fill="#64748b">${shortLbl}</text>`;
        }
    });

    container.innerHTML = `
        <svg viewBox="0 0 ${w} ${h}" style="width:100%;height:auto;display:block;">
            ${grid}
            ${pts.length > 1 ? `<polygon points="${areaPts}" fill="${fillColor}"/>` : ''}
            ${pts.length > 1 ? `<polyline points="${linePts}" fill="none" stroke="${strokeColor}" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>` : ''}
            ${dotsAndLabels}
        </svg>`;
}

renderSvgDonut(document.getElementById('riskChartWrap'), riskData, ['#198754', '#ffc107', '#dc3545']);
renderSvgLineChart(document.getElementById('monthChartWrap'), months, monthly, '#0d6efd', 'rgba(13, 110, 253, 0.12)', null);
renderSvgLineChart(document.getElementById('scoreChartWrap'), months, avgScores, '#b83a5c', 'rgba(184, 58, 92, 0.10)', 20);

function upgradeToChartJs() {
    if (typeof window.Chart === 'undefined') return;

    const riskWrap = document.getElementById('riskChartWrap');
    if (riskWrap) {
        riskWrap.innerHTML = '<canvas id="riskChart"></canvas>';
        new Chart(document.getElementById('riskChart'), {
            type: 'doughnut',
            data: {
                labels: ['Low', 'Moderate', 'High'],
                datasets: [{ data: riskData, backgroundColor: ['#198754', '#ffc107', '#dc3545'] }]
            },
            options: { plugins: { legend: { display: false } } }
        });
    }

    const monthWrap = document.getElementById('monthChartWrap');
    if (monthWrap) {
        monthWrap.innerHTML = '<canvas id="monthChart" height="160"></canvas>';
        new Chart(document.getElementById('monthChart'), {
            type: 'line',
            data: {
                labels: months,
                datasets: [{
                    label: 'Screenings',
                    data: monthly,
                    borderColor: '#0d6efd',
                    backgroundColor: 'rgba(13, 110, 253, 0.12)',
                    fill: true,
                    tension: 0.35
                }]
            },
            options: { scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } } }
        });
    }

    const scoreWrap = document.getElementById('scoreChartWrap');
    if (scoreWrap) {
        scoreWrap.innerHTML = '<canvas id="scoreChart" height="170"></canvas>';
        new Chart(document.getElementById('scoreChart'), {
            type: 'line',
            data: {
                labels: months,
                datasets: [{ label: 'Average score', data: avgScores, borderColor: '#b83a5c', tension: 0.3 }]
            },
            options: { scales: { y: { beginAtZero: true, max: 20 } } }
        });
    }
}

(function loadChartJs() {
    const s = document.createElement('script');
    s.src = 'https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js';
    s.onload = upgradeToChartJs;
    s.onerror = function () {
        const fallback = document.createElement('script');
        fallback.src = 'https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js';
        fallback.onload = upgradeToChartJs;
        document.body.appendChild(fallback);
    };
    document.body.appendChild(s);
})();

function escapeHtml(val) {
    return String(val ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function riskBadgeHtml(level) {
    const cls = level === 'High' ? 'danger' : (level === 'Moderate' ? 'warning' : 'success');
    return `<span class="badge text-bg-${cls}">${escapeHtml(level)}</span>`;
}

function openScreeningModal(screeningId) {
    const d = detailsMap[screeningId];
    if (!d) {
        window.location.href = routesConfig.records;
        return;
    }

    document.getElementById('modalTitle').textContent = `${d.childName} — Screening #${d.screeningId}`;
    document.getElementById('modalSubtitle').textContent = `Screened on ${d.date} · Parent: ${d.parentName} (${d.parentEmail})`;
    document.getElementById('modalChildLink').href = `${routesConfig.accountView}?type=child&id=${encodeURIComponent(d.childId)}`;
    document.getElementById('modalHistoryLink').href = `${routesConfig.history}?child_id=${encodeURIComponent(d.childId)}&screening_id=${encodeURIComponent(d.screeningId)}`;
    document.getElementById('modalNoteLink').href = `${routesConfig.notes}?screening_id=${encodeURIComponent(d.screeningId)}`;

    const statusBadge = d.status === 'Completed'
        ? '<span class="badge text-bg-success">Completed</span>'
        : '<span class="badge text-bg-warning">Pending Review</span>';

    let notesHtml = '<p class="text-muted small mb-0">No recommendation note has been sent for this screening yet.</p>';
    if (d.notes && d.notes.length > 0) {
        notesHtml = d.notes.map(n => `
            <div class="border rounded p-2 mb-2 bg-light">
                <div class="small">${escapeHtml(n.message).replace(/\n/g, '<br>')}</div>
                <div class="text-muted mt-1" style="font-size:0.76rem;">Sent ${escapeHtml(n.sent)} &middot; Status: <strong>${escapeHtml(n.status)}</strong></div>
            </div>
        `).join('');
    }

    let answersHtml = '<tr><td colspan="3" class="text-muted">No answers recorded for this screening.</td></tr>';
    if (d.answers && d.answers.length > 0) {
        answersHtml = d.answers.map(a => `
            <tr>
                <td>${escapeHtml(a.num)}</td>
                <td>${escapeHtml(a.text)}</td>
                <td><span class="badge text-bg-${a.answer === 'Yes' ? 'primary' : 'secondary'}">${escapeHtml(a.answer)}</span></td>
            </tr>
        `).join('');
    }

    document.getElementById('modalContent').innerHTML = `
        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <div class="border rounded p-3 h-100">
                    <h6 class="text-muted small text-uppercase mb-2">Child &amp; Parent</h6>
                    <div class="small mb-1"><strong>Child:</strong> ${escapeHtml(d.childName)} (ID #${escapeHtml(d.childId)})</div>
                    <div class="small mb-1"><strong>DOB / Age:</strong> ${escapeHtml(d.childDob)} (${escapeHtml(d.childAge)})</div>
                    <div class="small mb-1"><strong>Gender:</strong> ${escapeHtml(d.childGender)} &middot; <strong>MyKid:</strong> ${escapeHtml(d.childMykad)}</div>
                    <div class="small mb-0"><strong>Parent:</strong> ${escapeHtml(d.parentName)} (${escapeHtml(d.parentEmail)})</div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="border rounded p-3 h-100">
                    <h6 class="text-muted small text-uppercase mb-2">Screening Result</h6>
                    <div class="small mb-2"><strong>Score:</strong> ${escapeHtml(d.score)} / 20</div>
                    <div class="small mb-2"><strong>Risk Level:</strong> ${riskBadgeHtml(d.riskLevel)}</div>
                    <div class="small mb-2"><strong>Review Status:</strong> ${statusBadge}</div>
                    <div class="small mb-0"><strong>Screening Date:</strong> ${escapeHtml(d.date)}</div>
                </div>
            </div>
        </div>
        <div class="mb-3">
            <h6 class="small text-uppercase text-muted mb-2">NGO Recommendation Notes (${d.notes.length})</h6>
            ${notesHtml}
        </div>
        <div>
            <h6 class="small text-uppercase text-muted mb-2">M-CHAT-R Answers (${d.answers.length})</h6>
            <div class="table-responsive border rounded" style="max-height: 260px; overflow:auto;">
                <table class="table table-sm mb-0">
                    <thead class="table-light">
                        <tr><th style="width:55px">No.</th><th>Question</th><th style="width:85px">Answer</th></tr>
                    </thead>
                    <tbody>${answersHtml}</tbody>
                </table>
            </div>
        </div>
    `;

    document.getElementById('screeningModalBackdrop').classList.add('open');
    document.body.style.overflow = 'hidden';
}

function closeScreeningModal() {
    document.getElementById('screeningModalBackdrop').classList.remove('open');
    document.body.style.overflow = '';
}

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        closeScreeningModal();
    }
});
</script>
@endpush
@endsection