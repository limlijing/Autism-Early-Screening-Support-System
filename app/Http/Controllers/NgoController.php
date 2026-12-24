<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use App\Models\ParentProfile;
use App\Services\NgoRepository;
use App\Services\ParentNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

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
    $period = $request->query('period', 'all');
    $search = trim((string) $request->query('q', ''));
    $now    = Carbon::now();

    $startDate = match ($period) {
        'week'  => $now->copy()->subDays(6)->startOfDay(),
        'month' => $now->copy()->startOfMonth(),
        'year'  => $now->copy()->startOfYear(),
        default => null,
    };

    // Row 1 KPI counts
    $totalParents  = DB::table('Parent')->count();
    $totalChildren = DB::table('Child')->count();

    $screeningBase = DB::table('Screening');
    if ($startDate) {
        $screeningBase->where('Screening.SscreeningDate', '>=', $startDate);
    }

    $totalScreenings     = (clone $screeningBase)->count();
    $completedScreenings = (clone $screeningBase)->where('Screening.Sstatus', 'Completed')->count();

    // Risk level breakdown (counted in PHP to avoid MySQL ONLY_FULL_GROUP_BY quirks)
    $riskRows = (clone $screeningBase)
        ->leftJoin('Screening_Result', 'Screening_Result.ScreeningID', '=', 'Screening.ScreeningID')
        ->pluck('Screening_Result.SRriskLevel');

    $riskCounts = ['low' => 0, 'moderate' => 0, 'high' => 0, 'pending' => 0];
    foreach ($riskRows as $level) {
        $key = strtolower(trim((string) $level));
        if (str_contains($key, 'high')) {
            $riskCounts['high']++;
        } elseif (str_contains($key, 'moderate')) {
            $riskCounts['moderate']++;
        } elseif (str_contains($key, 'low')) {
            $riskCounts['low']++;
        } else {
            $riskCounts['pending']++;
        }
    }

    $flaggedCases = $riskCounts['high'] + $riskCounts['moderate'];

    $pendingReviews = (clone $screeningBase)
        ->join('Screening_Result', 'Screening_Result.ScreeningID', '=', 'Screening.ScreeningID')
        ->where(function ($q) {
            $q->whereRaw('LOWER(Screening_Result.SRriskLevel) LIKE ?', ['%high%'])
              ->orWhereRaw('LOWER(Screening_Result.SRriskLevel) LIKE ?', ['%moderate%']);
        })
        ->whereNotExists(function ($q) {
            $q->select(DB::raw(1))
              ->from('Recommendation_Note')
              ->whereColumn('Recommendation_Note.ScreeningID', 'Screening.ScreeningID');
        })
        ->count();

    // Bar chart: last 6 months screening counts
    $sixMonthsStart = $now->copy()->startOfMonth()->subMonths(5);
    $monthMap = [];
    for ($i = 5; $i >= 0; $i--) {
        $m = $now->copy()->startOfMonth()->subMonths($i);
        $monthMap[$m->format('Y-m')] = ['label' => $m->format('M'), 'count' => 0];
    }

    $recentDates = DB::table('Screening')
        ->where('SscreeningDate', '>=', $sixMonthsStart)
        ->pluck('SscreeningDate');

    foreach ($recentDates as $dt) {
        $key = Carbon::parse($dt)->format('Y-m');
        if (isset($monthMap[$key])) {
            $monthMap[$key]['count']++;
        }
    }

    $monthLabels     = array_column($monthMap, 'label');
    $monthData       = array_column($monthMap, 'count');
    $sixMonthTotal   = array_sum($monthData);

    // Row 3 Left: Recent Screenings (max 5)
    $recentScreeningsQuery = DB::table('Screening')
        ->join('Child', 'Child.ChildID', '=', 'Screening.ChildID')
        ->join('Parent', 'Parent.Pemail', '=', 'Child.Pemail')
        ->leftJoin('Screening_Result', 'Screening_Result.ScreeningID', '=', 'Screening.ScreeningID')
        ->select(
            'Screening.ScreeningID',
            'Screening.SscreeningDate',
            'Screening.Sstatus',
            'Child.Cname',
            'Parent.Pname',
            'Screening_Result.SRscore',
            'Screening_Result.SRriskLevel'
        );

    if ($startDate) {
        $recentScreeningsQuery->where('Screening.SscreeningDate', '>=', $startDate);
    }
    if ($search !== '') {
        $recentScreeningsQuery->where(function ($q) use ($search) {
            $q->where('Child.Cname', 'like', "%{$search}%")
              ->orWhere('Parent.Pname', 'like', "%{$search}%")
              ->orWhere('Parent.Pemail', 'like', "%{$search}%");
        });
    }

    $recentScreenings = $recentScreeningsQuery
        ->orderByDesc('Screening.SscreeningDate')
        ->limit(5)
        ->get();

    // Row 3 Right: Recent Parents (max 5)
    $recentParentsQuery = DB::table('Parent')
        ->leftJoin('Child', 'Child.Pemail', '=', 'Parent.Pemail')
        ->select(
            'Parent.Pemail',
            'Parent.Pname',
            'Parent.Pemailverified',
            DB::raw('COUNT(Child.ChildID) AS children_count')
        )
        ->groupBy('Parent.Pemail', 'Parent.Pname', 'Parent.Pemailverified');

    if ($search !== '') {
        $recentParentsQuery->where(function ($q) use ($search) {
            $q->where('Parent.Pname', 'like', "%{$search}%")
              ->orWhere('Parent.Pemail', 'like', "%{$search}%");
        });
    }

    $recentParents = $recentParentsQuery
        ->orderByDesc('Parent.Pemailverified')
        ->limit(5)
        ->get();

    return view('ngo.dashboard', [
        'activePage'          => 'dashboard',
        'pageTitle'           => 'Dashboard Overview',
        'period'              => $period,
        'search'              => $search,
        'totalParents'        => $totalParents,
        'totalChildren'       => $totalChildren,
        'totalScreenings'     => $totalScreenings,
        'completedScreenings' => $completedScreenings,
        'flaggedCases'        => $flaggedCases,
        'pendingReviews'      => $pendingReviews,
        'riskCounts'          => $riskCounts,
        'monthLabels'         => $monthLabels,
        'monthData'           => $monthData,
        'sixMonthTotal'       => $sixMonthTotal,
        'recentScreenings'    => $recentScreenings,
        'recentParents'       => $recentParents,
    ]);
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
    $parent = $this->getLoggedInParent();
    abort_unless($parent, 403, 'Please sign in as a parent to view reports.');

    $children = DB::table('Child')
        ->where('Pemail', $parent->Pemail)
        ->orderBy('Cname')
        ->get();

    $requestedChildId = (int) ($request->query('child_id') ?? $request->query('child') ?? 0);
    $selectedChild = $children->firstWhere('ChildID', $requestedChildId) ?? $children->first();

    $screenings = collect();
    $selectedScreening = null;
    $bundle = null;

    if ($selectedChild) {
        $screenings = DB::table('Screening')
            ->leftJoin('Screening_Result', 'Screening_Result.ScreeningID', '=', 'Screening.ScreeningID')
            ->where('Screening.ChildID', $selectedChild->ChildID)
            ->select(
                'Screening.ScreeningID',
                'Screening.ChildID',
                'Screening.SscreeningDate',
                'Screening.Sstatus',
                'Screening_Result.SRscore',
                'Screening_Result.SRriskLevel'
            )
            ->orderByDesc('Screening.SscreeningDate')
            ->orderByDesc('Screening.ScreeningID')
            ->get();

        $requestedScreeningId = (int) ($request->query('screening_id') ?? $request->query('screening') ?? 0);
        $selectedScreening = $screenings->firstWhere('ScreeningID', $requestedScreeningId) ?? $screenings->first();

        if ($selectedScreening) {
            // Merge child & parent profile details onto the selected screening object
            $record = (object) array_merge(
                (array) $selectedScreening,
                [
                    'Cname'        => $selectedChild->Cname,
                    'Cdateofbirth' => $selectedChild->Cdateofbirth,
                    'Cgender'      => $selectedChild->Cgender,
                    'CMykad'       => $selectedChild->CMykad,
                    'Crace'        => $selectedChild->Crace,
                    'Cnotes'       => $selectedChild->Cnotes,
                    'Pname'        => $parent->Pname,
                    'Pemail'       => $parent->Pemail,
                    'Paddress'     => $parent->Paddress,
                    'Poccupation'  => $parent->Poccupation,
                ]
            );

            $bundle = $this->buildScreeningReportBundle($record);

            // The parent has opened the report, so the NGO notes of this screening are now Read
            $this->repo->markNotesRead((int) $selectedScreening->ScreeningID, $parent->Pemail);
        }
    }

    return view('ngo.parent_screening_report', [
        'parent'            => $parent,
        'children'          => $children,
        'selectedChild'     => $selectedChild,
        'screenings'        => $screenings,
        'selectedScreening' => $selectedScreening,
        'bundle'            => $bundle,
    ]);
}

