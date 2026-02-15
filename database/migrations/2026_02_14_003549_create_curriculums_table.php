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
        Schema::create('curriculums', function (Blueprint $table) {
            $table->id();

            $table->foreignId('major_degree_level_id')
                ->constrained('major_degree_levels')
                ->onDelete('cascade')
                ->comment('ជំនាញ + សញ្ញាបត្រ');

            $table->foreignId('academic_year_id')->nullable()
                ->constrained('academic_years')
                ->nullOnDelete()
                ->comment('ឆ្នាំសិក្សា');

            $table->foreignId('shift_id')->nullable()
                ->constrained('study_shifts')
                ->nullOnDelete()
                ->comment('វេនសិក្សា (ឧ. ចន្ទ-សុក្រ, សៅរ៍-អាទិត្យ)');

            $table->integer('year_level')
                ->comment('ឆ្នាំសិក្សា (1,2,3,4)');

            $table->integer('semester')
                ->comment('ឆមាស (1, 2, 3 ជា Summer)');

            $table->string('name')->nullable()
                ->comment('ឈ្មោះ Curriculum ឧ. CS Year 1 Semester 1');

            $table->boolean('is_active')->default(true);

            $table->timestamps();
        });


Schema::create('curriculum_subjects', function (Blueprint $table) {
    $table->id();

    $table->foreignId('curriculum_id')
          ->constrained('curriculums')
          ->onDelete('cascade');

    $table->foreignId('subject_id')
          ->constrained('subjects')
          ->onDelete('cascade');

    $table->boolean('is_required')
          ->default(true)
          ->comment('ជាវិជ្ជាចាំបាច់ ឬជាជម្រើស');

    $table->integer('order')
          ->nullable()
          ->comment('លំដាប់រៀន');

    $table->timestamps();
});


    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('curriculums');
    }
};
