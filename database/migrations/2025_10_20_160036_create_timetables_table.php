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
        // timetables  ot carate 



        Schema::create('major_curriculum', function (Blueprint $table) {
            $table->id();
            $table->foreignId('generation_id')->nullable()->constrained('academic_years')->nullOnDelete()->comment('ជំនាន់សិក្សា (ឧ. ជំនាន់ទី១៦)');
            $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete()->comment('ឆ្នាំសិក្សា ឧ. 2024-2025');
            $table->foreignId('semester_id')->nullable()->constrained('semesters')->nullOnDelete()->comment('ឧ. Semester 1, Term 2 ឬ ឆមាសទី១');
            $table->unsignedTinyInteger('year_level')->comment('ឆ្នាំសិក្សា (1–4)');  

            $table->foreignId('major_degree_level_id')->constrained('major_degree_levels')->onDelete('cascade');
            $table->foreignId('major_id')->constrained('majors')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->restrictOnDelete();


            $table->integer('credits');
            $table->unique(['major_id', 'subject_id', 'year_level', 'semester_id']);
            $table->timestamps();
        });


        //         CREATE TABLE major_curriculum (
        //     id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

        //     generation_id BIGINT UNSIGNED NULL COMMENT 'ជំនាន់សិក្សា (ឧ. ជំនាន់ទី១៦)',
        //     academic_year_id BIGINT UNSIGNED NULL COMMENT 'ឆ្នាំសិក្សា ឧ. 2024-2025',
        //     semester_id BIGINT UNSIGNED NULL COMMENT 'ឧ. Semester 1, Term 2 ឬ ឆមាសទី១',

        //     year_level TINYINT UNSIGNED NOT NULL COMMENT 'ឆ្នាំសិក្សា (1–8)',

        //     major_degree_level_id BIGINT UNSIGNED NOT NULL,
        //     major_id BIGINT UNSIGNED NOT NULL,
        //     subject_id BIGINT UNSIGNED NOT NULL,

        //     credits INT NOT NULL,

        //     created_at TIMESTAMP NULL DEFAULT NULL,
        //     updated_at TIMESTAMP NULL DEFAULT NULL,

        //     CONSTRAINT fk_major_curriculum_generation
        //         FOREIGN KEY (generation_id)
        //         REFERENCES academic_years(id)
        //         ON DELETE SET NULL,

        //     CONSTRAINT fk_major_curriculum_academic_year
        //         FOREIGN KEY (academic_year_id)
        //         REFERENCES academic_years(id)
        //         ON DELETE SET NULL,

        //     CONSTRAINT fk_major_curriculum_semester
        //         FOREIGN KEY (semester_id)
        //         REFERENCES semesters(id)
        //         ON DELETE SET NULL,

        //     CONSTRAINT fk_major_curriculum_major_degree_level
        //         FOREIGN KEY (major_degree_level_id)
        //         REFERENCES major_degree_levels(id)
        //         ON DELETE CASCADE,

        //     CONSTRAINT fk_major_curriculum_major
        //         FOREIGN KEY (major_id)
        //         REFERENCES majors(id)
        //         ON DELETE CASCADE,

        //     CONSTRAINT fk_major_curriculum_subject
        //         FOREIGN KEY (subject_id)
        //         REFERENCES subjects(id)
        //         ON DELETE RESTRICT,

        //     UNIQUE KEY uq_major_curriculum (
        //         major_id,
        //         subject_id,
        //         year_level,
        //         semester_id
        //     )
        // );


        //ម៉ោងសិក្សា
        Schema::create('time_slots', function (Blueprint $table) {
            $table->id()->comment('លេខសម្គាល់ម៉ោងសិក្សា (Primary Key)');
            $table->foreignId('shift_id')->nullable()->constrained('study_shifts')->nullOnDelete()->comment('វេនសិក្សា ឧ. ព្រឹក / ល្ងាច / យប់');
          
            $table->foreignId('school_id')->nullable()->constrained('schools')->nullOnDelete()->comment('សាលា ឬសាកលវិទ្យាល័យដែលមានម៉ោងសិក្សានេះ');
          
            $table->enum('slot_type', ['official', 'short_course', 'mixed'])->default('mixed')->comment('ប្រភេទម៉ោងសិក្សា: official=វគ្គផ្លូវការ, short_course=វគ្គខ្លី, mixed=ប្រើសម្រាប់ទាំងពីរ');
          
            $table->string('label')->comment('ឧ. Session 1, Period 1, Slot A');
            $table->time('session_time_start')->comment('ម៉ោងចាប់ផ្តើម ឧ. 07:30');
            $table->time('session_time_end')->comment('ម៉ោងបញ្ចប់ ឧ. 09:00');
            $table->enum('session_day', ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'])->comment('ថ្ងៃសិក្សា ឧ. ចន្ទ, អង្គារ, ពុធ...');
            $table->boolean('is_active')->default(true)->comment('សកម្ម ឬមិនប្រើទៀត');
            $table->timestamps();
        });

        //ម៉ោងដែលគ្រូអាចបង្រៀនបាន
        Schema::create('teacher_teaching_time', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->constrained()->onDelete('cascade');
            $table->foreignId('time_slot_id')->constrained('time_slots')->onDelete('cascade');
            $table->string('note')->nullable();
            $table->timestamps();
        });



        //កាវិភាគ

        Schema::create('timetables', function (Blueprint $table) {
            $table->id()->comment('លេខសម្គាល់តារាងម៉ោងសិក្សា (Primary Key)');
            $table->foreignId('major_id')->nullable()->constrained('majors')->nullOnDelete()->comment('ជំនាញសិក្សា (Major) ឧ. Computer Science, Accounting');
            $table->foreignId('major_degree_level_id')->constrained('major_degree_levels')->onDelete('cascade')->comment('ជំនាញ និងសញ្ញាបត្រដែលតម្លៃនេះប្រើប្រាស់');

            $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete()->comment('ឆ្នាំសិក្សា ឧ. 2024-2025');
            $table->foreignId('time_slots_id')->nullable()->constrained('time_slots')->nullOnDelete()->comment('time_slots');
            $table->foreignId('room_id')->nullable()->constrained('rooms')->nullOnDelete()->comment('បន្ទប់សិក្សា');
            $table->foreignId('shift_id')->nullable()->constrained('study_shifts')->nullOnDelete()->comment('វេនសិក្សា ឧ. ព្រឹក / ល្ងាច / យប់');


            $table->foreignId('subject_id')->nullable()->constrained('subjects')->nullOnDelete()->comment('មុខវិជ្ជា (Subject)');

            $table->foreignId('teacher_id')->nullable()->constrained('teachers')->nullOnDelete()->comment('គ្រូដែលបង្រៀនម៉ោងនេះ');
            $table->foreignId('semester_id')->nullable()->constrained('semesters')->nullOnDelete()->comment('ឧ. Semester 1, Term 2 ឬ ឆមាសទី១');
            $table->unsignedBigInteger('batch')->nullable()->comment('Batch number 1,2,3');
            // add

            $table->enum('year_level', ['1', '2', '3', '4'])->nullable()->comment('ឆ្នាំសិក្សា (ឆ្នាំទី១,២,៣...)');
            $table->foreignId('generation_id')->nullable()->constrained('academic_years')->nullOnDelete()->comment('ជំនាន់សិក្សា (ឧ. ជំនាន់ទី១៦)');

            $table->timestamps();
        });




        //កាជូនដំណឹង

        Schema::create('announcements', function (Blueprint $table) {
            $table->id();

            $table->string('title')->comment('ចំណងជើងដំណឹង');
            $table->text('content')->comment('ខ្លឹមសារដំណឹង');

            $table->string('image')->nullable()
                ->comment('រូបភាពដំណឹង (path ឬ filename)');

            $table->enum('type', ['global', 'group'])->default('global')->comment('global=សិស្សទាំងអស់, group=ក្រុមជាក់លាក់');
            $table->date('publish_date')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // បិទ FK check មុននឹងលុបតារាង
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('time_slots');
        Schema::dropIfExists('timetables');
        Schema::dropIfExists('timetable_sessions');

        Schema::enableForeignKeyConstraints();

    }
};
