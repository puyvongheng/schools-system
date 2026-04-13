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
        Schema::create('leave_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('leave_request_id')->constrained('student_leave_requests')->onDelete('cascade');
            // Can be teacher_id or user_id for more flexibility (head of dept, admin etc)
            $table->foreignId('approver_id')->constrained('users')->comment('user who approved/rejected the request');

            $table->enum('status', ['approved', 'rejected', 'more_info_needed']);
            $table->text('comment')->nullable();

            $table->boolean('is_final')->default(true)->comment('if multi-step approval, marks final step');
            $table->timestamps();
        });


    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('leave_approvals');
    }
};
