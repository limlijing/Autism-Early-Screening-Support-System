<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Entities 5, 6, 7, 8: Screening, Screening_Question, Screening_Answer, Screening_Result
 * (PDF Data Dictionary Section 3.2.3, pp. 63-67)
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('Screening_Question')) {
            Schema::create('Screening_Question', function (Blueprint $table) {
                $table->increments('QuestionID');
                $table->string('Ausername', 50);
                $table->unsignedInteger('QuestionNumber')->unique();
                $table->text('SQquestionText');
                $table->boolean('SQactiveStatus')->default(true);

                $table->foreign('Ausername')->references('Ausername')->on('NGO_Administrator')->cascadeOnUpdate();
            });
        }

        if (!Schema::hasTable('Screening')) {
            Schema::create('Screening', function (Blueprint $table) {
                $table->increments('ScreeningID');
                $table->unsignedInteger('ChildID');
                $table->dateTime('SscreeningDate')->useCurrent();
                $table->string('Sstatus', 20)->default('Pending');

                $table->foreign('ChildID')->references('ChildID')->on('Child')->cascadeOnDelete();
                $table->index(['ChildID', 'SscreeningDate']);
            });
        }

        if (!Schema::hasTable('Screening_Answer')) {
            Schema::create('Screening_Answer', function (Blueprint $table) {
                $table->increments('AnswerID');
                $table->unsignedInteger('ScreeningID');
                $table->unsignedInteger('QuestionID');
                $table->string('SAanswerValue', 10);
                $table->string('AnswerNote', 255)->nullable()->default(null);

                $table->unique(['ScreeningID', 'QuestionID']);
                $table->foreign('ScreeningID')->references('ScreeningID')->on('Screening')->cascadeOnDelete();
                $table->foreign('QuestionID')->references('QuestionID')->on('Screening_Question')->restrictOnDelete();
            });
        }

        if (!Schema::hasTable('Screening_Result')) {
            Schema::create('Screening_Result', function (Blueprint $table) {
                $table->increments('ResultID');
                $table->unsignedInteger('ScreeningID')->unique();
                $table->unsignedInteger('SRscore')->default(0);
                $table->string('SRriskLevel', 20);

                $table->foreign('ScreeningID')->references('ScreeningID')->on('Screening')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('Screening_Result');
        Schema::dropIfExists('Screening_Answer');
        Schema::dropIfExists('Screening');
        Schema::dropIfExists('Screening_Question');
    }
};
