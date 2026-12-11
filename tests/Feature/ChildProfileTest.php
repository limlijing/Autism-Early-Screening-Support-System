<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\ParentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The MyKad / MyKid number on the child profile (BPPOKU identification number).
 */
class ChildProfileTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['email' => 'p@example.com']);
        ParentProfile::create(['user_id' => $this->user->user_id, 'welcome_completed' => true]);
    }

    private function form(array $extra = []): array
    {
        return array_merge([
            'name' => 'Aiman', 'dob' => '2021-03-01', 'gender' => 'Male',
            'diagnosis' => 'Autism Spectrum Disorder', 'notes' => '',
        ], $extra);
    }

    public function test_the_form_has_a_mykad_field(): void
    {
        $this->actingAs($this->user)->get(route('parent.child-profile.create'))
            ->assertOk()->assertSee('name="mykad_number"', false);
    }

    public function test_mykad_is_saved_with_only_the_digits(): void
    {
        $this->actingAs($this->user)->post(route('parent.children.store'), $this->form(['mykad_number' => '210301-01-1234']))
            ->assertRedirect(route('parent.children'));

        $child = Child::where('child_name', 'Aiman')->firstOrFail();
        $this->assertSame('210301011234', $child->mykad_number);

        // the card only shows the last 4 digits
        $this->get(route('parent.children'))->assertSee('MyKad ••••••••1234', false)->assertDontSee('210301011234');
        // the edit form shows the whole number
        $this->get(route('parent.children.edit', $child->child_id))->assertSee('value="210301011234"', false);
    }

    public function test_mykad_is_optional(): void
    {
        $this->actingAs($this->user)->post(route('parent.children.store'), $this->form())->assertRedirect(route('parent.children'));

        $this->assertNull(Child::where('child_name', 'Aiman')->firstOrFail()->mykad_number);
        $this->get(route('parent.children'))->assertDontSee('MyKad');
    }

    public function test_mykad_must_have_12_digits(): void
    {
        $this->actingAs($this->user)->post(route('parent.children.store'), $this->form(['mykad_number' => '12345']))
            ->assertSessionHasErrors(['mykad_number' => 'MyKad number must have 12 digits.']);

        $this->assertSame(0, Child::count());
    }

    public function test_mykad_cannot_be_used_by_two_children(): void
    {
        $this->actingAs($this->user)->post(route('parent.children.store'), $this->form(['mykad_number' => '210301011234']));

        $this->post(route('parent.children.store'), $this->form(['name' => 'Sara', 'mykad_number' => '210301011234']))
            ->assertSessionHasErrors(['mykad_number' => 'This MyKad number is already used by another child.']);

        $this->assertSame(1, Child::count());
    }

    public function test_editing_a_child_can_keep_or_change_its_own_mykad(): void
    {
        $this->actingAs($this->user)->post(route('parent.children.store'), $this->form(['mykad_number' => '210301011234']));
        $child = Child::where('child_name', 'Aiman')->firstOrFail();

        // saving the same number again is fine
        $this->post(route('parent.children.update', $child->child_id), $this->form(['name' => 'Aiman Z', 'mykad_number' => '210301011234']))
            ->assertRedirect(route('parent.children'));
        $this->assertSame('Aiman Z', $child->fresh()->child_name);

        // changing it works, and so does removing it
        $this->post(route('parent.children.update', $child->child_id), $this->form(['mykad_number' => '210301019999']));
        $this->assertSame('210301019999', $child->fresh()->mykad_number);

        $this->post(route('parent.children.update', $child->child_id), $this->form(['mykad_number' => '']));
        $this->assertNull($child->fresh()->mykad_number);
    }
}
