<?php

namespace App\Http\Controllers;

use App\Models\ParentProfile;
use App\Services\NgoRepository;
use App\Services\ParentNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Therapist Management, Child Assignment & Progress Monitoring — all inside NGO Admin Mode.
 */
class NgoTherapistController extends Controller
{
    public const SPECIALIZATIONS = [
        'Speech Therapy',
        'Occupational Therapy',
        'Behavioral Therapy (ABA)',
        'Early Intervention',
        'Child Psychology',
        'Physiotherapy',
    ];

    public const PROGRESS_STATUSES = [
        'Improving',
        'Stable',
        'Needs Attention',
    ];

    public function __construct(private NgoRepository $repo)
    {
    }

    private function adminUsername(): string
    {
        return auth()->user()?->administrator?->Ausername ?? 'admin1';
    }

    public function index(Request $request)
    {
        $tab = $request->query('tab') === 'assignments' ? 'assignments' : 'therapists';
        $editId = (int) $request->query('edit', 0);
        $filterTherapist = (int) $request->query('therapist_id', 0);
        $filterStatus = (string) $request->query('status', '');

        if (!in_array($filterStatus, ['', 'Active', 'Completed'], true)) {
            $filterStatus = '';
        }

        $therapists = $this->repo->therapists();
        $activeTherapists = $this->repo->activeTherapists();
        $children = $this->repo->childrenWithRiskForAssign();
        $assignments = $this->repo->assignments($filterTherapist, $filterStatus);
        $editingTherapist = $editId > 0 ? $this->repo->therapist($editId) : null;

        $totalTherapists = count($therapists);
        $activeAssignments = count(array_filter($assignments, fn ($a) => $a['AssignmentStatus'] === 'Active'));
        $assignedChildrenCount = count(array_unique(array_map(fn ($a) => (int) $a['ChildID'], array_filter($assignments, fn ($a) => $a['AssignmentStatus'] === 'Active'))));
        $totalProgressLogs = $this->repo->countTotalTherapyLogs();

        $specializations = self::SPECIALIZATIONS;

        return view('ngo.therapists', compact(
            'tab',
            'therapists',
            'activeTherapists',
            'children',
            'assignments',
            'editingTherapist',
            'filterTherapist',
            'filterStatus',
            'totalTherapists',
            'activeAssignments',
            'assignedChildrenCount',
            'totalProgressLogs',
            'specializations'
        ));
    }

