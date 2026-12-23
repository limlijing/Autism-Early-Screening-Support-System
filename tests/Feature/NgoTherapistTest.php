<?php

namespace Tests\Feature;

use App\Mail\ParentNotificationMail;
use App\Mail\TherapistAssignmentMail;
use App\Mail\TherapyAppointmentMail;
use App\Models\Administrator;
use App\Models\Child;
use App\Models\ParentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * End-to-end tests for Therapist Management, Combined Child Assignment + First Appointment,
 * Existing Appointment Management (filter, reschedule, follow-up, complete, cancel) & Progress Monitoring.
 */
class NgoTherapistTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $parent;
    private Child $child;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['Upassword' => '12345678']);
        Administrator::create(['Ausername' => 'admin1', 'UserID' => $this->admin->UserID]);
        $this->admin->load('administrator');

        $this->parent = User::factory()->create(['Upassword' => 'password123']);
        ParentProfile::create([
            'Pemail' => 'parent@example.com',
            'UserID' => $this->parent->UserID,
            'Pname' => 'Aisyah',
            'Pemailverified' => now(),
        ]);
        $this->parent->load('parentProfile');

        $this->child = Child::create([
            'Pemail' => 'parent@example.com',
            'Cname' => 'Adam',
            'Cdateofbirth' => '2023-05-10',
            'Cgender' => 'Male',
            'Crace' => 'Malay',
        ]);
    }

    public function test_only_ngo_admin_can_access_therapist_module(): void
    {
        $this->get(route('admin.therapists'))->assertRedirect(route('admin.login'));
        $this->actingAs($this->parent)->get(route('admin.therapists'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('admin.therapists'))->assertOk()->assertSee('Manage Therapists');
    }

    public function test_combined_assign_and_first_appointment_manage_appointments_and_monitor_progress(): void
    {
        Mail::fake();

        // 1. Add a Therapist
        $this->actingAs($this->admin)->post(route('admin.therapists.save'), [
            'name' => 'Dr. Nurul Huda',
            'specialization' => 'Speech Therapy',
            'email' => 'nurul@ngo.org',
            'phone' => '012-3456789',
            'status' => 'Active',
        ])->assertRedirect(route('admin.therapists'));

        $therapistId = (int) DB::table('Therapist')->where('Tname', 'Dr. Nurul Huda')->value('TherapistID');
        $this->assertGreaterThan(0, $therapistId);

        // 2. Reject invalid time slot (end time before start time) and ensure neither assignment nor appointment is created
        $firstDate = now()->addDays(2)->format('Y-m-d');
        $this->actingAs($this->admin)->post(route('admin.therapists.assign'), [
            'child_id' => $this->child->ChildID,
            'therapist_id' => $therapistId,
            'assignment_note' => 'Focus on eye contact and verbal cues',
            'appointment_date' => $firstDate,
            'start_time' => '11:00',
            'end_time' => '10:00',
            'therapy_type' => 'Speech Therapy',
            'location' => 'NGO Therapy Room B',
        ])->assertRedirect(route('admin.therapists', ['tab' => 'assignments']))
            ->assertSessionHas('form_errors');

        $this->assertDatabaseCount('Therapist_Assignment', 0);
        $this->assertDatabaseCount('Therapy_Appointment', 0);

        // 3. Submit combined "Assign Child & Schedule Appointment" form
        $this->actingAs($this->admin)->get(route('admin.therapists', ['tab' => 'assignments']))
            ->assertOk()
            ->assertSee('Assign Child &amp; Schedule Appointment', false);

        $this->actingAs($this->admin)->post(route('admin.therapists.assign'), [
            'child_id' => $this->child->ChildID,
            'therapist_id' => $therapistId,
            'assignment_note' => 'Focus on eye contact and verbal cues',
            'appointment_date' => $firstDate,
            'start_time' => '09:30',
            'end_time' => '10:30',
            'therapy_type' => 'Speech Therapy',
            'location' => 'NGO Therapy Room B',
            'appointment_note' => 'Initial speech therapy session with parent.',
        ])->assertRedirect(route('admin.therapists', ['tab' => 'assignments']));

        $assignmentId = (int) DB::table('Therapist_Assignment')
            ->where('ChildID', $this->child->ChildID)
            ->where('TherapistID', $therapistId)
            ->value('AssignmentID');
        $this->assertGreaterThan(0, $assignmentId);

        // First appointment must have been created automatically & linked to the assignment
        $firstAppointmentId = (int) DB::table('Therapy_Appointment')
            ->where('AssignmentID', $assignmentId)
            ->value('AppointmentID');
        $this->assertGreaterThan(0, $firstAppointmentId);

        $this->assertDatabaseHas('Therapy_Appointment', [
            'AppointmentID' => $firstAppointmentId,
            'AssignmentID' => $assignmentId,
            'AppointmentDateTime' => "{$firstDate} 09:30:00",
            'EndTime' => '10:30:00',
            'TherapyType' => 'Speech Therapy',
            'Location' => 'NGO Therapy Room B',
            'AppointmentStatus' => 'Scheduled',
            'ScheduledByAusername' => 'admin1',
        ]);

        // Verify both Parent and Therapist received notifications/emails containing assignment + first appointment details
        $this->assertDatabaseHas('Notification', ['UserID' => $this->parent->UserID]);
        Mail::assertSent(ParentNotificationMail::class, fn ($mail) => $mail->hasTo('parent@example.com')
            && str_contains($mail->notificationMessage, 'Dr. Nurul Huda')
            && str_contains($mail->notificationMessage, 'NGO Therapy Room B'));
        Mail::assertSent(TherapistAssignmentMail::class, fn ($mail) => $mail->hasTo('nurul@ngo.org')
            && $mail->childName === 'Adam'
            && $mail->therapistName === 'Dr. Nurul Huda'
            && $mail->therapyType === 'Speech Therapy'
            && $mail->appointmentLocation === 'NGO Therapy Room B'
            && !empty($mail->firstAppointmentSchedule));

        // Cannot delete a therapist who still has active assignments
        $this->actingAs($this->admin)->post(route('admin.therapists.action'), [
            'id' => $therapistId,
            'action' => 'delete',
        ])->assertSessionHas('error');
        $this->assertDatabaseHas('Therapist', ['TherapistID' => $therapistId]);

        // 4. Filter appointments by Therapist, Child, Date, and Status on the Therapy Appointments tab
        $this->actingAs($this->admin)->get(route('admin.therapists', [
            'tab' => 'appointments',
            'therapist_id' => $therapistId,
            'child_id' => $this->child->ChildID,
            'app_date' => $firstDate,
            'app_status' => 'Scheduled',
        ]))->assertOk()
            ->assertSee('Therapy Appointments &amp; History', false)
            ->assertSee('NGO Therapy Room B')
            ->assertSee('Speech Therapy');

        // 5. Reschedule the existing appointment and verify both Parent and Therapist are notified
        $rescheduledDate = now()->addDays(5)->format('Y-m-d');
        $this->actingAs($this->admin)->get(route('admin.therapists', [
            'tab' => 'appointments',
            'reschedule' => $firstAppointmentId,
        ]))->assertOk()->assertSee('Reschedule Therapy Appointment');

        $this->actingAs($this->admin)->post(route('admin.therapists.appointments.reschedule'), [
            'appointment_id' => $firstAppointmentId,
            'appointment_date' => $rescheduledDate,
            'start_time' => '14:00',
            'end_time' => '15:00',
            'therapy_type' => 'Occupational Therapy',
            'location' => 'Google Meet Link',
            'appointment_note' => 'Moved to afternoon slot at parent request.',
        ])->assertRedirect(route('admin.therapists', ['tab' => 'appointments']));

        $this->assertDatabaseHas('Therapy_Appointment', [
            'AppointmentID' => $firstAppointmentId,
            'AppointmentDateTime' => "{$rescheduledDate} 14:00:00",
            'EndTime' => '15:00:00',
            'TherapyType' => 'Occupational Therapy',
            'Location' => 'Google Meet Link',
            'AppointmentStatus' => 'Scheduled',
        ]);

        Mail::assertSent(ParentNotificationMail::class, fn ($mail) => $mail->hasTo('parent@example.com')
            && str_contains($mail->notificationMessage, 'rescheduled'));
        Mail::assertSent(TherapyAppointmentMail::class, fn ($mail) => $mail->hasTo('nurul@ngo.org')
            && $mail->statusLabel === 'Rescheduled'
            && $mail->therapyType === 'Occupational Therapy');

        // 6. Schedule a subsequent (follow-up) appointment on the existing active assignment without creating a new assignment
        $followUpDate = now()->addDays(9)->format('Y-m-d');
        $this->actingAs($this->admin)->post(route('admin.therapists.appointments.store'), [
            'assignment_id' => $assignmentId,
            'appointment_date' => $followUpDate,
            'start_time' => '10:00',
            'end_time' => '11:00',
            'therapy_type' => 'Speech Therapy',
            'location' => 'NGO Therapy Room A',
            'appointment_note' => 'Second follow-up session.',
        ])->assertRedirect(route('admin.therapists', ['tab' => 'appointments']));

        $this->assertDatabaseCount('Therapist_Assignment', 1);
        $this->assertDatabaseCount('Therapy_Appointment', 2);

        $followUpId = (int) DB::table('Therapy_Appointment')
            ->where('AppointmentID', '!=', $firstAppointmentId)
            ->value('AppointmentID');

        // Mark first appointment Completed, cancel follow-up appointment
        $this->actingAs($this->admin)->post(route('admin.therapists.appointments.action'), [
            'id' => $firstAppointmentId,
            'action' => 'complete',
        ])->assertRedirect(route('admin.therapists', ['tab' => 'appointments']));
        $this->assertDatabaseHas('Therapy_Appointment', [
            'AppointmentID' => $firstAppointmentId,
            'AppointmentStatus' => 'Completed',
        ]);

        $this->actingAs($this->admin)->post(route('admin.therapists.appointments.action'), [
            'id' => $followUpId,
            'action' => 'cancel',
        ])->assertRedirect(route('admin.therapists', ['tab' => 'appointments']));
        $this->assertDatabaseHas('Therapy_Appointment', [
            'AppointmentID' => $followUpId,
            'AppointmentStatus' => 'Cancelled',
        ]);
        Mail::assertSent(TherapyAppointmentMail::class, fn ($mail) => $mail->hasTo('nurul@ngo.org')
            && $mail->statusLabel === 'Cancelled');

        // 7. Open Monitor Progress page & record a therapy progress update
        $this->actingAs($this->admin)->get(route('admin.therapists.progress', $assignmentId))
            ->assertOk()
            ->assertSee('Adam')
            ->assertSee('Dr. Nurul Huda')
            ->assertSee('Appointment History')
            ->assertSee('Google Meet Link')
            ->assertSee('NGO Therapy Room A');

        $this->actingAs($this->admin)->post(route('admin.therapists.progress.store', $assignmentId), [
            'session_date' => today()->toDateString(),
            'progress_status' => 'Improving',
            'progress_note' => 'Child responded to name 4 out of 5 times during session.',
        ])->assertRedirect(route('admin.therapists.progress', $assignmentId));

        $this->assertDatabaseHas('Therapy_Progress', [
            'AssignmentID' => $assignmentId,
            'ProgressStatus' => 'Improving',
            'RecordedByAusername' => 'admin1',
        ]);

        // 8. Mark assignment as Completed
        $this->actingAs($this->admin)->post(route('admin.therapists.assignment.action'), [
            'id' => $assignmentId,
            'action' => 'complete',
        ])->assertRedirect(route('admin.therapists', ['tab' => 'assignments']));

        $this->assertDatabaseHas('Therapist_Assignment', [
            'AssignmentID' => $assignmentId,
            'AssignmentStatus' => 'Completed',
        ]);
    }
}
