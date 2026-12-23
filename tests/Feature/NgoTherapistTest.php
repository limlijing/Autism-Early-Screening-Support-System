<?php

namespace Tests\Feature;

use App\Mail\ParentNotificationMail;
use App\Models\Administrator;
use App\Models\Child;
use App\Models\ParentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * End-to-end tests for Therapist Management, Child Assignment & Progress Monitoring inside NGO Admin Mode.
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

    public function test_ngo_can_manage_therapists_assign_child_and_monitor_progress(): void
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

        // 2. Assign Child to Therapist (and verify Parent receives in-app Notification + Email)
        $this->actingAs($this->admin)->post(route('admin.therapists.assign'), [
            'child_id' => $this->child->ChildID,
            'therapist_id' => $therapistId,
            'assignment_note' => 'Focus on eye contact and verbal cues',
        ])->assertRedirect(route('admin.therapists', ['tab' => 'assignments']));

        $assignmentId = (int) DB::table('Therapist_Assignment')
            ->where('ChildID', $this->child->ChildID)
            ->where('TherapistID', $therapistId)
            ->value('AssignmentID');
        $this->assertGreaterThan(0, $assignmentId);

        $this->assertDatabaseHas('Notification', ['UserID' => $this->parent->UserID]);
        Mail::assertSent(ParentNotificationMail::class, fn ($mail) => $mail->hasTo('parent@example.com')
            && str_contains($mail->notificationMessage, 'Dr. Nurul Huda'));

        // Cannot delete a therapist who still has active assignments
        $this->actingAs($this->admin)->post(route('admin.therapists.action'), [
            'id' => $therapistId,
            'action' => 'delete',
        ])->assertSessionHas('error');
        $this->assertDatabaseHas('Therapist', ['TherapistID' => $therapistId]);

        // 3. Open Monitor Progress page & record a therapy progress update
        $this->actingAs($this->admin)->get(route('admin.therapists.progress', $assignmentId))
            ->assertOk()
            ->assertSee('Adam')
            ->assertSee('Dr. Nurul Huda');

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

        $this->actingAs($this->admin)->get(route('admin.therapists.progress', $assignmentId))
            ->assertOk()
            ->assertSee('Child responded to name 4 out of 5 times during session.');

        // 4. Mark assignment as Completed, then delete progress log & verify assignments tab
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
