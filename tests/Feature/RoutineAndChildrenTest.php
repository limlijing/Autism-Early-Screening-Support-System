<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\ParentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * My Children + Daily Routine pages of Parent Mode, saved in the database.
 */
class RoutineAndChildrenTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['email' => 'p@example.com']);
        ParentProfile::create(['user_id' => $this->user->user_id, 'welcome_completed' => true]);
    }

    private function addChild(string $name = 'Aiman', string $gender = 'Male'): Child
    {
        $this->actingAs($this->user)->post(route('parent.children.store'), [
            'name' => $name, 'dob' => '2021-03-01', 'gender' => $gender,
            'diagnosis' => 'Autism Spectrum Disorder', 'notes' => '',
        ])->assertRedirect(route('parent.children'));

        return Child::where('child_name', $name)->firstOrFail();
    }

    private function addActivity(string $name, string $time = '07:00', ?string $date = null): int
    {
        $this->actingAs($this->user)->post(route('parent.routine.activities.store'), [
            'd' => $date ?? today()->toDateString(), 'name' => $name, 'time' => $time,
            'duration' => 10, 'icon' => '🪥', 'instructions' => '',
        ]);

        return (int) DB::table('routine_activity')->where('ActivityName', $name)->value('ActivityID');
    }

    // ------------------------------------------------------------- children

    public function test_add_edit_and_switch_children(): void
    {
        $aiman = $this->addChild();
        $this->assertNull($aiman->mykad_number);
        $this->assertSame($this->user->user_id, $aiman->parent_id);

        $this->actingAs($this->user)->get(route('parent.children'))
            ->assertSee('Aiman')->assertSee('Active')->assertSee('Autism Spectrum Disorder · Male', false);

        $sara = $this->addChild('Sara', 'Female');
        $this->actingAs($this->user)->get(route('parent.routine'))->assertSee('Sara');

        $this->actingAs($this->user)->post(route('parent.children.action'), ['action' => 'activate', 'id' => $aiman->child_id])
            ->assertSessionHas('message', 'Aiman is now the active child.');
        $this->actingAs($this->user)->get(route('parent.routine'))->assertSee('Aiman');

        $this->actingAs($this->user)->post(route('parent.children.update', $sara->child_id), [
            'name' => 'Sara Lim', 'dob' => '2020-05-05', 'gender' => 'Female',
            'diagnosis' => 'Under screening', 'notes' => 'Likes music',
        ])->assertSessionHas('message', 'Child profile saved.');

        $sara->refresh();
        $this->assertSame('Sara Lim', $sara->child_name);
        $this->assertSame('Under screening', $sara->diagnosis_level);
        $this->assertSame('Likes music', $sara->notes);
    }

    public function test_child_form_validation(): void
    {
        $this->actingAs($this->user)->post(route('parent.children.store'), [
            'name' => '', 'dob' => today()->addDay()->toDateString(), 'gender' => 'Female', 'diagnosis' => 'Other',
        ])->assertSessionHasErrors([
            'name' => 'Child name is required.',
            'dob' => 'Date of birth cannot be in the future.',
        ]);

        $this->actingAs($this->user)->post(route('parent.children.store'), [
            'name' => 'X', 'dob' => '2021-01-01', 'gender' => 'Female', 'diagnosis' => 'Other',
            'photo' => UploadedFile::fake()->create('virus.exe', 10),
        ])->assertSessionHasErrors(['photo' => 'Photo must be JPG, PNG, GIF or WEBP and smaller than 2 MB.']);

        $this->assertDatabaseCount('children', 0);
    }

    public function test_photo_upload(): void
    {
        $this->actingAs($this->user)->post(route('parent.children.store'), [
            'name' => 'Aiman', 'dob' => '2021-01-01', 'gender' => 'Male', 'diagnosis' => 'Other',
            'photo' => UploadedFile::fake()->image('me.png'),
        ]);

        $photo = Child::first()->photo_path;
        $this->assertNotNull($photo);
        $this->assertFileExists(public_path('aess/routine/images/' . $photo));
        $this->actingAs($this->user)->get(route('parent.home'))->assertSee('aess/routine/images/' . $photo, false);

        File::delete(public_path('aess/routine/images/' . $photo));
    }

    public function test_cannot_remove_the_last_child_and_removing_cascades(): void
    {
        $aiman = $this->addChild();

        $this->actingAs($this->user)->post(route('parent.children.action'), ['action' => 'delete', 'id' => $aiman->child_id])
            ->assertSessionHas('message', 'You need at least one child profile.');
        $this->assertDatabaseHas('children', ['child_id' => $aiman->child_id]);

        $this->addActivity('Brush teeth');
        $this->addChild('Sara', 'Female');

        $this->actingAs($this->user)->post(route('parent.children.action'), ['action' => 'delete', 'id' => $aiman->child_id])
            ->assertSessionHas('message', 'Child profile removed.');
        $this->assertDatabaseMissing('children', ['child_id' => $aiman->child_id]);
        $this->assertDatabaseCount('routine_activity', 0);
    }

    public function test_parents_cannot_touch_other_parents_children(): void
    {
        $aiman = $this->addChild();

        $other = User::factory()->create();
        ParentProfile::create(['user_id' => $other->user_id, 'welcome_completed' => true]);

        $this->actingAs($other)->get(route('parent.children.edit', $aiman->child_id))->assertNotFound();
        $this->actingAs($other)->post(route('parent.children.action'), ['action' => 'delete', 'id' => $aiman->child_id]);
        $this->assertDatabaseHas('children', ['child_id' => $aiman->child_id]);
        $this->actingAs($other)->get(route('parent.children'))->assertDontSee('Aiman');
    }

    // ------------------------------------------------------------- routine

    public function test_add_reorder_and_delete_activities(): void
    {
        $this->addChild();

        $this->actingAs($this->user)->post(route('parent.routine.activities.store'), ['d' => today()->toDateString()])
            ->assertSessionHasErrors(['name' => 'Activity name is required.', 'time' => 'Scheduled time is required.']);

        $wake = $this->addActivity('Wake up', '06:30');
        $brush = $this->addActivity('Brush teeth', '07:00');
        $this->addActivity('Tomorrow thing', '08:00', today()->addDay()->toDateString());

        $this->actingAs($this->user)->get(route('parent.routine.daily'))
            ->assertSeeInOrder(['Wake up', 'Brush teeth'])->assertDontSee('Tomorrow thing')->assertSee('0/2 completed');

        $this->actingAs($this->user)->post(route('parent.routine.customise.save'), [
            'action' => 'saveOrder', 'd' => today()->toDateString(), 'order' => "$brush,$wake",
        ])->assertSessionHas('message', 'Routine saved.');
        $this->actingAs($this->user)->get(route('parent.routine.customise'))->assertSeeInOrder(['Brush teeth', 'Wake up']);

        $this->actingAs($this->user)->post(route('parent.routine.customise.save'), [
            'action' => 'delete', 'd' => today()->toDateString(), 'id' => $wake,
        ])->assertSessionHas('message', 'Activity removed.');
        $this->assertDatabaseMissing('routine_activity', ['ActivityID' => $wake]);
    }

    public function test_progress_counts(): void
    {
        $child = $this->addChild();
        $a = $this->addActivity('A');
        $b = $this->addActivity('B');
        $this->addActivity('C');
        DB::table('routine_activity')->where('ActivityID', $a)->update(['status' => 'Completed']);
        DB::table('routine_activity')->where('ActivityID', $b)->update(['status' => 'Skipped']);

        $this->actingAs($this->user)->get(route('parent.routine.progress'))
            ->assertSee('Aiman · Today', false)->assertSee('33%')->assertSee('1 / 3 completed');
        $this->actingAs($this->user)->get(route('parent.routine'))->assertSee('1 / 3');
        $this->actingAs($this->user)->get(route('parent.home'))->assertSee('Today: 1/3 activities done.');
    }

    public function test_change_requests(): void
    {
        $child = $this->addChild();
        $brush = $this->addActivity('Brush teeth');
        $this->addActivity('Breakfast');

        DB::table('activity_requests')->insert([
            ['child_id' => $child->child_id, 'activity_id' => $brush, 'RequestType' => 'Help', 'RequestDescription' => '', 'RequestStatus' => 'New', 'RequestDateTime' => now()],
            ['child_id' => $child->child_id, 'activity_id' => $brush, 'RequestType' => 'Change Activity', 'RequestDescription' => 'Drawing', 'RequestStatus' => 'Pending', 'RequestDateTime' => now()],
        ]);
        [$help, $change] = DB::table('activity_requests')->orderBy('RequestID')->pluck('RequestID');

        $this->actingAs($this->user)->get(route('parent.routine'))->assertSee('2 waiting for your answer');
        $this->actingAs($this->user)->get(route('parent.routine.requests'))
            ->assertSee('Pending (2)')
            ->assertSee('Aiman wants to do a different activity (drawing).')
            ->assertSee('Aiman needs help with brush teeth.');

        $this->actingAs($this->user)->post(route('parent.routine.requests.answer'), ['id' => $help, 'decision' => 'seen'])
            ->assertSessionHas('message', 'Marked as seen.');

        $this->actingAs($this->user)->post(route('parent.routine.requests.answer'), ['id' => $change, 'decision' => 'approve'])
            ->assertSessionHas('message', 'Request approved. The routine was updated.');

        // Drawing takes Brush teeth's place; Brush teeth moves to the end.
        $this->actingAs($this->user)->get(route('parent.routine.daily'))->assertSeeInOrder(['Drawing', 'Breakfast', 'Brush teeth']);
        $this->actingAs($this->user)->get(route('parent.routine.requests', ['tab' => 'history']))
            ->assertSee('Approved')->assertSee('Seen');
        $this->actingAs($this->user)->get(route('parent.routine.requests'))->assertSee('Pending (0)');
    }
}
