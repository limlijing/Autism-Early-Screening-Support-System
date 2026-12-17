<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Auth token tables required for email verification & password reset (Module 1).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('email_verifications')) {
            Schema::create('email_verifications', function (Blueprint $table) {
                $table->increments('verification_id');
                $table->unsignedInteger('UserID');
                $table->char('token_hash', 64)->unique();
                $table->dateTime('expires_at');
                $table->dateTime('verified_at')->nullable();
                $table->dateTime('created_at')->nullable();

                $table->foreign('UserID')->references('UserID')->on('User')->cascadeOnDelete();
            });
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
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('email_verifications');
    }
};
