<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('appointments')) Schema::create('appointments', function (Blueprint $table) {
            $table->increments('appointment_id');
            $table->unsignedInteger('parent_user_id');
            $table->unsignedInteger('child_id');
            $table->dateTime('appointment_datetime');
            $table->string('location', 255)->nullable();
            $table->string('appointment_status', 30)->default('Scheduled');
            $table->string('referral_reason', 255)->nullable();
            $table->timestamps();
            $table->foreign('parent_user_id')->references('user_id')->on('users')->cascadeOnDelete();
            $table->foreign('child_id')->references('child_id')->on('children')->cascadeOnDelete();
        });

        if (!Schema::hasTable('system_notifications')) Schema::create('system_notifications', function (Blueprint $table) {
            $table->increments('notification_id');
            $table->unsignedInteger('user_id');
            $table->string('message', 500);
            $table->string('notification_type', 50)->default('General');
            $table->timestamp('read_at')->nullable();
            $table->json('data')->nullable();
            $table->timestamps();
            $table->foreign('user_id')->references('user_id')->on('users')->cascadeOnDelete();
            $table->index(['user_id', 'read_at']);
        });

        if (!Schema::hasTable('reports')) Schema::create('reports', function (Blueprint $table) {
            $table->increments('report_id');
            $table->unsignedInteger('generated_by_user_id');
            $table->unsignedInteger('child_id')->nullable();
            $table->string('report_type', 80);
            $table->enum('report_format', ['PDF', 'Excel'])->default('PDF');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('file_path')->nullable();
            $table->longText('report_content')->nullable();
            $table->timestamp('generated_at')->useCurrent();
            $table->timestamps();
            $table->foreign('generated_by_user_id')->references('user_id')->on('users')->cascadeOnDelete();
            $table->foreign('child_id')->references('child_id')->on('children')->nullOnDelete();
        });

        if (!Schema::hasTable('progress_summaries')) Schema::create('progress_summaries', function (Blueprint $table) {
            $table->increments('summary_id');
            $table->unsignedInteger('child_id');
            $table->unsignedInteger('total_activities')->default(0);
            $table->unsignedInteger('completed_activities')->default(0);
            $table->decimal('completion_rate', 5, 2)->default(0);
            $table->date('summary_date');
            $table->timestamps();
            $table->foreign('child_id')->references('child_id')->on('children')->cascadeOnDelete();
            $table->unique(['child_id', 'summary_date']);
        });

        if (!Schema::hasTable('recommendation_notes')) Schema::create('recommendation_notes', function (Blueprint $table) {
            $table->increments('note_id');
            $table->unsignedInteger('admin_user_id');
            $table->unsignedInteger('parent_user_id');
            $table->unsignedInteger('screening_id')->nullable();
            $table->text('note_message');
            $table->string('delivery_status', 20)->default('Sent');
            $table->timestamp('sent_at')->useCurrent();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->foreign('admin_user_id')->references('user_id')->on('users')->cascadeOnDelete();
            $table->foreign('parent_user_id')->references('user_id')->on('users')->cascadeOnDelete();
            $table->foreign('screening_id')->references('screening_id')->on('screening_records')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recommendation_notes');
        Schema::dropIfExists('progress_summaries');
        Schema::dropIfExists('reports');
        Schema::dropIfExists('system_notifications');
        Schema::dropIfExists('appointments');
    }
};
