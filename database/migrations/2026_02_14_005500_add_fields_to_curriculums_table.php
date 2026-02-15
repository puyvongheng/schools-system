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
        Schema::table('curriculums', function (Blueprint $table) {
            if (!Schema::hasColumn('curriculums', 'academic_year_id')) {
                $table->foreignId('academic_year_id')->nullable()
                    ->after('major_degree_level_id')
                    ->constrained('academic_years')
                    ->nullOnDelete();
            }

            if (!Schema::hasColumn('curriculums', 'shift_id')) {
                $table->foreignId('shift_id')->nullable()
                    ->after('academic_year_id')
                    ->constrained('study_shifts')
                    ->nullOnDelete();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('curriculums', function (Blueprint $table) {
            $table->dropForeign(['academic_year_id']);
            $table->dropForeign(['shift_id']);
            $table->dropColumn(['academic_year_id', 'shift_id']);
        });
    }
};
