<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * ​ file migration នេះគឺសម្រាប់បង្កើតតារាងទាក់ទងនឹង curriculum គ្រប់គ្រងកម្មវិធីសិក្សា
     */
    public function up(): void
    {
        Schema::create('curriculums', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete()->comment('ឆ្នាំសិក្សា ex: 2024-2025');
            $table->foreignId('semester_id')->nullable()->constrained('semester')->nullOnDelete()->comment('ឆមាស ex: 1,2,3,4');
            $table->foreignId('major_degree_level_id')->constrained('major_degree_levels')->onDelete('cascade')->comment('ជំនាញ + សញ្ញាបត្រ ex: ជំនាញ + សញ្ញាបត្រ');
            $table->foreignId('shift_id')->nullable()->constrained('study_shifts')->nullOnDelete()->comment('វេនសិក្សា (ឧ. ចន្ទ-សុក្រ, សៅរ៍-អាទិត្យ)');
            $table->integer('year_level')->comment('ឆ្នាំសិក្សា (1,2,3,4)');
            $table->decimal('price', 10, 2)->nullable()->comment('តម្លៃ');
            // តម្លៃបត់បែនតាម Curriculum
            $table->integer('max_students')->nullable()->comment('ចំនួនសិស្សអតិបរមា');
            $table->string('group')->nullable()->comment('ក្រុម');
            $table->foreignId('generation_id')->nullable()->constrained('academic_years')->nullOnDelete()->comment('ជំនាន់សិក្សា (ឧ. ជំនាន់ទី១៦)');
            $table->string('name')->nullable()->comment('ឈ្មោះ Curriculum ឧ. CS Year 1 Semester 1');
            $table->boolean('is_active')->default(true)->comment('សកម្មភាព ex: true, false');
            $table->timestamps();
        });

        Schema::create('curriculum_subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('curriculum_id')->constrained('curriculums')->onDelete('cascade')->comment('កម្មវិធីសិក្សា');
            $table->foreignId('subject_id')->constrained('subjects')->onDelete('cascade')->comment('មុខវិជ្ជា');
            $table->boolean('is_required')->default(true)->comment('ជាវិជ្ជាចាំបាច់ ឬជាជម្រើស ex: true, false');
            $table->integer('order')->nullable()->comment('លំដាប់រៀន ex: 1,2,3,4');
            $table->timestamps();
        });



        Schema::create('curriculum_leaders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('curriculum_id')->constrained('curriculums')->onDelete('cascade');
            $table->foreignId('student_id')->constrained('students');
            $table->enum('role', ['monitor', 'vice_monitor']); // តួនាទី
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }


    public function down(): void
    {
        Schema::dropIfExists('curriculums');
    }
};
