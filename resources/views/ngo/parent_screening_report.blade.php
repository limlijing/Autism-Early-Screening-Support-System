<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>M-CHAT-R Screening Report | AESS Parent Mode</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --aess-primary: #b83a5c;
            --aess-primary-dark: #942b48;
            --aess-soft: #fdf0f3;
            --aess-border: #f1d5dd;
            --aess-ink: #1f2347;
            --aess-muted: #6b7280;
        }

        body {
            background: #faf5f7;
            color: var(--aess-ink);
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif;
            line-height: 1.5;
        }

        .report-topbar {
            background: #ffffff;
            border-bottom: 1px solid var(--aess-border);
            padding: 12px 24px;
            position: sticky;
            top: 0;
            z-index: 20;
        }

        .report-wrap {
            max-width: 980px;
            margin: 24px auto 48px;
            padding: 0 16px;
        }

        .surface-card {
            background: #ffffff;
            border: 1px solid #ece6e8;
            border-radius: 18px;
            box-shadow: 0 4px 18px rgba(31, 35, 71, 0.05);
        }

        .btn-aess {
            background: var(--aess-primary);
            color: #ffffff;
            border: none;
            border-radius: 10px;
            padding: 9px 16px;
            font-size: 0.875rem;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-aess:hover { background: var(--aess-primary-dark); color: #ffffff; }

        .btn-aess-outline {
            background: #ffffff;
            color: var(--aess-ink);
            border: 1px solid #d7cfd2;
            border-radius: 10px;
            padding: 9px 16px;
            font-size: 0.875rem;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-aess-outline:hover { background: var(--aess-soft); color: var(--aess-primary); border-color: var(--aess-border); }

        .child-avatar {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            background: var(--aess-soft);
            color: var(--aess-primary);
            font-weight: 800;
            font-size: 1.4rem;
            display: grid;
            place-items: center;
            flex-shrink: 0;
        }

        .risk-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 16px;
            border-radius: 999px;
            font-weight: 700;
            font-size: 0.9rem;
        }
        .risk-high     { background: #dc2626; color: #ffffff; }
        .risk-moderate { background: #d97706; color: #ffffff; }
        .risk-low      { background: #16a34a; color: #ffffff; }
        .risk-pending  { background: #6b7280; color: #ffffff; }

        .kpi-tile {
            background: #fdf8fa;
            border: 1px solid var(--aess-border);
            border-radius: 14px;
            padding: 16px;
            height: 100%;
        }
        .kpi-label { font-size: 0.78rem; color: var(--aess-muted); font-weight: 600; text-transform: uppercase; letter-spacing: 0.04em; }
        .kpi-val   { font-size: 1.65rem; font-weight: 800; color: var(--aess-ink); line-height: 1.2; margin-top: 2px; }

        .tab-bar {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            background: #ffffff;
            border: 1px solid #ece6e8;
            padding: 6px;
            border-radius: 14px;
        }
        .tab-btn {
            flex: 1 1 auto;
            border: none;
            background: transparent;
            color: #4b5563;
            font-weight: 600;
            font-size: 0.875rem;
            padding: 10px 16px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .tab-btn:hover { background: var(--aess-soft); color: var(--aess-primary); }
        .tab-btn.active { background: var(--aess-primary); color: #ffffff; }

        .domain-bar-track {
            height: 10px;
            border-radius: 999px;
            background: #f1eaec;
            overflow: hidden;
        }
        .domain-bar-fill {
            height: 100%;
            border-radius: 999px;
            background: var(--aess-primary);
        }

        .flag-badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 0.74rem;
            font-weight: 700;
            white-space: nowrap;
        }
        .flag-risk { background: #fee2e2; color: #b91c1c; }
        .flag-ok   { background: #dcfce7; color: #15803d; }

        .referral-box {
            border-radius: 14px;
            padding: 18px 20px;
            border: 1px solid #f5c2c7;
            background: #fff5f5;
        }
        .referral-box-muted {
            border-radius: 14px;
            padding: 16px 20px;
            border: 1px solid #e5e7eb;
            background: #f9fafb;
        }

        .note-card {
            background: var(--aess-soft);
            border-left: 4px solid var(--aess-primary);
            border-radius: 0 12px 12px 0;
            padding: 14px 16px;
        }

        .report-table th {
            font-size: 0.78rem;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            background: var(--aess-soft);
            color: var(--aess-ink);
            border-color: #e9dfe2;
        }
        .report-table td {
            font-size: 0.87rem;
            border-color: #eee6e8;
            vertical-align: top;
        }
        .row-flagged { background: #fff7f7; }

        .report-section { display: none; }
        .report-section.active { display: block; }

        .print-only-header { display: none; }

        @media print {
            body { background: #ffffff !important; }
            .no-print { display: none !important; }
            .report-wrap { max-width: 100% !important; margin: 0 !important; padding: 0 !important; }
            .surface-card { box-shadow: none !important; border: 1px solid #d1d5db !important; border-radius: 8px !important; margin-bottom: 14px !important; }
            .print-only-header { display: block !important; border-bottom: 3px solid var(--aess-primary); padding-bottom: 10px; margin-bottom: 16px; }
            .report-section { display: block !important; }
            tr { page-break-inside: avoid; }
            .page-break-before { page-break-before: always; }
        }
    </style>
</head>
<body>
    <!-- Top Bar -->
    <header class="report-topbar no-print">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mx-auto" style="max-width: 980px;">
            <div class="d-flex align-items-center gap-2">
                <a href="{{ url()->previous() !== url()->current() ? url()->previous() : url('/') }}" class="btn-aess-outline py-1 px-2">
                    <i class="bi bi-arrow-left"></i>
                    <span>Back</span>
                </a>
                <div class="ms-1">
                    <div class="fw-bold" style="color: var(--aess-primary);">Early Support &middot; Screening Report</div>
                    <div class="small text-muted">Parent Mode &middot; M-CHAT-R Assessment</div>
                </div>
            </div>

            @if($bundle)
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <button type="button" onclick="window.print()" class="btn-aess-outline">
                        <i class="bi bi-printer"></i>
                        <span>Print / Save Report (PDF)</span>
                    </button>
                    @if($bundle['canRefer'])
                        <a href="{{ route('parent.report.referral', $bundle['screening']->ScreeningID) }}" target="_blank" class="btn-aess">
                            <i class="bi bi-file-earmark-medical"></i>
                            <span>Download Referral Letter</span>
                        </a>
                    @endif
                </div>
            @endif
        </div>
    </header>

    <main class="report-wrap">
        <!-- Print-Only Official Header -->
        <div class="print-only-header">
            <h4 class="fw-bold mb-0" style="color: var(--aess-primary);">Early Support | Autism Early Screening Support System (AESS)</h4>
            <div class="small text-muted">
                Parent M-CHAT-R Screening Report (Summary, Exception &amp; Detailed Items)
                &middot; Printed {{ date('d M Y, h:i A') }}
            </div>
        </div>

        <!-- Child & Screening Selectors -->
        @if($children->isNotEmpty())
            <form method="GET" action="{{ route('parent.report') }}" class="surface-card p-3 mb-4 no-print">
                <div class="row g-2 align-items-end">
                    <div class="col-12 col-md-5">
                        <label class="form-label small fw-semibold text-muted mb-1">Select Child</label>
                        <select name="child_id" class="form-select" onchange="this.form.submit()">
                            @foreach($children as $child)
                                <option value="{{ $child->ChildID }}" {{ $selectedChild && $selectedChild->ChildID == $child->ChildID ? 'selected' : '' }}>
                                    {{ $child->Cname }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-7">
                        <label class="form-label small fw-semibold text-muted mb-1">Screening Record</label>
                        <select name="screening_id" class="form-select" onchange="this.form.submit()" {{ $screenings->isEmpty() ? 'disabled' : '' }}>
                            @forelse($screenings as $item)
                                <option value="{{ $item->ScreeningID }}" {{ $selectedScreening && $selectedScreening->ScreeningID == $item->ScreeningID ? 'selected' : '' }}>
                                    #{{ $item->ScreeningID }} &mdash; {{ \Carbon\Carbon::parse($item->SscreeningDate)->format('d M Y, h:i A') }}
                                    ({{ $item->SRriskLevel ?: 'Pending' }}{{ $item->SRscore !== null ? ', Score ' . $item->SRscore . '/20' : '' }})
                                </option>
                            @empty
                                <option>No screening records available</option>
                            @endforelse
                        </select>
                    </div>
                </div>
            </form>
        @endif

        @if(! $selectedChild)
            <div class="surface-card p-5 text-center">
                <i class="bi bi-person-plus fs-1" style="color: var(--aess-primary);"></i>
                <h5 class="fw-bold mt-2">No child profile found</h5>
                <p class="text-muted mb-0">Register a child profile and complete an M-CHAT-R screening to view reports here.</p>
            </div>
        @elseif(! $bundle)
            <div class="surface-card p-5 text-center">
                <i class="bi bi-clipboard2-x fs-1" style="color: var(--aess-primary);"></i>
                <h5 class="fw-bold mt-2">No screening report yet for {{ $selectedChild->Cname }}</h5>
                <p class="text-muted mb-0">Complete an M-CHAT-R screening first to generate the detailed report and referral letter.</p>
            </div>
        @else
            @php
                $s = $bundle['screening'];
                $answers = $bundle['answers'];
                $flaggedItems = $bundle['flaggedItems'];
                $domains = $bundle['domains'];
                $notes = $bundle['notes'];
                $routine = $bundle['routineSummary'];
                $riskKey = $bundle['riskKey'];
                $canRefer = $bundle['canRefer'];
                $storedScore = $s->SRscore !== null ? (int) $s->SRscore : $flaggedItems->count();

                $riskBadgeClass = match ($riskKey) {
                    'high'     => 'risk-high',
                    'moderate' => 'risk-moderate',
                    'low'      => 'risk-low',
                    default    => 'risk-pending',
                };

                $riskMessage = match ($riskKey) {
                    'high'     => 'Higher likelihood of developmental differences. Prompt follow-up with a paediatrician, Klinik Kesihatan medical officer, or developmental specialist is strongly recommended.',
                    'moderate' => 'Moderate developmental indicators were observed. Follow-up screening and a consultation with a healthcare professional are advised.',
                    'low'      => 'Low risk indicators on this screening. Continue tracking milestones and daily routines, and repeat screening if new concerns arise.',
                    default    => 'This screening result is still pending evaluation.',
                };
            @endphp

            <!-- Child & Result Hero Card (Always visible) -->
            <section class="surface-card p-4 mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="child-avatar">{{ strtoupper(mb_substr($s->Cname ?: '?', 0, 1)) }}</div>
                        <div>
                            <h4 class="fw-bold mb-1">{{ $s->Cname }}</h4>
                            <div class="small text-muted">
                                {{ $bundle['age'] }} &middot; {{ $s->Cgender }}
                                @if($s->CMykad) &middot; MyKid: {{ $s->CMykad }} @endif
                            </div>
                            <div class="small text-muted">
                                Screening #{{ $s->ScreeningID }} &middot; {{ \Carbon\Carbon::parse($s->SscreeningDate)->format('d M Y, h:i A') }}
                                &middot; Status: <strong>{{ $s->Sstatus }}</strong>
                            </div>
                        </div>
                    </div>

                    <div class="text-md-end">
                        <div class="small text-muted fw-semibold mb-1">M-CHAT-R Risk Result</div>
                        <span class="risk-pill {{ $riskBadgeClass }}">
                            <i class="bi {{ $canRefer ? 'bi-exclamation-triangle-fill' : 'bi-check-circle-fill' }}"></i>
                            {{ $s->SRriskLevel ?: 'Pending' }} Risk
                        </span>
                    </div>
                </div>

                <div class="mt-3 p-3 rounded-3" style="background: #fdf8fa; border: 1px solid var(--aess-border);">
                    <div class="small mb-0"><strong>What this means:</strong> {{ $riskMessage }}</div>
                </div>

                <!-- 4 KPI Tiles -->
                <div class="row g-3 mt-1">
                    <div class="col-6 col-md-3">
                        <div class="kpi-tile">
                            <div class="kpi-label">Total Score</div>
                            <div class="kpi-val">{{ $storedScore }}<span class="fs-6 text-muted fw-normal"> / 20</span></div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="kpi-tile">
                            <div class="kpi-label">Flagged Items</div>
                            <div class="kpi-val">{{ $flaggedItems->count() }}<span class="fs-6 text-muted fw-normal"> / {{ $answers->count() }}</span></div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="kpi-tile">
                            <div class="kpi-label">NGO Notes</div>
                            <div class="kpi-val">{{ $notes->count() }}</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="kpi-tile">
                            <div class="kpi-label">Routine Stars</div>
                            <div class="kpi-val">{{ $routine['stars'] }}</div>
                        </div>
                    </div>
                </div>

                <!-- Referral Letter Callout Banner -->
                <div class="mt-3 {{ $canRefer ? 'referral-box' : 'referral-box-muted' }} no-print">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <div>
                            <div class="fw-bold d-flex align-items-center gap-2">
                                <i class="bi bi-file-earmark-medical {{ $canRefer ? 'text-danger' : 'text-secondary' }}"></i>
                                @if($canRefer)
                                    NGO Referral Letter Ready for Download
                                @else
                                    NGO Referral Letter Not Required
                                @endif
                            </div>
                            <div class="small text-muted mt-1">
                                @if($canRefer)
                                    Bring this official A4 referral letter (including flagged screening items
                                    @if($notes->isNotEmpty()) and NGO guidance from <strong>{{ $notes->first()->Ausername }}</strong>@endif)
                                    to your Klinik Kesihatan medical officer or paediatrician.
                                @else
                                    Referral letters are issued only for <strong>Moderate</strong> or <strong>High</strong> risk screening results.
                                @endif
                            </div>
                        </div>
                        @if($canRefer)
                            <a href="{{ route('parent.report.referral', $s->ScreeningID) }}" target="_blank" class="btn-aess">
                                <i class="bi bi-download"></i>
                                <span>Download Referral Letter (PDF)</span>
                            </a>
                        @endif
                    </div>
                </div>
            </section>

            <!-- Report Type Navigation Tabs -->
            <div class="tab-bar mb-4 no-print" role="tablist">
                <button type="button" class="tab-btn active" data-target="sec-summary">
                    <i class="bi bi-pie-chart"></i> Summary Report
                </button>
                <button type="button" class="tab-btn" data-target="sec-exception">
                    <i class="bi bi-flag"></i> Exception (Flagged: {{ $flaggedItems->count() }})
                </button>
                <button type="button" class="tab-btn" data-target="sec-detailed">
                    <i class="bi bi-list-check"></i> Detailed (All {{ $answers->count() }} Items)
                </button>
            </div>

            <!-- 1. SUMMARY REPORT SECTION -->
            <section id="sec-summary" class="report-section active">
                <div class="row g-3 mb-4">
                    <!-- Domain Breakdown -->
                    <div class="col-12 col-lg-7">
                        <div class="surface-card p-4 h-100">
                            <h6 class="fw-bold mb-1">Domain Summary</h6>
                            <p class="small text-muted mb-3">Number of flagged (at-risk) responses inside each developmental domain.</p>

                            @foreach($domains as $d)
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="small fw-semibold">
                                            <i class="bi {{ $d['icon'] }} me-1" style="color: var(--aess-primary);"></i>
                                            {{ $d['label'] }}
                                        </span>
                                        <span class="small fw-bold">{{ $d['flagged'] }} / {{ $d['total'] }} flagged</span>
                                    </div>
                                    <div class="domain-bar-track">
                                        <div class="domain-bar-fill" style="width: {{ $d['percent'] }}%;"></div>
                                    </div>
                                </div>
                            @endforeach

                            @if($s->SRscore !== null && (int) $s->SRscore !== $flaggedItems->count())
                                <div class="small text-muted mt-2">
                                    <i class="bi bi-info-circle"></i>
                                    Stored total score ({{ $s->SRscore }}/20) differs from currently flagged answers ({{ $flaggedItems->count() }}/20).
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Child & Parent Profile + Routine Follow-up -->
                    <div class="col-12 col-lg-5">
                        <div class="surface-card p-4 h-100">
                            <h6 class="fw-bold mb-3">Profile &amp; Follow-Through</h6>
                            <table class="table table-sm mb-3 small">
                                <tr><th class="text-muted fw-normal border-0">Parent / Guardian</th><td class="border-0 text-end fw-semibold">{{ $s->Pname }}</td></tr>
                                <tr><th class="text-muted fw-normal">Email</th><td class="text-end">{{ $s->Pemail }}</td></tr>
                                <tr><th class="text-muted fw-normal">Address</th><td class="text-end">{{ $s->Paddress ?: 'Not provided' }}</td></tr>
                                <tr><th class="text-muted fw-normal">Date of Birth</th><td class="text-end">{{ \Carbon\Carbon::parse($s->Cdateofbirth)->format('d M Y') }}</td></tr>
                                <tr><th class="text-muted fw-normal">Race</th><td class="text-end">{{ $s->Crace ?: 'Not provided' }}</td></tr>
                            </table>

                            <div class="p-3 rounded-3" style="background: #f9fafb; border: 1px solid #ece6e8;">
                                <div class="small fw-bold mb-1">Daily Routine Progress</div>
                                <div class="d-flex justify-content-between small text-muted">
                                    <span>Completed: <strong class="text-success">{{ $routine['completed'] }}</strong></span>
                                    <span>In Progress: <strong class="text-warning">{{ $routine['in_progress'] }}</strong></span>
                                    <span>Stars: <strong class="text-dark">{{ $routine['stars'] }}</strong></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- NGO Recommendation Notes -->
                <div class="surface-card p-4 mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="fw-bold mb-0">
                            <i class="bi bi-chat-left-text me-1" style="color: var(--aess-primary);"></i>
                            NGO Administrator Guidance &amp; Notes
                        </h6>
                        <span class="small text-muted">{{ $notes->count() }} note(s)</span>
                    </div>

                    @forelse($notes as $note)
                        <div class="note-card mb-2">
                            <div class="small mb-1">{{ $note->NoteMessage }}</div>
                            <div class="text-muted" style="font-size: 0.76rem;">
                                By <strong>{{ $note->Ausername }}</strong>
                                &middot; {{ \Carbon\Carbon::parse($note->SentDateTime)->format('d M Y, h:i A') }}
                                &middot; Status: {{ $note->DeliveryStatus }}
                            </div>
                        </div>
                    @empty
                        <p class="small text-muted mb-0">
                            No recommendation note has been sent by the NGO administrator for this screening yet.
                            @if($canRefer) You can still download the referral letter above for your doctor visit. @endif
                        </p>
                    @endforelse
                </div>
            </section>

            <!-- 2. EXCEPTION REPORT SECTION (Flagged Items Only) -->
            <section id="sec-exception" class="report-section mb-4">
                <div class="surface-card p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h6 class="fw-bold mb-1">Exception Report &mdash; Flagged (At-Risk) Items Only</h6>
                            <p class="small text-muted mb-0">
                                Highlights only the responses contributing to the M-CHAT-R risk score so doctors can review key concerns quickly.
                            </p>
                        </div>
                        <span class="badge bg-danger-subtle text-danger rounded-pill px-3 py-2">{{ $flaggedItems->count() }} item(s) flagged</span>
                    </div>

                    @if($flaggedItems->isEmpty())
                        <div class="p-4 text-center rounded-3" style="background: #f0fdf4; border: 1px solid #bbf7d0;">
                            <i class="bi bi-check-circle text-success fs-3"></i>
                            <div class="fw-semibold text-success mt-1">No at-risk items were flagged in this screening.</div>
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table report-table mb-0">
                                <thead>
                                    <tr>
                                        <th style="width: 6%;">Q#</th>
                                        <th style="width: 18%;">Domain</th>
                                        <th>Screening Question</th>
                                        <th style="width: 10%;">Answer</th>
                                        <th style="width: 20%;">Parent Note</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($flaggedItems as $item)
                                        <tr class="row-flagged">
                                            <td class="fw-bold">{{ $item->QuestionNumber }}</td>
                                            <td class="small">{{ $item->domain_label }}</td>
                                            <td>{{ $item->SQquestionText }}</td>
                                            <td><strong class="text-danger">{{ $item->SAanswerValue }}</strong></td>
                                            <td class="small text-muted">{{ $item->AnswerNote ?: '-' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </section>

            <!-- 3. DETAILED REPORT SECTION (All 20 Items) -->
            <section id="sec-detailed" class="report-section page-break-before mb-4">
                <div class="surface-card p-4">
                    <div class="mb-3">
                        <h6 class="fw-bold mb-1">Detailed Report &mdash; All {{ $answers->count() }} M-CHAT-R Responses</h6>
                        <p class="small text-muted mb-0">
                            Complete question-by-question record. Note: Questions 2, 5, and 12 are reverse-scored (a <em>Yes</em> answer flags risk); all other items flag risk on <em>No</em>.
                        </p>
                    </div>

                    <div class="table-responsive">
                        <table class="table report-table mb-0">
                            <thead>
                                <tr>
                                    <th style="width: 6%;">Q#</th>
                                    <th style="width: 16%;">Domain</th>
                                    <th>Screening Question</th>
                                    <th style="width: 9%;">Answer</th>
                                    <th style="width: 12%;">Flag</th>
                                    <th style="width: 16%;">Parent Note</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($answers as $row)
                                    <tr class="{{ $row->is_flagged ? 'row-flagged' : '' }}">
                                        <td class="fw-bold">{{ $row->QuestionNumber }}</td>
                                        <td class="small">{{ $row->domain_label }}</td>
                                        <td>{{ $row->SQquestionText }}</td>
                                        <td><strong>{{ $row->SAanswerValue }}</strong></td>
                                        <td>
                                            <span class="flag-badge {{ $row->is_flagged ? 'flag-risk' : 'flag-ok' }}">
                                                {{ $row->is_flagged ? 'At Risk' : 'Typical' }}
                                            </span>
                                        </td>
                                        <td class="small text-muted">{{ $row->AnswerNote ?: '-' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">No individual answer records found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- Disclaimer Footer -->
            <div class="small text-muted px-2 pt-2" style="border-top: 1px dashed #d6cdd0;">
                <strong>Disclaimer:</strong> M-CHAT-R is a parent-reported screening checklist, <strong>not</strong> a clinical diagnosis.
                Please consult a qualified paediatrician, Klinik Kesihatan medical officer, or developmental specialist for formal evaluation.
            </div>
        @endif
    </main>

    <script>
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                const targetId = btn.dataset.target;
                document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
                document.querySelectorAll('.report-section').forEach(sec => sec.classList.remove('active'));

                btn.classList.add('active');
                const target = document.getElementById(targetId);
                if (target) target.classList.add('active');
            });
        });
    </script>
</body>
</html>