<?php

namespace App\Http\Controllers;

use App\Models\ParentProfile;
use App\Services\NgoRepository;
use App\Services\ParentNotificationService;
use Illuminate\Http\Request;

class NgoController extends Controller
{
    private const REPORT_TYPES = [
    'Screening Records',
    'Risk Distribution Summary',
    'Activity Summary',
];

    public function __construct(private NgoRepository $repo)
    {
    }

    private function adminUsername(): string
    {
        $user = auth()->user();
        return $user?->administrator?->Ausername ?? 'admin1';
    }

    // ============================ Accounts ============================

    public function accounts(Request $request)
    {
        $q    = trim((string) $request->query('q', ''));
        $role = (string) $request->query('role', '');
        if (!in_array($role, ['', 'Parent', 'Child'], true)) {
            $role = '';
        }

        $accounts      = $this->repo->accounts($role, $q);
        $totalParents  = $this->repo->countParents();
        $totalChildren = $this->repo->countChildren();

        return view('ngo.accounts', compact(
            'q',
            'role',
            'accounts',
            'totalParents',
            'totalChildren'
        ));
    }

    public function accountView(Request $request)
    {
        $type     = (string) $request->query('type', '');
        $id       = (string) $request->query('id', '');
        $parent   = null;
        $child    = null;
        $latest   = null;
        $children = [];

        if ($type === 'parent') {
            $parent = $this->repo->parent($id);
            if ($parent) {
                $children = $this->repo->childrenOfParent($id);
            }
        } elseif ($type === 'child') {
            $child = $this->repo->child((int) $id);
            if ($child) {
                $latest = $this->repo->latestScreening((int) $id);
            }
        }

        if (!$parent && !$child) {
            return redirect()
                ->route('admin.accounts')
                ->with('error', 'Account not found.');
        }

        $repo = $this->repo;

        return view('ngo.account_view', compact(
            'parent',
            'child',
            'latest',
            'children',
            'repo'
        ));
    }

    // ============================ Statistics Dashboard ============================

