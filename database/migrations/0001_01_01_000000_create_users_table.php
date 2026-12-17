<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Entity 1: User (PDF Data Dictionary Section 3.2.3, pp. 59-60)
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('User')) {
            Schema::create('User', function (Blueprint $table) {
                $table->increments('UserID');
                $table->string('Upassword', 255);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('User');
    }
};
