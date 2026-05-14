<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('honor_certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
            $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->onDelete('set null');
            $table->foreignId('semester_id')->nullable()->constrained('semesters')->onDelete('set null');
            $table->unsignedTinyInteger('rank')->default(1);
            $table->decimal('avg_score', 6, 2)->nullable();
            $table->decimal('total_score', 8, 2)->nullable();
            $table->decimal('gpa', 4, 2)->nullable();
            $table->string('grade', 3)->nullable();           // A, B+, B …
            $table->string('description')->nullable();         // ល្អប្រសើរ, ល្អ …
            $table->boolean('is_passing')->default(true);
            $table->text('note')->nullable();
            $table->date('issued_date');
            $table->foreignId('issued_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('honor_certificates');
    }
};
