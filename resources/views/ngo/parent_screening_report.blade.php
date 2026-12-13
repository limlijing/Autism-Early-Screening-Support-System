<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>M-CHAT-R Screening Report</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #f3eff2;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            color: #1f1f24;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 16px 12px 40px;
        }
        .phone-shell {
            width: 100%;
            max-width: 410px;
            background: #faf5f7;
            border-radius: 28px;
            box-shadow: 0 14px 36px rgba(31, 24, 34, 0.12);
            border: 1px solid #eadfe4;
            overflow: hidden;
            padding: 18px 18px 22px;
        }
        .top-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 14px;
        }
        .circle-btn {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            border: none;
            background: #e6e2e5;
            color: #222;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            cursor: pointer;
        }
        .pill-header {
            background: #fff;
            border-radius: 999px;
            padding: 7px 22px;
            font-weight: 700;
            font-size: 0.98rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }
        .soft-card {
            background: #fff;
            border-radius: 18px;
            padding: 16px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
            margin-bottom: 14px;
        }
        .avatar-circle {
            width: 54px;
            height: 54px;
            border-radius: 50%;
            background: linear-gradient(135deg, #ffd8e4, #ffe9cf);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            font-weight: 700;
            color: #9c3654;
            flex-shrink: 0;
        }
        .risk-pill {
            display: inline-block;
            padding: 8px 32px;
            border-radius: 999px;
            font-weight: 700;
            font-size: 1rem;
            margin: 6px 0 10px;
        }
        .risk-Low      { background: #2eb85c; color: #fff; }
        .risk-Moderate { background: #f4c414; color: #1f1f24; }
        .risk-High     { background: #dc3545; color: #fff; }
        .progress-track {
            height: 16px;
            background: #fff;
            border: 1.5px solid #6c6c75;
            border-radius: 999px;
            overflow: hidden;
            flex: 1;
        }
        .progress-fill {
            height: 100%;
            border-radius: 999px;
            transition: width .35s ease;
        }
        .action-main-btn {
            width: 100%;
            border: none;
            border-radius: 14px;
            padding: 12px 16px;
            background: #e2e4e9;
            color: #1a66cc;
            font-weight: 700;
            font-size: 0.95rem;
            cursor: pointer;
            transition: background .15s ease;
        }
        .action-main-btn:hover {
            background: #d5d8e0;
        }
        .step-screen { display: none; }
        .step-screen.active { display: block; }
        .dots-nav {
            display: flex;
            justify-content: center;
            gap: 8px;
            margin-top: 12px;
        }
        .dot-btn {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            border: 1.5px solid #555;
            background: transparent;
            padding: 0;
            cursor: pointer;
        }
        .dot-btn.active {
            background: #222;
        }
        .ngo-note-box {
            background: #fff5f7;
            border-left: 4px solid #dc3545;
            border-radius: 10px;
            padding: 10px 12px;
            margin-bottom: 8px;
            font-size: 0.85rem;
        }
        @media print {
            body { background: #fff; padding: 0; }
            .no-print { display: none !important; }
            .phone-shell { max-width: 100%; box-shadow: none; border: none; border-radius: 0; }
            .step-screen { display: block !important; page-break-inside: avoid; margin-bottom: 18px; }
        }
    </style>
</head>
<body>

<!-- Quick Switcher Bar for Multi-Child Parents -->
<div class="no-print mb-3" style="width:100%; max-width:410px;">
    <form method="get" action="{{ route('parent.report') }}" class="d-flex gap-2">
        <select name="child_id" class="form-select form-select-sm" onchange="this.form.submit()">
            @foreach ($children as $c)
                <option value="{{ (int) $c['ChildID'] }}" @selected($child && (int) $child['ChildID'] === (int) $c['ChildID'])>
                    Child: {{ $c['Cname'] }}
                </option>
            @endforeach
        </select>
        @if ($screenings)
            <select name="screening_id" class="form-select form-select-sm" onchange="this.form.submit()">
                @foreach ($screenings as $s)
                    <option value="{{ (int) $s['ScreeningID'] }}" @selected($screeningId === (int) $s['ScreeningID'])>
                        #{{ (int) $s['ScreeningID'] }} ({{ $s['SscreeningDate'] }} - {{ $s['SRriskLevel'] }})
                    </option>
                @endforeach
            </select>
        @endif
    </form>
</div>

@if (!$child || !$screening)
    <div class="phone-shell text-center py-5">
        <h5>No screening result found</h5>
        <p class="text-muted small">Complete an M-CHAT-R screening first to view the report summary.</p>
        <a href="{{ $homeUrl }}" class="btn btn-sm btn-outline-secondary">Back</a>
    </div>
@else
    @php
        $childName = $child['Cname'];
        $childAge  = $repo->ageText($child['Cdateofbirth'] ?? null);
        $initial   = strtoupper(mb_substr(trim((string) $childName), 0, 1) ?: '?');
        $totalPct  = round(($totalScore / 20) * 100);
    @endphp

    <div class="phone-shell">
        <!-- SCREEN 0: M-CHAT-R RESULT -->
        <div class="step-screen {{ $initialStep === 0 ? 'active' : '' }}" id="screen-0">
            <div class="top-bar no-print">
                <a href="{{ $homeUrl }}" class="circle-btn text-decoration-none">&larr;</a>
                <div class="pill-header">M-CHAT-R Result</div>
                <span style="width:34px;"></span>
            </div>

            <div class="soft-card d-flex align-items-center gap-3">
                <div class="avatar-circle">{{ $initial }}</div>
                <div>
                    <div class="fw-bold">{{ $childName }}</div>
                    <div class="small text-muted">{{ $childAge }} &middot; Autism Level: {{ $riskLevel }}</div>
                </div>
            </div>

            <div class="soft-card text-center">
                <h5 class="fw-bold mb-1">Screening Result</h5>
                <div class="small fw-semibold text-muted">Risk Result</div>
                <div class="risk-pill risk-{{ $riskLevel }}">{{ $riskLevel }}</div>
                <p class="small text-muted mb-3">{{ $riskShortDesc }}</p>
                <button type="button" class="action-main-btn no-print" onclick="goStep(1)">View Full Report &rarr;</button>
            </div>

            <div class="soft-card mb-0">
                <div class="fw-bold small mb-2">Domain Summary</div>
                <table class="table table-sm mb-0 small">
                    <tbody>
                    @foreach ($domains as $idx => $dom)
                        <tr style="cursor:pointer;" onclick="goStep({{ $idx + 1 }})">
                            <td>{{ $dom['title'] }}</td>
                            <td class="text-end fw-semibold">{{ $dom['score'] }}/{{ $dom['max'] }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- SCREENS 1-3: DOMAIN SUMMARIES -->
        @foreach ($domains as $idx => $dom)
            @php
                $stepNum = $idx + 1;
                $pct     = $dom['max'] > 0 ? round(($dom['score'] / $dom['max']) * 100) : 0;
            @endphp
            <div class="step-screen {{ $initialStep === $stepNum ? 'active' : '' }}" id="screen-{{ $stepNum }}">
                <div class="top-bar no-print">
                    <button type="button" class="circle-btn" onclick="goStep({{ $stepNum - 1 }})">&larr;</button>
                    <div class="pill-header">Screening Report</div>
                    <span style="width:34px;"></span>
                </div>

                <div class="soft-card d-flex align-items-center gap-3">
                    <div class="avatar-circle">{{ $initial }}</div>
                    <div class="text-center flex-grow-1">
                        <div class="fw-bold">{{ $childName }}</div>
                        <div class="small fw-semibold">{{ $monthName }} Screening Result</div>
                        <div class="small">
                            <span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:{{ $riskDotColor }};margin-right:4px;"></span>
                            {{ $riskLevel }}
                        </div>
                    </div>
                </div>

                <div class="soft-card mb-0">
                    <div class="text-center small fw-semibold text-muted">Assessment Summary :</div>
                    <h5 class="text-center fw-bold mb-3">{{ $dom['title'] }}</h5>
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <div class="progress-track">
                            <div class="progress-fill" style="width:{{ $pct }}%; background:{{ $dom['barColor'] }};"></div>
                        </div>
                        <strong class="small">{{ $dom['score'] }}/{{ $dom['max'] }}</strong>
                    </div>
                    <div class="small mb-2"><strong>Level:</strong> {{ $dom['level'] }}</div>
                    <p class="small mb-2"><strong>Summary:</strong> {{ $childName }} {{ $dom['summary'] }}</p>
                    <p class="small mb-2"><strong>What this means:</strong> {{ $dom['meaning'] }}</p>
                    <div class="small mb-3">
                        <strong>Try at home:</strong>
                        <ul class="ps-3 mb-0 mt-1">
                            @foreach ($dom['tips'] as $tip)
                                <li>{{ $tip }}</li>
                            @endforeach
                        </ul>
                    </div>
                    <button type="button" class="action-main-btn no-print" onclick="goStep({{ $stepNum + 1 }})">Next Summary &rarr;</button>
                </div>
            </div>
        @endforeach

        <!-- SCREEN 4: OVERALL SUMMARY -->
        <div class="step-screen {{ $initialStep === 4 ? 'active' : '' }}" id="screen-4">
            <div class="top-bar no-print">
                <button type="button" class="circle-btn" onclick="goStep(3)">&larr;</button>
                <div class="pill-header">Overall Summary</div>
                <span style="width:34px;"></span>
            </div>

            <div class="soft-card mb-0">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="avatar-circle">{{ $initial }}</div>
                    <div class="text-center flex-grow-1">
                        <div class="fw-bold">{{ $monthName }} Screening Result</div>
                        <div class="fw-bold">{{ $childName }}</div>
                        <div class="small">
                            Risk Result :
                            <span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:{{ $riskDotColor }};margin:0 3px;"></span>
                            <strong>{{ $riskLevel }}</strong>
                        </div>
                    </div>
                </div>

                <h6 class="text-center fw-bold mb-2">Total Score : {{ $totalScore }}/20</h6>
                <div class="progress-track mb-3" style="width:100%;">
                    <div class="progress-fill" style="width:{{ $totalPct }}%; background:{{ $riskDotColor }};"></div>
                </div>

                <p class="small mb-3">
                    {{ $childName }} scored <strong>{{ $totalScore }}</strong> out of 20 on the M-CHAT-R screening.
                    This is a screening result, not a medical diagnosis.
                </p>

                <div class="small mb-3">
                    <strong>Domain overview:</strong>
                    <ul class="ps-3 mb-0 mt-1">
                        @foreach ($domains as $dom)
                            <li>{{ $dom['title'] }}: <strong>{{ $dom['score'] }}/{{ $dom['max'] }}</strong></li>
                        @endforeach
                    </ul>
                </div>

                <button type="button" class="action-main-btn no-print" onclick="goStep(5)">Next Recommendations &rarr;</button>
            </div>
        </div>

        <!-- SCREEN 5: RECOMMENDATION -->
        <div class="step-screen {{ $initialStep === 5 ? 'active' : '' }}" id="screen-5">
            <div class="top-bar no-print">
                <button type="button" class="circle-btn" onclick="goStep(4)">&larr;</button>
                <div class="pill-header">Recommendation</div>
                <span style="width:34px;"></span>
            </div>

            <div class="soft-card mb-0">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="avatar-circle">{{ $initial }}</div>
                    <div class="text-center flex-grow-1">
                        <div class="fw-bold">{{ $monthName }} Screening Result</div>
                        <div class="fw-bold">{{ $childName }}</div>
                        <div class="small">
                            Risk Result :
                            <span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:{{ $riskDotColor }};margin:0 3px;"></span>
                            <strong>{{ $riskLevel }}</strong>
                        </div>
                    </div>
                </div>

                <div class="text-center mb-3">
                    <span class="pill-header d-inline-block border" style="font-size:0.88rem;">Recommended next steps:</span>
                </div>

                <ol class="small ps-3 mb-3">
                    <li class="mb-2">Do the M-CHAT-R follow-up questions to check the answers that raised concern.</li>
                    <li class="mb-2">Talk to your child's doctor or a child development specialist about the result.</li>
                    <li class="mb-2">Keep using the home tips from each domain page.</li>
                    <li class="mb-2">Repeat the screening if you notice new changes or as recommended.</li>
                </ol>

                @if ($ngoNotes)
                    <div class="mb-3">
                        <div class="small fw-bold text-danger mb-1">Recommendation from the NGO:</div>
                        @foreach ($ngoNotes as $note)
                            <div class="ngo-note-box">
                                <div>{!! nl2br(e($note['NoteMessage'])) !!}</div>
                                <div class="text-muted mt-1" style="font-size:0.74rem;">Sent {{ $note['SentDateTime'] }}</div>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="d-flex gap-2 justify-content-center mb-3 no-print">
                    <button type="button" class="btn btn-sm btn-outline-dark rounded-pill px-3" onclick="window.print()">Download PDF</button>
                    <button type="button" class="btn btn-sm btn-outline-dark rounded-pill px-3" onclick="shareReport()">Share with Doctor</button>
                </div>

                <button type="button" class="action-main-btn no-print" onclick="goStep(0)">Go to Home &rarr;</button>
            </div>
        </div>

        <!-- Pagination Dots (Steps 1 to 5) -->
        <div class="dots-nav no-print" id="dotsNav" style="{{ $initialStep === 0 ? 'display:none;' : '' }}">
            @for ($i = 1; $i <= 5; $i++)
                <button type="button" class="dot-btn {{ $initialStep === $i ? 'active' : '' }}" id="dot-{{ $i }}" onclick="goStep({{ $i }})"></button>
            @endfor
        </div>
    </div>
@endif

<script>
const shareSummaryText = @json(
    ($child ? $child['Cname'] : 'Child')
    . ' - M-CHAT-R Screening Summary (' . ($screening ? $screening['SscreeningDate'] : '') . '): '
    . $riskLevel . ' Risk (Total Score: ' . $totalScore . '/20). '
    . 'Social Interaction: ' . $domains[0]['score'] . '/7, '
    . 'Communication: ' . $domains[1]['score'] . '/7, '
    . 'Repetitive Behaviour: ' . $domains[2]['score'] . '/6.'
);

function goStep(step) {
    document.querySelectorAll('.step-screen').forEach(el => el.classList.remove('active'));
    const target = document.getElementById('screen-' + step);
    if (target) {
        target.classList.add('active');
    }
    const dotsNav = document.getElementById('dotsNav');
    if (dotsNav) {
        dotsNav.style.display = step === 0 ? 'none' : 'flex';
    }
    for (let i = 1; i <= 5; i++) {
        const dot = document.getElementById('dot-' + i);
        if (dot) {
            dot.classList.toggle('active', i === step);
        }
    }
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function shareReport() {
    if (navigator.share) {
        navigator.share({ title: 'M-CHAT-R Screening Summary', text: shareSummaryText, url: window.location.href });
    } else if (navigator.clipboard) {
        navigator.clipboard.writeText(shareSummaryText + '\n' + window.location.href).then(() => {
            alert('Screening summary copied to clipboard so you can paste and share it with your doctor.');
        });
    } else {
        alert(shareSummaryText);
    }
}
</script>
</body>
</html>