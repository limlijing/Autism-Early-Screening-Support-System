<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Parent Mode (My Children / Daily Routine) now saves to the database.
 * - The child form has no MyKad field, so mykad_number may be empty.
 * - Each child keeps a star count (stars are earned in Child Mode and spent on rewards).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('children')) {
            return;
        }

        if (Schema::hasColumn('children', 'mykad_number')) {
            Schema::table('children', function (Blueprint $table) {
                $table->char('mykad_number', 12)->nullable()->change();
            });
        }

        if (!Schema::hasColumn('children', 'stars')) {
            Schema::table('children', function (Blueprint $table) {
                $table->unsignedInteger('stars')->default(0);
            });
        }
    }

    public function down(): void
    {
        // Keep the data.
    }
};