public function parentReferralLetter(int $screeningId)
{
    $parent = $this->getLoggedInParent();
    abort_unless($parent, 403, 'Please sign in as a parent first.');

    // Ownership check ensures a parent can only open their own child's letter
    $record = DB::table('Screening')
        ->join('Child', 'Child.ChildID', '=', 'Screening.ChildID')
        ->join('Parent', 'Parent.Pemail', '=', 'Child.Pemail')
        ->join('Screening_Result', 'Screening_Result.ScreeningID', '=', 'Screening.ScreeningID')
        ->where('Screening.ScreeningID', $screeningId)
        ->where('Child.Pemail', $parent->Pemail)
        ->select(
            'Screening.ScreeningID',
            'Screening.ChildID',
            'Screening.SscreeningDate',
            'Screening.Sstatus',
            'Screening_Result.SRscore',
            'Screening_Result.SRriskLevel',
            'Child.Cname',
            'Child.Cdateofbirth',
            'Child.Cgender',
            'Child.CMykad',
            'Child.Crace',
            'Child.Cnotes',
            'Parent.Pname',
            'Parent.Pemail',
            'Parent.Paddress',
            'Parent.Poccupation'
        )
        ->first();

    abort_if(! $record, 404, 'Screening record not found for this parent account.');

    $riskLower = strtolower(trim((string) $record->SRriskLevel));
    abort_if(
        ! (str_contains($riskLower, 'moderate') || str_contains($riskLower, 'high')),
        403,
        'Referral letter is only available for Moderate or High risk screenings.'
    );

    $bundle = $this->buildScreeningReportBundle($record);
    $refNo = 'AESS-REF-' . date('Y') . '-' . str_pad((string) $screeningId, 4, '0', STR_PAD_LEFT);
    $issuedBy = $bundle['notes']->first()->Ausername ?? null;

    return view('ngo.parent_referral_letter', array_merge($bundle, [
        'refNo'    => $refNo,
        'issuedBy' => $issuedBy,
    ]));
}

