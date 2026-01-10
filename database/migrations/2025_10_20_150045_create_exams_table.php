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
        //ពិន្ួក
        if (!Schema::hasTable('score_types')) {
            Schema::create('score_types', function (Blueprint $table) {
                $table->id();
                $table->string('name')->comment(' ឧទាហរណ៍: Midterm, Final, Quiz (15)Attendance');
                $table->decimal('max_score', 5, 2)->default(100)->comment('ពិន្ទុអតិបរមា សម្រាប់ប្រភេទនេះ');
                $table->decimal('weight', 5, 2)->default(0)->comment('ភាគរយទំងន់ពិន្ទុ (weight) សម្រាប់គណនារង្វាស់សរុប');
                $table->foreignId('school_id')->nullable()->constrained('schools')->nullOnDelete()->comment('សាលាដែលប្រើប្រភេទពិន្ទុនេះ');
                $table->timestamps();
            });
        }



        if (!Schema::hasTable('scores')) {
            Schema::create('scores', function (Blueprint $table) {
                $table->id();
                $table->foreignId('student_enrollment_id')->constrained('student_enrollments')->cascadeOnDelete();
                $table->foreignId('semester_id')->nullable()->constrained('semesters')->nullOnDelete();
                $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
                $table->foreignId('score_type_id')->constrained()->cascadeOnDelete();
                $table->decimal('score', 5, 2)->nullable();
                // retake logic
                $table->boolean('is_retake')->default(false);
                $table->unsignedTinyInteger('retake_attempt')->default(1);
                $table->foreignId('replaced_score_id')->nullable()->constrained('scores')->nullOnDelete();
                // audit
                $table->foreignId('teacher_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('created_by_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // បិទ FK check មុននឹងលុបតារាង
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('score_types');
        Schema::dropIfExists('scores');


        Schema::enableForeignKeyConstraints();
    }
};
