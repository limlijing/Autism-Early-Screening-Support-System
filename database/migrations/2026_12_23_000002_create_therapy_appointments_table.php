<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Therapy Appointment Scheduling table inside NGO Admin Mode.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('Therapy_Appointment')) {
            Schema::create('Therapy_Appointment', function (Blueprint $table) {
                $table->increments('AppointmentID');
                $table->unsignedInteger('AssignmentID');
                $table->dateTime('AppointmentDateTime');
                $table->string('Location', 255)->nullable()->default(null);
                $table->string('AppointmentStatus', 20)->default('Scheduled');
                $table->string('AppointmentNote', 255)->nullable()->default(null);
                $table->string('ScheduledByAusername', 50);

                $table->foreign('AssignmentID')->references('AssignmentID')->on('Therapist_Assignment')->cascadeOnDelete();
                $table->foreign('ScheduledByAusername')->references('Ausername')->on('NGO_Administrator')->cascadeOnUpdate();
                $table->index(['AssignmentID', 'AppointmentDateTime']);
                $table->index(['AppointmentStatus', 'AppointmentDateTime']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('Therapy_Appointment');
    }
};