    public function dashboard(Request $request)
    {
        $defaultStart = date('Y-m-d', strtotime('-12 months'));
        $defaultEnd   = date('Y-m-d');

        $start      = (string) $request->query('start', $defaultStart);
        $end        = (string) $request->query('end', $defaultEnd);
        $riskFilter = (string) $request->query('risk', '');
        $status     = (string) $request->query('status', '');

        if (!$this->repo->isValidDate($start) || !$this->repo->isValidDate($end) || $start > $end) {
            session()->flash('warning', 'Invalid date range: the start date must not be later than the end date. Showing the last 12 months.');
            $start = $defaultStart;
            $end   = $defaultEnd;
        }

        if (!in_array($riskFilter, ['', 'Low', 'Moderate', 'High'], true)) {
            $riskFilter = '';
        }

        if (!in_array($status, ['', 'Completed', 'Pending Review'], true)) {
            $status = '';
        }

        $totalParents     = $this->repo->countParents();
        $totalChildren    = $this->repo->countChildren();
        $totalUsers       = $totalParents + $totalChildren;
        $totalScreenings  = $this->repo->countScreenings($start, $end);
        $risk             = $this->repo->riskCounts($start, $end);
        $monthRows        = $this->repo->monthlyStats($start, $end);
        $highRiskChildren = $this->repo->highRiskChildren();
        $notScreened      = $this->repo->notScreened($start, $end);
        $questionStats    = $this->repo->questionStats($start, $end);
        $activityRows     = $this->repo->activityStats();

        $riskPercent = [];
        foreach ($risk as $level => $count) {
            $riskPercent[$level] = $totalScreenings > 0
                ? round(($count / $totalScreenings) * 100, 1)
                : 0;
        }

        $allNotes         = $this->repo->notes('', '');
        $notesByScreening = [];
        foreach ($allNotes as $n) {
            $notesByScreening[(int) $n['NScreeningID']][] = $n;
        }

        $allRangeScreenings  = $this->repo->screeningRecords($start, $end, '');
        $pendingReviewsCount = 0;
        foreach ($allRangeScreenings as $s) {
            $hasNote = !empty($notesByScreening[(int) $s['ScreeningID']]);
            if ($s['SRriskLevel'] !== 'Low' && !$hasNote) {
                $pendingReviewsCount++;
            }
        }

        $rawSummary  = $this->repo->screeningRecords($start, $end, $riskFilter);
        $summaryRows = [];
        foreach ($rawSummary as $r) {
            $sid       = (int) $r['ScreeningID'];
            $hasNote   = !empty($notesByScreening[$sid]);
            $rowStatus = ($r['SRriskLevel'] !== 'Low' && !$hasNote) ? 'Pending Review' : 'Completed';
            if ($status !== '' && $rowStatus !== $status) {
                continue;
            }
            $r['ReviewStatus'] = $rowStatus;
            $summaryRows[]     = $r;
        }

        if ($request->query('export') === 'csv') {
            $filename = 'screening_summary_' . date('Ymd_His') . '.csv';

            return response()->streamDownload(function () use ($start, $end, $riskFilter, $status, $summaryRows) {
                echo "\xEF\xBB\xBF";
                $out = fopen('php://output', 'w');
                fputcsv($out, ['Screening Summary Report']);
                fputcsv($out, ['Date range', $start . ' to ' . $end]);
                fputcsv($out, ['Risk filter', $riskFilter ?: 'All']);
                fputcsv($out, ['Status filter', $status ?: 'All']);
                fputcsv($out, []);
                fputcsv($out, ['Screening ID', 'Date', 'Child Name', 'Parent', 'Score', 'Status', 'Risk Level']);

                foreach ($summaryRows as $r) {
                    fputcsv($out, [
                        '#' . $r['ScreeningID'],
                        $r['SscreeningDate'],
                        $r['Cname'],
                        $r['Pname'],
                        $r['SRscore'] . ' / 20',
                        $r['ReviewStatus'],
                        $r['SRriskLevel'],
                    ]);
                }
                fclose($out);
            }, $filename, [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]);
        }

        $childCache = [];
        $detailsMap = [];
        foreach ($summaryRows as $r) {
            $sid = (int) $r['ScreeningID'];
            $cid = (int) $r['ChildID'];

            if (!isset($childCache[$cid])) {
                $childCache[$cid] = $this->repo->child($cid);
            }
            $childInfo = $childCache[$cid];
            $answers   = $this->repo->answers($sid);
            $rowNotes  = $notesByScreening[$sid] ?? [];

            $detailsMap[$sid] = [
                'screeningId' => $sid,
                'date'        => $r['SscreeningDate'],
                'score'       => (int) $r['SRscore'],
                'riskLevel'   => $r['SRriskLevel'],
                'status'      => $r['ReviewStatus'],
                'childId'     => $cid,
                'childName'   => $r['Cname'],
                'childAge'    => $childInfo ? $this->repo->ageText($childInfo['Cdateofbirth'] ?? null) : '-',
                'childDob'    => $childInfo ? (($childInfo['Cdateofbirth'] ?? '') ?: '-') : '-',
                'childGender' => $childInfo ? (($childInfo['Cgender'] ?? '') ?: '-') : '-',
                'childMykad'  => $childInfo ? $this->repo->maskMykad($childInfo['CMykad'] ?? '') : '-',
                'parentName'  => $r['Pname'],
                'parentEmail' => $r['Pemail'],
                'answers'     => $answers,
                'notes'       => array_map(fn ($n) => [
                    'message' => $n['NoteMessage'],
                    'sent'    => $n['SentDateTime'],
                    'status'  => $n['DeliveryStatus'],
                ], $rowNotes),
            ];
        }

        $activityLogs = [];
        foreach ($allRangeScreenings as $s) {
            $activityLogs[] = [
                'time'  => $s['SscreeningDate'] . ' 12:00:00',
                'label' => date('d M Y', strtotime($s['SscreeningDate'])),
                'text'  => $s['Cname'] . ' completed screening (' . $s['SRriskLevel'] . ' Risk)',
                'color' => $s['SRriskLevel'] === 'High'
                    ? '#dc3545'
                    : ($s['SRriskLevel'] === 'Moderate' ? '#ffc107' : '#198754'),
            ];
        }
        foreach ($allNotes as $n) {
            $activityLogs[] = [
                'time'  => $n['SentDateTime'],
                'label' => date('d M Y', strtotime($n['SentDateTime'])),
                'text'  => 'Note sent to ' . $n['Pname'] . ' for ' . $n['Cname'] . ' (' . $n['DeliveryStatus'] . ')',
                'color' => '#0d6efd',
            ];
        }
        usort($activityLogs, fn ($a, $b) => strcmp($b['time'], $a['time']));
        $activityLogs = array_slice($activityLogs, 0, 7);

        $exportCsvUrl = route('admin.dashboard', [
            'start'  => $start,
            'end'    => $end,
            'risk'   => $riskFilter,
            'status' => $status,
            'export' => 'csv',
        ]);

        return view('ngo.dashboard', compact(
            'start',
            'end',
            'riskFilter',
            'status',
            'totalParents',
            'totalChildren',
            'totalUsers',
            'totalScreenings',
            'risk',
            'riskPercent',
            'monthRows',
            'highRiskChildren',
            'notScreened',
            'questionStats',
            'activityRows',
            'pendingReviewsCount',
            'summaryRows',
            'detailsMap',
            'activityLogs',
            'exportCsvUrl'
        ));
    }

