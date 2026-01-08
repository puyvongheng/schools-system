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
        //ពិន្ួក
        if (!Schema::hasTable('score_types')) {
            Schema::create('score_types', function (Blueprint $table) {
                $table->id();
                $table->string('name')->comment(' ឧទាហរណ៍: Midterm, Final, Quiz (15)Attendance');
                $table->decimal('max_score', 5, 2)->default(100)->comment('ពិន្ទុអតិបរមា សម្រាប់ប្រភេទនេះ');
                $table->decimal('weight', 5, 2)->default(0)->comment('ភាគរយទំងន់ពិន្ទុ (weight) សម្រាប់គណនារង្វាស់សរុប');
                $table->foreignId('school_id')->nullable()->constrained('schools')->nullOnDelete()->comment('សាលាដែលប្រើប្រភេទពិន្ទុនេះ');
                $table->timestamps();
            });
        }

// ឧទាហរណ៍:
// វត្តមាន (Attendance): weight = 10%
// កិច្ចការផ្ទះ (Homework): weight = 20%
// ប្រឡងពាក់កណ្តាលឆមាស (Midterm): weight = 30%
// ប្រឡងបញ្ចប់ (Final): weight = 40%


        if (!Schema::hasTable('exams')) {
            Schema::create('exams', function (Blueprint $table) {
                $table->id(); // Primary Key
                // ភ្ជាប់ទៅសាលា
                $table->string('name')->comment('ឈ្មោះប្រឡង  លើកទី១ ២០២២');
                $table->foreignId('school_id')->nullable()->constrained('schools')->nullOnDelete()->comment('សាលាដែលរៀបចំប្រឡង');
                $table->foreignId('semester_id')->constrained('semesters')->nullOnDelete()->onDelete('cascade');
                $table->foreignId('term_id')->nullable()->constrained('terms')->nullOnDelete()->comment('សម័យប្រឡង ឧ. Semester 1');
                $table->foreignId('major_id')->nullable()->constrained('majors')->nullOnDelete()->comment('ជំនាញដែលធ្វើប្រឡង');


                $table->foreignId('subject_id')->nullable()->constrained('subjects')->nullOnDelete()->comment('ប្រធានសិក្សា ឬមុខវិជ្ជា');
                $table->foreignId('teacher_id')->nullable()->constrained('teachers')->nullOnDelete()->comment('គ្រូដែលរៀបចំប្រឡង');

                $table->unsignedTinyInteger('year_level')->comment('ឆ្នាំទី ១, ២, ៣, ៤');
                $table->foreignId('generation_id')->constrained('generations');
                $table->foreignId('study_shift_id')->constrained('study_shifts'); // វេនសិក្សា
                $table->date('exam_date')->nullable()->comment('ថ្ងៃប្រឡង');
                $table->time('start_time')->nullable()->comment('ពេលចាប់ផ្តើមប្រឡង');
                $table->time('end_time')->nullable()->comment('ពេលបញ្ចប់ប្រឡង');
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete()->comment('អ្នកបង្កើតប្រឡង');
                $table->timestamps();
            });
        }




        if (!Schema::hasTable('scores')) {
            Schema::create('scores', function (Blueprint $table) {
                $table->id();


                $table->foreignId('exam_id')->nullable()->constrained('exams')->onDelete('set null');
                $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
                $table->foreignId('subject_id')->nullable()->constrained('subjects')->nullOnDelete();
                $table->foreignId('score_type_id')->constrained('score_types')->onDelete('cascade')->comment('ប្រភេទពិន្ទុ');
                $table->decimal('score', 5, 2)->nullable()->comment('ពិន្ទុដែលទទួលបាន');
                
                $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete();
                $table->foreignId('semester_id')->nullable()->constrained('semesters')->nullOnDelete();
                $table->foreignId('generation_id')->nullable()->constrained('generations')->nullOnDelete();
                $table->foreignId('study_shift_id')->nullable()->constrained('study_shifts')->nullOnDelete();

                
                // editer
                $table->foreignId('teacher_id')->nullable()->constrained('teachers')->nullOnDelete()->comment('គ្រូដែលបញ្ចូលពិន្ទុ');
                $table->foreignId('created_by_id')->nullable()->constrained('users')->nullOnDelete()->comment('អ្នកបញ្ចូល/អ្នកកែបញ្ចូលពិន្ទុ');


                // សង
                $table->boolean('is_retake')->default(false)->comment('ពិន្ទុសង (true = re-exam)');
                $table->unsignedInteger('retake_attempt')->default(1)->comment('លើកទី (1 = ដើម, 2 = សងលើកទី១, 3 = លើកទី២...)');
                $table->foreignId('replaced_score_id')->nullable()->constrained('scores')->nullOnDelete()->comment('ភ្ជាប់ទៅពិន្ទុដើមដែលត្រូវសង');
                // sholl and other 
                $table->foreignId('school_id')->nullable()->constrained('schools')->nullOnDelete();
                $table->timestamps();
            });

        }





        // statick not dynamct
        Schema::create('student_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
            $table->foreignId('exam_id')->nullable()->constrained('exams')->nullOnDelete();
            $table->decimal('average_score', 5, 2)->nullable()->comment('ពិន្ទុមធ្យម');
            $table->decimal('gpa', 3, 2)->nullable()->comment('GPA សរុប');
            $table->enum('result', ['pass', 'fail', 'in_progress'])->default('in_progress');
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
        Schema::dropIfExists('score_types');
        Schema::dropIfExists('exams');
        Schema::dropIfExists('student_results');
        Schema::dropIfExists('scores');

        

        Schema::enableForeignKeyConstraints();
    }
};
