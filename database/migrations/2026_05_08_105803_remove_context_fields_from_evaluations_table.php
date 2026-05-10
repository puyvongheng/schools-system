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
        Schema::table('evaluations', function (Blueprint $table) {
            $table->dropForeign(['major_degree_level_id']);
            $table->dropForeign(['study_shift_id']);
            $table->dropForeign(['academic_year_id']);
            $table->dropForeign(['semester_id']);
            
            $table->dropColumn([
                'major_degree_level_id',
                'study_shift_id',
                'academic_year_id',
                'semester_id',
                'year_level'
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('evaluations', function (Blueprint $table) {
            $table->foreignId('major_degree_level_id')->nullable()->constrained();
            $table->foreignId('study_shift_id')->nullable()->constrained();
            $table->foreignId('academic_year_id')->nullable()->constrained();
            $table->foreignId('semester_id')->nullable()->constrained();
            $table->integer('year_level')->nullable();
        });
    }
};
