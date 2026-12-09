<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('screening_questions')) Schema::create('screening_questions', function (Blueprint $table) {
            $table->increments('question_id');
            $table->unsignedSmallInteger('question_number')->unique();
            $table->string('question_text', 500);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('maintained_by')->nullable();
            $table->timestamps();
            $table->foreign('maintained_by')->references('user_id')->on('users')->nullOnDelete();
        });

        if (!Schema::hasTable('risk_categories')) Schema::create('risk_categories', function (Blueprint $table) {
            $table->increments('category_id');
            $table->string('risk_label', 30)->unique();
            $table->unsignedTinyInteger('min_score');
            $table->unsignedTinyInteger('max_score');
            $table->text('recommendations')->nullable();
            $table->timestamps();
        });

        if (!Schema::hasTable('screening_records')) Schema::create('screening_records', function (Blueprint $table) {
            $table->increments('screening_id');
            $table->unsignedInteger('child_id');
            $table->unsignedInteger('parent_user_id');
            $table->timestamp('date_completed')->nullable();
            $table->unsignedTinyInteger('total_score')->nullable();
            $table->string('risk_level', 30)->nullable();
            $table->string('status', 20)->default('In Progress');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->foreign('child_id')->references('child_id')->on('children')->cascadeOnDelete();
            $table->foreign('parent_user_id')->references('user_id')->on('users')->cascadeOnDelete();
            $table->index(['child_id', 'date_completed']);
        });

        if (!Schema::hasTable('question_responses')) Schema::create('question_responses', function (Blueprint $table) {
            $table->increments('response_id');
            $table->unsignedInteger('screening_id');
            $table->unsignedInteger('question_id');
            $table->enum('answer_value', ['Yes', 'No']);
            $table->boolean('is_active')->default(true);
            $table->text('observation_note')->nullable();
            $table->timestamps();
            $table->unique(['screening_id', 'question_id']);
            $table->foreign('screening_id')->references('screening_id')->on('screening_records')->cascadeOnDelete();
            $table->foreign('question_id')->references('question_id')->on('screening_questions')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('question_responses');
        Schema::dropIfExists('screening_records');
        Schema::dropIfExists('risk_categories');
        Schema::dropIfExists('screening_questions');
    }
};
