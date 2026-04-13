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
        Schema::create('student_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
            $table->foreignId('academic_year_id')->constrained('academic_years')->onDelete('cascade');
            $table->foreignId('major_degree_level_id')->nullable()->constrained('major_degree_levels')->onDelete('set null');
            $table->integer('year_level')->default(1);
            
            // Financial Details (Package)
            $table->decimal('total_fee', 10, 2)->default(0); // Full annual fee
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->decimal('scholarship_percentage', 5, 2)->default(0);
            $table->decimal('final_fee', 10, 2)->default(0); // total - discount - scholarship
            // Payment Logic
            $table->enum('payment_term', ['year', 'semester', 'month', 'manual'])->default('semester');
            $table->string('status')->default('pending'); // pending, active, completed, canceled
            $table->text('remarks')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_registrations');
    }
};
