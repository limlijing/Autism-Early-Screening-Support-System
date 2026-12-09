<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\ParentProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class AuthController extends Controller
{
    // Display registration page
    public function showRegister()
    {
        return view('auth.register');
    }

    // Process parent registration
    public function register(Request $request)
    {
        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
        ]);

        // 1. Validate registration inputs
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'confirm_password' => ['required', 'same:password'],
        ], [
            'full_name.required' => 'Full Name is required.',
            'email.required' => 'Email address is required.',
            'email.email' => 'Please enter a valid email address.',
            'email.unique' => 'This email address is already registered.',
            'password.min' => 'Password must contain at least 8 characters.',
            'confirm_password.same' => 'Passwords do not match.',
        ]);

        // 2. Generate verification token
        $verificationToken = bin2hex(random_bytes(32));

        $tokenHash = hash('sha256', $verificationToken);

        try {

            // 3. Create User, Parent and Verification records
            $user = DB::transaction(function () use ($validated, $tokenHash) {

                $user = User::create([
                    'name' => trim($validated['full_name']),
                    'email' => $validated['email'],
                    'password_hash' => $validated['password'],
                ]);

                ParentProfile::create([
                    'user_id' => $user->user_id,
                ]);

                DB::table('email_verifications')->insert([
                    'user_id' => $user->user_id,
                    'token_hash' => $tokenHash,
                    'expires_at' => now()->addHours(24),
                    'created_at' => now(),
                ]);

                return $user;
            });

            // Keep email for Check Your Email page
            session([
                'pending_verification_email' => $user->email,
            ]);

            // 4. Generate verification URL
            $verificationUrl = route('email.verify', [
                'token' => $verificationToken,
            ]);

            // 5. Send verification email using existing PHPMailer
            try {

                $mailHelper = base_path('includes/mail.php');

                if (!file_exists($mailHelper)) {
                    throw new \RuntimeException('PHPMailer helper file not found.');
                }

                require_once $mailHelper;

                if (!function_exists('sendAessEmail')) {
                    throw new \RuntimeException('Email function is unavailable.');
                }

                $safeName = e($user->name);

                $emailBody = "
                    <div style='font-family:Arial,sans-serif;line-height:1.6;'>
                        <h2>Welcome to AESS, {$safeName}!</h2>

                        <p>Thank you for creating an account
                        with the Autism Early Screening Support System.</p>

                        <p>Please click below to verify your email address.</p>

                        <p style='margin:25px 0;'>
                            <a href='{$verificationUrl}'
                               style='background-color:#6B8F71;
                                      color:white;
                                      padding:12px 22px;
                                      text-decoration:none;
                                      border-radius:6px;'>
                                Verify My Email
                            </a>
                        </p>

                        <p>This verification link expires in 24 hours.</p>

                        <p>If you did not create this account,
                        you can ignore this email.</p>

                        <p>Regards,<br>AESS Support Team</p>
                    </div>
                ";

                \sendAessEmail(
                    $user->email,
                    $user->name,
                    'Verify Your AESS Account',
                    $emailBody,
                    'Welcome to AESS! Verify your email using this link: '
                    . $verificationUrl
                );

                return redirect()
                    ->route('auth.check-email')
                    ->with('success', 'Verification email sent successfully.');

            } catch (Throwable $mailError) {

                Log::error('AESS verification email failed: '
                    . $mailError->getMessage());

                return redirect()
                    ->route('auth.check-email')
                    ->with('warning',
                        'Your account was created, but the verification email could not be sent. Please try again later.'
                    );
            }

        } catch (Throwable $e) {

            Log::error('AESS registration failed: '
                . $e->getMessage());

            return back()
                ->withInput($request->except([
                    'password',
                    'confirm_password',
                ]))
                ->with('error', 'Registration failed. Please try again later.');
        }
    }

    // Display Check Your Email page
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
            $maskedEmail = substr($name, 0, 1)
                . '****'
                . substr($name, -1)
                . '@'
                . $domain;
        }

        return view('auth.check-email', [
            'displayEmail' => $maskedEmail,
        ]);
    }
}
