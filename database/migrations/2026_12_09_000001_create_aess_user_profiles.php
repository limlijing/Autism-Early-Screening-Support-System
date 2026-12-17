<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Entities 2, 3, 4: Parent, NGO_Administrator, Child (PDF Data Dictionary Section 3.2.3, pp. 60-63 & ERD p. 45)
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('Parent')) {
            Schema::create('Parent', function (Blueprint $table) {
                $table->string('Pemail', 255)->primary();
                $table->unsignedInteger('UserID')->unique();
                $table->string('Pname', 100);
                $table->dateTime('Pemailverified')->nullable()->default(null);
                $table->string('Paddress', 255)->nullable()->default(null);
                $table->string('Poccupation', 100)->nullable()->default(null);
                $table->char('PMyKad', 12)->nullable()->default(null);

                $table->foreign('UserID')->references('UserID')->on('User')->cascadeOnDelete();
            });
        }

        if (!Schema::hasTable('NGO_Administrator')) {
            Schema::create('NGO_Administrator', function (Blueprint $table) {
                $table->string('Ausername', 50)->primary();
                $table->unsignedInteger('UserID')->unique();

                $table->foreign('UserID')->references('UserID')->on('User')->cascadeOnDelete();
            });
        }

        if (!Schema::hasTable('Child')) {
            Schema::create('Child', function (Blueprint $table) {
                $table->increments('ChildID');
                $table->string('Pemail', 255);
                $table->string('Cname', 100);
                $table->date('Cdateofbirth');
                $table->string('Cgender', 20);
                $table->text('Cnotes')->nullable()->default(null);
                $table->string('Cphoto', 255)->nullable()->default(null);
                $table->char('CMykad', 12)->nullable()->default(null)->unique();
                $table->string('Crace', 50)->nullable()->default(null);

                $table->foreign('Pemail')->references('Pemail')->on('Parent')->cascadeOnDelete()->cascadeOnUpdate();
                $table->index('Pemail');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('Child');
        Schema::dropIfExists('NGO_Administrator');
        Schema::dropIfExists('Parent');
    }
};
