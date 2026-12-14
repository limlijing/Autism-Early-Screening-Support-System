<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * BPPOKU (Borang Permohonan Pendaftaran OKU, Pindaan 2019) - Bahagian A: Biodata Pemohon.
 * One application per child. The parent fills it in and can edit it later.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('oku_applications')) {
            return;
        }

        Schema::create('oku_applications', function (Blueprint $table) {
            $table->increments('oku_application_id');
            $table->unsignedInteger('child_id')->unique();
            $table->unsignedInteger('parent_id')->index();
            $table->string('status', 20)->default('draft'); // draft | completed

            // ---- MAKLUMAT PERIBADI (the applicant = the child)
            $table->char('mykad_no', 12)->nullable();
            $table->string('army_no', 20)->nullable();
            $table->string('full_name', 150)->nullable();
            $table->string('marital_status', 30)->nullable();
            $table->unsignedSmallInteger('children_count')->nullable();
            $table->string('home_phone', 20)->nullable();
            $table->string('office_phone', 20)->nullable();
            $table->string('mobile_phone', 20)->nullable();
            $table->string('email')->nullable();
            $table->text('mailing_address')->nullable();
            $table->string('city', 100)->nullable();
            $table->char('postcode', 5)->nullable();
            $table->string('state', 50)->nullable();

            // ---- MAKLUMAT PENDIDIKAN
            $table->string('education_level', 50)->nullable();
            $table->string('education_other', 100)->nullable();
            $table->string('study_field', 150)->nullable();
            $table->string('institution_name', 150)->nullable();

            // ---- MAKLUMAT PEKERJAAN
            $table->string('employment_sector', 50)->nullable();
            $table->string('employment_status', 50)->nullable();
            $table->string('occupation', 100)->nullable();
            $table->string('employer_name', 150)->nullable();
            $table->string('employer_phone', 20)->nullable();
            $table->text('employer_address')->nullable();
            $table->string('employer_city', 100)->nullable();
            $table->char('employer_postcode', 5)->nullable();
            $table->string('employer_state', 50)->nullable();
            $table->string('income_range', 50)->nullable();
            $table->string('other_income', 150)->nullable();
            $table->string('needs_job', 10)->nullable(); // Ya | Tidak

            // ---- MAKLUMAT WARIS TERDEKAT (the parent / guardian)
            $table->char('waris_mykad', 12)->nullable();
            $table->string('waris_passport', 30)->nullable();
            $table->string('waris_name', 150)->nullable();
            $table->string('waris_nationality', 30)->nullable();
            $table->string('waris_nationality_other', 60)->nullable();
            $table->string('waris_relationship', 30)->nullable();
            $table->string('waris_relationship_other', 60)->nullable();
            $table->string('waris_occupation', 100)->nullable();
            $table->string('waris_income_range', 50)->nullable();
            $table->text('waris_address')->nullable();
            $table->char('waris_postcode', 5)->nullable();
            $table->string('waris_city', 100)->nullable();
            $table->string('waris_state', 50)->nullable();
            $table->string('waris_home_phone', 20)->nullable();
            $table->string('waris_office_phone', 20)->nullable();
            $table->string('waris_mobile_phone', 20)->nullable();
            $table->string('waris_email')->nullable();
            $table->text('waris_mailing_address')->nullable();
            $table->char('waris_mailing_postcode', 5)->nullable();
            $table->string('waris_mailing_city', 100)->nullable();
            $table->string('waris_mailing_state', 50)->nullable();

            $table->timestamps();

            $table->foreign('child_id')->references('child_id')->on('children')->cascadeOnDelete();
            $table->foreign('parent_id')->references('user_id')->on('parents')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('oku_applications');
    }
};