    // ============================ Records & History ============================

    public function records(Request $request)
    {
        $defaultStart = date('Y-m-d', strtotime('-12 months'));
        $defaultEnd   = date('Y-m-d');

        $start = (string) $request->query('start', $defaultStart);
        $end   = (string) $request->query('end', $defaultEnd);
        $risk  = (string) $request->query('risk', '');

        if (!$this->repo->isValidDate($start) || !$this->repo->isValidDate($end) || $start > $end) {
            session()->flash('warning', 'Invalid date range: the start date must not be later than the end date. Showing the last 12 months.');
            $start = $defaultStart;
            $end   = $defaultEnd;
        }

        if (!in_array($risk, ['', 'Low', 'Moderate', 'High'], true)) {
            $risk = '';
        }

        $records = $this->repo->screeningRecords($start, $end, $risk);

        return view('ngo.records', compact('start', 'end', 'risk', 'records'));
    }

    public function history(Request $request)
    {
        $childId     = (int) $request->query('child_id', 0);
        $screeningId = (int) $request->query('screening_id', 0);

        $children   = $this->repo->childrenForSelect();
        $child      = null;
        $screenings = [];
        $screening  = null;
        $answers    = null;

        if ($childId > 0) {
            $child = $this->repo->child($childId);
            if ($child) {
                $screenings = $this->repo->screeningsOfChild($childId);
            }
        }

        if ($child && $screeningId > 0) {
            $screening = $this->repo->screeningOfChild($screeningId, $childId);
            if ($screening) {
                $answers = $this->repo->answers($screeningId);
            }
        }

        return view('ngo.history', compact(
            'childId',
            'screeningId',
            'children',
            'child',
            'screenings',
            'screening',
            'answers'
        ));
    }

    // ============================ Recommendation Notes ============================

    public function notes(Request $request)
    {
        $preselect = (int) $request->query('screening_id', 0);
        $fStatus   = (string) $request->query('status', '');
        $fParent   = (string) $request->query('parent', '');

        if (!in_array($fStatus, ['', 'Sent', 'Read', 'Failed'], true)) {
            $fStatus = '';
        }

        $screeningList = $this->repo->screeningOptions(200);
        $parents       = $this->repo->parentsList();
        $notes         = $this->repo->notes($fStatus, $fParent);

        return view('ngo.notes', compact(
            'preselect',
            'fStatus',
            'fParent',
            'screeningList',
            'parents',
            'notes'
        ));
    }

