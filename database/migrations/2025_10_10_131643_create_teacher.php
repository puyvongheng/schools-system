<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 100)->unique()->nullable()->comment('លេខសម្គាល់គ្រូ');
            $table->foreignId('user_information_id')->unique()->constrained('user_information')->onDelete('cascade')->comment('អត្តសញ្ញាណអ្នកប្រើប្រាស់');
            $table->enum('position', ['teacher', 'principal', 'head_of_department', 'vice_principal'])->default('teacher')->comment('តួនាទី');
            $table->unsignedBigInteger('departments_id')->nullable()->after('user_information_id');

            $table->timestamps();
        });
        Schema::create('teacher_subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subject_id')->constrained('subjects')->onDelete('cascade');
            $table->foreignId('teacher_id')->constrained('teachers')->onDelete('cascade');
            $table->timestamps();
        });

        Schema::create('teacher_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->constrained('teachers')->onDelete('cascade');
            $table->foreignId('subject_id')->constrained('subjects')->onDelete('cascade');

            $table->foreignId('major_degree_level_id')->nullable()->constrained('major_degree_levels')->nullOnDelete();
            $table->foreignId('shift_id')->nullable()->constrained('academic_study_shifts')->nullOnDelete();

            // Academic context (cached for PDF/Report consistency)
            $table->foreignId('major_id')->nullable()->constrained('majors')->onDelete('set null');
            $table->foreignId('semester_id')->nullable()->constrained('academic_semesters')->onDelete('set null');
            $table->integer('year_level')->nullable();
            $table->integer('generation_id')->nullable();

            $table->date('attendance_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->integer('duration_minutes'); // Processed from start/end

            $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete();
            $table->text('lesson_content')->nullable();
            $table->string('teaching_type')->default('in-class'); // in-class, online
            $table->string('status')->default('pending'); // pending, approved, rejected
            $table->text('remarks')->nullable();
            $table->timestamps();
        });

        Schema::table('curriculum_subjects', function (Blueprint $table) {
            $table->foreignId('teacher_id')->nullable()->constrained('teachers')->onDelete('set null');
            $table->integer('credit')->default(0);
            $table->integer('hours')->default(0);
            $table->integer('sessions')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher');
    }
};
