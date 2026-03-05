<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration
{

    public function up(): void
    {
        Schema::create('score_types', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment(' ឧទាហរណ៍: Midterm, Final, Quiz (15)Attendance');
            $table->decimal('max_score', 5, 2)->default(100)->comment('ពិន្ទុអតិបរមា សម្រាប់ប្រភេទនេះ');
            $table->decimal('weight', 5, 2)->default(0)->comment('ភាគរយទំងន់ពិន្ទុ (weight) សម្រាប់គណនារង្វាស់សរុប');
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
            $table->string('grade')->comment('និទ្ទេស: A, B, C, D, E, F');
            // ចន្លោះពិន្ទុ
            $table->decimal('min_score', 5, 2)->comment('ពិន្ទុទាបបំផុត ឧ. 90');
            $table->decimal('max_score', 5, 2)->comment('ពិន្ទុខ្ពស់បំផុត ឧ. 100');
            // សម្រាប់គណនា GPA (Grade Point Average)
            $table->decimal('grade_point', 3, 2)->default(0)->comment('ទម្ងន់ពិន្ទុ ឧ. A=4.0, B=3.5');
            $table->string('description')->nullable()->comment('ការពិពណ៌នា: ល្អណាស់, ល្អបង្គួរ...');
            $table->boolean('is_passing')->default(true)->comment('បញ្ជាក់ថាជាប់ ឬធ្លាក់');
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            // ការពារកុំឱ្យមានការកំណត់ជាន់គ្នាក្នុងឆ្នាំតែមួយ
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
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('score_types');
        Schema::dropIfExists('scores');
        Schema::enableForeignKeyConstraints();
    }
};