    public function saveTherapist(Request $request): RedirectResponse
    {
        $id = (int) $request->input('id', 0);
        $name = trim((string) $request->input('name', ''));
        $specialization = trim((string) $request->input('specialization', ''));
        $email = strtolower(trim((string) $request->input('email', '')));
        $phone = trim((string) $request->input('phone', ''));
        $status = (string) $request->input('status', 'Active');

        $errors = [];
        if ($name === '' || mb_strlen($name) > 100) {
            $errors[] = 'Therapist name is required (max 100 characters).';
        }
        if ($specialization === '' || mb_strlen($specialization) > 100) {
            $errors[] = 'Specialization is required (max 100 characters).';
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
        if ($phone !== '' && mb_strlen($phone) > 20) {
            $errors[] = 'Phone number must not exceed 20 characters.';
        }
        if (!in_array($status, ['Active', 'Inactive'], true)) {
            $status = 'Active';
        }

        if ($errors) {
            return redirect()
                ->route('admin.therapists', $id > 0 ? ['edit' => $id] : [])
                ->withInput()
                ->with('form_errors', $errors);
        }

        $this->repo->saveTherapist(
            $id,
            $name,
            $specialization,
            $email !== '' ? $email : null,
            $phone !== '' ? $phone : null,
            $status,
            $this->adminUsername()
        );

        return redirect()
            ->route('admin.therapists')
            ->with('success', $id > 0 ? 'Therapist updated.' : 'Therapist added.');
    }

    public function therapistAction(Request $request): RedirectResponse
    {
        $id = (int) $request->input('id', 0);
        $action = (string) $request->input('action', '');

        if ($action === 'toggle') {
            $newStatus = $this->repo->toggleTherapist($id);
            if ($newStatus !== null) {
                return redirect()->route('admin.therapists')->with('success', "Therapist status changed to {$newStatus}.");
            }
        } elseif ($action === 'delete') {
            if ($this->repo->deleteTherapist($id)) {
                return redirect()->route('admin.therapists')->with('success', 'Therapist deleted.');
            }

            return redirect()
                ->route('admin.therapists')
                ->with('error', 'Cannot delete a therapist with active child assignments. Complete or reassign them first.');
        }

        return redirect()->route('admin.therapists');
    }

    public function assignChild(Request $request): RedirectResponse
    {
        $childId = (int) $request->input('child_id', 0);
        $therapistId = (int) $request->input('therapist_id', 0);
        $note = trim((string) $request->input('assignment_note', ''));

        $errors = [];
        $child = $childId > 0 ? $this->repo->child($childId) : null;
        $therapist = $therapistId > 0 ? $this->repo->therapist($therapistId) : null;

        if (!$child) {
            $errors[] = 'Please select a child.';
        }
        if (!$therapist || $therapist['Tstatus'] !== 'Active') {
            $errors[] = 'Please select an active therapist.';
        }
        if (mb_strlen($note) > 255) {
            $errors[] = 'Assignment note must not exceed 255 characters.';
        }
        if (!$errors && $this->repo->activeAssignmentExists($childId, $therapistId)) {
            $errors[] = "{$child['Cname']} is already actively assigned to {$therapist['Tname']}.";
        }

        if ($errors) {
            return redirect()
                ->route('admin.therapists', ['tab' => 'assignments'])
                ->withInput()
                ->with('form_errors', $errors);
        }

        $this->repo->assignChildToTherapist($childId, $therapistId, $note !== '' ? $note : null, $this->adminUsername());

        // Notify the child's parent (in-app Notification + Email)
        $parentProfile = ParentProfile::where('Pemail', $child['Pemail'])->first();
        if ($parentProfile) {
            $msg = "{$child['Cname']} has been assigned to therapist {$therapist['Tname']} ({$therapist['Tspecialization']}) by NGO Admin.";
            app(ParentNotificationService::class)->notifyParent(
                recipient: $parentProfile,
                message: $msg,
                subject: "AESS Therapist Assignment for {$child['Cname']}",
                actionUrl: route('parent.notifications'),
                actionLabel: 'View Notifications',
            );
        }

        return redirect()
            ->route('admin.therapists', ['tab' => 'assignments'])
            ->with('success', "{$child['Cname']} has been assigned to {$therapist['Tname']}.");
    }

    public function assignmentAction(Request $request): RedirectResponse
    {
        $assignmentId = (int) $request->input('id', 0);
        $action = (string) $request->input('action', '');

        if ($action === 'complete') {
            $this->repo->updateAssignmentStatus($assignmentId, 'Completed');
            return redirect()
                ->route('admin.therapists', ['tab' => 'assignments'])
                ->with('success', 'Assignment marked as Completed.');
        }

        if ($action === 'reactivate') {
            $this->repo->updateAssignmentStatus($assignmentId, 'Active');
            return redirect()
                ->route('admin.therapists', ['tab' => 'assignments'])
                ->with('success', 'Assignment reactivated.');
        }

        if ($action === 'delete') {
            $this->repo->deleteAssignment($assignmentId);
            return redirect()
                ->route('admin.therapists', ['tab' => 'assignments'])
                ->with('success', 'Assignment removed.');
        }

        return redirect()->route('admin.therapists', ['tab' => 'assignments']);
    }

    public function progress(int $assignment)
    {
        $record = $this->repo->assignment($assignment);
        if (!$record) {
            return redirect()
                ->route('admin.therapists', ['tab' => 'assignments'])
                ->with('error', 'Assignment not found.');
        }

        $childId = (int) $record['ChildID'];
        $screenings = $this->repo->screeningsOfChild($childId);
        $activityStats = $this->repo->childActivityStats($childId);
        $progressLogs = $this->repo->therapyProgressLogs($assignment);
        $progressStatuses = self::PROGRESS_STATUSES;
        $repo = $this->repo;

        return view('ngo.therapist_progress', compact(
            'record',
            'screenings',
            'activityStats',
            'progressLogs',
            'progressStatuses',
            'repo'
        ));
    }

    public function storeProgress(Request $request, int $assignment): RedirectResponse
    {
        $record = $this->repo->assignment($assignment);
        if (!$record) {
            return redirect()
                ->route('admin.therapists', ['tab' => 'assignments'])
                ->with('error', 'Assignment not found.');
        }

        if ($request->input('action') === 'delete') {
            $progressId = (int) $request->input('progress_id', 0);
            $this->repo->deleteTherapyProgress($progressId, $assignment);

            return redirect()
                ->route('admin.therapists.progress', $assignment)
                ->with('success', 'Progress record deleted.');
        }

        $sessionDate = trim((string) $request->input('session_date', date('Y-m-d')));
        $status = (string) $request->input('progress_status', '');
        $note = trim((string) $request->input('progress_note', ''));

        $errors = [];
        if (!$this->repo->isValidDate($sessionDate)) {
            $errors[] = 'Please choose a valid session date.';
        }
        if (!in_array($status, self::PROGRESS_STATUSES, true)) {
            $errors[] = 'Please select a valid progress status.';
        }
        if ($note === '' || mb_strlen($note) > 2000) {
            $errors[] = 'Progress note is required (max 2000 characters).';
        }

        if ($errors) {
            return redirect()
                ->route('admin.therapists.progress', $assignment)
                ->withInput()
                ->with('form_errors', $errors);
        }

        $this->repo->addTherapyProgress($assignment, $sessionDate, $status, $note, $this->adminUsername());

        return redirect()
            ->route('admin.therapists.progress', $assignment)
            ->with('success', 'Therapy progress recorded.');
    }
}
