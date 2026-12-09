<?php

namespace App\Http\Controllers;

use App\Mail\ResetPasswordMail;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Throwable;

/**
 * Forgot / reset password (was auth/resetpassword.php and auth/newpassword.php),
 * now built on Laravel's password broker. Only verified, active parents can reset.
 * Link lifetime is config('auth.passwords.users.expire') = 30 minutes.
 */
class PasswordResetController extends Controller
{
    private function role(Request $request): string
    {
        return $request->input('role', $request->query('role')) === 'ngo' ? 'ngo' : 'parent';
    }

    /** Verified, active Parent accounts only. */
    private function eligibleParent(): \Closure
    {
        return fn (Builder $query) => $query
            ->where('is_active', true)
            ->whereNotNull('email_verified_at')
            ->whereHas('parentProfile');
    }

    // Page with the "enter your email" form
    public function showRequestForm(Request $request)
    {
        return view('auth.forgot-password', ['role' => $this->role($request)]);
    }

    // Send the reset link
    public function sendLink(Request $request): RedirectResponse
    {
        $role = $this->role($request);

        // The NGO administrator has no registered email address.
        if ($role === 'ngo') {
            return redirect()
                ->route('password.request', ['role' => 'ngo'])
                ->withInput($request->only('email'))
                ->with('status', 'Admin password reset is currently unavailable. Please contact the system administrator.');
        }

        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
        ]);

        $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'Please enter a valid email address.',
            'email.email' => 'Please enter a valid email address.',
        ]);

        $mailFailed = false;

        Password::sendResetLink(
            ['email' => $request->input('email'), $this->eligibleParent()],
            function (User $user, string $token) use (&$mailFailed) {
                try {
                    Mail::to($user->email, $user->name)->send(new ResetPasswordMail(
                        $user,
                        route('password.reset', ['token' => $token, 'email' => $user->email]),
                        (int) config('auth.passwords.users.expire'),
                    ));
                } catch (Throwable $e) {
                    // Invalidate the token if sending failed.
                    Password::broker()->deleteToken($user);
                    Log::error('AESS password reset email failed: ' . $e->getMessage());
                    $mailFailed = true;
                }

                return Password::RESET_LINK_SENT;
            }
        );

        if ($mailFailed) {
            return back()
                ->withInput()
                ->withErrors(['email' => 'Unable to send the reset email right now. Please try again later.']);
        }

        // Same message whether or not the account exists, so emails cannot be probed.
        return redirect()
            ->route('password.request', ['role' => 'parent'])
            ->withInput($request->only('email'))
            ->with('status', 'If a verified Parent account exists with this email address, a password reset link will be sent.');
    }

    // Page reached from the email link
    public function showResetForm(Request $request, string $token)
    {
        $email = strtolower(trim((string) $request->query('email')));

        // Shown once after a successful reset (same page, like the original newpassword.php).
        if (session('reset_success')) {
            return view('auth.reset-password', [
                'successMessage' => 'Your password has been reset successfully!',
                'validToken' => false,
                'token' => $token,
                'email' => $email,
            ]);
        }

        $view = view('auth.reset-password', [
            'successMessage' => '',
            'validToken' => false,
            'token' => $token,
            'email' => $email,
        ]);

        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return $view->withErrors(['token' => 'Invalid password reset link.']);
        }

        $user = $email !== ''
            ? User::where('email', $email)->where($this->eligibleParent())->first()
            : null;

        return $view->with('validToken', $user && Password::broker()->tokenExists($user, $token));
    }

    public function update(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
        ]);

        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8'],
            'confirm_password' => ['required', 'same:password'],
        ], [
            'password.required' => 'Password is required.',
            'password.min' => 'Password must contain at least 8 characters.',
            'confirm_password.required' => 'Please confirm your new password.',
            'confirm_password.same' => 'Passwords do not match.',
        ]);

        $status = Password::reset(
            [
                'email' => $data['email'],
                'password' => $data['password'],
                'token' => $data['token'],
                $this->eligibleParent(),
            ],
            function (User $user, string $password) {
                $user->forceFill(['password_hash' => $password])->save(); // hashed by the model cast

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()
                ->route('password.reset', ['token' => $data['token'], 'email' => $data['email']])
                ->with('reset_success', true);
        }

        return redirect()
            ->route('password.reset', ['token' => $data['token'], 'email' => $data['email']]);
    }
}
