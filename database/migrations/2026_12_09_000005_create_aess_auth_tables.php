<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Make sure the AESS users table has every column the auth module uses.
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'email_verified_at')) {
                $table->timestamp('email_verified_at')->nullable();
            }
            if (!Schema::hasColumn('users', 'phone_number')) {
                $table->string('phone_number', 20)->nullable();
            }
            if (!Schema::hasColumn('users', 'is_active')) {
                $table->boolean('is_active')->default(true);
            }
            if (!Schema::hasColumn('users', 'remember_token')) {
                $table->rememberToken();
            }
            if (!Schema::hasColumn('users', 'created_at')) {
                $table->timestamp('created_at')->nullable();
            }
            if (!Schema::hasColumn('users', 'updated_at')) {
                $table->timestamp('updated_at')->nullable();
            }
        });

        // 2. Email verification tokens (only the SHA-256 hash is stored).
        if (!Schema::hasTable('email_verifications')) {
            Schema::create('email_verifications', function (Blueprint $table) {
                $table->increments('verification_id');
                $table->unsignedInteger('user_id');
                $table->char('token_hash', 64)->unique();
                $table->dateTime('expires_at');
                $table->dateTime('verified_at')->nullable();
                $table->dateTime('created_at')->nullable();
                $table->foreign('user_id')->references('user_id')->on('users')->cascadeOnDelete();
            });
        }

        // 3. Password reset tokens now use Laravel's own password broker,
        //    which expects the standard (email, token, created_at) table.
        //    The old hand-made table (reset_id, user_id, token_hash, expires_at)
        //    only holds short-lived links, so it is safe to replace.
        if (Schema::hasTable('password_reset_tokens')
            && !Schema::hasColumn('password_reset_tokens', 'email')) {
            Schema::drop('password_reset_tokens');
        }

        if (!Schema::hasTable('password_reset_tokens')) {
            Schema::create('password_reset_tokens', function (Blueprint $table) {
                $table->string('email')->primary();
                $table->string('token');
                $table->timestamp('created_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        // Preserve existing records.
    }
};
