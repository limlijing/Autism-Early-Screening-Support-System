@extends('parent.layout', [
    'pageTitle' => 'M-CHAT-R Screening',
    'pageCss' => 'screening.css',
    'active' => 'screening',
    'breadcrumb' => 'Home &gt; Parent Mode &gt; <span>M-CHAT-R</span>',
])

@section('content')
<div class="page-header">
    <div>
        <h1>M-CHAT-R Screening</h1>
        <p>A little understanding today. Better support tomorrow.</p>
    </div>
</div>

<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; align-items: start;">
    <!-- Start New Screening Card -->
    <div class="card">
        <span class="q-badge">Selected Child</span>
        <h2 class="question-title">{{ $child->child_name }}</h2>
        <p style="color: var(--text-muted); font-size: 14px; margin-bottom: 20px;">
            This {{ $totalQuestions }}-question developmental checklist takes about 5 minutes. Answer based on your child's usual behaviour.
        </p>
        <div class="card-footer">
            <a href="{{ route('parent.home') }}" class="btn btn-outline">Back to Home</a>
            <a href="{{ route('parent.screening.question', ['step' => 1]) }}" class="btn btn-primary">Start New Screening</a>
        </div>
    </div>

    <!-- Latest Screening Summary Card -->
    @if ($latestRecord)
        @php
            $pillClass = match ($latestRecord->risk_level) {
                'Low Risk' => 'risk-low',
                'Moderate Risk' => 'risk-moderate',
                default => 'risk-high',
            };
        @endphp
        <div class="card">
            <span class="risk-pill {{ $pillClass }}">Latest Result: {{ $latestRecord->risk_level }}</span>
            <h2 class="question-title">Score: {{ $latestRecord->total_score }} / {{ $totalQuestions }}</h2>
            <p style="color: var(--text-muted); font-size: 14px; margin-bottom: 20px;">
                Completed on {{ $latestRecord->date_completed?->format('d M Y, h:i A') }}.
            </p>
            <div class="card-footer">
                <a href="{{ route('parent.screening.result', ['record' => $latestRecord->screening_id]) }}" class="btn btn-outline">
                    View Full Report
                </a>
            </div>
        </div>
    @endif
</div>
@endsection