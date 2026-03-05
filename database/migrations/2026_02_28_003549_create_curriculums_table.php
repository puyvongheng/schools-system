<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * ​ file migration នេះគឺសម្រាប់បង្កើតតារាងទាក់ទងនឹង curriculum គ្រប់គ្រងកម្មវិធីសិក្សា
     */
    public function up(): void
    {
        Schema::create('curriculums', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete() ->comment('ឆ្នាំសិក្សា ex: 2024-2025');
            $table->foreignId('semester_id')->nullable()->constrained('semester')->nullOnDelete() ->comment('ឆមាស ex: 1,2,3,4');
            $table->foreignId('major_degree_level_id') ->constrained('major_degree_levels')->onDelete('cascade')->comment('ជំនាញ + សញ្ញាបត្រ ex: ជំនាញ + សញ្ញាបត្រ');
            $table->foreignId('shift_id')->nullable()->constrained('study_shifts')->nullOnDelete()->comment('វេនសិក្សា (ឧ. ចន្ទ-សុក្រ, សៅរ៍-អាទិត្យ)');
            $table->integer('year_level')->comment('ឆ្នាំសិក្សា (1,2,3,4)');
            $table->decimal('price', 10, 2)->nullable()->comment('តម្លៃ');
            // តម្លៃបត់បែនតាម Curriculum
            $table->integer('max_students')->nullable()->comment('ចំនួនសិស្សអតិបរមា');
            $table->string('group')->nullable()->comment('ក្រុម');
            $table->foreignId('generation_id')->nullable()->constrained('academic_years')->nullOnDelete()->comment('ជំនាន់សិក្សា (ឧ. ជំនាន់ទី១៦)');
            $table->string('name')->nullable()->comment('ឈ្មោះ Curriculum ឧ. CS Year 1 Semester 1');
            $table->boolean('is_active')->default(true) ->comment('សកម្មភាព ex: true, false');
            $table->timestamps();
        });
        Schema::create('fee_structures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained();
            $table->foreignId('major_degree_level_id')->constrained();
            $table->integer('year_level'); // 1, 2, 3, 4
            // តម្លៃតាមផ្នែក
            $table->decimal('semester_1_price', 12, 2)->default(0);
            $table->decimal('semester_2_price', 12, 2)->default(0);
            $table->decimal('full_year_price', 12, 2)->default(0); 
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('curriculum_subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('curriculum_id')->constrained('curriculums') ->onDelete('cascade')->comment('កម្មវិធីសិក្សា');
            $table->foreignId('subject_id')->constrained('subjects')->onDelete('cascade')->comment('មុខវិជ្ជា');
            $table->boolean('is_required') ->default(true)->comment('ជាវិជ្ជាចាំបាច់ ឬជាជម្រើស ex: true, false');
            $table->integer('order')->nullable()->comment('លំដាប់រៀន ex: 1,2,3,4');
            $table->timestamps();
        });
        Schema::create('scrolarship', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('ឈ្មោះអាហារូបករណ៍ ex: អាហារូបករណ៍ 100%');
            $tbale->string('provider')->comment('អ្នកផ្ដល់អាហារូបករណ៍ ex: ក្រសួងអប់រំ');
            $table->integer('didcond')->nullable()->comment('តម្លែ ex: 100%');
            $table->date('expiry_date')->nullable(); // កាលបរិច្ឆេទផុតកំណត់ (បើមាន)
            $table->string('condition')->nullable()->comment('លក្ខខណ្ឌ ex: និស្សិតឆ្នើម');
            $table->integer('total')->nullable()->comment('ចំនួនអាហារូបករណ៍');
            $table->string('description')->nullable()->comment('បរិយាយ');
            $table->timestamps();
        });


 
        // Schema::create('fee_items', function (Blueprint $table) {
        //     $table->id();
        //     $table->foreignId('fee_structure_id')->constrained()->onDelete('cascade');
        //     $table->string('name'); // "Semester 1", "Semester 2", "Semester 3"
        //     $table->decimal('amount', 12, 2); // តម្លៃម្នាក់ៗ
        //     $table->timestamps();
        // });

        //  Schema::create('free', function (Blueprint $table) {
        //     $table->id();
        //     $table->integer('price')->nullable()->comment('តម្លៃ');
        //     $table->foreignId('curriculum_id')->nullable()->constrained('curriculums')->nullOnDelete() ->comment('កម្មវិធីសិក្សា');
        //     $table->foreignId('scrolarship_id')->nullable()->constrained('scrolarship')->nullOnDelete() ->comment('អាហារូបករណ៍');
        //     $table->timestamps();
        //     //  ex ជនាញ អាយធី ឆ្នាំ២០២២ ២០២៣ ឆមាស ១ 
        // });
        Schema::create('student_scrolarship', function (Blueprint $table) {
            $table->id();
            $tbale->string('code');
            $table->string('dob');
            $table->string('gender');
            $table->foreignId('major_degree_level_id') ->constrained('major_degree_levels')->onDelete('cascade')->comment('ជំនាញ + សញ្ញាបត្រ ex: ជំនាញ + សញ្ញាបត្រ');
            $table->foreignId('student_id')->nullable()->constrained('students')->nullOnDelete() ->comment('សិស្ស');
            $table->timestamps();
        });
    }


    public function down(): void
    {
        Schema::dropIfExists('curriculums');
    }
};
