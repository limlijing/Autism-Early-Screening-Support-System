<?php

namespace App\Http\Controllers;

use App\Models\ParentProfile;
use App\Services\EmailVerificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class EmailVerificationController extends Controller
{
    // Verify user's email using the token in the email link
    public function verify(string $token)
    {
        // 1. Validate token format
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return view('auth.email-verification-result', [
                'message' => 'Invalid verification link.',
            ]);
        }

        try {
            // 2. Hash the received token
            $tokenHash = hash('sha256', $token);

            // 3. Find verification record
            $verification = DB::table('email_verifications')
                ->where('token_hash', $tokenHash)
                ->first();

            if (!$verification) {
                return view('auth.email-verification-result', [
                    'message' => 'Invalid or expired verification link.',
                ]);
            }

            // 4. Check whether already verified
            if ($verification->verified_at !== null) {
                return redirect()->route('auth.email-verified');
            }

            // 5. Check token expiry
            if (Carbon::parse($verification->expires_at)->isPast()) {
                return view('auth.email-verification-result', [
                    'message' => 'This verification link has expired. Please request a new one.',
                ]);
            }

            // 6. Update verification status in Parent.Pemailverified
            DB::transaction(function () use ($verification) {
                $updated = DB::table('email_verifications')
                    ->where('verification_id', $verification->verification_id)
                    ->whereNull('verified_at')
                    ->update(['verified_at' => now()]);

                if ($updated === 1) {
                    DB::table('Parent')
                        ->where('UserID', $verification->UserID)
                        ->update([
                            'Pemailverified' => now(),
                        ]);
                }
            });

            // 7. Redirect to success page
            return redirect()->route('auth.email-verified');

        } catch (Throwable $e) {
            Log::error('Email verification failed: ' . $e->getMessage());

            return view('auth.email-verification-result', [
                'message' => 'Something went wrong. Please try again later.',
            ]);
        }
    }

    // Display successful verification page
    public function showVerified()
    {
        return view('auth.email-verified');
    }

    public function resend(Request $request, EmailVerificationService $verification)
    {
        $email = session('pending_verification_email');

        if (!$email) {
            return redirect()->route('register');
        }

        $parent = ParentProfile::with('user')->where('Pemail', $email)->first();
        $user = $parent?->user;

        if (!$user || $user->hasVerifiedEmail()) {
            return redirect()
                ->route('parent.login')
                ->with('status', 'Your email address is already verified. Please sign in.');
        }

        if ($verification->issueAndSend($user)) {
            return redirect()
                ->route('auth.check-email')
                ->with('success', 'A new verification email has been sent.');
        }

        return redirect()
            ->route('auth.check-email')
            ->with('warning', 'We could not send the email right now. Please try again later.');
    }
}