    public function notesAction(Request $request)
    {
        $action = (string) $request->input('action', '');

        if ($action === 'send') {
            $screeningId = (int) $request->input('screening_id', 0);
            $message     = trim((string) $request->input('note_message', ''));
            $errors      = [];

            $info = $this->repo->screeningOwner($screeningId);
            if (!$info) {
                $errors[] = 'Please choose a screening record.';
            }
            if ($message === '') {
                $errors[] = 'The note message is required.';
            } elseif (mb_strlen($message) > 1000) {
                $errors[] = 'The note message must not be longer than 1000 characters.';
            }

            if ($errors) {
                return redirect()
                    ->route('admin.notes', ['screening_id' => $screeningId])
                    ->withInput()
                    ->with('form_errors', $errors);
            }

            try {
                $noteId = $this->repo->addNote($this->adminUsername(), $info['CPemail'], $screeningId, $message);

                $parentProfile = ParentProfile::where('Pemail', $info['CPemail'])->first();
                $emailSent = false;
                if ($parentProfile) {
                    $notifMsg = "New NGO Recommendation Note for {$info['Cname']}: {$message}";
                    $emailSent = app(ParentNotificationService::class)->notifyParent(
                        recipient: $parentProfile,
                        message: $notifMsg,
                        subject: "AESS Recommendation Note for {$info['Cname']}",
                        actionUrl: route('parent.report', ['screening_id' => $screeningId]),
                        actionLabel: 'View Screening Report',
                    );
                }

                if (!$emailSent) {
                    $this->repo->updateNoteStatus($noteId, 'Failed');
                }

                return redirect()
                    ->route('admin.notes')
                    ->with('success', $emailSent
                        ? 'Recommendation note sent and emailed to the parent of ' . $info['Cname'] . '.'
                        : 'Recommendation note saved for ' . $info['Cname'] . ', but email delivery failed.');
            } catch (\Throwable $ex) {
                return redirect()
                    ->route('admin.notes', ['screening_id' => $screeningId])
                    ->withInput()
                    ->with('form_errors', ['The note could not be saved. Please try again.']);
            }
        }

        if ($action === 'delete') {
            $id     = (int) $request->input('id', 0);
            $status = $this->repo->noteStatus($id);

            if ($status === 'Failed') {
                $this->repo->deleteNote($id);
                return redirect()->route('admin.notes')->with('success', 'Note deleted.');
            }

            return redirect()
                ->route('admin.notes')
                ->with('error', 'Only notes with the status Failed can be deleted.');
        }

        return redirect()->route('admin.notes');
    }

    // ============================ Screening Questions ============================

    public function questions()
    {
        $questions = $this->repo->questions();
        return view('ngo.questions', compact('questions'));
    }

    public function questionsAction(Request $request)
    {
        $id     = (int) $request->input('id', 0);
        $action = (string) $request->input('action', '');

        if ($action === 'toggle') {
            $new = $this->repo->toggleQuestion($id, $this->adminUsername());
            if ($new !== null) {
                return redirect()
                    ->route('admin.questions')
                    ->with('success', "Question status changed to {$new}.");
            }
        } elseif ($action === 'delete') {
            if ($this->repo->deleteQuestion($id)) {
                return redirect()->route('admin.questions')->with('success', 'Question deleted.');
            }

            return redirect()
                ->route('admin.questions')
                ->with('error', 'This question is already used in screening answers, so it cannot be deleted. Set it to Inactive instead.');
        }

        return redirect()->route('admin.questions');
    }

