<?php

namespace Tests\Feature;

use App\Mail\ResetPasswordMail;
use App\Mail\VerifyEmailMail;
use App\Models\Administrator;
use App\Models\ParentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

/**
 * End-to-end checks for the AESS auth module (register, verify, sign in,
 * welcome, admin sign in, forgot / reset password, sign out).
 *
 * Run with:  php artisan test
 */
class AuthFlowTest extends TestCase
{
    use RefreshDatabase;

    private function parent(array $attributes = [], bool $welcomeDone = false): User
    {
        $user = User::factory()->create(array_merge([
            'email' => 'parent@example.com',
            'password_hash' => 'password123',
        ], $attributes));

        ParentProfile::create(['user_id' => $user->user_id, 'welcome_completed' => $welcomeDone]);

        return $user->fresh();
    }

    private function admin(): User
    {
        $user = User::factory()->create([
            'email' => 'admin1@aess.local',
            'password_hash' => 'password123',
        ]);

        Administrator::create(['user_id' => $user->user_id, 'username' => 'admin1']);

        return $user;
    }

    // ---------------------------------------------------------------- entry

    public function test_root_redirects_to_choose_mode(): void
    {
        $this->get('/')->assertRedirect(route('choose-mode'));
        $this->get(route('choose-mode'))->assertOk()->assertSee('Choose Sign-in Mode');
    }

    // ------------------------------------------------------------ register

    public function test_parent_can_register_and_gets_a_verification_email(): void
    {
        Mail::fake();

        $this->post(route('register.store'), [
            'full_name' => 'Ali Bin Abu',
            'email' => '  Ali@Example.com ',
            'password' => 'password123',
            'confirm_password' => 'password123',
        ])->assertRedirect(route('auth.check-email'));

        $user = User::where('email', 'ali@example.com')->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->isParent());
        $this->assertNull($user->email_verified_at);
        $this->assertDatabaseCount('email_verifications', 1);

        Mail::assertSent(VerifyEmailMail::class, fn ($mail) => $mail->hasTo('ali@example.com'));

