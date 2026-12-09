<?php

namespace App\Services;

use App\Mail\VerifyEmailMail;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class EmailVerificationService
{
    /**
     * Create a fresh 24-hour verification token (replacing any unused one)
     * and email the link. Returns false if the email could not be sent.
     */
    public function issueAndSend(User $user): bool
    {
        $token = bin2hex(random_bytes(32));

        DB::transaction(function () use ($user, $token) {
            DB::table('email_verifications')
                ->where('user_id', $user->user_id)
                ->whereNull('verified_at')
                ->delete();

            DB::table('email_verifications')->insert([
                'user_id'    => $user->user_id,
                'token_hash' => hash('sha256', $token),
                'expires_at' => now()->addHours(24),
                'created_at' => now(),
            ]);
        });

        try {
            Mail::to($user->email, $user->name)->send(
                new VerifyEmailMail($user, route('email.verify', ['token' => $token]))
            );

            return true;
        } catch (Throwable $e) {
            Log::error('AESS verification email failed: ' . $e->getMessage());

            return false;
        }
    }
}