    public function questionForm(Request $request)
{
    $id      = (int) ($request->query('id', $request->input('id', 0)));
    $editing = $id > 0;
    $form    = ['number' => '', 'text' => '', 'status' => 'Active'];

    if ($editing) {
        $row = $this->repo->question($id);
        if (!$row) {
            return redirect()
                ->route('admin.questions')
                ->with('error', 'Question not found.');
        }
        $form = [
            'number' => $row['SQquestionNumber'],
            'text'   => $row['SQquestionText'],
            'status' => $row['SQactiveStatus'],
        ];
    }

    if ($request->isMethod('post')) {
        $submitted = [
            'number' => trim((string) $request->input('number', '')),
            'text'   => trim((string) $request->input('text', '')),
            'status' => (string) $request->input('status', ''),
        ];
        $errors = [];

        if (filter_var($submitted['number'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
            $errors[] = 'Question number must be a whole number of 1 or more.';
        }
        if ($submitted['text'] === '') {
            $errors[] = 'Question text is required.';
        } elseif (mb_strlen($submitted['text']) > 500) {
            $errors[] = 'Question text must not be longer than 500 characters.';
        }
        if (!in_array($submitted['status'], ['Active', 'Inactive'], true)) {
            $errors[] = 'Status must be Active or Inactive.';
        }
        if (!$errors && $this->repo->questionNumberExists((int) $submitted['number'], $id)) {
            $errors[] = 'Question number ' . (int) $submitted['number'] . ' is already used by another question.';
        }

        if ($errors) {
            return redirect()
                ->route('admin.questions.form', $id > 0 ? ['id' => $id] : [])
                ->withInput()
                ->with('form_errors', $errors);
        }

        $this->repo->saveQuestion(
            $id,
            (int) $submitted['number'],
            $submitted['text'],
            $submitted['status'],
            $this->adminUsername()
        );

        return redirect()
            ->route('admin.questions')
            ->with('success', $editing ? 'Question updated.' : 'Question added.');
    }

    $form = [
        'number' => old('number', $form['number']),
        'text'   => old('text', $form['text']),
        'status' => old('status', $form['status']),
    ];

    return view('ngo.question_form', compact('id', 'editing', 'form'));
}

    // ============================ Reports ============================

    public function report()
    {
        $defaultStart = date('Y-m-d', strtotime('-12 months'));
        $defaultEnd   = date('Y-m-d');
        $reportTypes  = self::REPORT_TYPES;

        $form = [
            'type'   => old('type', $reportTypes[0]),
            'format' => old('format', 'PDF'),
            'start'  => old('start', $defaultStart),
            'end'    => old('end', $defaultEnd),
        ];

        $reports = $this->repo->reports($this->adminUsername());

        return view('ngo.report', compact('reportTypes', 'form', 'reports'));
    }

    public function reportAction(Request $request)
    {
        $action = (string) $request->input('action', '');

        if ($action === 'generate') {
            $form = [
                'type'   => (string) $request->input('type', ''),
                'format' => (string) $request->input('format', ''),
                'start'  => (string) $request->input('start', ''),
                'end'    => (string) $request->input('end', ''),
            ];
            $errors = [];

            if (!in_array($form['type'], self::REPORT_TYPES, true)) {
                $errors[] = 'Please choose a report type.';
            }
            if (!in_array($form['format'], ['PDF', 'Excel'], true)) {
                $errors[] = 'Please choose a report format (PDF or Excel).';
            }
            if (!$this->repo->isValidDate($form['start']) || !$this->repo->isValidDate($form['end'])) {
                $errors[] = 'Please enter a start date and an end date.';
            } elseif ($form['start'] > $form['end']) {
                $errors[] = 'The start date must not be later than the end date.';
            }

            if ($errors) {
                return redirect()
                    ->route('admin.report')
                    ->withInput()
                    ->with('form_errors', $errors);
            }

            try {
                $newId = $this->repo->addReport(
                    $this->adminUsername(),
                    $form['type'],
                    $form['format'],
                    $form['start'],
                    $form['end']
                );

                if ($form['format'] === 'Excel') {
                    return redirect()->route('admin.report.export', ['id' => $newId]);
                }

                return redirect()->route('admin.report.view', ['id' => $newId, 'print' => 1]);
            } catch (\Throwable $ex) {
                return redirect()
                    ->route('admin.report')
                    ->withInput()
                    ->with('form_errors', ['Failed to generate report. Please try again.']);
            }
        }

        if ($action === 'delete') {
            $this->repo->deleteReport((int) $request->input('id', 0), $this->adminUsername());
            return redirect()->route('admin.report')->with('success', 'Report record deleted.');
        }

        return redirect()->route('admin.report');
    }

   private function getReportData(array $report): array
{
    $start = $report['StartDate'];
    $end   = $report['EndDate'];

    switch ($report['ReportType']) {
        case 'Screening Records':
            $records = $this->repo->reportScreeningRows($start, $end);
            $rows    = [];
            foreach ($records as $r) {
                $rows[] = [
                    $r['ScreeningID'],
                    $r['SscreeningDate'],
                    $r['Cname'],
                    $r['Pname'],
                    $r['SRscore'] . ' / 20',
                    $r['SRriskLevel'],
                ];
            }
            return [
                'title'   => 'Screening Records Report',
                'headers' => ['Screening ID', 'Date', 'Child', 'Parent', 'Score', 'Risk level'],
                'rows'    => $rows,
            ];

        case 'Risk Distribution Summary':
            $byLevel = $this->repo->riskCounts($start, $end);
            $total   = array_sum($byLevel);
            $rows    = [];
            foreach ($byLevel as $level => $count) {
                $percent = $total > 0 ? round(($count / $total) * 100, 1) : 0;
                $rows[]  = [$level, $count, $percent . '%'];
            }
            $rows[] = ['Total', $total, $total > 0 ? '100%' : '0%'];
            return [
                'title'   => 'Risk Distribution Summary',
                'headers' => ['Risk level', 'Number of screenings', 'Percentage'],
                'rows'    => $rows,
            ];

        case 'Activity Summary':
            $counts = $this->repo->activityStatsInRange($start, $end);
            $rows   = [];
            foreach ($counts as $c) {
                $rows[] = [$c['status'], (int) $c['total']];
            }
            return [
                'title'   => 'Daily Routine Activity Summary',
                'headers' => ['Activity status', 'Number of activities'],
                'rows'    => $rows,
            ];
    }

    return ['title' => 'Unknown report', 'headers' => [], 'rows' => []];
}

public function reportView(Request $request)
{
    $report = $this->repo->report((int) $request->query('id', 0), $this->adminUsername());
    if (!$report) {
        return redirect()
            ->route('admin.report')
            ->with('error', 'Report not found.');
    }

    $data      = $this->getReportData($report);
    $autoPrint = !empty($request->query('print'));

    return view('ngo.report_view', compact('report', 'data', 'autoPrint'));
}

public function reportExport(Request $request)
{
    $report = $this->repo->report((int) $request->query('id', 0), $this->adminUsername());
    if (!$report) {
        return redirect()
            ->route('admin.report')
            ->with('error', 'Report not found.');
    }

    $data     = $this->getReportData($report);
    $filename = 'report_' . (int) $report['ReportID'] . '.csv';

    return response()->streamDownload(function () use ($report, $data) {
        echo "\xEF\xBB\xBF";
        $out = fopen('php://output', 'w');
        fputcsv($out, [$data['title']]);
        fputcsv($out, ['Date range', $report['StartDate'] . ' to ' . $report['EndDate']]);
        fputcsv($out, ['Generated by', $report['RAusername'] . ' on ' . $report['GeneratedDateTime']]);
        fputcsv($out, []);
        fputcsv($out, $data['headers']);

        foreach ($data['rows'] as $row) {
            fputcsv($out, $row);
        }
        fclose($out);
    }, $filename, [
        'Content-Type' => 'text/csv; charset=UTF-8',
    ]);
}
    // ============================ Parent-Side 5-Step Screening Report ============================

    public function parentReport(Request $request)
    {
        $parents     = $this->repo->parentsList();
        $parentEmail = auth()->user()?->email ?? (string) $request->query('parent', $parents[0]['Pemail'] ?? '');
        $parent      = $parentEmail !== '' ? $this->repo->parent($parentEmail) : null;
        $children    = $parent ? $this->repo->childrenOfParent($parent['Pemail']) : [];

        $childId = (int) $request->query('child_id', $children[0]['ChildID'] ?? 1);
        $child   = $this->repo->child($childId);

        if ($child && (!$parent || $child['Pemail'] !== $parent['Pemail'])) {
            $parent   = $this->repo->parent($child['Pemail']);
            $children = $parent ? $this->repo->childrenOfParent($parent['Pemail']) : [];
        }

        $screenings  = $child ? $this->repo->screeningsOfChild((int) $child['ChildID']) : [];
        $screeningId = (int) $request->query('screening_id', $screenings[0]['ScreeningID'] ?? 0);
        $screening   = ($child && $screeningId > 0)
            ? $this->repo->screeningOfChild($screeningId, (int) $child['ChildID'])
            : null;

        if (!$screening && $child) {
            $screening   = $this->repo->latestScreening((int) $child['ChildID']);
            $screeningId = $screening ? (int) $screening['ScreeningID'] : 0;
        }

        $initialStep = max(0, min(5, (int) $request->query('step', 0)));
        $homeUrl     = (string) $request->query('home_url', route('parent.home'));

        // Compute Domain Scores (7 + 7 + 6 = 20)
        $answers    = $screening ? $this->repo->answers((int) $screening['ScreeningID']) : [];
        $totalScore = $screening ? (int) $screening['SRscore'] : 0;
        $riskLevel  = $screening ? $screening['SRriskLevel'] : 'Low';
        $monthName  = $screening ? date('F', strtotime($screening['SscreeningDate'])) : date('F');

        $domainMap = [
            'social'        => [1, 3, 4, 6, 7, 8, 9],
            'communication' => [10, 11, 14, 15, 16, 17, 18],
            'repetitive'    => [2, 5, 12, 13, 19, 20],
        ];
        $reverseItems = [2, 5, 12];
        $domainScores = ['social' => 0, 'communication' => 0, 'repetitive' => 0];

        if ($answers) {
            foreach ($answers as $a) {
                $qNum        = (int) $a['num'];
                $ans         = $a['answer'];
                $isRiskPoint = in_array($qNum, $reverseItems, true) ? ($ans === 'No') : ($ans === 'Yes');
                if (!$isRiskPoint) {
                    continue;
                }
                foreach ($domainMap as $key => $qList) {
                    if (in_array($qNum, $qList, true)) {
                        $domainScores[$key]++;
                        break;
                    }
                }
            }
        } elseif ($totalScore > 0) {
            $domainScores['social']        = min(7, (int) ceil($totalScore * 0.45));
            $domainScores['communication'] = min(7, (int) round($totalScore * 0.35));
            $domainScores['repetitive']    = max(0, min(6, $totalScore - $domainScores['social'] - $domainScores['communication']));
        }

        $buildDomainMeta = function (int $score, int $max, string $domain): array {
            $ratio = $max > 0 ? ($score / $max) : 0;
            if ($ratio >= 0.42) {
                $level    = 'Higher concern';
                $barColor = '#f4b400';
            } elseif ($ratio >= 0.25) {
                $level    = 'Some concern';
                $barColor = '#2eb85c';
            } else {
                $level    = 'Low concern';
                $barColor = '#2eb85c';
            }

            $copy = [
                'social' => [
                    'title'   => 'Social Interaction',
                    'max'     => 7,
                    'summary' => $score > 0
                        ? "showed {$score} sign(s) that they may find social interaction harder, such as responding to their name, making eye contact, or sharing attention with others."
                        : 'showed strong engagement in responding to others, making eye contact, and sharing social attention.',
                    'meaning' => $score > 0
                        ? 'These are common early signs that are worth following up. They do not mean a diagnosis.'
                        : 'Social interaction responses are within the expected range for now.',
                    'tips'    => [
                        'Play simple turn-taking games like rolling a ball or peek-a-boo.',
                        "Get down to your child's eye level when you talk to them.",
                    ],
                ],
                'communication' => [
                    'title'   => 'Communication',
                    'max'     => 7,
                    'summary' => $score > 0
                        ? "showed {$score} sign(s) that they may find it harder to communicate, for example pointing to show interest or using gestures and words to share what they want."
                        : 'is using gestures, facial expressions, and early communication cues as expected.',
                    'meaning' => $score > 0
                        ? 'Some areas may need a closer look. Development may still be on track.'
                        : 'Communication milestones look steady for now.',
                    'tips'    => [
                        'Name objects clearly as you point to them during daily routines.',
                        'Give your child extra time to respond before speaking again.',
                    ],
                ],
                'repetitive' => [
                    'title'   => 'Repetitive Behaviour',
                    'max'     => 6,
                    'summary' => $score > 0
                        ? "showed {$score} sign(s) of repetitive movements or strong reactions to changes in routine or sensory sounds."
                        : 'showed very few signs of repetitive movements or sensory sensitivity.',
                    'meaning' => $score > 0
                        ? 'Noting when these behaviours happen helps a specialist understand your child better.'
                        : 'This area is within the expected range for now.',
                    'tips'    => [
                        'Keep daily routines predictable with simple visual cues.',
                        'Note any new repeated behaviours so you can mention them at the next screening.',
                    ],
                ],
            ];

            return $copy[$domain] + ['score' => $score, 'level' => $level, 'barColor' => $barColor];
        };

        $domains = [
            $buildDomainMeta($domainScores['social'], 7, 'social'),
            $buildDomainMeta($domainScores['communication'], 7, 'communication'),
            $buildDomainMeta($domainScores['repetitive'], 6, 'repetitive'),
        ];

        $ngoNotes = [];
        if ($screening && $parent) {
            $ngoNotes = $this->repo->notesForParent((int) $screening['ScreeningID'], $parent['Pemail']);
            if ($ngoNotes) {
                $this->repo->markNotesRead((int) $screening['ScreeningID'], $parent['Pemail']);
            }
        }

        $riskDotColor = $riskLevel === 'High'
            ? '#dc3545'
            : ($riskLevel === 'Moderate' ? '#f4b400' : '#2eb85c');

        $riskShortDesc = match ($riskLevel) {
            'High'     => 'Higher likelihood of developmental differences. Prompt follow-up with a specialist is strongly recommended.',
            'Moderate' => 'Moderate risk for Autism Spectrum Disorder (ASD). Continue regular screening as recommended.',
            default    => 'Low risk for Autism Spectrum Disorder (ASD). Continue routine developmental monitoring.',
        };

        $repo = $this->repo;

        return view('ngo.parent_screening_report', compact(
            'children',
            'child',
            'screenings',
            'screening',
            'screeningId',
            'initialStep',
            'homeUrl',
            'totalScore',
            'riskLevel',
            'monthName',
            'domains',
            'ngoNotes',
            'riskDotColor',
            'riskShortDesc',
            'repo'
        ));
    }
}