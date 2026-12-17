<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Entities 9, 10: Notification, Recommendation_Note (PDF Data Dictionary Section 3.2.3, pp. 67-69)
 * Plus Report table (PDF Module 4 Section 2.5.2, p. 37 & DFD 6.5 p. 42)
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('Notification')) {
            Schema::create('Notification', function (Blueprint $table) {
                $table->increments('NotificationID');
                $table->unsignedInteger('UserID');
                $table->text('NotificationMessage');
                $table->dateTime('NotificationDate')->useCurrent();

                $table->foreign('UserID')->references('UserID')->on('User')->cascadeOnDelete();
                $table->index(['UserID', 'NotificationDate']);
            });
        }

        if (!Schema::hasTable('Recommendation_Note')) {
            Schema::create('Recommendation_Note', function (Blueprint $table) {
                $table->increments('NoteID');
                $table->string('Ausername', 50);
                $table->string('Pemail', 255);
                $table->unsignedInteger('ScreeningID');
                $table->text('NoteMessage');
                $table->dateTime('SentDateTime');
                $table->string('DeliveryStatus', 10)->default('Sent');

                $table->foreign('Ausername')->references('Ausername')->on('NGO_Administrator')->cascadeOnUpdate();
                $table->foreign('Pemail')->references('Pemail')->on('Parent')->cascadeOnDelete()->cascadeOnUpdate();
                $table->foreign('ScreeningID')->references('ScreeningID')->on('Screening')->cascadeOnDelete();
            });
        }

        if (!Schema::hasTable('Report')) {
            Schema::create('Report', function (Blueprint $table) {
                $table->increments('ReportID');
                $table->string('Ausername', 50);
                $table->string('ReportType', 80);
                $table->string('ReportFormat', 20)->default('PDF');
                $table->date('StartDate');
                $table->date('EndDate');
                $table->dateTime('GeneratedDateTime')->useCurrent();

                $table->foreign('Ausername')->references('Ausername')->on('NGO_Administrator')->cascadeOnUpdate();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('Report');
        Schema::dropIfExists('Recommendation_Note');
        Schema::dropIfExists('Notification');
    }
};
