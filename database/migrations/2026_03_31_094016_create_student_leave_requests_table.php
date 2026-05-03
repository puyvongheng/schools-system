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
        Schema::create('student_leave_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->onDelete('cascade');

            $table->foreignId('teacher_id')->nullable()->constrained('teachers')->nullOnDelete()->comment('Target teacher for specific session leave');
            $table->foreignId('subject_id')->nullable()->constrained('subjects')->nullOnDelete()->comment('Target subject for specific session leave');

            // Adding academic context for clarity
            $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete();
            $table->foreignId('semester_id')->nullable()->constrained('semesters')->nullOnDelete();
            $table->string('leave_type')->default('personal')->comment('sick, personal, emergency');
            $table->date('start_date');
            $table->date('end_date');
            $table->text('reason');
            $table->decimal('total_days', 4, 1)->default(1.0);
            $table->enum('status', ['pending', 'approved', 'rejected', 'cancelled'])->default('pending');
            $table->string('attachment')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('leave_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('leave_request_id')->constrained('student_leave_requests')->onDelete('cascade');
            $table->foreignId('approver_id')->constrained('users')->comment('user who approved/rejected the request');
            $table->enum('status', ['approved', 'rejected', 'more_info_needed']);
            $table->text('comment')->nullable();
            $table->boolean('is_final')->default(true)->comment('if multi-step approval, marks final step');
            $table->timestamps();
        });

        Schema::create('teacher_leave_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->constrained('teachers')->onDelete('cascade');
            $table->string('leave_type')->comment('sick, personal, etc');
            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('total_days', 8, 1);
            $table->text('reason');
            $table->string('attachment')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('teacher_leave_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('leave_request_id')->constrained('teacher_leave_requests')->onDelete('cascade');
            $table->foreignId('approver_id')->constrained('users')->onDelete('cascade');
            $table->enum('status', ['approved', 'rejected', 'more_info_needed']);
            $table->text('comment')->nullable();
            $table->boolean('is_final')->default(true);
            $table->timestamps();
        });


    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('teacher_leave_approvals');
        Schema::dropIfExists('teacher_leave_requests');
        Schema::dropIfExists('leave_approvals');
        Schema::dropIfExists('student_leave_requests');
    }
};
