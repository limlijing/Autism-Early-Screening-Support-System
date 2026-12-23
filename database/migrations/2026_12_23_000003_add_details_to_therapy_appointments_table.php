<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Adds EndTime and TherapyType columns to Therapy_Appointment for start/end time slots and therapy type tracking.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('Therapy_Appointment')) {
            Schema::table('Therapy_Appointment', function (Blueprint $table) {
                if (!Schema::hasColumn('Therapy_Appointment', 'EndTime')) {
                    $table->time('EndTime')->nullable()->default(null)->after('AppointmentDateTime');
                }
                if (!Schema::hasColumn('Therapy_Appointment', 'TherapyType')) {
                    $table->string('TherapyType', 100)->nullable()->default(null)->after('EndTime');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('Therapy_Appointment')) {
            Schema::table('Therapy_Appointment', function (Blueprint $table) {
                if (Schema::hasColumn('Therapy_Appointment', 'TherapyType')) {
                    $table->dropColumn('TherapyType');
                }
                if (Schema::hasColumn('Therapy_Appointment', 'EndTime')) {
                    $table->dropColumn('EndTime');
                }
            });
        }
    }
};
