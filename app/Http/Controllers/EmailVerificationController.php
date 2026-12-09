<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Carbon;
use Throwable;

class EmailVerificationController extends Controller
{
    // Verify user's email using the token in the email link
    public function verify(string $token)
    {
        // 1. Validate token format
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return view('auth.email-verification-result', [
                'success' => false,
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
                    'success' => false,
                    'message' => 'Invalid or expired verification link.',
                ]);
            }

            // 4. Check whether already verified
            if ($verification->verified_at !== null) {
                return redirect()
                    ->route('auth.email-verified')
                    ->with('verification_message',
                        'Your email address has already been verified.');
            }

            // 5. Check token expiry
            if (Carbon::parse($verification->expires_at)->isPast()) {
                return view('auth.email-verification-result', [
                    'success' => false,
                    'message' => 'This verification link has expired. Please request a new one.',
                ]);
            }

            // 6. Update verification status
            DB::transaction(function () use ($verification) {

                $updated = DB::table('email_verifications')
                    ->where('verification_id', $verification->verification_id)
                    ->whereNull('verified_at')
                    ->update([
                        'verified_at' => now(),
                    ]);

                if ($updated === 1) {
                    DB::table('users')
                        ->where('user_id', $verification->user_id)
                        ->update([
                            'email_verified_at' => now(),
                            'updated_at' => now(),
                        ]);
                }
            });

            // 7. Redirect to success page
            return redirect()
                ->route('auth.email-verified')
                ->with('verification_message',
                    'Your email address has been verified successfully!');

        } catch (Throwable $e) {

            Log::error('Email verification failed: ' . $e->getMessage());

            return view('auth.email-verification-result', [
                'success' => false,
                'message' => 'Something went wrong. Please try again later.',
            ]);
        }
    }

    // Display successful verification page
    public function showVerified()
    {
        return view('auth.email-verified', [
            'message' => session(
                'verification_message',
                'Your email address has been verified successfully!'
            ),
        ]);
    }
}
