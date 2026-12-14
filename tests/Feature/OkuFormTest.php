<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\OkuApplication;
use App\Models\ParentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * BPPOKU Bahagian A - the parent fills in, edits and updates the form for a child.
 */
class OkuFormTest extends TestCase
{
    use RefreshDatabase;

    private function parent(string $email = 'lijing@example.com'): User
    {
        $user = User::factory()->create([
            'name' => 'Lim Li Jing',
            'email' => $email,
            'password_hash' => 'password123',
            'phone_number' => '012-3456789',
        ]);
        ParentProfile::create([
            'user_id' => $user->user_id,
            'welcome_completed' => true,
            'address' => '12 Jalan Bunga, Taman Indah, 47500 Subang Jaya, Selangor',
            'occupation' => 'Teacher',
        ]);

        return $user->fresh();
    }

    private function child(User $user, array $extra = []): Child
    {
        return Child::create($extra + [
            'parent_id' => $user->user_id, 'mykad_number' => '210101011234',
            'child_name' => 'Aiman', 'date_of_birth' => '2021-01-01', 'gender' => 'Male',
        ]);
    }

    private function payload(array $extra = []): array
    {
        return $extra + [
            'mykad_no' => '210101011234', 'full_name' => 'Aiman bin Lim',
            'marital_status' => 'Tidak Berkahwin', 'mobile_phone' => '012-3456789',
            'mailing_address' => '12 Jalan Bunga', 'city' => 'Subang Jaya', 'postcode' => '47500', 'state' => 'Selangor',
            'education_level' => 'Pra-Sekolah', 'employment_sector' => 'Tidak Berkenaan',
            'employment_status' => 'Tidak Bekerja', 'income_range' => 'Di bawah RM500.00', 'needs_job' => 'Tidak',
            'waris_name' => 'Lim Li Jing', 'waris_mykad' => '850505055555', 'waris_nationality' => 'Malaysia',
            'waris_relationship' => 'Ibu', 'waris_address' => '12 Jalan Bunga', 'waris_postcode' => '47500',
            'waris_city' => 'Subang Jaya', 'waris_state' => 'Selangor', 'waris_mobile_phone' => '012-3456789',
        ];
    }

    public function test_guests_cannot_open_the_form(): void
    {
        $this->get(route('parent.oku'))->assertRedirect();
    }

    public function test_home_links_to_the_form_with_its_status(): void
    {
        $user = $this->parent();
        $child = $this->child($user);

        $this->actingAs($user)->get(route('parent.home'))
            ->assertOk()->assertSee('BPPOKU Form')->assertSee('Not filled yet')
            ->assertSee(route('parent.oku.edit', $child->child_id));
    }

    public function test_known_information_is_filled_in_automatically(): void
    {
        $user = $this->parent();
        $child = $this->child($user);

        $this->actingAs($user)->get(route('parent.oku.edit', $child->child_id))
            ->assertOk()
            ->assertSee('value="210101011234"', false)      // child MyKad
            ->assertSee('value="Aiman"', false)             // child name
            ->assertSee('value="47500"', false)             // postcode found in the parent address
            ->assertSee('value="Lim Li Jing"', false)       // waris name = parent
            ->assertSee('Teacher')                          // waris occupation
            ->assertSee('auto-filled');
    }

    public function test_parent_can_add_then_edit_the_form(): void
    {
        $user = $this->parent();
        $child = $this->child($user);

        $this->actingAs($user)->post(route('parent.oku.save', $child->child_id), $this->payload())
            ->assertRedirect(route('parent.oku.edit', $child->child_id))
            ->assertSessionHasNoErrors();

        $saved = OkuApplication::where('child_id', $child->child_id)->first();
        $this->assertSame('completed', $saved->status);
        $this->assertSame('Aiman bin Lim', $saved->full_name);

        // update: one row stays, values change, a missing required field makes it a draft again
        $this->actingAs($user)->post(route('parent.oku.save', $child->child_id), $this->payload([
            'full_name' => 'Aiman Lim', 'waris_state' => '',
        ]))->assertSessionHasNoErrors();

        $this->assertSame(1, OkuApplication::count());
        $saved->refresh();
        $this->assertSame('Aiman Lim', $saved->full_name);
        $this->assertSame('draft', $saved->status);

        // the edit page now shows the saved value, not the auto-filled one
        $this->get(route('parent.oku.edit', $child->child_id))
            ->assertSee('value="Aiman Lim"', false)
            ->assertDontSee('auto-filled');
    }

    public function test_validation_errors_are_shown(): void
    {
        $user = $this->parent();
        $child = $this->child($user);

        $this->actingAs($user)->post(route('parent.oku.save', $child->child_id), [
            'full_name' => '', 'mykad_no' => '123', 'postcode' => 'abcde', 'state' => 'Atlantis', 'email' => 'nope',
        ])->assertSessionHasErrors(['full_name', 'mykad_no', 'postcode', 'state', 'email']);

        $this->assertSame(0, OkuApplication::count());
    }

    public function test_mykad_is_saved_to_the_child_when_it_was_empty(): void
    {
        $user = $this->parent();
        $child = $this->child($user, ['mykad_number' => null]);

        $this->actingAs($user)->post(route('parent.oku.save', $child->child_id), $this->payload())
            ->assertSessionHasNoErrors();

        $this->assertSame('210101011234', $child->fresh()->mykad_number);
    }

    public function test_second_child_reuses_the_waris_details(): void
    {
        $user = $this->parent();
        $first = $this->child($user);
        $second = $this->child($user, ['mykad_number' => '230202021234', 'child_name' => 'Mei']);

        $this->actingAs($user)->post(route('parent.oku.save', $first->child_id), $this->payload());

        $this->get(route('parent.oku.edit', $second->child_id))
            ->assertSee('value="850505055555"', false); // waris MyKad typed once
    }

    public function test_a_parent_cannot_open_or_save_another_parents_form(): void
    {
        $owner = $this->parent();
        $child = $this->child($owner);
        $other = $this->parent('other@example.com');

        $this->actingAs($other)->get(route('parent.oku.edit', $child->child_id))->assertNotFound();
        $this->actingAs($other)->post(route('parent.oku.save', $child->child_id), $this->payload())->assertNotFound();
        $this->assertSame(0, OkuApplication::count());
    }

    public function test_index_lists_children_with_their_status(): void
    {
        $user = $this->parent();
        $child = $this->child($user);

        $this->actingAs($user)->get(route('parent.oku'))->assertOk()->assertSee('Aiman')->assertSee('Fill in');

        $this->post(route('parent.oku.save', $child->child_id), $this->payload());

        $this->get(route('parent.oku'))->assertSee('Completed')->assertSee('Edit');
    }
}
