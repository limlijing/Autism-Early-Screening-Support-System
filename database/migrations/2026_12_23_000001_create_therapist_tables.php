<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * NGO Therapist Management & Child Progress Monitoring Module (all inside NGO Admin Mode).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('Therapist')) {
            Schema::create('Therapist', function (Blueprint $table) {
                $table->increments('TherapistID');
                $table->string('Tname', 100);
                $table->string('Tspecialization', 100);
                $table->string('Temail', 255)->nullable()->default(null);
                $table->string('Tphone', 20)->nullable()->default(null);
                $table->string('Tstatus', 20)->default('Active');
                $table->string('Ausername', 50);

                $table->foreign('Ausername')->references('Ausername')->on('NGO_Administrator')->cascadeOnUpdate();
            });
        }

        if (!Schema::hasTable('Therapist_Assignment')) {
            Schema::create('Therapist_Assignment', function (Blueprint $table) {
                $table->increments('AssignmentID');
                $table->unsignedInteger('ChildID');
                $table->unsignedInteger('TherapistID');
                $table->string('Ausername', 50);
                $table->dateTime('AssignedDate')->useCurrent();
                $table->string('AssignmentStatus', 20)->default('Active');
                $table->string('AssignmentNote', 255)->nullable()->default(null);

                $table->foreign('ChildID')->references('ChildID')->on('Child')->cascadeOnDelete();
                $table->foreign('TherapistID')->references('TherapistID')->on('Therapist')->cascadeOnDelete();
                $table->foreign('Ausername')->references('Ausername')->on('NGO_Administrator')->cascadeOnUpdate();
                $table->index(['TherapistID', 'AssignmentStatus']);
                $table->index(['ChildID', 'AssignmentStatus']);
            });
        }

        if (!Schema::hasTable('Therapy_Progress')) {
            Schema::create('Therapy_Progress', function (Blueprint $table) {
                $table->increments('TherapyProgressID');
                $table->unsignedInteger('AssignmentID');
                $table->date('SessionDate');
                $table->string('ProgressStatus', 20);
                $table->text('ProgressNote');
                $table->string('RecordedByAusername', 50);
                $table->dateTime('UpdatedDateTime')->useCurrent();

                $table->foreign('AssignmentID')->references('AssignmentID')->on('Therapist_Assignment')->cascadeOnDelete();
                $table->foreign('RecordedByAusername')->references('Ausername')->on('NGO_Administrator')->cascadeOnUpdate();
                $table->index(['AssignmentID', 'SessionDate']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('Therapy_Progress');
        Schema::dropIfExists('Therapist_Assignment');
        Schema::dropIfExists('Therapist');
    }
};
