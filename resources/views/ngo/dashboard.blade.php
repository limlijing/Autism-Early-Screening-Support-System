@extends('layouts.ngo')

@section('content')
    <!-- Header Row -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-grid-1x2 fs-4" style="color: var(--ngo-primary);"></i>
            <h4 class="page-title mb-0">Dashboard Overview</h4>
        </div>

        <div class="d-flex align-items-center gap-2 no-print">
            <form method="GET" action="{{ route('admin.dashboard') }}" class="m-0">
                @if($search !== '')
                    <input type="hidden" name="q" value="{{ $search }}">
                @endif
                <select name="period" class="form-select form-select-sm" style="min-width: 135px; border-radius: 10px;" onchange="this.form.submit()">
                    <option value="all"   {{ $period === 'all'   ? 'selected' : '' }}>All Time</option>
                    <option value="week"  {{ $period === 'week'  ? 'selected' : '' }}>Last 7 Days</option>
                    <option value="month" {{ $period === 'month' ? 'selected' : '' }}>This Month</option>
                    <option value="year"  {{ $period === 'year'  ? 'selected' : '' }}>This Year</option>
                </select>
            </form>

            <a href="{{ route('admin.report') }}" class="btn-ngo">
                <i class="bi bi-download"></i>
                <span>Reports &amp; Export</span>
            </a>
        </div>
    </div>

    <!-- Row 1: 4 KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="stat-card kpi-card">
                <div>
                    <div class="kpi-label">Total Parents</div>
                    <div class="stat-number">{{ $totalParents }}</div>
                    <div class="kpi-sub">Registered parent accounts</div>
                </div>
                <div class="kpi-icon kpi-icon-primary"><i class="bi bi-people"></i></div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="stat-card kpi-card">
                <div>
                    <div class="kpi-label">Total Children</div>
                    <div class="stat-number">{{ $totalChildren }}</div>
                    <div class="kpi-sub">Active child profiles</div>
                </div>
                <div class="kpi-icon kpi-icon-blue"><i class="bi bi-person-heart"></i></div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="stat-card kpi-card">
                <div>
                    <div class="kpi-label">Screenings</div>
                    <div class="stat-number">{{ $totalScreenings }}</div>
                    <div class="kpi-sub">{{ $completedScreenings }} completed</div>
                </div>
                <div class="kpi-icon kpi-icon-green"><i class="bi bi-clipboard2-check"></i></div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="stat-card kpi-card">
                <div>
                    <div class="kpi-label">Flagged Cases</div>
                    <div class="stat-number">{{ $flaggedCases }}</div>
                    <div class="kpi-sub">{{ $pendingReviews }} awaiting note</div>
                </div>
                <div class="kpi-icon kpi-icon-amber"><i class="bi bi-exclamation-triangle"></i></div>
            </div>
        </div>
    </div>

    <!-- Row 2: 2 Charts Side-by-Side -->
    <div class="row g-3 mb-4">
        <!-- Left: Risk Distribution Donut -->
        <div class="col-12 col-lg-5">
            <div class="card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0">Screening Risk Breakdown</h6>
                    <a href="{{ route('admin.report') }}" class="text-muted text-decoration-none"><i class="bi bi-three-dots"></i></a>
                </div>

                <div class="row align-items-center g-3 my-auto">
                    <div class="col-6 d-flex justify-content-center">
                        <div style="position: relative; width: 175px; height: 175px;">
                            <canvas id="riskDonutChart"></canvas>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="mb-2">
                            <div class="small text-muted">Total Screenings</div>
                            <div class="fs-4 fw-bold">{{ $totalScreenings }}</div>
                        </div>
                        <div class="legend-row">
                            <span><span class="legend-dot" style="background:#dc2626;"></span>High Risk</span>
                            <strong>{{ $riskCounts['high'] }}</strong>
                        </div>
                        <div class="legend-row">
                            <span><span class="legend-dot" style="background:#f59e0b;"></span>Moderate</span>
                            <strong>{{ $riskCounts['moderate'] }}</strong>
                        </div>
                        <div class="legend-row">
                            <span><span class="legend-dot" style="background:#16a34a;"></span>Low Risk</span>
                            <strong>{{ $riskCounts['low'] }}</strong>
                        </div>
                        <div class="legend-row">
                            <span><span class="legend-dot" style="background:#9ca3af;"></span>Pending</span>
                            <strong>{{ $riskCounts['pending'] }}</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right: 6-Month Screenings Bar Chart -->
        <div class="col-12 col-lg-7">
            <div class="card p-4 h-100">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <h6 class="fw-bold mb-0">Monthly Screenings</h6>
                        <small class="text-muted">Last 6 months activity</small>
                    </div>
                    <div class="text-end">
                        <div class="small text-muted">6-Month Total</div>
                        <div class="fs-5 fw-bold">{{ $sixMonthTotal }}</div>
                    </div>
                </div>
                <div style="position: relative; height: 210px;">
                    <canvas id="monthlyBarChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Row 3: 2 Compact Tables Side-by-Side -->
    <div class="row g-3">
        <!-- Left: Recent Screenings -->
        <div class="col-12 col-lg-6">
            <div class="card h-100 overflow-hidden">
                <div class="d-flex justify-content-between align-items-center px-4 py-3 border-bottom">
                    <h6 class="fw-bold mb-0">Recent Screenings</h6>
                    <a href="{{ route('admin.records') }}" class="small fw-semibold text-decoration-none" style="color: var(--ngo-primary);">View all</a>
                </div>
                <div class="table-responsive">
                    <table class="table dash-table mb-0">
                        <thead>
                            <tr>
                                <th>Child</th>
                                <th>Score</th>
                                <th>Risk</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentScreenings as $row)
                                @php
                                    $rLower = strtolower(trim((string) ($row->SRriskLevel ?? '')));
                                    $pillClass = str_contains($rLower, 'high')
                                        ? 'pill-high'
                                        : (str_contains($rLower, 'moderate')
                                            ? 'pill-moderate'
                                            : (str_contains($rLower, 'low') ? 'pill-low' : 'pill-pending'));
                                @endphp
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="row-avatar">{{ strtoupper(mb_substr($row->Cname ?: '?', 0, 1)) }}</span>
                                            <div>
                                                <div class="fw-semibold">{{ $row->Cname }}</div>
                                                <div class="small text-muted">{{ \Carbon\Carbon::parse($row->SscreeningDate)->format('d M Y') }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>{{ $row->SRscore !== null ? $row->SRscore . '/20' : '-' }}</td>
                                    <td>
                                        <span class="pill {{ $pillClass }}">
                                            <span class="pill-dot"></span>{{ $row->SRriskLevel ?: 'Pending' }}
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <a href="{{ route('admin.records') }}" class="table-action" title="Open Screening Records">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-4">No screenings found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Right: Recent Parents -->
        <div class="col-12 col-lg-6">
            <div class="card h-100 overflow-hidden">
                <div class="d-flex justify-content-between align-items-center px-4 py-3 border-bottom">
                    <h6 class="fw-bold mb-0">Registered Parents</h6>
                    <a href="{{ route('admin.accounts') }}" class="small fw-semibold text-decoration-none" style="color: var(--ngo-primary);">View all</a>
                </div>
                <div class="table-responsive">
                    <table class="table dash-table mb-0">
                        <thead>
                            <tr>
                                <th>Parent</th>
                                <th>Children</th>
                                <th>Status</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentParents as $p)
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="row-avatar">{{ strtoupper(mb_substr($p->Pname ?: '?', 0, 1)) }}</span>
                                            <div>
                                                <div class="fw-semibold">{{ $p->Pname }}</div>
                                                <div class="small text-muted text-truncate" style="max-width: 170px;">{{ $p->Pemail }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>{{ $p->children_count }}</td>
                                    <td>
                                        @if($p->Pemailverified)
                                            <span class="pill pill-low"><span class="pill-dot"></span>Verified</span>
                                        @else
                                            <span class="pill pill-moderate"><span class="pill-dot"></span>Pending</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <a href="{{ route('admin.accounts') }}" class="table-action" title="Open Account Management">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-4">No accounts found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
@php
    $riskChartData = [
        $riskCounts['high'],
        $riskCounts['moderate'],
        $riskCounts['low'],
        $riskCounts['pending'],
    ];
@endphp
<script>
    const riskData = @json($riskChartData);
    const hasRiskData = riskData.some(v => v > 0);

    new Chart(document.getElementById('riskDonutChart'), {
        type: 'doughnut',
        data: {
            labels: ['High Risk', 'Moderate', 'Low Risk', 'Pending'],
            datasets: [{
                data: hasRiskData ? riskData : [1],
                backgroundColor: hasRiskData
                    ? ['#dc2626', '#f59e0b', '#16a34a', '#9ca3af']
                    : ['#e5e7eb'],
                borderWidth: 2,
                borderColor: '#ffffff',
                hoverOffset: hasRiskData ? 4 : 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '66%',
            plugins: {
                legend: { display: false },
                tooltip: { enabled: hasRiskData }
            }
        }
    });

    const primaryColor = getComputedStyle(document.documentElement)
        .getPropertyValue('--ngo-primary').trim() || '#b83a5c';

    new Chart(document.getElementById('monthlyBarChart'), {
        type: 'bar',
        data: {
            labels: @json($monthLabels),
            datasets: [{
                label: 'Screenings',
                data: @json($monthData),
                backgroundColor: primaryColor,
                borderRadius: 6,
                borderSkipped: false,
                maxBarThickness: 42
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { precision: 0, stepSize: 1 },
                    grid: { color: '#f1f3f7' },
                    border: { display: false }
                },
                x: {
                    grid: { display: false },
                    border: { display: false }
                }
            }
        }
    });
</script>
@endpush