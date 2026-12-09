<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('parents')) {
            Schema::create('parents', function (Blueprint $table) {
                $table->unsignedInteger('user_id')->primary();
                $table->string('address')->nullable();
                $table->string('occupation', 100)->nullable();
                $table->boolean('welcome_completed')->default(false);
                $table->timestamps();
                $table->foreign('user_id')->references('user_id')->on('users')->cascadeOnDelete();
            });
        } else {
            Schema::table('parents', function (Blueprint $table) {
                if (!Schema::hasColumn('parents', 'welcome_completed')) {
                    $table->boolean('welcome_completed')->default(false);
                }
                if (!Schema::hasColumn('parents', 'created_at')) {
                    $table->timestamp('created_at')->nullable();
                }
                if (!Schema::hasColumn('parents', 'updated_at')) {
                    $table->timestamp('updated_at')->nullable();
                }
            });
        }

        if (!Schema::hasTable('administrators')) {
            Schema::create('administrators', function (Blueprint $table) {
                $table->unsignedInteger('user_id')->primary();
                $table->string('username', 50)->unique();
                $table->string('admin_role', 50)->default('NGO Administrator');
                $table->timestamps();
                $table->foreign('user_id')->references('user_id')->on('users')->cascadeOnDelete();
            });
        } else {
            Schema::table('administrators', function (Blueprint $table) {
                if (!Schema::hasColumn('administrators', 'created_at')) {
                    $table->timestamp('created_at')->nullable();
                }
                if (!Schema::hasColumn('administrators', 'updated_at')) {
                    $table->timestamp('updated_at')->nullable();
                }
            });
        }

        if (!Schema::hasTable('children')) {
            Schema::create('children', function (Blueprint $table) {
                $table->increments('child_id');
                $table->unsignedInteger('parent_id');
                $table->char('mykad_number', 12)->unique();
                $table->string('child_name', 100);
                $table->date('date_of_birth');
                $table->string('gender', 20);
                $table->string('photo_path')->nullable();
                $table->string('communication_type', 100)->nullable();
                $table->string('diagnosis_level', 100)->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->foreign('parent_id')->references('user_id')->on('parents')->cascadeOnDelete();
            });
        } else {
            Schema::table('children', function (Blueprint $table) {
                if (!Schema::hasColumn('children', 'photo_path')) $table->string('photo_path')->nullable();
                if (!Schema::hasColumn('children', 'communication_type')) $table->string('communication_type', 100)->nullable();
                if (!Schema::hasColumn('children', 'diagnosis_level')) $table->string('diagnosis_level', 100)->nullable();
                if (!Schema::hasColumn('children', 'mykad_number')) $table->char('mykad_number', 12)->nullable()->unique();
                if (!Schema::hasColumn('children', 'notes')) $table->text('notes')->nullable();
                if (!Schema::hasColumn('children', 'created_at')) $table->timestamp('created_at')->nullable();
                if (!Schema::hasColumn('children', 'updated_at')) $table->timestamp('updated_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        // Preserve the existing Parent/Administrator/Child tables and their records.
    }
};
