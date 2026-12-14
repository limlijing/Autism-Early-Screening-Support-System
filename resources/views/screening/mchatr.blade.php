@extends('parent.layout', [
    'pageTitle' => 'M-CHAT-R Question ' . $step,
    'pageCss' => 'screening.css',
    'active' => 'screening',
    'breadcrumb' => 'Home &gt; Parent Mode &gt; <span>M-CHAT-R</span>',
])

@section('content')
<div class="page-header">
    <div>
        <h1>M-CHAT-R TM — {{ $child->child_name }}</h1>
        <p>A little understanding today. Better support tomorrow.</p>
    </div>
</div>

<div class="screening-grid">
    <!-- Left Column: Progress & 1–20 Grid -->
    <div>
        <div class="card">
            <div class="progress-header">
                <span>Progress: {{ $step }} / {{ $totalQuestions }}</span>
                <span>{{ $progressPct }}%</span>
            </div>
            <div class="progress-track">
                <div class="progress-fill" style="width: {{ $progressPct }}%;"></div>
            </div>

            <div class="q-grid">
                @php
                    $maxReachable = min($totalQuestions, count($answers) + 1);
                @endphp
                @foreach ($questions as $index => $q)
                    @php
                        $qIndex = $index + 1;
                        $pillClass = 'q-pill';
                        if ($qIndex === $step) {
                            $pillClass .= ' active';
                        } elseif (isset($answers[$q->question_number])) {
                            $pillClass .= ' done';
                        }
                        $canJump = ($qIndex <= $maxReachable);
                    @endphp

                    @if ($canJump)
                        <a href="{{ route('parent.screening.question', ['step' => $qIndex]) }}"
                           class="{{ $pillClass }}"
                           title="Go to Question {{ $qIndex }}">
                            {{ $qIndex }}
                        </a>
                    @else
                        <span class="{{ $pillClass }} disabled" title="Answer previous questions first">
                            {{ $qIndex }}
                        </span>
                    @endif
                @endforeach
            </div>
            <small style="color: var(--text-muted); font-size: 11px;">● Current question</small>
        </div>

        <div class="tip-card">
            <strong>One question at a time</strong>
            Take your time. Choose the answer that best describes your child's usual behaviour.
        </div>
    </div>

    <!-- Right Column: Active Question Card -->
    <div class="card question-card">
        <div style="display:flex; justify-content:space-between; align-items:center;">
            <span class="q-badge">Question {{ $step }}</span>
            <small style="color: var(--text-muted);">Select one answer</small>
        </div>

        <h2 class="question-title">{{ $currentQuestion->question_text }}</h2>

        @error('answer')
            <p style="color: #dc2626; font-size: 13px; margin-bottom: 12px; font-weight: 600;">
                {{ $message }}
            </p>
        @enderror

        <form method="POST" action="{{ route('parent.screening.answer', ['step' => $step]) }}">
            @csrf

            <div class="radio-row">
                <label class="radio-card">
                    <input type="radio" name="answer" value="Yes" {{ $selectedAnswer === 'Yes' ? 'checked' : '' }}>
                    <span>Ya</span>
                </label>
                <label class="radio-card">
                    <input type="radio" name="answer" value="No" {{ $selectedAnswer === 'No' ? 'checked' : '' }}>
                    <span>Tidak</span>
                </label>
            </div>

            <textarea name="note" class="note-box" placeholder="Optional observation note">{{ old('note', $savedNote) }}</textarea>

            <div class="card-footer">
                @if ($step > 1)
                    <button type="submit" name="action" value="back" class="btn btn-outline">Back</button>
                @else
                    <span></span>
                @endif

                <button type="submit" name="action" value="next" class="btn btn-primary">
                    {{ $step < $totalQuestions ? 'Next' : 'Submit' }}
                </button>
            </div>
        </form>
    </div>
</div>
@endsection