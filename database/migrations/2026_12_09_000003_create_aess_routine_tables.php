<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('routines')) Schema::create('routines', function (Blueprint $table) {
            $table->increments('routine_id');
            $table->unsignedInteger('child_id');
            $table->unsignedInteger('created_by_user_id');
            $table->string('routine_name', 100)->default('Daily Routine');
            $table->date('routine_date');
            $table->timestamps();
            $table->foreign('child_id')->references('child_id')->on('children')->cascadeOnDelete();
            $table->foreign('created_by_user_id')->references('user_id')->on('users')->cascadeOnDelete();
            $table->unique(['child_id', 'routine_date', 'routine_name']);
        });

        if (!Schema::hasTable('activities')) Schema::create('activities', function (Blueprint $table) {
            $table->increments('activity_id');
            $table->unsignedInteger('routine_id');
            $table->unsignedInteger('child_id');
            $table->string('activity_name', 100);
            $table->time('start_time');
            $table->unsignedSmallInteger('duration')->default(10);
            $table->string('icon', 20)->default('⭐');
            $table->string('image_path')->nullable();
            $table->string('instructions', 255)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->string('status', 20)->default('Not Started');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->foreign('routine_id')->references('routine_id')->on('routines')->cascadeOnDelete();
            $table->foreign('child_id')->references('child_id')->on('children')->cascadeOnDelete();
            $table->index(['child_id', 'status']);
        });

        if (!Schema::hasTable('change_requests')) Schema::create('change_requests', function (Blueprint $table) {
            $table->increments('request_id');
            $table->unsignedInteger('child_id');
            $table->unsignedInteger('activity_id')->nullable();
            $table->string('request_type', 50);
            $table->string('request_value', 150)->nullable();
            $table->string('request_status', 20)->default('Pending');
            $table->text('parent_response')->nullable();
            $table->unsignedInteger('responded_by_user_id')->nullable();
            $table->timestamp('request_date')->useCurrent();
            $table->timestamps();
            $table->foreign('child_id')->references('child_id')->on('children')->cascadeOnDelete();
            $table->foreign('activity_id')->references('activity_id')->on('activities')->nullOnDelete();
            $table->foreign('responded_by_user_id')->references('user_id')->on('users')->nullOnDelete();
        });

        if (!Schema::hasTable('rewards')) Schema::create('rewards', function (Blueprint $table) {
            $table->increments('reward_id');
            $table->unsignedInteger('child_id');
            $table->unsignedInteger('activity_id')->nullable();
            $table->string('reward_type', 80)->nullable();
            $table->string('reward_key', 40)->nullable();
            $table->unsignedSmallInteger('stars_awarded')->default(0);
            $table->timestamp('date_earned')->useCurrent();
            $table->timestamp('redeemed_at')->nullable();
            $table->timestamps();
            $table->foreign('child_id')->references('child_id')->on('children')->cascadeOnDelete();
            $table->foreign('activity_id')->references('activity_id')->on('activities')->nullOnDelete();
        });

        if (!Schema::hasTable('activity_progress')) Schema::create('activity_progress', function (Blueprint $table) {
            $table->increments('progress_id');
            $table->unsignedInteger('activity_id');
            $table->unsignedInteger('child_id');
            $table->string('activity_status', 20);
            $table->timestamp('updated_at')->useCurrent();
            $table->foreign('activity_id')->references('activity_id')->on('activities')->cascadeOnDelete();
            $table->foreign('child_id')->references('child_id')->on('children')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_progress');
        Schema::dropIfExists('rewards');
        Schema::dropIfExists('change_requests');
        Schema::dropIfExists('activities');
        Schema::dropIfExists('routines');
    }
};
