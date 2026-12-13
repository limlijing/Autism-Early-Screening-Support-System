@extends('parent.layout', [
    'pageTitle' => 'M-CHAT-R Screening Result',
    'pageCss' => 'screening.css',
    'active' => 'screening',
    'breadcrumb' => 'Parent Mode &gt; <span>M-CHAT-R TM</span>',
])

@section('content')
<div class="page-header">
    <div>
        <h1>M-CHAT-R TM</h1>
        <p>
            Screening Result — Child: <strong>{{ $record->child->child_name }}</strong>
            @if ($record->date_completed)
                ({{ $record->date_completed->format('d M Y, h:i A') }})
            @endif
        </p>
    </div>
    <button type="button" onclick="window.print()" class="btn btn-outline no-print">Download PDF</button>
</div>

<div class="result-grid">
    <!-- Left Card: SVG Semi-Circular Gauge -->
    <div class="card" style="display:flex; flex-direction:column; justify-content:space-between;">
        <div>
            <span class="risk-pill {{ $pillClass }}">Risk Level: {{ $riskDatabase }}</span>
        </div>

        <div style="text-align:center; margin: 14px 0;">
            <svg viewBox="0 0 220 130" width="100%" style="max-width: 260px;">
                <path d="M 20 110 A 90 90 0 0 1 75 27" fill="none" stroke="#22c55e" stroke-width="24" />
                <path d="M 78 26 A 90 90 0 0 1 142 26" fill="none" stroke="#facc15" stroke-width="24" />
                <path d="M 145 27 A 90 90 0 0 1 200 110" fill="none" stroke="#ef4444" stroke-width="24" />
                <g transform="rotate({{ $needleAngle }} 110 110)">
                    <line x1="110" y1="110" x2="110" y2="32" stroke="#1e2438" stroke-width="4" stroke-linecap="round" />
                </g>
                <circle cx="110" cy="110" r="10" fill="#1e2438" />
            </svg>
        </div>

        <div>
            <strong style="font-size: 18px;">Score: {{ $score }} / {{ $totalQuestions }}</strong>
        </div>
    </div>

    <!-- Right Stack: Screening Result & Recommended Next Steps -->
    <div style="display:flex; flex-direction:column; gap: 18px;">
        <div class="card">
            <h3 style="margin-bottom: 8px;">Screening Result</h3>
            <p style="color: var(--text-muted); font-size: 14px;">{{ $explanation }}</p>
        </div>

        <div class="card {{ $nextStepClass }}">
            <h3 style="margin-bottom: 8px;">Recommended Next Steps</h3>
            <p style="font-size: 14px; margin-bottom: 18px;">{{ $recommendation }}</p>

            <div class="no-print" style="display:flex; flex-wrap:wrap; gap: 10px;">
                @if ($risk === 'Moderate Risk')
                    <a href="{{ route('parent.screening.start') }}" class="btn btn-primary">Re-Test</a>
                @else
                    <a href="{{ route('parent.notifications') }}" class="btn btn-primary">View Notifications</a>
                @endif

                <a href="{{ route('parent.screening.start') }}" class="btn btn-outline">Back to Screening</a>
            </div>
        </div>
    </div>
</div>
@endsection