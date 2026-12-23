<?php

namespace App\Http\Controllers;

use App\Mail\TherapistAssignmentMail;
use App\Mail\TherapyAppointmentMail;
use App\Models\ParentProfile;
use App\Services\NgoRepository;
use App\Services\ParentNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Therapist Management, Child Assignment, Appointment Scheduling & Progress Monitoring — all inside NGO Admin Mode.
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

    /**
     * Validate and parse date + start/end time inputs into SQL and display strings.
     *
     * @return array{errors: array<int, string>, sqlStart: ?string, sqlEnd: ?string, display: ?string}
     */
    private function parseAppointmentSlot(string $date, string $startTime, string $endTime): array
    {
        $errors = [];

        if ($date === '' || !$this->repo->isValidDate($date)) {
            $errors[] = 'Please choose a valid appointment date.';
        }

        $startOk = preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/', $startTime) === 1;
        $endOk = preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/', $endTime) === 1;

        if (!$startOk) {
            $errors[] = 'Please enter a valid appointment start time.';
        }
        if (!$endOk) {
            $errors[] = 'Please enter a valid appointment end time.';
        }

        if ($errors) {
            return ['errors' => $errors, 'sqlStart' => null, 'sqlEnd' => null, 'display' => null];
        }

        $startShort = substr($startTime, 0, 5);
        $endShort = substr($endTime, 0, 5);

        $startCarbon = Carbon::createFromFormat('Y-m-d H:i', "{$date} {$startShort}");
        $endCarbon = Carbon::createFromFormat('Y-m-d H:i', "{$date} {$endShort}");

        if ($endCarbon->lessThanOrEqualTo($startCarbon)) {
            return [
                'errors' => ['Appointment end time must be later than start time.'],
                'sqlStart' => null,
                'sqlEnd' => null,
                'display' => null,
            ];
        }

        return [
            'errors' => [],
            'sqlStart' => $startCarbon->format('Y-m-d H:i:00'),
            'sqlEnd' => $endCarbon->format('H:i:00'),
            'display' => $startCarbon->format('d M Y, h:i A') . ' - ' . $endCarbon->format('h:i A'),
        ];
    }

    private function formatAppointmentDisplay(string $startDateTime, ?string $endTime): string
    {
        $start = Carbon::parse($startDateTime);
        if (!empty($endTime)) {
            $end = Carbon::parse($start->format('Y-m-d') . ' ' . $endTime);
            return $start->format('d M Y, h:i A') . ' - ' . $end->format('h:i A');
        }

        return $start->format('d M Y, h:i A');
    }

    public function index(Request $request)
    {
        $rawTab = (string) $request->query('tab', 'therapists');
        $tab = in_array($rawTab, ['therapists', 'assignments', 'appointments'], true) ? $rawTab : 'therapists';
        $editId = (int) $request->query('edit', 0);
        $rescheduleId = (int) $request->query('reschedule', 0);
        $showFollowUp = (bool) $request->query('follow_up', false);

        $filterTherapist = (int) $request->query('therapist_id', 0);
        $filterChild = (int) $request->query('child_id', 0);
        $filterStatus = (string) $request->query('status', '');
        $filterAppStatus = (string) $request->query('app_status', '');
        $filterAppDate = trim((string) $request->query('app_date', ''));

        if (!in_array($filterStatus, ['', 'Active', 'Completed'], true)) {
            $filterStatus = '';
        }
        if (!in_array($filterAppStatus, ['', 'Scheduled', 'Completed', 'Cancelled'], true)) {
            $filterAppStatus = '';
        }
        if ($filterAppDate !== '' && !$this->repo->isValidDate($filterAppDate)) {
            $filterAppDate = '';
        }

        $therapists = $this->repo->therapists();
        $activeTherapists = $this->repo->activeTherapists();
        $children = $this->repo->childrenWithRiskForAssign();
        $assignments = $this->repo->assignments($filterTherapist, $filterStatus);
        $activeAssignmentOptions = $this->repo->assignments(0, 'Active');
        $appointments = $this->repo->therapyAppointments(
            $filterTherapist,
            $filterAppStatus,
            0,
            $filterChild,
            $filterAppDate
        );
        $editingTherapist = $editId > 0 ? $this->repo->therapist($editId) : null;
        $reschedulingAppointment = $rescheduleId > 0 ? $this->repo->therapyAppointment($rescheduleId) : null;

        $totalTherapists = count($therapists);
        $activeAssignments = count($activeAssignmentOptions);
        $scheduledAppointments = $this->repo->countScheduledAppointments();
        $totalProgressLogs = $this->repo->countTotalTherapyLogs();

        $specializations = self::SPECIALIZATIONS;

        return view('ngo.therapists', compact(
            'tab',
            'therapists',
            'activeTherapists',
            'children',
            'assignments',
            'activeAssignmentOptions',
            'appointments',
            'editingTherapist',
            'reschedulingAppointment',
            'showFollowUp',
            'filterTherapist',
            'filterChild',
            'filterStatus',
            'filterAppStatus',
            'filterAppDate',
            'totalTherapists',
            'activeAssignments',
            'scheduledAppointments',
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

    /**
     * Combined workflow: Create a new Therapist Assignment AND automatically create the first Therapy Appointment.
     */
    public function assignChild(Request $request): RedirectResponse
    {
        $childId = (int) $request->input('child_id', 0);
        $therapistId = (int) $request->input('therapist_id', 0);
        $assignmentNote = trim((string) $request->input('assignment_note', ''));

        $appointmentDate = trim((string) $request->input('appointment_date', ''));
        $startTime = trim((string) $request->input('start_time', ''));
        $endTime = trim((string) $request->input('end_time', ''));
        $therapyType = trim((string) $request->input('therapy_type', ''));
        $location = trim((string) $request->input('location', ''));
        $appointmentNote = trim((string) $request->input('appointment_note', ''));

        $errors = [];
        $child = $childId > 0 ? $this->repo->child($childId) : null;
        $therapist = $therapistId > 0 ? $this->repo->therapist($therapistId) : null;

        if (!$child) {
            $errors[] = 'Please select a child.';
        }
        if (!$therapist || $therapist['Tstatus'] !== 'Active') {
            $errors[] = 'Please select an active therapist.';
        }
        if (mb_strlen($assignmentNote) > 255) {
            $errors[] = 'Assignment note must not exceed 255 characters.';
        }
        if (!$errors && $this->repo->activeAssignmentExists($childId, $therapistId)) {
            $errors[] = "{$child['Cname']} is already actively assigned to {$therapist['Tname']}.";
        }

        $slot = $this->parseAppointmentSlot($appointmentDate, $startTime, $endTime);
        $errors = array_merge($errors, $slot['errors']);

        if ($therapyType === '' && $therapist) {
            $therapyType = $therapist['Tspecialization'];
        }
        if ($therapyType === '' || mb_strlen($therapyType) > 100) {
            $errors[] = 'Please select a therapy type.';
        }
        if (mb_strlen($location) > 255) {
            $errors[] = 'Location / meeting link must not exceed 255 characters.';
        }
        if (mb_strlen($appointmentNote) > 255) {
            $errors[] = 'Session note must not exceed 255 characters.';
        }

        if ($errors) {
            return redirect()
                ->route('admin.therapists', ['tab' => 'assignments'])
                ->withInput()
                ->with('form_errors', $errors);
        }

        $adminUsername = $this->adminUsername();

        // Atomically create both the Therapist Assignment and the linked First Therapy Appointment
        DB::transaction(function () use (
            $childId,
            $therapistId,
            $assignmentNote,
            $slot,
            $therapyType,
            $location,
            $appointmentNote,
            $adminUsername
        ): void {
            $assignmentId = $this->repo->assignChildToTherapist(
                $childId,
                $therapistId,
                $assignmentNote !== '' ? $assignmentNote : null,
                $adminUsername
            );

            $this->repo->scheduleTherapyAppointment(
                $assignmentId,
                (string) $slot['sqlStart'],
                $slot['sqlEnd'],
                $therapyType,
                $location !== '' ? $location : null,
                $appointmentNote !== '' ? $appointmentNote : null,
                $adminUsername
            );
        });

        // 1. Notify the child's Parent (in-app Notification + Email) with Assignment + First Appointment details
        $parentProfile = ParentProfile::where('Pemail', $child['Pemail'])->first();
        if ($parentProfile) {
            $locText = $location !== '' ? " at {$location}" : '';
            $msg = "{$child['Cname']} has been assigned to therapist {$therapist['Tname']} ({$therapyType}). "
                . "First therapy appointment is scheduled for {$slot['display']}{$locText}.";
            app(ParentNotificationService::class)->notifyParent(
                recipient: $parentProfile,
                message: $msg,
                subject: "AESS Therapist Assignment & First Appointment for {$child['Cname']}",
                actionUrl: route('parent.notifications'),
                actionLabel: 'View Notifications',
            );
        }

        // 2. Email the assigned Therapist with Child Assignment + First Therapy Appointment details
        $therapistEmailed = false;
        if (!empty($therapist['Temail'])) {
            $latestScreening = $this->repo->latestScreening($childId);
            try {
                Mail::to($therapist['Temail'], $therapist['Tname'])->send(
                    new TherapistAssignmentMail(
                        therapistName: $therapist['Tname'],
                        specialization: $therapist['Tspecialization'],
                        childName: $child['Cname'],
                        childGender: (string) ($child['Cgender'] ?? '-'),
                        childAge: $this->repo->ageText($child['Cdateofbirth'] ?? null),
                        parentName: (string) ($child['Pname'] ?? '-'),
                        parentEmail: (string) ($child['Pemail'] ?? '-'),
                        latestRisk: $latestScreening['SRriskLevel'] ?? null,
                        assignmentNote: $assignmentNote !== '' ? $assignmentNote : null,
                        assignedBy: $adminUsername,
                        firstAppointmentSchedule: $slot['display'],
                        therapyType: $therapyType,
                        appointmentLocation: $location !== '' ? $location : null,
                        appointmentNote: $appointmentNote !== '' ? $appointmentNote : null,
                    )
                );
                $therapistEmailed = true;
            } catch (Throwable $e) {
                Log::error('AESS therapist assignment email failed: ' . $e->getMessage());
            }
        }

        $successMsg = "{$child['Cname']} has been assigned to {$therapist['Tname']} and their first {$therapyType} appointment is scheduled for {$slot['display']}.";
        if ($therapistEmailed) {
            $successMsg .= " Notification emails were sent to both the therapist ({$therapist['Temail']}) and the parent.";
        }

        return redirect()
            ->route('admin.therapists', ['tab' => 'assignments'])
            ->with('success', $successMsg);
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
        $childAppointments = $this->repo->therapyAppointments(0, '', $assignment);
        $progressStatuses = self::PROGRESS_STATUSES;
        $repo = $this->repo;

        return view('ngo.therapist_progress', compact(
            'record',
            'screenings',
            'activityStats',
            'progressLogs',
            'childAppointments',
            'progressStatuses',
            'repo'
        ));
    }

    /**
     * Schedule a follow-up / subsequent therapy appointment for an existing active assignment.
     */
    public function scheduleAppointment(Request $request): RedirectResponse
    {
        $assignmentId = (int) $request->input('assignment_id', 0);
        $appointmentDate = trim((string) $request->input('appointment_date', ''));
        $startTime = trim((string) $request->input('start_time', ''));
        $endTime = trim((string) $request->input('end_time', ''));
        $therapyType = trim((string) $request->input('therapy_type', ''));
        $location = trim((string) $request->input('location', ''));
        $note = trim((string) $request->input('appointment_note', ''));

        $errors = [];
        $assignment = $assignmentId > 0 ? $this->repo->assignment($assignmentId) : null;
        if (!$assignment || $assignment['AssignmentStatus'] !== 'Active') {
            $errors[] = 'Please select an active child-therapist assignment.';
        }

        $slot = $this->parseAppointmentSlot($appointmentDate, $startTime, $endTime);
        $errors = array_merge($errors, $slot['errors']);

        if ($therapyType === '' && $assignment) {
            $therapyType = $assignment['Tspecialization'];
        }
        if ($therapyType === '' || mb_strlen($therapyType) > 100) {
            $errors[] = 'Please select a therapy type.';
        }
        if (mb_strlen($location) > 255) {
            $errors[] = 'Location / meeting link must not exceed 255 characters.';
        }
        if (mb_strlen($note) > 255) {
            $errors[] = 'Session note must not exceed 255 characters.';
        }

        if ($errors) {
            return redirect()
                ->route('admin.therapists', ['tab' => 'appointments', 'follow_up' => 1])
                ->withInput()
                ->with('form_errors', $errors);
        }

        $this->repo->scheduleTherapyAppointment(
            $assignmentId,
            (string) $slot['sqlStart'],
            $slot['sqlEnd'],
            $therapyType,
            $location !== '' ? $location : null,
            $note !== '' ? $note : null,
            $this->adminUsername()
        );

        // 1. Notify Parent (in-app Notification + Email)
        $parentProfile = ParentProfile::where('Pemail', $assignment['Pemail'])->first();
        if ($parentProfile) {
            $locText = $location !== '' ? " at {$location}" : '';
            $notifMsg = "Follow-up {$therapyType} appointment scheduled for {$assignment['Cname']} with {$assignment['Tname']} on {$slot['display']}{$locText}.";
            app(ParentNotificationService::class)->notifyParent(
                recipient: $parentProfile,
                message: $notifMsg,
                subject: "AESS Therapy Appointment Scheduled: {$assignment['Cname']}",
                actionUrl: route('parent.notifications'),
                actionLabel: 'View Notifications',
            );
        }

        // 2. Email Therapist if Temail is available
        $therapistEmailed = false;
        if (!empty($assignment['Temail'])) {
            try {
                Mail::to($assignment['Temail'], $assignment['Tname'])->send(
                    new TherapyAppointmentMail(
                        recipientName: $assignment['Tname'],
                        recipientRole: 'Therapist',
                        childName: $assignment['Cname'],
                        therapistName: $assignment['Tname'],
                        specialization: $assignment['Tspecialization'],
                        appointmentDateTime: (string) $slot['display'],
                        location: $location !== '' ? $location : null,
                        note: $note !== '' ? $note : null,
                        statusLabel: 'Scheduled',
                        therapyType: $therapyType,
                    )
                );
                $therapistEmailed = true;
            } catch (Throwable $e) {
                Log::error('AESS therapist appointment email failed: ' . $e->getMessage());
            }
        }

        $msg = "Follow-up appointment scheduled for {$assignment['Cname']} on {$slot['display']}.";
        if ($therapistEmailed) {
            $msg .= " Confirmation emails sent to therapist ({$assignment['Temail']}) and parent.";
        }

        return redirect()
            ->route('admin.therapists', ['tab' => 'appointments'])
            ->with('success', $msg);
    }

    /**
     * Reschedule an existing therapy appointment and notify both Parent and Therapist.
     */
    public function rescheduleAppointment(Request $request): RedirectResponse
    {
        $appointmentId = (int) $request->input('appointment_id', 0);
        $appointmentDate = trim((string) $request->input('appointment_date', ''));
        $startTime = trim((string) $request->input('start_time', ''));
        $endTime = trim((string) $request->input('end_time', ''));
        $therapyType = trim((string) $request->input('therapy_type', ''));
        $location = trim((string) $request->input('location', ''));
        $note = trim((string) $request->input('appointment_note', ''));

        $appointment = $appointmentId > 0 ? $this->repo->therapyAppointment($appointmentId) : null;
        if (!$appointment) {
            return redirect()
                ->route('admin.therapists', ['tab' => 'appointments'])
                ->with('error', 'Appointment not found.');
        }

        $slot = $this->parseAppointmentSlot($appointmentDate, $startTime, $endTime);
        $errors = $slot['errors'];

        if ($therapyType === '') {
            $therapyType = (string) ($appointment['TherapyType'] ?: $appointment['Tspecialization']);
        }
        if (mb_strlen($therapyType) > 100) {
            $errors[] = 'Therapy type must not exceed 100 characters.';
        }
        if (mb_strlen($location) > 255) {
            $errors[] = 'Location / meeting link must not exceed 255 characters.';
        }
        if (mb_strlen($note) > 255) {
            $errors[] = 'Session note must not exceed 255 characters.';
        }

        if ($errors) {
            return redirect()
                ->route('admin.therapists', ['tab' => 'appointments', 'reschedule' => $appointmentId])
                ->withInput()
                ->with('form_errors', $errors);
        }

        $this->repo->rescheduleTherapyAppointment(
            $appointmentId,
            (string) $slot['sqlStart'],
            $slot['sqlEnd'],
            $therapyType,
            $location !== '' ? $location : null,
            $note !== '' ? $note : null
        );

        // Notify Parent (in-app + email)
        $parentProfile = ParentProfile::where('Pemail', $appointment['Pemail'])->first();
        if ($parentProfile) {
            $locText = $location !== '' ? " at {$location}" : '';
            app(ParentNotificationService::class)->notifyParent(
                recipient: $parentProfile,
                message: "Therapy appointment ({$therapyType}) for {$appointment['Cname']} with {$appointment['Tname']} has been rescheduled to {$slot['display']}{$locText}.",
                subject: "AESS Therapy Appointment Rescheduled: {$appointment['Cname']}",
                actionUrl: route('parent.notifications'),
                actionLabel: 'View Notifications',
            );
        }

        // Email Therapist
        if (!empty($appointment['Temail'])) {
            try {
                Mail::to($appointment['Temail'], $appointment['Tname'])->send(
                    new TherapyAppointmentMail(
                        recipientName: $appointment['Tname'],
                        recipientRole: 'Therapist',
                        childName: $appointment['Cname'],
                        therapistName: $appointment['Tname'],
                        specialization: $appointment['Tspecialization'],
                        appointmentDateTime: (string) $slot['display'],
                        location: $location !== '' ? $location : null,
                        note: $note !== '' ? $note : null,
                        statusLabel: 'Rescheduled',
                        therapyType: $therapyType,
                    )
                );
            } catch (Throwable $e) {
                Log::error('AESS therapist reschedule email failed: ' . $e->getMessage());
            }
        }

        return redirect()
            ->route('admin.therapists', ['tab' => 'appointments'])
            ->with('success', "Appointment for {$appointment['Cname']} rescheduled to {$slot['display']} and notifications sent.");
    }

    public function appointmentAction(Request $request): RedirectResponse
    {
        $appointmentId = (int) $request->input('id', 0);
        $action = (string) $request->input('action', '');
        $appointment = $appointmentId > 0 ? $this->repo->therapyAppointment($appointmentId) : null;

        if (!$appointment) {
            return redirect()
                ->route('admin.therapists', ['tab' => 'appointments'])
                ->with('error', 'Appointment not found.');
        }

        if ($action === 'complete') {
            $this->repo->updateTherapyAppointmentStatus($appointmentId, 'Completed');
            return redirect()
                ->route('admin.therapists', ['tab' => 'appointments'])
                ->with('success', 'Appointment marked as Completed.');
        }

        if ($action === 'cancel') {
            $this->repo->updateTherapyAppointmentStatus($appointmentId, 'Cancelled');
            $displayDateTime = $this->formatAppointmentDisplay(
                (string) $appointment['AppointmentDateTime'],
                $appointment['EndTime'] ?? null
            );
            $therapyType = $appointment['TherapyType'] ?: $appointment['Tspecialization'];

            // Notify Parent + Therapist of cancellation
            $parentProfile = ParentProfile::where('Pemail', $appointment['Pemail'])->first();
            if ($parentProfile) {
                app(ParentNotificationService::class)->notifyParent(
                    recipient: $parentProfile,
                    message: "Therapy appointment ({$therapyType}) for {$appointment['Cname']} with {$appointment['Tname']} on {$displayDateTime} has been cancelled.",
                    subject: "AESS Therapy Appointment Cancelled: {$appointment['Cname']}",
                    actionUrl: route('parent.notifications'),
                    actionLabel: 'View Notifications',
                );
            }
            if (!empty($appointment['Temail'])) {
                try {
                    Mail::to($appointment['Temail'], $appointment['Tname'])->send(
                        new TherapyAppointmentMail(
                            recipientName: $appointment['Tname'],
                            recipientRole: 'Therapist',
                            childName: $appointment['Cname'],
                            therapistName: $appointment['Tname'],
                            specialization: $appointment['Tspecialization'],
                            appointmentDateTime: $displayDateTime,
                            location: $appointment['Location'] ?? null,
                            note: $appointment['AppointmentNote'] ?? null,
                            statusLabel: 'Cancelled',
                            therapyType: $therapyType,
                        )
                    );
                } catch (Throwable $e) {
                    Log::error('AESS therapist cancellation email failed: ' . $e->getMessage());
                }
            }

            return redirect()
                ->route('admin.therapists', ['tab' => 'appointments'])
                ->with('success', 'Appointment cancelled and notifications sent.');
        }

        if ($action === 'delete') {
            $this->repo->deleteTherapyAppointment($appointmentId);
            return redirect()
                ->route('admin.therapists', ['tab' => 'appointments'])
                ->with('success', 'Appointment deleted.');
        }

        return redirect()->route('admin.therapists', ['tab' => 'appointments']);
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
