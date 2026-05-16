<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Optimized Exam and Score Management System.
     * Consolidates score types, rules, grades, formulas, scores, and summaries.
     * Replaces score_periods with semester_id for streamlined academic tracking.
     */
    public function up(): void
    {
        // 1. Score Types (Midterm, Final, Attendance, etc.)
        Schema::create('score_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->decimal('max_score', 5, 2)->default(100);
            $table->decimal('min_score', 8, 2)->default(0);
            $table->decimal('weight', 5, 2)->default(0)->comment('Percentage %');
            $table->timestamps();
        });


        // 3. Score Grade Settings (A, B, C, D, E, F)
        Schema::create('score_grade_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->string('grade', 10);
            $table->decimal('min_score', 5, 2);
            $table->decimal('max_score', 5, 2);
            $table->decimal('grade_point', 3, 2)->default(0);
            $table->string('description')->nullable();
            $table->boolean('is_passing')->default(true);
            $table->unique(['academic_year_id', 'grade'], 'uq_year_grade');
            $table->timestamps();
        });

        // 5. Scores (Individual student marks)
        Schema::create('scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_enrollment_id')->constrained('student_enrollments')->cascadeOnDelete();
            $table->foreignId('semester_id')->constrained('semesters')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignId('score_type_id')->constrained()->cascadeOnDelete();
            $table->decimal('score', 5, 2)->nullable();
            $table->boolean('is_retake')->default(false);
            $table->unsignedTinyInteger('retake_attempt')->default(1);
            $table->foreignId('replaced_score_id')->nullable()->constrained('scores')->nullOnDelete();
            $table->foreignId('teacher_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['student_enrollment_id', 'subject_id', 'score_type_id', 'semester_id'], 'uq_score_record');
        });

        // 6. Score Summaries (Final results per semester/subject)
        Schema::create('score_summaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_enrollment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('semester_id')->constrained('semesters')->cascadeOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('total_score', 8, 2)->nullable();
            $table->decimal('average', 5, 2)->nullable();
            $table->decimal('gpa', 3, 2)->nullable();
            $table->integer('rank')->nullable();
            $table->string('grade', 5)->nullable();
            $table->text('teacher_comment')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('score_summaries');
        Schema::dropIfExists('scores');
        Schema::dropIfExists('score_grade_settings');
        Schema::dropIfExists('score_types');
        Schema::enableForeignKeyConstraints();
    }
};
