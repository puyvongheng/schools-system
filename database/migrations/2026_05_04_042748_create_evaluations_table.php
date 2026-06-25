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
        // 1. Evaluation Categories
        Schema::create('evaluation_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 3. Evaluation Criteria       កមម្រងសំណុរ
        Schema::create('evaluation_criteria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')
                ->constrained('evaluation_categories')
                ->cascadeOnDelete();

            $table->string('code')->unique();
            $table->text('question');
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('evaluation_forms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')
                ->constrained('evaluation_categories')
                ->cascadeOnDelete();

            $table->string('title');

            $table->foreignId('academic_year_id')
                ->constrained('academic_years')
                ->cascadeOnDelete();

            $table->foreignId('semester_id')
                ->constrained('academic_semesters')
                ->cascadeOnDelete();

            $table->foreignId('major_degree_level_id')
                ->constrained('major_degree_levels')
                ->cascadeOnDelete();

            $table->foreignId('study_shift_id')
                ->constrained('academic_study_shifts')
                ->cascadeOnDelete();

            $table->integer('year_level');

            $table->foreignId('generations_id')
                ->nullable()
                ->constrained('academic_years')
                ->nullOnDelete();

            $table->boolean('is_active')->default(true);
            $table->boolean('requires_login')->default(false);
            $table->integer('response_limit')->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->timestamps();
        });

        // 5. Evaluation Form Criteria (Pivot)
        Schema::create('evaluation_form_criteria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('form_id')->constrained('evaluation_forms')->onDelete('cascade');
            $table->foreignId('criteria_id')->constrained('evaluation_criteria')->onDelete('cascade');
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        // 6. Evaluation Form Teachers (Pivot)
        Schema::create('evaluation_form_teachers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('form_id')->constrained('evaluation_forms')->onDelete('cascade');
            $table->foreignId('teacher_id')->constrained('teachers')->onDelete('cascade');
            $table->foreignId('subject_id')->nullable()->constrained('subjects')->onDelete('set null');
            $table->timestamps();
        });

        // 7. Evaluations (Submissions)
        Schema::create('evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('form_id')->nullable()->constrained('evaluation_forms')->onDelete('cascade');
            $table->foreignId('teacher_id')->constrained('teachers')->onDelete('cascade');
            $table->string('hashed_student_token')->nullable()->unique();
            $table->text('good_points')->nullable();
            $table->text('improvements')->nullable();
            $table->timestamps();
        });
        // 8. Evaluation Scores
        Schema::create('evaluation_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluation_id')->constrained('evaluations')->onDelete('cascade');
            $table->foreignId('criteria_id')->constrained('evaluation_criteria')->onDelete('cascade');
            $table->integer('score');
            $table->timestamps();
        });

        // 9. Evaluation Reports (Feedback/Grievance)
        Schema::create('evaluation_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->string('title');
            $table->text('description');
            $table->string('category')->default('general');
            $table->string('priority')->default('medium');
            $table->string('status')->default('pending');
            $table->text('resolution_note')->nullable();
            $table->string('hashed_user_token')->nullable()->unique();
            $table->timestamps();
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('evaluation_reports');
        Schema::dropIfExists('evaluation_scores');
        Schema::dropIfExists('evaluations');
        Schema::dropIfExists('evaluation_form_teachers');
        Schema::dropIfExists('evaluation_form_criteria');
        Schema::dropIfExists('evaluation_forms');
        Schema::dropIfExists('evaluation_criteria');
        Schema::dropIfExists('evaluation_categories');
    }
};
