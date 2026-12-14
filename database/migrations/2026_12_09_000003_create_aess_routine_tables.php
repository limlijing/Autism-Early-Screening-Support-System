<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('daily_routine')) Schema::create('daily_routine', function (Blueprint $table) {
            $table->increments('RoutineID');
            $table->unsignedInteger('child_id');
            $table->unsignedInteger('created_by_user_id');
            $table->string('RoutineName', 100)->default('Daily Routine');
            $table->date('RoutineDate');
            $table->timestamp('CreatedDateTime')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->foreign('child_id')->references('child_id')->on('children')->cascadeOnDelete();
            $table->foreign('created_by_user_id')->references('user_id')->on('users')->cascadeOnDelete();
            $table->unique(['child_id', 'RoutineDate', 'RoutineName']);
        });

        if (!Schema::hasTable('routine_activity')) Schema::create('routine_activity', function (Blueprint $table) {
            $table->increments('ActivityID');
            $table->unsignedInteger('routine_id');
            $table->unsignedInteger('child_id');
            $table->string('ActivityName', 100);
            $table->time('ScheduledTime');
            $table->unsignedSmallInteger('duration')->default(10);
            $table->string('icon', 20)->default('⭐');
            $table->string('ActivityPicture')->nullable();
            $table->string('instructions', 255)->nullable();
            $table->unsignedSmallInteger('ActivitySequence')->default(0);
            $table->string('status', 20)->default('Not Started');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->foreign('routine_id')->references('RoutineID')->on('daily_routine')->cascadeOnDelete();
            $table->foreign('child_id')->references('child_id')->on('children')->cascadeOnDelete();
            $table->index(['child_id', 'status']);
        });

        if (!Schema::hasTable('activity_requests')) Schema::create('activity_requests', function (Blueprint $table) {
            $table->increments('RequestID');
            $table->unsignedInteger('child_id');
            $table->unsignedInteger('activity_id')->nullable();
            $table->string('RequestType', 50);
            $table->string('RequestDescription', 150)->nullable();
            $table->string('RequestStatus', 20)->default('Pending');
            $table->text('parent_response')->nullable();
            $table->unsignedInteger('responded_by_user_id')->nullable();
            $table->timestamp('RequestDateTime')->useCurrent();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('DecisionDateTime')->nullable();
            $table->foreign('child_id')->references('child_id')->on('children')->cascadeOnDelete();
            $table->foreign('activity_id')->references('ActivityID')->on('routine_activity')->nullOnDelete();
            $table->foreign('responded_by_user_id')->references('user_id')->on('users')->nullOnDelete();
        });

        if (!Schema::hasTable('reward')) Schema::create('reward', function (Blueprint $table) {
            $table->increments('RewardID');
            $table->unsignedInteger('child_id');
            $table->unsignedInteger('activity_id')->nullable();
            $table->string('reward_type', 80)->nullable();
            $table->string('reward_key', 40)->nullable();
            $table->unsignedSmallInteger('StarAwarded')->default(0);
            $table->timestamp('RewardDateTime')->useCurrent();
            $table->timestamp('redeemed_at')->nullable();
            $table->timestamps();
            $table->foreign('child_id')->references('child_id')->on('children')->cascadeOnDelete();
            $table->foreign('activity_id')->references('ActivityID')->on('routine_activity')->nullOnDelete();
        });

        if (!Schema::hasTable('activity_progress')) Schema::create('activity_progress', function (Blueprint $table) {
            $table->increments('ProgressID');
            $table->unsignedInteger('activity_id');
            $table->unsignedInteger('child_id');
            $table->string('ActivityStatus', 20);
            $table->timestamp('UpdateDateTime')->useCurrent();
            $table->foreign('activity_id')->references('ActivityID')->on('routine_activity')->cascadeOnDelete();
            $table->foreign('child_id')->references('child_id')->on('children')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_progress');
        Schema::dropIfExists('reward');
        Schema::dropIfExists('activity_requests');
        Schema::dropIfExists('routine_activity');
        Schema::dropIfExists('daily_routine');
    }
};
