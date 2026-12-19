<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NGO Referral Letter &mdash; {{ $screening->Cname }}</title>
    <style>
        @page { size: A4; margin: 14mm; }
        body {
            font-family: Arial, Helvetica, sans-serif;
            color: #1f2347;
            background: #f3eff1;
            margin: 0;
            padding: 24px;
            line-height: 1.5;
            font-size: 13px;
        }
        .toolbar {
            max-width: 794px;
            margin: 0 auto 14px;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }
        .btn {
            display: inline-block;
            padding: 9px 16px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            font-weight: 700;
            font-size: 13px;
            text-decoration: none;
        }
        .btn-back { background: #ffffff; color: #1f2347; border: 1px solid #d1d5db; }
        .btn-pdf  { background: #b83a5c; color: #ffffff; }
        .sheet {
            max-width: 794px;
            margin: 0 auto;
            background: #ffffff;
            padding: 40px 44px;
            border-radius: 8px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
        }
        .letterhead {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 3px solid #b83a5c;
            padding-bottom: 12px;
            margin-bottom: 20px;
        }
        .letterhead h1 { margin: 0; font-size: 18px; color: #b83a5c; }
        .letterhead-sub { font-size: 12px; color: #4b5563; margin-top: 2px; }
        .ref-meta { text-align: right; font-size: 12px; color: #374151; }
        .recipient { margin-bottom: 16px; }
        .subject {
            font-weight: 700;
            text-decoration: underline;
            margin: 14px 0 10px;
            font-size: 13px;
        }
        h2 {
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #b83a5c;
            border-bottom: 1px solid #e5e7eb;
            padding-bottom: 3px;
            margin: 18px 0 8px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
        }
        th, td {
            border: 1px solid #d1d5db;
            padding: 6px 8px;
            text-align: left;
            vertical-align: top;
        }
        th { background: #fdf0f3; font-weight: 700; }
        .kv th { width: 26%; }
        .risk-high { color: #b91c1c; font-weight: 700; }
        .risk-mod  { color: #b45309; font-weight: 700; }
        .note-box {
            background: #fdf0f3;
            border-left: 4px solid #b83a5c;
            padding: 8px 12px;
            margin-bottom: 8px;
            font-size: 12px;
        }
        .sig-grid {
            display: flex;
            justify-content: space-between;
            gap: 28px;
            margin-top: 28px;
        }
        .sig-col { width: 48%; font-size: 12px; }
        .sig-line { border-top: 1px solid #374151; margin-top: 38px; padding-top: 4px; }
        .disclaimer {
            font-size: 10.5px;
            color: #6b7280;
            border-top: 1px dashed #d1d5db;
            padding-top: 8px;
            margin-top: 24px;
        }
        @media print {
            body { background: #ffffff; padding: 0; }
            .no-print { display: none !important; }
            .sheet { box-shadow: none; padding: 0; max-width: 100%; border-radius: 0; }
            tr { page-break-inside: avoid; }
        }
    </style>
</head>
<body>
    <div class="toolbar no-print">
        <a href="{{ route('parent.report', ['child_id' => $screening->ChildID, 'screening_id' => $screening->ScreeningID]) }}" class="btn btn-back">
            &larr; Back to Report
        </a>
        <div style="display:flex; align-items:center; gap:10px;">
            <span style="font-size:12px; color:#4b5563;">Select <strong>Save as PDF</strong> in print dialog</span>
            <button type="button" onclick="window.print()" class="btn btn-pdf">Download / Save as PDF</button>
        </div>
    </div>

    <div class="sheet">
        <div class="letterhead">
            <div>
                <h1>Early Support &middot; AESS Referral Unit</h1>
                <div class="letterhead-sub">Autism Early Screening Support System (NGO Administrator Module)</div>
            </div>
            <div class="ref-meta">
                <strong>Ref No:</strong> {{ $refNo }}<br>
                <strong>Date Issued:</strong> {{ date('d F Y') }}
            </div>
        </div>

        <div class="recipient">
            <strong>To:</strong><br>
            Medical Officer / Paediatrician / Clinical Psychologist<br>
            Klinik Kesihatan / Specialist Child Development Clinic
        </div>

        <p style="margin: 0 0 8px;">Dear Doctor / Specialist,</p>

        <div class="subject">RE: REFERRAL FOR FURTHER DEVELOPMENTAL ASSESSMENT (M-CHAT-R SCREENING)</div>

        <p style="margin: 0 0 12px;">
            We respectfully refer the child below for a comprehensive developmental and clinical assessment
            following an elevated risk result on the Modified Checklist for Autism in Toddlers, Revised (M-CHAT-R)
            completed by the parent/guardian via AESS.
        </p>

        <h2>1. Child &amp; Parent / Guardian Details</h2>
        <table class="kv">
            <tr><th>Child Full Name</th><td>{{ $screening->Cname }}</td></tr>
            <tr>
                <th>Date of Birth / Age</th>
                <td>{{ \Carbon\Carbon::parse($screening->Cdateofbirth)->format('d M Y') }} ({{ $age }})</td>
            </tr>
            <tr><th>Gender / Race</th><td>{{ $screening->Cgender }} / {{ $screening->Crace ?: 'Not provided' }}</td></tr>
            <tr><th>MyKid / ID No.</th><td>{{ $screening->CMykad ?: 'Not provided' }}</td></tr>
            <tr><th>Parent / Guardian</th><td>{{ $screening->Pname }} ({{ $screening->Pemail }})</td></tr>
            <tr><th>Occupation</th><td>{{ $screening->Poccupation ?: 'Not provided' }}</td></tr>
            <tr><th>Home Address</th><td>{{ $screening->Paddress ?: 'Not provided' }}</td></tr>
        </table>

        <h2>2. Screening Summary</h2>
        <table class="kv">
            <tr>
                <th>Screening ID &amp; Date</th>
                <td>#{{ $screening->ScreeningID }} &middot; {{ \Carbon\Carbon::parse($screening->SscreeningDate)->format('d M Y, h:i A') }}</td>
            </tr>
            <tr>
                <th>Total Score / Risk Level</th>
                <td>
                    <strong>{{ $screening->SRscore }} / 20</strong> &mdash;
                    <span class="{{ $riskKey === 'high' ? 'risk-high' : 'risk-mod' }}">{{ $screening->SRriskLevel }} Risk</span>
                </td>
            </tr>
            <tr>
                <th>Domain Flagged Breakdown</th>
                <td>
                    @foreach($domains as $d)
                        <strong>{{ $d['label'] }}:</strong> {{ $d['flagged'] }}/{{ $d['total'] }}@if(! $loop->last) &nbsp;|&nbsp; @endif
                    @endforeach
                </td>
            </tr>
        </table>

        <h2>3. Flagged Screening Items ({{ $flaggedItems->count() }} Item(s))</h2>
        @if($flaggedItems->isEmpty())
            <p style="font-size:12px; margin:4px 0;">No individual flagged answers recorded. Please refer to the full detailed screening report.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th style="width:6%;">Q#</th>
                        <th style="width:18%;">Domain</th>
                        <th>Question</th>
                        <th style="width:10%;">Answer</th>
                        <th style="width:18%;">Parent Note</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($flaggedItems as $item)
                        <tr>
                            <td>{{ $item->QuestionNumber }}</td>
                            <td>{{ $item->domain_label }}</td>
                            <td>{{ $item->SQquestionText }}</td>
                            <td><strong>{{ $item->SAanswerValue }}</strong></td>
                            <td>{{ $item->AnswerNote ?: '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        @if($notes->isNotEmpty())
            <h2>4. NGO Administrator Recommendation Notes</h2>
            @foreach($notes as $note)
                <div class="note-box">
                    <div>{{ $note->NoteMessage }}</div>
                    <div style="font-size:11px; color:#6b7280; margin-top:2px;">
                        Issued by <strong>{{ $note->Ausername }}</strong> on {{ \Carbon\Carbon::parse($note->SentDateTime)->format('d M Y, h:i A') }}
                    </div>
                </div>
            @endforeach
        @endif

        <p style="margin-top:14px;">
            Kindly share your assessment findings with the parent/guardian to support timely early intervention
            planning. Thank you for your attention and cooperation.
        </p>

        <div class="sig-grid">
            <div class="sig-col">
                Yours sincerely,
                <div class="sig-line">
                    <strong>{{ $issuedBy ?: 'NGO Administrator' }}</strong><br>
                    Early Intervention Unit, AESS<br>
                    <span style="color:#6b7280;">{{ $issuedBy ? 'Endorsed via NGO note' : 'System-generated referral (pending NGO note)' }}</span>
                </div>
            </div>
            <div class="sig-col">
                Parent / Guardian Acknowledgement,
                <div class="sig-line">
                    <strong>{{ $screening->Pname }}</strong><br>
                    Date: ________________________
                </div>
            </div>
        </div>

        <div class="disclaimer">
            <strong>Disclaimer:</strong> M-CHAT-R is a parent-reported screening tool designed to identify children who may
            benefit from further evaluation. It is <strong>not</strong> a formal medical diagnosis. Clinical assessment by a
            qualified healthcare professional is required.
        </div>
    </div>
</body>
</html>