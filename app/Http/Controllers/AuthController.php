<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ThrottlesLogins;
use App\Models\ParentProfile;
use App\Models\User;
use App\Services\EmailVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class AuthController extends Controller
{
    use ThrottlesLogins;

    // ------------------------------------------------------------------
    // Choose sign-in mode (was auth/choosemode.php)
    // ------------------------------------------------------------------
    public function showChooseMode()
    {
        return view('auth.choose-mode');
    }

    // ------------------------------------------------------------------
    // Registration (was auth/register.php)
    // ------------------------------------------------------------------
    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request, EmailVerificationService $verification)
    {
        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
        ]);

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'confirm_password' => ['required', 'same:password'],
        ], [
            'full_name.required' => 'Full Name is required.',
            'email.required' => 'Please enter a valid email address.',
            'email.email' => 'Please enter a valid email address.',
            'email.unique' => 'This email address is already registered.',
            'password.min' => 'Password must contain at least 8 characters.',
            'confirm_password.same' => 'Passwords do not match.',
        ]);

        try {
            $user = DB::transaction(function () use ($validated) {
                $user = User::create([
                    'name' => trim($validated['full_name']),
                    'email' => $validated['email'],
                    'password_hash' => $validated['password'], // hashed by the model cast
                    'is_active' => true,
                ]);

                ParentProfile::create(['user_id' => $user->user_id]);

                return $user;
            });
        } catch (Throwable $e) {
            Log::error('AESS registration failed: ' . $e->getMessage());

            return back()
                ->withInput($request->except(['password', 'confirm_password']))
                ->with('error', 'Registration failed. Please try again later.');
        }

        // Keep the email for the "Check Your Email" page.
        session(['pending_verification_email' => $user->email]);

        if ($verification->issueAndSend($user)) {
            return redirect()
                ->route('auth.check-email')
                ->with('success', 'Verification email sent successfully.');
        }

        return redirect()
            ->route('auth.check-email')
            ->with('warning', 'Your account was created, but the verification email could not be sent. Please try again later.');
    }

    public function showCheckEmail()
    {
        $email = session('pending_verification_email');

        if (!$email) {
            return redirect()->route('register');
        }

        [$name, $domain] = explode('@', $email, 2);

        if (strlen($name) <= 2) {
            $maskedEmail = substr($name, 0, 1) . '***@' . $domain;
        } else {
            $maskedEmail = substr($name, 0, 1) . '****' . substr($name, -1) . '@' . $domain;
        }

        // The original page shows one notice line under the instructions.
        $notice = (string) (session('success') ?? session('warning') ?? session('error') ?? session('status') ?? '');

        return view('auth.check-email', [
            'displayEmail' => $maskedEmail,
            'notice' => $notice,
        ]);
    }

    // ------------------------------------------------------------------
    // Parent sign in (was auth/parentlogin.php, which never checked the DB)
    // ------------------------------------------------------------------
    public function showLogin()
    {
        return view('auth.parent-login');
    }

    public function login(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
        ]);

        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Please enter a valid email address.',
            'email.email' => 'Please enter a valid email address.',
            'password.required' => 'Password is required.',
        ]);

        $this->ensureNotRateLimited($request, $credentials['email'], 'email');

        $invalid = ValidationException::withMessages([
            'email' => 'Invalid email or password.',
        ]);

        if (!Auth::attempt([
            'email' => $credentials['email'],
            'password' => $credentials['password'],
            'is_active' => true,
        ])) {
            $this->hitLoginThrottle($request, $credentials['email']);
            throw $invalid;
        }

        $user = Auth::user();

        // The administrator account must use the Admin login page.
        if (!$user->isParent()) {
            Auth::logout();
            $this->hitLoginThrottle($request, $credentials['email']);
            throw $invalid;
        }

        // Correct password, but the email address has not been verified yet.
        if (!$user->hasVerifiedEmail()) {
            Auth::logout();
            $request->session()->regenerateToken();
            session(['pending_verification_email' => $user->email]);

            return redirect()
                ->route('auth.check-email')
                ->with('warning', 'Please verify your email address before signing in. You can request a new verification email below.');
        }

        $this->clearLoginThrottle($request, $credentials['email']);
        $request->session()->regenerate();

        // First login shows the Welcome page, later logins go straight to the dashboard.
        return redirect()->route(
            $user->parentProfile->welcome_completed ? 'parent.home' : 'parent.welcome'
        );
    }

    // ------------------------------------------------------------------
    // Welcome page after first login (was auth/welcome.php)
    // ------------------------------------------------------------------
    public function showWelcome(Request $request)
    {
        $profile = $request->user()->parentProfile;

        if (!$profile->welcome_completed) {
            $profile->update(['welcome_completed' => true]);
        }

        return view('auth.parent-welcome');
    }

    // ------------------------------------------------------------------
    // Logout (parents and administrators)
    // ------------------------------------------------------------------
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('choose-mode');
    }
}
