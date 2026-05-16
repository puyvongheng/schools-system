<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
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


        // 3. Evaluation Criteria
        Schema::create('evaluation_criteria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained('evaluation_categories')->onDelete('set null');
            $table->string('code')->unique();
            $table->text('question');
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 4. Evaluation Forms
        Schema::create('evaluation_forms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained('evaluation_categories')->onDelete('set null');
            $table->foreignId('subject_id')->nullable()->constrained('subjects')->onDelete('set null');
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description')->nullable();

            // Academic Context
            $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete();
            $table->foreignId('semester_id')->nullable()->constrained('semesters')->nullOnDelete();
            $table->foreignId('major_degree_level_id')->nullable()->constrained('major_degree_levels')->nullOnDelete();
            $table->foreignId('study_shift_id')->nullable()->constrained('study_shifts')->nullOnDelete();
            $table->integer('year_level')->nullable();
            $table->unsignedBigInteger('generations_id')->nullable();

            $table->boolean('is_active')->default(true);
            $table->boolean('requires_login')->default(false);
            $table->integer('response_limit')->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->json('settings')->nullable();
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
            $table->foreignId('form_id')->nullable()->constrained('evaluation_forms')->nullOnDelete();
            $table->foreignId('teacher_id')->constrained('teachers')->onDelete('cascade');
            $table->foreignId('student_id')->nullable()->constrained('students')->onDelete('cascade');
            $table->string('hashed_student_token')->nullable()->unique();
            $table->string('participant_token')->nullable()->index();
            $table->string('anonymous_token', 64)->nullable()->unique();
            $table->string('ip_address')->nullable();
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
            $table->string('ip_address')->nullable();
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
