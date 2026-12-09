<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * AESS users table.
 *
 * The original Laravel skeleton created users(id, password). AESS uses
 * users(user_id, password_hash, is_active, ...) and every other table
 * references users.user_id, so this migration creates the AESS shape.
 * It is guarded, so an existing AESS database is left untouched.
 * password_reset_tokens is created in 2026_12_09_000005_create_aess_auth_tables.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->increments('user_id');
                $table->string('name', 100);
                $table->string('email')->unique();
                $table->timestamp('email_verified_at')->nullable();
                $table->string('password_hash');
                $table->string('phone_number', 20)->nullable();
                $table->boolean('is_active')->default(true);
                $table->rememberToken();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('sessions')) {
            Schema::create('sessions', function (Blueprint $table) {
                $table->string('id')->primary();
                $table->unsignedInteger('user_id')->nullable()->index();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->longText('payload');
                $table->integer('last_activity')->index();
            });
        }
    }

    public function down(): void
    {
        // Preserve existing AESS user records.
        Schema::dropIfExists('sessions');
    }
};
