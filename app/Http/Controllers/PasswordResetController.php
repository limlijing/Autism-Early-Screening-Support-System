<?php

namespace App\Http\Controllers;

use App\Mail\ResetPasswordMail;
use App\Models\ParentProfile;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Throwable;

/**
 * Forgot / reset password for verified Parent accounts (Parent.Pemail + User.Upassword).
 */
class PasswordResetController extends Controller
{
    private function role(Request $request): string
    {
        return $request->input('role', $request->query('role')) === 'ngo' ? 'ngo' : 'parent';
    }

    private function findEligibleParent(string $email): ?User
    {
        if ($email === '') {
            return null;
        }

        $parent = ParentProfile::with('user')
            ->where('Pemail', $email)
            ->whereNotNull('Pemailverified')
            ->first();

        return $parent?->user;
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

        $user = $this->findEligibleParent((string) $request->input('email'));

        if ($user) {
            $token = Password::broker()->createToken($user);

            try {
                Mail::to($user->email, $user->name)->send(new ResetPasswordMail(
                    $user,
                    route('password.reset', ['token' => $token, 'email' => $user->email]),
                    (int) config('auth.passwords.users.expire'),
                ));
            } catch (Throwable $e) {
                Password::broker()->deleteToken($user);
                Log::error('AESS password reset email failed: ' . $e->getMessage());

                return back()
                    ->withInput()
                    ->withErrors(['email' => 'Unable to send the reset email right now. Please try again later.']);
            }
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

        $user = $this->findEligibleParent($email);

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

        $user = $this->findEligibleParent($data['email']);

        if ($user && Password::broker()->tokenExists($user, $data['token'])) {
            $user->forceFill(['Upassword' => $data['password']])->save();
            Password::broker()->deleteToken($user);
            event(new PasswordReset($user));

            return redirect()
                ->route('password.reset', ['token' => $data['token'], 'email' => $data['email']])
                ->with('reset_success', true);
        }

        return redirect()
            ->route('password.reset', ['token' => $data['token'], 'email' => $data['email']]);
    }
}
