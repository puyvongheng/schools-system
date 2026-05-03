<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    public function up(): void
    {
        // 1. Ensure score_types has weight
        Schema::table('score_types', function (Blueprint $table) {
            if (!Schema::hasColumn('score_types', 'weight')) {
                $table->decimal('weight', 5, 2)->default(0)->after('max_score')->comment('ភាគរយ %');
            }
        });

        // 2. Ensure score_academic_rules has academic_year_id
        Schema::table('score_academic_rules', function (Blueprint $table) {
            if (!Schema::hasColumn('score_academic_rules', 'academic_year_id')) {
                $table->foreignId('academic_year_id')->nullable()->after('id')->constrained('academic_years')->cascadeOnDelete();
            }
        });

        // 3. Create score_periods if missing
        if (!Schema::hasTable('score_periods')) {
            Schema::create('score_periods', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->enum('type', ['monthly', 'semester', 'yearly']);
                $table->date('start_date')->nullable();
                $table->date('end_date')->nullable();
                $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        } else {
            Schema::table('score_periods', function (Blueprint $table) {
                if (!Schema::hasColumn('score_periods', 'start_date')) {
                    $table->date('start_date')->nullable()->after('type');
                }
                if (!Schema::hasColumn('score_periods', 'end_date')) {
                    $table->date('end_date')->nullable()->after('start_date');
                }
            });
        }

        // 4. Update scores table
        Schema::table('scores', function (Blueprint $table) {
            if (!Schema::hasColumn('scores', 'score_period_id')) {
                $table->foreignId('score_period_id')->nullable()->after('subject_id');
            }
            
            // Drop semester_id if it exists
            if (Schema::hasColumn('scores', 'semester_id')) {
                // Try to drop foreign key if it exists (might fail if not named standardly)
                try {
                    $table->dropForeign(['semester_id']);
                } catch (\Exception $e) {}
                $table->dropColumn('semester_id');
            }
        });
        
        // Add unique constraint separately to ensure score_period_id exists first
        Schema::table('scores', function (Blueprint $table) {
            $table->unique(['student_enrollment_id', 'subject_id', 'score_type_id', 'score_period_id'], 'uq_score_record');
        });

        // 5. Create score_summaries if missing
        if (!Schema::hasTable('score_summaries')) {
            Schema::create('score_summaries', function (Blueprint $table) {
                $table->id();
                $table->foreignId('student_enrollment_id')->constrained()->cascadeOnDelete();
                $table->foreignId('score_period_id')->constrained()->cascadeOnDelete();
                $table->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
                $table->decimal('total_score', 8, 2);
                $table->decimal('average', 5, 2);
                $table->decimal('gpa', 3, 2)->nullable();
                $table->integer('rank')->nullable();
                $table->string('grade', 5)->nullable();
                $table->text('teacher_comment')->nullable();
                $table->timestamps();
            });
        } else {
            Schema::table('score_summaries', function (Blueprint $table) {
                if (!Schema::hasColumn('score_summaries', 'subject_id')) {
                    $table->foreignId('subject_id')->nullable()->after('score_period_id')->constrained()->nullOnDelete();
                }
            });
        }

        // 6. Create score_formulas
        if (!Schema::hasTable('score_formulas')) {
            Schema::create('score_formulas', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('formula')->comment('ឧទាហរណ៍: quiz*0.2 + midterm*0.3 + final*0.5');
                $table->text('description')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('score_formulas');
        // We won't drop everything in down to avoid data loss on a "re-run" attempt
    }
};
