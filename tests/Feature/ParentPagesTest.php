<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\ParentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Parent Home + Profile tests.
 */
class ParentPagesTest extends TestCase
{
    use RefreshDatabase;

    private function parent(): User
    {
        $user = User::factory()->create(['Upassword' => 'password123']);
        ParentProfile::create([
            'Pemail' => 'lijing@example.com',
            'UserID' => $user->UserID,
            'Pname' => 'Lim Li Jing',
            'Pemailverified' => now(),
            'Paddress' => '12 Jalan Bunga, Johor',
            'Poccupation' => 'Teacher',
        ]);
        Cache::forever('aess_welcome_' . $user->UserID, true);

        return $user->fresh(['parentProfile']);
    }

    public function test_home_shows_the_signed_in_parent_and_child(): void
    {
        $user = $this->parent();
        $child = Child::create([
            'Pemail' => 'lijing@example.com',
            'CMykad' => '210101011234',
            'Cname' => 'Aiman',
            'Cdateofbirth' => '2021-01-01',
            'Cgender' => 'Male',
        ]);
        $routine = DB::table('Daily_Routine')->insertGetId([
            'Pemail' => 'lijing@example.com',
            'ChildID' => $child->ChildID,
            'RoutineName' => 'Daily Routine',
            'RoutineDate' => today()->toDateString(),
            'CreatedDateTime' => now(),
        ]);
        foreach (['Completed', 'Not Started', 'Completed'] as $seq => $status) {
            $actId = DB::table('Routine_Activity')->insertGetId([
                'RoutineID' => $routine,
                'ActivityName' => 'Task ' . ($seq + 1),
                'ScheduledTime' => '07:00:00',
                'ActivitySequence' => $seq + 1,
            ]);
            if ($status !== 'Not Started') {
                DB::table('Activity_Progress')->insert([
                    'ActivityID' => $actId,
                    'ChildID' => $child->ChildID,
                    'ActivityStatus' => $status,
                    'UpdateDateTime' => now(),
                ]);
            }
        }

        $this->actingAs($user)->get(route('parent.home'))
            ->assertOk()
            ->assertSee('Hello, Lim Li Jing!')
            ->assertSee("Let's help Aiman grow and thrive. Today: 2/3 activities done.", false)
            ->assertSee('LL');
    }

    public function test_home_works_without_a_child(): void
    {
        $this->actingAs($this->parent())->get(route('parent.home'))
            ->assertOk()
            ->assertSee("Let's help your child grow and thrive. Today: 0/0 activities done.", false);
    }

    public function test_profile_shows_real_details(): void
    {
        $this->actingAs($this->parent())->get(route('parent.profile'))
            ->assertOk()
            ->assertSee('value="Lim Li Jing"', false)
            ->assertSee('value="lijing@example.com"', false)
            ->assertSee('value="12 Jalan Bunga, Johor"', false);
    }

    public function test_profile_can_be_updated(): void
    {
        $user = $this->parent();

        $this->actingAs($user)->post(route('parent.profile.update'), [
            'action' => 'info',
            'name' => 'Li Jing Lim',
            'email' => 'NEW@example.com',
            'address' => '99 Jalan Baru, KL',
            'occupation' => 'Engineer',
        ])->assertRedirect(route('parent.profile'))->assertSessionHas('message', 'Profile updated.');

        $user->refresh()->load('parentProfile');
        $this->assertSame('Li Jing Lim', $user->parentProfile->Pname);
        $this->assertSame('new@example.com', $user->parentProfile->Pemail);
        $this->assertSame('99 Jalan Baru, KL', $user->parentProfile->Paddress);
        $this->assertSame('Engineer', $user->parentProfile->Poccupation);
    }

    public function test_profile_validation(): void
    {
        $user = $this->parent();
        $otherUser = User::factory()->create();
        ParentProfile::create([
            'Pemail' => 'taken@example.com',
            'UserID' => $otherUser->UserID,
            'Pname' => 'Taken User',
            'Pemailverified' => now(),
        ]);

        $this->actingAs($user)->post(route('parent.profile.update'), [
            'action' => 'info', 'name' => '', 'email' => 'taken@example.com',
        ])->assertSessionHasErrorsIn('info', ['name', 'email']);

        $this->assertSame('Lim Li Jing', $user->fresh(['parentProfile'])->parentProfile->Pname);
    }

    public function test_password_can_be_changed(): void
    {
        $user = $this->parent();

        $this->actingAs($user)->post(route('parent.profile.update'), [
            'action' => 'password', 'oldPassword' => 'wrong', 'newPassword' => '123', 'confirmPassword' => '456',
        ])->assertSessionHasErrorsIn('password', ['oldPassword', 'newPassword', 'confirmPassword']);

        $this->actingAs($user)->post(route('parent.profile.update'), [
            'action' => 'password', 'oldPassword' => 'password123',
            'newPassword' => 'brandnew123', 'confirmPassword' => 'brandnew123',
        ])->assertRedirect(route('parent.profile'))->assertSessionHas('message', 'Password changed.');

        $this->assertTrue(Hash::check('brandnew123', $user->fresh()->Upassword));
    }

    public function test_routine_pages_ask_for_a_child_first(): void
    {
        $user = $this->parent();

        $this->actingAs($user)->get(route('parent.routine'))
            ->assertRedirect(route('parent.children'))
            ->assertSessionHas('message', 'Please add a child profile first.');
        $this->actingAs($user)->get(route('parent.children'))->assertOk()->assertSee('My Children');
    }

    public function test_mode_chooser_and_child_mode(): void
    {
        $user = $this->parent();
        Child::create([
            'Pemail' => 'lijing@example.com',
            'CMykad' => '210101011234',
            'Cname' => 'Aiman',
            'Cdateofbirth' => '2021-01-01',
            'Cgender' => 'Male',
        ]);

        $this->actingAs($user)->get(route('parent.home'))->assertSee(route('parent.mode'), false);

        $this->actingAs($user)->get(route('parent.mode'))
            ->assertOk()
            ->assertSee('Who is using the app?')
            ->assertSee(route('parent.child-mode'), false)
            ->assertSee('👦');

        $this->actingAs($user)->get(route('parent.child-mode'))->assertOk()->assertSee('Aiman');
    }

    public function test_mode_pages_need_a_signed_in_parent(): void
    {
        $this->get(route('parent.mode'))->assertRedirect(route('parent.login'));
        $this->get(route('parent.child-mode'))->assertRedirect(route('parent.login'));
    }
}
