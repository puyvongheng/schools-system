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
 
        if (!Schema::hasTable('teacher_salaries')) {
            Schema::create('teacher_salaries', function (Blueprint $table) {
                $table->id();
                $table->foreignId('teacher_id')->constrained('teachers')->onDelete('cascade'); // គ្រូ
                $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete(); // ឆ្នាំសិក្សា
                $table->tinyInteger('month'); // ខែ (1-12)
                $table->decimal('base_salary', 12, 2)->default(0); // ប្រាក់គោល
                $table->decimal('bonus', 12, 2)->default(0); // ប្រាក់បន្ថែម
                $table->decimal('deduction', 12, 2)->default(0); // ការកាត់ប្រាក់
                $table->decimal('total_salary', 12, 2)->default(0); // ប្រាក់សរុប
                $table->enum('status', ['pending', 'paid'])->default('pending'); // ស្ថានភាពបង់ប្រាក់
                $table->text('comment')->nullable(); // ព័ត៌មានបន្ថែម
                $table->timestamps();
            });
        }

     

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('teacher_salaries');
    }
};
