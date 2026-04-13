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

            $table->foreignId('teacher_id')->nullable()->after('student_id')->constrained('teachers')->nullOnDelete()->comment('Target teacher for specific session leave');
            $table->foreignId('subject_id')->nullable()->after('teacher_id')->constrained('subjects')->nullOnDelete()->comment('Target subject for specific session leave');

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


    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_leave_requests');
    }
};
