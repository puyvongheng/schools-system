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



        //ប្រសិនបើអ្នកចង់តាមដានស្ថានភាពវត្តមានសិស្ស។
        if (!Schema::hasTable('attendances')) {
            Schema::create('attendances', function (Blueprint $table) {
                $table->id();
                $table->foreignId('term_id')->nullable()->constrained('terms')->nullOnDelete(); // ភ្ជាប់ទៅ Term
                $table->foreignId('semester_id')->nullable()->constrained('semesters')->nullOnDelete(); // ប្រសិនបើចាំបាច់
                $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
                $table->date('date');
                $table->enum('status', ['present', 'absent', 'late'])->default('present');
                $table->timestamps();
            });
        }

        Schema::create('student_leaves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
            $table->foreignId('term_id')->nullable()->constrained('terms')->nullOnDelete(); // ប្រសិនបើចាំបាច់
            $table->foreignId('semester_id')->nullable()->constrained('semesters')->nullOnDelete();
            $table->date('start_date'); // ថ្ងៃចាប់ផ្តើមសម្រាក
            $table->date('end_date');   // ថ្ងៃបញ្ចប់សម្រាក
            $table->text('reason')->nullable(); // មូលហេតុសម្រាក
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending'); // ស្ថានភាពអនុញ្ញាត
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete(); // អ្នកអនុញ្ញាត
            $table->timestamps();
        });

        Schema::create('teacher_leaves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->constrained('teachers')->onDelete('cascade');
            $table->date('start_date');
            $table->date('end_date');
            $table->text('reason')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // បិទ FK check មុននឹងលុបតារាង
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('attendances');
        Schema::dropIfExists('student_leaves');
        Schema::dropIfExists('teacher_leaves');
        Schema::enableForeignKeyConstraints();
    }

};
