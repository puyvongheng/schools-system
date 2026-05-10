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
        Schema::table('evaluation_forms', function (Blueprint $table) {
            $table->foreignId('academic_year_id')->nullable()->after('description')->constrained('academic_years')->nullOnDelete();
            $table->foreignId('semester_id')->nullable()->after('academic_year_id')->constrained('semesters')->nullOnDelete();
            $table->foreignId('major_degree_level_id')->nullable()->after('semester_id')->constrained('major_degree_levels')->nullOnDelete();
            $table->foreignId('study_shift_id')->nullable()->after('major_degree_level_id')->constrained('study_shifts')->nullOnDelete();
            $table->integer('year_level')->nullable()->after('study_shift_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('evaluation_forms', function (Blueprint $table) {
            $table->dropForeign(['academic_year_id']);
            $table->dropForeign(['semester_id']);
            $table->dropForeign(['major_degree_level_id']);
            $table->dropForeign(['study_shift_id']);
            $table->dropColumn(['academic_year_id', 'semester_id', 'major_degree_level_id', 'study_shift_id', 'year_level']);
        });
    }
};
