<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\ParentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Child Mode (home, timer, break, change, help, tasks, rewards) saved in exact PDF Data Dictionary tables.
 */
class ChildModeTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Child $child;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        ParentProfile::create([
            'Pemail' => 'p@example.com',
            'UserID' => $this->user->UserID,
            'Pname' => 'Parent Test',
            'Pemailverified' => now(),
        ]);
        Cache::forever('aess_welcome_' . $this->user->UserID, true);
        $this->user->load('parentProfile');

        $this->actingAs($this->user)->post(route('parent.children.store'), [
            'name' => 'Aiman', 'dob' => '2021-03-01', 'gender' => 'Male',
            'race' => 'Malay', 'notes' => '',
        ]);
        $this->child = Child::where('Cname', 'Aiman')->firstOrFail();
    }

    private function addActivity(string $name, string $time = '07:00'): int
    {
        $this->actingAs($this->user)->post(route('parent.routine.activities.store'), [
            'd' => today()->toDateString(), 'name' => $name, 'time' => $time,
            'duration' => 10, 'icon' => '🪥', 'instructions' => 'Be gentle',
        ]);

        return (int) DB::table('Routine_Activity')->where('ActivityName', $name)->value('ActivityID');
    }

    private function stars(): int
    {
        return (int) Child::find($this->child->ChildID)->stars;
    }

    private function giveStars(int $stars): void
    {
        DB::table('Reward')->insert([
            'ProgressID' => null,
            'ChildID' => $this->child->ChildID,
            'StarAwarded' => $stars,
            'RewardDateTime' => now(),
        ]);
    }

    private function latestStatus(int $activityId): string
    {
        return (string) (DB::table('Activity_Progress')
            ->where('ActivityID', $activityId)
            ->orderByDesc('ProgressID')
            ->value('ActivityStatus') ?? 'Not Started');
    }

    // ---------------------------------------------------------------- access

    public function test_guests_cannot_open_child_mode(): void
    {
        Auth::logout();

        $this->get(route('parent.child-mode'))->assertRedirect();
        $this->get(route('child.task'))->assertRedirect();
        $this->post(route('child.start'))->assertRedirect();
    }

    public function test_a_parent_without_a_child_is_sent_to_my_children(): void
    {
        $other = User::factory()->create();
        ParentProfile::create([
            'Pemail' => 'other@example.com',
            'UserID' => $other->UserID,
            'Pname' => 'Other Parent',
            'Pemailverified' => now(),
        ]);

        $this->actingAs($other)->get(route('parent.child-mode'))->assertRedirect(route('parent.children'));
        $this->actingAs($other)->get(route('child.rewards'))->assertRedirect(route('parent.children'));
    }

    public function test_every_child_page_opens(): void
    {
        $this->addActivity('Brush teeth');

        $this->actingAs($this->user);
        $this->get(route('parent.child-mode'))->assertOk()->assertSee('Hello Aiman')->assertSee('Brush teeth')->assertSee('Tap to start');
        $this->get(route('child.tasks'))->assertOk()->assertSee('My Tasks')->assertSee('Brush teeth');
        $this->get(route('child.rewards'))->assertOk()->assertSee('Reward Shop');
        $this->get(route('child.help'))->assertOk()->assertSee('URGENT HELP');
        $this->get(route('child.break'))->assertOk()->assertSee('Take a break');
        $this->get(route('child.change'))->assertOk()->assertSee('Play Puzzle');
        $this->get(route('child.done'))->assertOk()->assertSee('You Did It!');
    }

    public function test_task_pages_go_home_when_there_is_nothing_to_do(): void
    {
        $this->actingAs($this->user);
        $this->get(route('parent.child-mode'));
        DB::table('Routine_Activity')->delete();
        $this->get(route('parent.child-mode'))->assertOk()->assertSee('No activities yet');
        $this->get(route('child.task'))->assertRedirect(route('parent.child-mode'));
        $this->get(route('child.break'))->assertRedirect(route('parent.child-mode'));
        $this->get(route('child.change'))->assertRedirect(route('parent.child-mode'));
    }

    // ------------------------------------------------- start, finish and stars

    public function test_start_then_finish_gives_one_star_only(): void
    {
        $id = $this->addActivity('Brush teeth');
        $this->actingAs($this->user);

        $this->post(route('child.start'))->assertRedirect(route('child.task'));
        $this->get(route('child.task'))->assertOk()->assertSee('I am done')->assertSee('Be gentle');
        $this->assertSame('In Progress', $this->latestStatus($id));

        // starting again must not insert another In Progress row
        $started = DB::table('Activity_Progress')->where('ActivityID', $id)->where('ActivityStatus', 'In Progress')->value('UpdateDateTime');
        $this->post(route('child.start'));
        $this->assertSame($started, DB::table('Activity_Progress')->where('ActivityID', $id)->where('ActivityStatus', 'In Progress')->value('UpdateDateTime'));

        $this->post(route('child.finish'))->assertRedirect(route('child.done'));
        $this->assertSame('Completed', $this->latestStatus($id));
        $this->assertSame(1, $this->stars());
        $this->assertSame(2, DB::table('Activity_Progress')->where('ActivityID', $id)->count());

        // finishing again does nothing (there is no open activity)
        $this->post(route('child.finish'));
        $this->assertSame(1, $this->stars());
        $this->assertSame(1, DB::table('Reward')->whereNotNull('ProgressID')->count());
    }

    public function test_finish_without_start_does_not_complete_the_activity(): void
    {
        $id = $this->addActivity('Brush teeth');

        $this->actingAs($this->user)->post(route('child.finish'))->assertRedirect(route('child.done'));

        $this->assertSame('Not Started', $this->latestStatus($id));
        $this->assertSame(0, $this->stars());
    }

    public function test_the_next_activity_becomes_now_after_finishing(): void
    {
        $this->addActivity('Brush teeth', '07:00');
        $this->addActivity('Breakfast', '08:00');
        $this->actingAs($this->user);

        $this->get(route('parent.child-mode'))->assertSee('Brush teeth')->assertSee('Breakfast');
        $this->post(route('child.start'));
        $this->post(route('child.finish'));

        $this->get(route('parent.child-mode'))->assertSee('Breakfast')->assertSee('Last one!');
        $this->get(route('child.tasks'))->assertSee('1/2 tasks');
    }

    public function test_the_timer_counts_the_seconds_left(): void
    {
        $id = $this->addActivity('Brush teeth');
        $this->actingAs($this->user)->post(route('child.start'));

        // 10 minutes activity, started 4 minutes ago: about 360 seconds are left
        DB::table('Activity_Progress')->where('ActivityID', $id)->where('ActivityStatus', 'In Progress')->update(['UpdateDateTime' => now()->subMinutes(4)]);
        $left = (int) preg_match('/data-remaining="(\d+)"/', $this->get(route('child.task'))->getContent(), $found) ? (int) $found[1] : -1;

        $this->assertGreaterThanOrEqual(355, $left);
        $this->assertLessThanOrEqual(360, $left);

        // started a long time ago: the time is up, never below zero
        DB::table('Activity_Progress')->where('ActivityID', $id)->where('ActivityStatus', 'In Progress')->update(['UpdateDateTime' => now()->subHours(3)]);
        $this->get(route('child.task'))->assertSee('data-remaining="0"', false);
    }

    // ------------------------------------------------- break, change and help

    public function test_give_up_skips_the_activity_and_tells_the_parent(): void
    {
        $id = $this->addActivity('Brush teeth');

        $this->actingAs($this->user)->post(route('child.giveup'))->assertRedirect(route('parent.child-mode'));

        $this->assertSame('Skipped', $this->latestStatus($id));
        $this->assertSame(0, $this->stars());
        $this->assertDatabaseHas('Activity_Request', ['ChildID' => $this->child->ChildID, 'RequestType' => 'Give Up', 'RequestStatus' => 'Pending']);

        $this->get(route('parent.routine.requests'))->assertSee('feels tired and wants a break')->assertSee('Got it');
    }

    public function test_change_activity_request_is_approved_by_the_parent(): void
    {
        $this->addActivity('Brush teeth', '07:00');
        $this->addActivity('Breakfast', '08:00');
        $this->actingAs($this->user);

        $this->post(route('child.change.store'), ['pick' => 'Play Puzzle'])->assertRedirect(route('parent.child-mode'));
        $this->assertDatabaseHas('Activity_Request', ['RequestType' => 'Change Activity', 'RequestDescription' => 'Play Puzzle', 'RequestStatus' => 'Pending']);

        $requestId = DB::table('Activity_Request')->value('RequestID');
        $this->post(route('parent.routine.requests.answer'), ['id' => $requestId, 'decision' => 'approve']);

        $this->get(route('parent.child-mode'))->assertSee('Play Puzzle');
    }

    public function test_change_activity_only_accepts_the_listed_choices(): void
    {
        $this->addActivity('Brush teeth');

        $this->actingAs($this->user)->post(route('child.change.store'), ['pick' => 'Fly to the moon'])->assertSessionHasErrors('pick');
        $this->assertSame(0, DB::table('Activity_Request')->count());
    }

    public function test_help_button_tells_the_parent(): void
    {
        $this->addActivity('Brush teeth');
        $this->actingAs($this->user);

        $this->post(route('child.help.send'))->assertRedirect(route('child.help', ['sent' => 1]));
        $this->get(route('child.help', ['sent' => 1]))->assertSee('Help is on the way');
        $this->assertDatabaseHas('Activity_Request', ['RequestType' => 'Help', 'RequestStatus' => 'Pending']);
        $this->get(route('parent.routine.requests'))->assertSee('needs help with brush teeth');
    }

    // ---------------------------------------------------------------- rewards

    public function test_redeeming_needs_enough_stars(): void
    {
        $this->actingAs($this->user);
        $this->giveStars(2);

        $this->post(route('child.rewards.redeem'), ['item' => 'story'])->assertRedirect(route('child.rewards'));
        $this->get(route('child.rewards'))->assertSee('You need more stars for that one.');
        $this->assertSame(2, $this->stars());
        $this->assertSame(0, DB::table('Activity_Request')->count());

        $this->post(route('child.rewards.redeem'), ['item' => 'nothing']);
        $this->assertSame(2, $this->stars());
    }

    public function test_redeeming_takes_the_stars_and_asks_the_parent(): void
    {
        $this->actingAs($this->user);
        $this->giveStars(5);

        $this->post(route('child.rewards.redeem'), ['item' => 'story'])->assertRedirect(route('child.rewards'));

        $this->assertSame(2, $this->stars());
        $this->assertDatabaseHas('Reward', ['ChildID' => $this->child->ChildID, 'StarAwarded' => -3]);
        $this->assertDatabaseHas('Activity_Request', ['RequestType' => 'Reward', 'RequestDescription' => 'Extra Story Time', 'RequestStatus' => 'Pending']);

        $this->get(route('child.rewards'))->assertSee('Reward redeemed')->assertSee('Waiting for your parent')->assertSee('You have 2 stars');
        $this->get(route('parent.routine.requests'))->assertSee('redeemed a reward: Extra Story Time')->assertSee('Give reward');
    }

    public function test_a_given_reward_becomes_a_task_without_a_star(): void
    {
        $this->actingAs($this->user);
        $this->get(route('parent.child-mode'));
        DB::table('Routine_Activity')->delete();
        $this->giveStars(3);
        $this->post(route('child.rewards.redeem'), ['item' => 'story']);

        $requestId = DB::table('Activity_Request')->where('RequestType', 'Reward')->value('RequestID');
        $this->post(route('parent.routine.requests.answer'), ['id' => $requestId, 'decision' => 'seen']);

        $this->assertDatabaseHas('Activity_Request', ['RequestID' => $requestId, 'RequestStatus' => 'Given']);
        $this->get(route('child.rewards'))->assertSee('Given ✓');
        $this->get(route('child.tasks'))->assertSee('Extra Story Time');
        $this->get(route('parent.child-mode'))->assertSee('Extra Story Time')->assertSee('Tap to start');

        // doing the reward task does not give another star
        $this->post(route('child.start'));
        $this->post(route('child.finish'));
        $this->assertSame(0, $this->stars());
    }

    // ------------------------------------------------------------- isolation

    public function test_child_mode_only_changes_the_active_child_of_this_parent(): void
    {
        $id = $this->addActivity('Piano practice');

        $other = User::factory()->create();
        ParentProfile::create([
            'Pemail' => 'other@example.com',
            'UserID' => $other->UserID,
            'Pname' => 'Other Parent',
            'Pemailverified' => now(),
        ]);
        $this->actingAs($other)->post(route('parent.children.store'), [
            'name' => 'Sara', 'dob' => '2020-01-01', 'gender' => 'Female', 'race' => 'Chinese', 'notes' => '',
        ]);

        $this->actingAs($other)->get(route('parent.child-mode'))->assertSee('Hello Sara')->assertDontSee('Piano practice');
        $this->post(route('child.start'));
        $this->assertSame('Not Started', $this->latestStatus($id));
    }

    public function test_a_new_day_starts_with_5_default_tasks(): void
    {
        $this->actingAs($this->user);
        $this->get(route('parent.child-mode'))->assertOk()->assertSee('Hello Aiman')->assertSee('Parent: ' . $this->user->name)->assertSee('Wake up');
        $this->assertSame(5, DB::table('Routine_Activity')->count());

        $this->get(route('parent.child-mode'));
        $this->assertSame(5, DB::table('Routine_Activity')->count());
    }
}
