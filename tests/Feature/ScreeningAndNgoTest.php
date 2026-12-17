<?php

namespace Tests\Feature;

use App\Mail\ParentNotificationMail;
use App\Models\Administrator;
use App\Models\Child;
use App\Models\ParentProfile;
use App\Models\ScreeningRecord;
use App\Models\User;
use Database\Seeders\ScreeningSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * End-to-end verification of M-CHAT-R Screening, Screening_Result, Screening_Answer,
 * Screening_Question, Notification, Recommendation_Note, Report, and NGO Analytics.
 */
class ScreeningAndNgoTest extends TestCase
{
    use RefreshDatabase;

    private User $parent;
    private User $admin;
    private Child $child;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['Upassword' => 'admin1234']);
        Administrator::create(['Ausername' => 'admin1', 'UserID' => $this->admin->UserID]);
        $this->admin->load('administrator');

        $this->seed(ScreeningSeeder::class);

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
            'Cdateofbirth' => '2024-01-15',
            'Cgender' => 'Male',
            'CMykad' => '240115011234',
            'Crace' => 'Malay',
        ]);
    }

    public function test_full_mchatr_screening_notifications_notes_and_ngo_dashboard(): void
    {
        Mail::fake();
        $this->assertDatabaseCount('Screening_Question', 20);

        $this->actingAs($this->parent)->get(route('parent.screening.start'))->assertOk()->assertSee('Adam');

        // Answer all 20 questions with High Risk answers (Yes on reverse items 2,5,12 and No on all others -> score 20)
        for ($step = 1; $step <= 20; $step++) {
            $ans = in_array($step, [2, 5, 12], true) ? 'Yes' : 'No';
            $response = $this->actingAs($this->parent)->post(route('parent.screening.answer', ['step' => $step]), [
                'answer' => $ans,
                'note' => $step === 1 ? 'Rarely looks when pointing' : '',
                'action' => 'next',
            ]);
            if ($step < 20) {
                $response->assertRedirect(route('parent.screening.question', ['step' => $step + 1]));
            }
        }

        $screening = ScreeningRecord::with('result')->first();
        $this->assertNotNull($screening);
        $this->assertSame('Completed', $screening->Sstatus);
        $this->assertSame(20, (int) $screening->result->SRscore);
        $this->assertSame('High', $screening->result->SRriskLevel);
        $this->assertDatabaseCount('Screening_Answer', 20);
        $this->assertDatabaseHas('Screening_Answer', ['AnswerNote' => 'Rarely looks when pointing']);

        // Both Parent and NGO Administrator received a Notification, and Parent received an email
        $this->assertDatabaseHas('Notification', ['UserID' => $this->parent->UserID]);
        $this->assertDatabaseHas('Notification', ['UserID' => $this->admin->UserID]);
        Mail::assertSent(ParentNotificationMail::class, fn ($mail) => $mail->hasTo('parent@example.com')
            && str_contains($mail->notificationMessage, 'M-CHAT-R Screening'));

        // Result page & parent notifications page render cleanly
        $this->actingAs($this->parent)->get(route('parent.screening.result', $screening->ScreeningID))
            ->assertOk()->assertSee('Adam')->assertSee('Score: 20 / 20');
        $this->actingAs($this->parent)->get(route('parent.notifications'))->assertOk()->assertSee('High Risk');

        // NGO Admin views dashboard, accounts, records, history, notifications, questions, notes, reports
        $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertOk()->assertSee('Adam');
        $this->actingAs($this->admin)->get(route('admin.accounts'))->assertOk()->assertSee('Aisyah')->assertSee('Adam');
        $this->actingAs($this->admin)->get(route('admin.records'))->assertOk()->assertSee('Adam');
        $this->actingAs($this->admin)->get(route('admin.history', ['child_id' => $this->child->ChildID, 'screening_id' => $screening->ScreeningID]))->assertOk()->assertSee('Adam');
        $this->actingAs($this->admin)->get(route('admin.notifications'))->assertOk()->assertSee('High Risk');
        $this->actingAs($this->admin)->get(route('admin.questions'))->assertOk();

        // Send Recommendation_Note
        $this->actingAs($this->admin)->post(route('admin.notes.action'), [
            'action' => 'send',
            'screening_id' => $screening->ScreeningID,
            'note_message' => 'Please schedule a developmental specialist consultation.',
        ])->assertRedirect(route('admin.notes'));

        $this->assertDatabaseHas('Recommendation_Note', [
            'Ausername' => 'admin1',
            'Pemail' => 'parent@example.com',
            'ScreeningID' => $screening->ScreeningID,
            'DeliveryStatus' => 'Sent',
        ]);
        Mail::assertSent(ParentNotificationMail::class, fn ($mail) => $mail->hasTo('parent@example.com')
            && str_contains($mail->notificationMessage, 'Please schedule a developmental specialist consultation.'));

        // Child Help request also saves a Notification and emails the Parent
        $this->actingAs($this->parent)->get(route('parent.child-mode'))->assertOk();
        $this->actingAs($this->parent)->post(route('child.help.send'))->assertRedirect();
        Mail::assertSent(ParentNotificationMail::class, fn ($mail) => $mail->hasTo('parent@example.com')
            && str_contains($mail->notificationMessage, 'needs urgent help'));

        // Parent views report -> marks Recommendation_Note as Read
        $this->actingAs($this->parent)->get(route('parent.report'))->assertOk()
            ->assertSee('Please schedule a developmental specialist consultation.');
        $this->assertDatabaseHas('Recommendation_Note', [
            'ScreeningID' => $screening->ScreeningID,
            'DeliveryStatus' => 'Read',
        ]);

        // Admin generates a Report (Activity Summary tests UpdateDateTime query!)
        $this->actingAs($this->admin)->post(route('admin.report.action'), [
            'action' => 'generate',
            'type' => 'Activity Summary',
            'format' => 'PDF',
            'start' => today()->subMonth()->toDateString(),
            'end' => today()->toDateString(),
        ])->assertRedirect();

        $reportId = (int) DB::table('Report')->value('ReportID');
        $this->assertGreaterThan(0, $reportId);
        $this->actingAs($this->admin)->get(route('admin.report.view', ['id' => $reportId]))->assertOk()->assertSee('Daily Routine Activity Summary');
    }
}
