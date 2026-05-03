<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {

    public function up(): void
    {
        Schema::create('score_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->comment(' ឧទាហរណ៍: Midterm, Final, Quiz (15)Attendance');
            $table->decimal('max_score', 5, 2)->default(100)->comment('ពិន្ទុអតិបរមា សម្រាប់ប្រភេទនេះ');
            $table->decimal('min_score', 8, 2)->default(0)->after('max_score');
            $table->timestamps();
        });

        Schema::create('score_academic_rules', function (Blueprint $table) {
            $table->id();
            $table->decimal('min_passing_score', 5, 2)->default(50.00); // ៥០ ទើបជាប់
            $table->integer('max_absence_percent')->default(25); // អវត្តមានលើស ២៥% គឺធ្លាក់
            $table->timestamps();
        });


        Schema::create('score_grade_settings', function (Blueprint $table) {
            $table->id();
            $table->string('grade', 10)->comment('និទ្ទេស: A, B, C, D, E, F');
            $table->decimal('min_score', 5, 2)->comment('ពិន្ទុទាបបំផុត ឧ. 90');
            $table->decimal('max_score', 5, 2)->comment('ពិន្ទុខ្ពស់បំផុត ឧ. 100');
            $table->decimal('grade_point', 3, 2)->default(0)->comment('ទម្ងន់ពិន្ទុ ឧ. A=4.0, B=3.5');
            $table->string('description')->nullable()->comment('ការពិពណ៌នា: ល្អណាស់, ល្អបង្គួរ...');
            $table->boolean('is_passing')->default(true)->comment('បញ្ជាក់ថាជាប់ ឬធ្លាក់');
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->unique(['academic_year_id', 'grade'], 'uq_year_grade');
            $table->timestamps();
        });


        Schema::create('scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_enrollment_id')->constrained('student_enrollments')->cascadeOnDelete();
            $table->foreignId('semester_id')->nullable()->constrained('semesters')->nullOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignId('score_type_id')->constrained()->cascadeOnDelete();
            $table->decimal('score', 5, 2)->nullable();
            $table->boolean('is_retake')->default(false);
            $table->unsignedTinyInteger('retake_attempt')->default(1);
            $table->foreignId('replaced_score_id')->nullable()->constrained('scores')->nullOnDelete();
            $table->foreignId('teacher_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by_id')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();
        });



        // Table នេះជួយកំណត់ថាពិន្ទុដែលបញ្ចូលនោះ ជាពិន្ទុសម្រាប់ខែណា ឬឆមាសណា។

        Schema::create('score_periods', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // ឧ: "តុលា", "វិច្ឆិកា", "ឆមាសទី១", "ប្រចាំឆ្នាំ"
            $table->enum('type', ['monthly', 'semester', 'yearly']);
            $table->foreignId('academic_year_id')->constrained();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });


        //បន្ថែម score_period_id ដើម្បីដឹងថាពិន្ទុមុខវិជ្ជានេះ ជារបស់ខែណា។
        Schema::table('scores', function (Blueprint $table) {
            $table->foreignId('score_period_id')->after('subject_id')->constrained();
            // លុប semester_id ចេញព្រោះយើងប្រើ score_period_id ជំនួស (Flexible ជាង)
        });

        //Table នេះសំខាន់បំផុតសម្រាប់ "បូកសរុប"។ វានឹងផ្ទុកលទ្ធផលចុងក្រោយដែលបានបូកតាម Formula។
        Schema::create('score_summaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_enrollment_id')->constrained();
            $table->foreignId('score_period_id')->constrained();
            $table->decimal('total_score', 8, 2);   // ពិន្ទុបូករួម
            $table->decimal('average', 5, 2);       // មធ្យមភាគ (ខ្មែរប្រើអាហ្នឹង)
            $table->decimal('gpa', 3, 2)->nullable(); // សម្រាប់សាកលវិទ្យាល័យ
            $table->integer('rank')->nullable();    // ចំណាត់ថ្នាក់
            $table->string('grade', 5)->nullable();  // និទ្ទេស (A, B, C...)
            $table->text('teacher_comment')->nullable();
            $table->timestamps();
        });


    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('score_types');
        Schema::dropIfExists('scores');
        Schema::enableForeignKeyConstraints();
    }
};
