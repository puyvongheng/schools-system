<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * តារាង tbl_tuition_fees (តារាងកំណត់តម្លៃសិក្សាគោល)
     * តារាងនេះគ្រប់គ្រងដោយ Admin ឬ គណនេយ្យ ដើម្បីកំណត់តម្លៃសាលារៀងរាល់ឆ្នាំ។
     */
    public function up(): void
    {
        Schema::create('tuition_fees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('major_id')->constrained('majors')->onDelete('cascade')->comment('ជំនាញសិក្សា');
            $table->foreignId('degree_level_id')->nullable()->constrained('degree_levels')->onDelete('cascade')->comment('កម្រិតសិក្សា');
            $table->foreignId('academic_year_id')->constrained('academic_years')->onDelete('cascade')->comment('ឆ្នាំសិក្សា');
            $table->integer('year_level')->comment('ឆ្នាំទី (1, 2, 3, 4, ...)');
            $table->decimal('fee_amount', 12, 2)->comment('តម្លៃសិក្សាគោល');
            $table->text('description')->nullable()->comment('ការពិពណ៌នាបន្ថែម');
            $table->boolean('is_active')->default(true)->comment('ស្ថានភាព');
            $table->timestamps();
            // Unique constraint to prevent duplicate fee settings for the same major, level, year, and academic year
            $table->unique(['major_id', 'degree_level_id', 'academic_year_id', 'year_level'], 'tuition_fees_unique_constraint');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tuition_fees');
    }
};