private function getLoggedInParent(): ?object
{
    $userId = Auth::id() ?? session('user_id') ?? session('UserID');
    if ($userId) {
        $parent = DB::table('Parent')->where('UserID', $userId)->first();
        if ($parent) {
            return $parent;
        }
    }

    foreach (['parent_email', 'pemail', 'Pemail', 'email'] as $key) {
        $email = session($key);
        if (is_string($email) && $email !== '') {
            $parent = DB::table('Parent')->where('Pemail', $email)->first();
            if ($parent) {
                return $parent;
            }
        }
    }

    return null;
}

private function buildScreeningReportBundle(object $record): array
{
    // Standard M-CHAT-R reverse-scored questions: Q2, Q5, Q12 flag "Yes"; others flag "No"
    $reverseItems = [2, 5, 12];

    // Grouping all 20 M-CHAT-R items into 3 clinical domains (8 + 7 + 5 = 20)
    $domainDefs = [
        'social' => [
            'label'     => 'Social Interaction',
            'icon'      => 'bi-people',
            'questions' => [1, 8, 9, 11, 14, 16, 17, 19],
        ],
        'communication' => [
            'label'     => 'Communication & Play',
            'icon'      => 'bi-chat-dots',
            'questions' => [2, 3, 6, 7, 10, 15, 18],
        ],
        'behaviour' => [
            'label'     => 'Behaviour, Sensory & Motor',
            'icon'      => 'bi-activity',
            'questions' => [4, 5, 12, 13, 20],
        ],
    ];

    $questionToDomain = [];
    foreach ($domainDefs as $key => $def) {
        foreach ($def['questions'] as $qNum) {
            $questionToDomain[$qNum] = $key;
        }
    }

    $answers = DB::table('Screening_Answer')
        ->join('Screening_Question', 'Screening_Question.QuestionID', '=', 'Screening_Answer.QuestionID')
        ->where('Screening_Answer.ScreeningID', $record->ScreeningID)
        ->orderBy('Screening_Question.QuestionNumber')
        ->select(
            'Screening_Question.QuestionNumber',
            'Screening_Question.SQquestionText',
            'Screening_Answer.SAanswerValue',
            'Screening_Answer.AnswerNote'
        )
        ->get()
        ->map(function ($row) use ($reverseItems, $questionToDomain, $domainDefs) {
            $qNum = (int) $row->QuestionNumber;
            $val = strtolower(trim((string) $row->SAanswerValue));
            $isReverse = in_array($qNum, $reverseItems, true);

            $row->is_reverse = $isReverse;
            $row->is_flagged = $isReverse
                ? in_array($val, ['yes', 'ya'], true)
                : in_array($val, ['no', 'tidak'], true);

            $dKey = $questionToDomain[$qNum] ?? 'behaviour';
            $row->domain_key = $dKey;
            $row->domain_label = $domainDefs[$dKey]['label'];

            return $row;
        });

    $domains = [];
    foreach ($domainDefs as $key => $def) {
        $items = $answers->where('domain_key', $key);
        $total = $items->count();
        $flagged = $items->where('is_flagged', true)->count();

        $domains[$key] = [
            'label'   => $def['label'],
            'icon'    => $def['icon'],
            'flagged' => $flagged,
            'total'   => $total,
            'percent' => $total > 0 ? (int) round(($flagged / $total) * 100) : 0,
        ];
    }

    $flaggedItems = $answers->where('is_flagged', true)->values();

    $notes = DB::table('Recommendation_Note')
        ->where('ScreeningID', $record->ScreeningID)
        ->where('Pemail', $record->Pemail)
        ->orderByDesc('SentDateTime')
        ->select('NoteID', 'Ausername', 'NoteMessage', 'SentDateTime', 'DeliveryStatus')
        ->get();

    // Routine progress & rewards snapshot for the child
    $progressStatuses = DB::table('Activity_Progress')
        ->where('ChildID', $record->ChildID)
        ->pluck('ActivityStatus');

    $routineSummary = [
        'completed'   => $progressStatuses->filter(fn ($s) => strtolower(trim((string) $s)) === 'completed')->count(),
        'in_progress' => $progressStatuses->filter(fn ($s) => strtolower(trim((string) $s)) === 'in progress')->count(),
        'stars'       => (int) DB::table('Reward')->where('ChildID', $record->ChildID)->sum('StarAwarded'),
    ];

    $age = $record->Cdateofbirth
        ? Carbon::parse($record->Cdateofbirth)->diff(Carbon::now())->format('%y year(s) %m month(s)')
        : 'Not provided';

    $riskLower = strtolower(trim((string) ($record->SRriskLevel ?? '')));
    $riskKey = str_contains($riskLower, 'high')
        ? 'high'
        : (str_contains($riskLower, 'moderate')
            ? 'moderate'
            : (str_contains($riskLower, 'low') ? 'low' : 'pending'));

    $canRefer = in_array($riskKey, ['moderate', 'high'], true);

    return [
        'screening'      => $record,
        'answers'        => $answers,
        'flaggedItems'   => $flaggedItems,
        'domains'        => $domains,
        'notes'          => $notes,
        'routineSummary' => $routineSummary,
        'age'            => $age,
        'riskKey'        => $riskKey,
        'canRefer'       => $canRefer,
    ];
} }