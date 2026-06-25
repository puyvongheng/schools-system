<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasColumn('teachers', 'faculty_id') && ! Schema::hasColumn('teachers', 'departments_id')) {
            Schema::table('teachers', function (Blueprint $table) {
                $table->renameColumn('faculty_id', 'departments_id');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('teachers', 'departments_id') && ! Schema::hasColumn('teachers', 'faculty_id')) {
            Schema::table('teachers', function (Blueprint $table) {
                $table->renameColumn('departments_id', 'faculty_id');
            });
        }
    }
};
