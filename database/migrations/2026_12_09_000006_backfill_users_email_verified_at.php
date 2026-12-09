<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * The old native-PHP verify_email.php only set email_verifications.verified_at.
 * Laravel checks users.email_verified_at, so parents who verified their email
 * before the switch would otherwise be told to verify again. Copy the date over.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('email_verifications')
            || !Schema::hasColumn('users', 'email_verified_at')) {
            return;
        }

        DB::table('users')
            ->whereNull('email_verified_at')
            ->whereExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('email_verifications')
                    ->whereColumn('email_verifications.user_id', 'users.user_id')
                    ->whereNotNull('email_verifications.verified_at');
            })
            ->update([
                'email_verified_at' => DB::raw(
                    '(SELECT MAX(ev.verified_at) FROM email_verifications ev WHERE ev.user_id = users.user_id)'
                ),
            ]);
    }

    public function down(): void
    {
        // Nothing to undo: the original verified_at values are untouched.
    }
};
