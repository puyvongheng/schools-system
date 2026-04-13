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
        // 1. Master Data Scholarship table
        Schema::create('scholarships', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // e.g., អាហារូបករណ៍និស្សិតឆ្នើម
            $table->decimal('discount_percent', 5, 2)->default(0); // e.g., 50.00, 100.00
            $table->integer('valid_semesters')->default(8); // e.g., 8 semesters
            $table->decimal('min_gpa_required', 3, 2)->nullable(); // e.g., 3.00
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 2. Student Scholarship Claims & Status table
        Schema::create('student_scholarships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
            $table->foreignId('scholarship_id')->constrained('scholarships')->onDelete('cascade');
            
            $table->string('claim_document_url')->nullable(); // Uploaded document
            
            // Status: Pending, Active, Revoked, Expired
            $table->enum('status', ['pending', 'active', 'revoked', 'expired'])->default('pending');
            
            $table->foreignId('verified_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('verified_at')->nullable();
            
            $table->text('remark')->nullable(); // e.g., "ដកហូតដោយសារ GPA ធ្លាក់សល់ 2.5"
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_scholarships');
        Schema::dropIfExists('scholarships');
    }
};
