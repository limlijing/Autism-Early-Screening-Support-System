<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Entities 11, 12, 13, 14, 15: Daily_Routine, Routine_Activity, Activity_Progress, Activity_Request, Reward
 * (PDF Data Dictionary Section 3.2.3, pp. 69-74)
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('Daily_Routine')) {
            Schema::create('Daily_Routine', function (Blueprint $table) {
                $table->integer('RoutineID', true);
                $table->string('Pemail', 255);
                $table->unsignedInteger('ChildID');
                $table->string('RoutineName', 100);
                $table->date('RoutineDate');
                $table->dateTime('CreatedDateTime')->useCurrent();

                $table->foreign('Pemail')->references('Pemail')->on('Parent')->cascadeOnDelete()->cascadeOnUpdate();
                $table->foreign('ChildID')->references('ChildID')->on('Child')->cascadeOnDelete();
                $table->unique(['ChildID', 'RoutineDate', 'RoutineName']);
            });
        }

        if (!Schema::hasTable('Routine_Activity')) {
            Schema::create('Routine_Activity', function (Blueprint $table) {
                $table->integer('ActivityID', true);
                $table->integer('RoutineID');
                $table->string('ActivityName', 150);
                $table->time('ScheduledTime');
                $table->string('ActivityPicture', 255)->nullable()->default(null);
                $table->integer('ActivitySequence')->default(1);

                $table->foreign('RoutineID')->references('RoutineID')->on('Daily_Routine')->cascadeOnDelete();
            });
        }

        if (!Schema::hasTable('Activity_Progress')) {
            Schema::create('Activity_Progress', function (Blueprint $table) {
                $table->integer('ProgressID', true);
                $table->integer('ActivityID');
                $table->unsignedInteger('ChildID');
                $table->string('ActivityStatus', 20);
                $table->dateTime('UpdateDateTime')->useCurrent();

                $table->foreign('ActivityID')->references('ActivityID')->on('Routine_Activity')->cascadeOnDelete();
                $table->foreign('ChildID')->references('ChildID')->on('Child')->cascadeOnDelete();
            });
        }

        if (!Schema::hasTable('Activity_Request')) {
            Schema::create('Activity_Request', function (Blueprint $table) {
                $table->integer('RequestID', true);
                $table->unsignedInteger('ChildID');
                $table->integer('ActivityID')->nullable()->default(null);
                $table->string('ReviewedByPEmail', 255)->nullable()->default(null);
                $table->string('RequestType', 30);
                $table->text('RequestDescription')->nullable()->default(null);
                $table->string('RequestStatus', 20)->default('Pending');
                $table->dateTime('RequestDateTime')->useCurrent();
                $table->dateTime('DecisionDateTime')->nullable()->default(null);

                $table->foreign('ChildID')->references('ChildID')->on('Child')->cascadeOnDelete();
                $table->foreign('ActivityID')->references('ActivityID')->on('Routine_Activity')->nullOnDelete();
                $table->foreign('ReviewedByPEmail')->references('Pemail')->on('Parent')->nullOnDelete()->cascadeOnUpdate();
            });
        }

        if (!Schema::hasTable('Reward')) {
            Schema::create('Reward', function (Blueprint $table) {
                $table->integer('RewardID', true);
                $table->integer('ProgressID')->nullable()->default(null)->unique();
                $table->unsignedInteger('ChildID');
                $table->integer('StarAwarded');
                $table->dateTime('RewardDateTime')->useCurrent();

                $table->foreign('ProgressID')->references('ProgressID')->on('Activity_Progress')->nullOnDelete();
                $table->foreign('ChildID')->references('ChildID')->on('Child')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('Reward');
        Schema::dropIfExists('Activity_Request');
        Schema::dropIfExists('Activity_Progress');
        Schema::dropIfExists('Routine_Activity');
        Schema::dropIfExists('Daily_Routine');
    }
};
