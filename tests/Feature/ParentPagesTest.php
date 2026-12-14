<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\ParentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Parent Home + Profile (moved from routine/parent/home.php and profile.php).
 */
class ParentPagesTest extends TestCase
{
    use RefreshDatabase;

    private function parent(): User
    {
        $user = User::factory()->create([
            'name' => 'Lim Li Jing',
            'email' => 'lijing@example.com',
            'password_hash' => 'password123',
            'phone_number' => '012-3456789',
        ]);
        ParentProfile::create(['user_id' => $user->user_id, 'welcome_completed' => true]);

        return $user->fresh();
    }

    public function test_home_shows_the_signed_in_parent_and_child(): void
    {
        $user = $this->parent();
        $child = Child::create([
            'parent_id' => $user->user_id, 'mykad_number' => '210101011234',
            'child_name' => 'Aiman', 'date_of_birth' => '2021-01-01', 'gender' => 'Male',
        ]);
        $routine = DB::table('daily_routine')->insertGetId([
            'child_id' => $child->child_id, 'created_by_user_id' => $user->user_id,
            'RoutineDate' => today()->toDateString(),
        ]);
        foreach (['Completed', 'Not Started', 'Completed'] as $status) {
            DB::table('routine_activity')->insert([
                'routine_id' => $routine, 'child_id' => $child->child_id,
                'ActivityName' => 'Task', 'ScheduledTime' => '07:00', 'status' => $status,
            ]);
        }

        $this->actingAs($user)->get(route('parent.home'))
            ->assertOk()
            ->assertSee('Hello, Lim Li Jing!')
            ->assertSee("Let's help Aiman grow and thrive. Today: 2/3 activities done.", false)
            ->assertSee('LL'); // initials in the header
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
            ->assertSee('value="012-3456789"', false);
    }

    public function test_profile_can_be_updated(): void
    {
        $user = $this->parent();

        $this->actingAs($user)->post(route('parent.profile.update'), [
            'action' => 'info', 'name' => 'Li Jing Lim', 'email' => 'NEW@example.com', 'phone' => '019-1111111',
        ])->assertRedirect(route('parent.profile'))->assertSessionHas('message', 'Profile updated.');

        $user->refresh();
        $this->assertSame('Li Jing Lim', $user->name);
        $this->assertSame('new@example.com', $user->email);
        $this->assertSame('019-1111111', $user->phone_number);
    }

    public function test_profile_validation(): void
    {
        $user = $this->parent();
        User::factory()->create(['email' => 'taken@example.com']);

        $this->actingAs($user)->post(route('parent.profile.update'), [
            'action' => 'info', 'name' => '', 'email' => 'taken@example.com', 'phone' => '',
        ])->assertSessionHasErrorsIn('info', ['name', 'email']);

        $this->assertSame('Lim Li Jing', $user->fresh()->name);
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

        $this->assertTrue(Hash::check('brandnew123', $user->fresh()->password_hash));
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
            'parent_id' => $user->user_id, 'mykad_number' => '210101011234',
            'child_name' => 'Aiman', 'date_of_birth' => '2021-01-01', 'gender' => 'Male',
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