        $this->get(route('auth.check-email'))->assertOk()->assertSee('a****i@example.com');
    }

    public function test_register_validation_messages_match_the_original_page(): void
    {
        $this->parent();

        $this->from(route('register'))->post(route('register.store'), [
            'full_name' => '',
            'email' => 'parent@example.com',
            'password' => '123',
            'confirm_password' => '456',
        ])->assertRedirect(route('register'))->assertSessionHasErrors([
            'full_name' => 'Full Name is required.',
            'email' => 'This email address is already registered.',
            'password' => 'Password must contain at least 8 characters.',
            'confirm_password' => 'Passwords do not match.',
        ]);
    }

    public function test_check_email_page_needs_a_pending_registration(): void
    {
        $this->get(route('auth.check-email'))->assertRedirect(route('register'));
    }

    // ---------------------------------------------------------- verify email

    public function test_verification_link_verifies_the_account(): void
    {
        Mail::fake();
        $this->post(route('register.store'), [
            'full_name' => 'Ali', 'email' => 'ali@example.com',
            'password' => 'password123', 'confirm_password' => 'password123',
        ]);

        $url = null;
        Mail::assertSent(VerifyEmailMail::class, function ($mail) use (&$url) {
            $url = $mail->verificationUrl;
            return true;
        });

        $this->get($url)->assertRedirect(route('auth.email-verified'));
        $this->assertNotNull(User::where('email', 'ali@example.com')->value('email_verified_at'));

        // Opening the link again is fine too.
        $this->get($url)->assertRedirect(route('auth.email-verified'));
        $this->get(route('auth.email-verified'))->assertOk()->assertSee('Email verified !');
    }

    public function test_invalid_and_expired_verification_links(): void
    {
        $this->get('/email/verify/not-a-token')->assertOk()->assertSee('Invalid verification link.');
        $this->get('/email/verify/' . str_repeat('c', 64))->assertOk()->assertSee('Invalid or expired verification link.');

        $user = $this->parent(['email_verified_at' => null]);
        $token = str_repeat('d', 64);
        DB::table('email_verifications')->insert([
            'user_id' => $user->user_id,
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->subMinute(),
            'created_at' => now()->subDay(),
        ]);

        $this->get('/email/verify/' . $token)->assertOk()->assertSee('This verification link has expired.');
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_resend_verification_email(): void
    {
        Mail::fake();
        $this->parent(['email_verified_at' => null]);

        $this->withSession(['pending_verification_email' => 'parent@example.com'])
            ->post(route('verification.resend'))
            ->assertRedirect(route('auth.check-email'));

        Mail::assertSent(VerifyEmailMail::class);
        $this->get(route('auth.check-email'))->assertSee('A new verification email has been sent.');
    }

    // --------------------------------------------------------- parent login

    public function test_first_login_shows_welcome_then_dashboard(): void
    {
        $user = $this->parent();

        $this->post(route('parent.login.store'), ['email' => 'parent@example.com', 'password' => 'password123'])
            ->assertRedirect(route('parent.welcome'));
        $this->assertAuthenticatedAs($user);

        $this->get(route('parent.welcome'))->assertOk()->assertSee('Welcome !');
        $this->assertTrue($user->parentProfile->fresh()->welcome_completed);

        $this->post(route('logout'))->assertRedirect(route('choose-mode'));
        $this->assertGuest();

        $this->post(route('parent.login.store'), ['email' => 'parent@example.com', 'password' => 'password123'])
            ->assertRedirect(route('parent.home'));
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->parent();

        $this->from(route('parent.login'))
            ->post(route('parent.login.store'), ['email' => 'parent@example.com', 'password' => 'wrong-pass'])
            ->assertRedirect(route('parent.login'))
            ->assertSessionHasErrors(['email' => 'Invalid email or password.']);
        $this->assertGuest();
    }

    public function test_unverified_parent_is_sent_to_check_email(): void
    {
        $this->parent(['email_verified_at' => null]);

        $this->post(route('parent.login.store'), ['email' => 'parent@example.com', 'password' => 'password123'])
            ->assertRedirect(route('auth.check-email'));
        $this->assertGuest();
    }

    public function test_deactivated_parent_cannot_sign_in(): void
    {
        $this->parent(['is_active' => false]);

        $this->post(route('parent.login.store'), ['email' => 'parent@example.com', 'password' => 'password123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_parent_login_is_rate_limited(): void
    {
        $this->parent();

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('parent.login.store'), ['email' => 'parent@example.com', 'password' => 'wrong-pass']);
        }

        $this->post(route('parent.login.store'), ['email' => 'parent@example.com', 'password' => 'password123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_admin_cannot_use_parent_login(): void
    {
        $this->admin();

        $this->post(route('parent.login.store'), ['email' => 'admin1@aess.local', 'password' => 'password123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    // ---------------------------------------------------------- admin login

    public function test_admin_can_sign_in_with_username(): void
    {
        $admin = $this->admin();

        $this->post(route('admin.login.store'), ['username' => 'admin1', 'password' => 'password123'])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_admin_wrong_password(): void
    {
        $this->admin();

        $this->post(route('admin.login.store'), ['username' => 'admin1', 'password' => 'nope'])
            ->assertSessionHasErrors(['username' => 'Invalid username or password.']);
        $this->assertGuest();
    }

    // -------------------------------------------------------- access control

    public function test_guests_are_sent_to_the_right_sign_in_page(): void
    {
        $this->get(route('parent.home'))->assertRedirect(route('parent.login'));
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
    }

    public function test_roles_cannot_open_each_others_pages(): void
    {
        $this->actingAs($this->parent())->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($this->admin())->get(route('parent.home'))->assertForbidden();
    }

    public function test_signed_in_users_skip_guest_pages(): void
    {
        $this->actingAs($this->parent())->get(route('parent.login'))->assertRedirect(route('parent.home'));
    }

    // ------------------------------------------------------ password reset

    public function test_forgot_password_sends_link_only_to_verified_parents(): void
    {
        Mail::fake();
        $this->parent();

        $generic = 'If a verified Parent account exists with this email address, a password reset link will be sent.';

        $this->post(route('password.email'), ['email' => 'parent@example.com', 'role' => 'parent'])
            ->assertSessionHas('status', $generic);
        Mail::assertSent(ResetPasswordMail::class, 1);

        $this->post(route('password.email'), ['email' => 'nobody@example.com', 'role' => 'parent'])
            ->assertSessionHas('status', $generic);
        Mail::assertSent(ResetPasswordMail::class, 1);
    }

    public function test_ngo_reset_is_unavailable(): void
    {
        Mail::fake();

        $this->post(route('password.email'), ['email' => 'x@example.com', 'role' => 'ngo'])
            ->assertSessionHas('status', 'Admin password reset is currently unavailable. Please contact the system administrator.');
        Mail::assertNothingSent();
    }

    public function test_parent_can_reset_password(): void
    {
        $user = $this->parent([], true);
        $token = Password::broker()->createToken($user);
        $url = route('password.reset', ['token' => $token, 'email' => 'parent@example.com']);

        $this->get($url)->assertOk()->assertSee('Reset Password');

        $this->from($url)->post(route('password.update'), [
            'token' => $token, 'email' => 'parent@example.com',
            'password' => 'short', 'confirm_password' => 'other',
        ])->assertRedirect($url)->assertSessionHasErrors(['password', 'confirm_password']);

        $this->post(route('password.update'), [
            'token' => $token, 'email' => 'parent@example.com',
            'password' => 'newpassword1', 'confirm_password' => 'newpassword1',
        ])->assertRedirect($url);

        $this->get($url)->assertSee('Your password has been reset successfully!');

        // The link only works once.
        $this->get($url)->assertSee('This reset link is invalid or has expired.');

        $this->post(route('parent.login.store'), ['email' => 'parent@example.com', 'password' => 'newpassword1'])
            ->assertRedirect(route('parent.home'));
    }

    public function test_bad_reset_link(): void
    {
        $this->get('/reset-password/bad?email=parent@example.com')
            ->assertOk()
            ->assertSee('Invalid password reset link.')
            ->assertSee('This reset link is invalid or has expired.');
    }
}
