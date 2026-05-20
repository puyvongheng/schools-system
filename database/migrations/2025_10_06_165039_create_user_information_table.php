<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
    public function up(): void
    {

        Schema::create('user_information', function (Blueprint $table) {
            $table->id();
            $table->string('first_name', 200)->nullable()->comment('ឈ្មោះ ដើមខ្មែរ');
            $table->string('last_name', 200)->nullable()->comment('នាម ខ្មែរ');
            $table->string('latin_first_name', 200)->nullable()->comment('ឈ្មោះ ដើមឡាតាំង');
            $table->string('latin_last_name', 200)->nullable()->comment('នាម ឡាតាំង');
            $table->enum('gender', ['male', 'female', 'other'])->nullable()->comment('ភេទ');
            $table->date('dob')->nullable()->comment('ថ្ងៃ ខែ ឆ្នាំកំណើត');
            $table->string('profession', 100)->nullable()->comment('មុខរបរ');
            $table->string('phone', 12)->nullable()->comment('ទូរស័ព្ទ');
            $table->string('avatar')->nullable()->comment('ប្រវត្តិរូប');
            $table->foreignId('mom_user_information_id')->nullable()->constrained('user_information')->nullOnDelete();
            $table->foreignId('dad_user_information_id')->nullable()->constrained('user_information')->nullOnDelete();

            $table->foreignId('birth_address_id')->nullable()->constrained('addresses')->nullOnDelete()->comment('អាសយដ្ឋានកំណើត');
            $table->foreignId('current_address_id')->nullable()->constrained('addresses')->nullOnDelete()->comment('អាសយដ្ឋានបច្ចុប្បន្ន');

            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete()->after('id')->comment('អត្តសញ្ញាណអ្នកប្រើប្រាស់');
            $table->unique('user_id');
            $table->timestamps();
        });

        Schema::create('academic_years', function (Blueprint $table) {
            $table->id();
            $table->string('name', 200)->comment('ឆ្នាំសិក្សា e.g., 2025-2026');
            $table->integer('generations')->comment('ជំនាន់ e.g., 16, 17');
            $table->date('start_date')->nullable()->comment('ថ្ងៃ ខែ ឆ្នាំចាប់ផ្ដើម');
            $table->date('end_date')->nullable()->comment('ថ្ងៃ ខែ ឆ្នាំបញ្ចប់');
            $table->boolean('status')->default(true)->comment('ស្ថានភាព ');
            $table->softDeletes();
            $table->timestamps();
        });
        Schema::create('academic_semesters', function (Blueprint $table) {
            $table->id();
            $table->integer('name', 1)->comment('ឈ្មោះឆមាស (ប្ដូរទៅជាលេខ)');
            $table->foreignId('academic_year_id')->constrained('academic_years')->onDelete('cascade')->comment('ឆ្នាំសិក្សា');
            $table->date('start_date')->nullable()->comment('ថ្ងៃ ខែ ឆ្នាំចាប់ផ្ដើម');
            $table->date('end_date')->nullable()->comment('ថ្ងៃ ខែ ឆ្នាំបញ្ចប់');
            $table->boolean('status')->default(true)->comment('ស្ថានភាព');
            $table->softDeletes();
            $table->timestamps();

        });

        Schema::create('academic_study_shifts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 30)->comment('ឈ្មោះវេនជាភាសាខ្មែរ ឧ. ចន្ទ-សុក្រ / សៅ-អាទិត្យ');
            $table->time('start_time')->nullable()->comment('ម៉ោងចាប់ផ្ដើម');
            $table->time('end_time')->nullable()->comment('ម៉ោងបញ្ចប់');
            $table->timestamps();
        });



        Schema::create('faculties', function (Blueprint $table) {
            $table->id();
            $table->string('name', 200)->unique()->comment('ឈ្មោះមហាវិទ្យាល័យ');
            $table->timestamps();
            $table->softDeletes();

        });
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('name', 200)->unique()->comment('ឈ្មោះនាយកដ្ឋាន');
            $table->foreignId('faculty_id')->constrained('faculties')->onDelete('cascade')->comment('មហាវិទ្យាល័យ');
            $table->timestamps();
        });
        Schema::create('majors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained('departments')->onDelete('cascade')->comment('នាយកដ្ឋាន');
            $table->string('name', 200)->comment('ឈ្មោះជំនាញ ឧ. Computer Science, Accounting, English Literature');
            $table->string('code', 200)->nullable()->comment('កូដជំនាញ ឧ. CS, ACC, ENG');
            $table->timestamps();
        });
        Schema::create('degree_levels', function (Blueprint $table) {
            $table->id();
            $table->string('name', 200)->comment('ឈ្មោះសញ្ញាបត្រ ឧ. Associate, Bachelor, Master, PhD');
            $table->string('code', 200)->nullable()->comment('កូដសញ្ញាបត្រ ឧ. ASC, BSC, MSC, PHD');
            $table->integer('duration_years')->default(4)->comment('រយៈពេលសិក្សា (4ឆ្នាំ)');
            $table->timestamps();
        });
        Schema::create('major_degree_levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('major_id')->constrained('majors')->onDelete('cascade')->comment('ជំនាញសិក្សា');
            $table->foreignId('degree_level_id')->constrained('degree_levels')->onDelete('cascade')->comment('សញ្ញាបត្រ');
            $table->decimal('tuition_fee', 12, 2)->default(0)->comment('តម្លៃសិក្សា សម្រាប់សញ្ញាបត្រនេះ');
            $table->integer('duration_years')->nullable()->comment('រយៈពេលសិក្សា (ប្តូរបានតាមសញ្ញាបត្រ)');
            $table->boolean('is_active')->default(true)->comment('សកម្ម ឬមិនប្រើទៀត');
            $table->timestamps();
        });
        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->string('code', 200)->nullable();
            $table->string('name', 200)->comment('"Math", "Physics"');
            $table->foreignId('faculty_id')->constrained('faculties')->onDelete('cascade')->comment('មហាវិទ្យាល័យ');
            $table->integer('credit')->default(3)->comment('ចំនួនគ្រឿងវិស្ស័យ (credits)');
            $table->decimal('tuition_per_credit', 8, 2)->default(0)->comment('តម្លៃសិក្សា ក្នុងមួយគ្រឿងវិស្ស័យ');
            $table->timestamps();
        });

        Schema::create('tuition_fees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('major_id')->constrained('majors')->onDelete('cascade')->comment('ជំនាញសិក្សា');
            $table->foreignId('degree_level_id')->nullable()->constrained('degree_levels')->onDelete('cascade')->comment('កម្រិតសិក្សា');
            $table->foreignId('academic_year_id')->constrained('academic_years')->onDelete('cascade')->comment('ឆ្នាំសិក្សា');
            $table->integer('year_level')->comment('ឆ្នាំទី (1, 2, 3, 4, ...)');
            $table->decimal('fee_amount', 12, 2)->comment('តម្លៃសិក្សាគោល');
            $table->text('description')->nullable()->comment('ការពិពណ៌នាបន្ថែម');
            $table->boolean('is_active')->default(true)->comment('ស្ថានភាព');
            $table->timestamps();
            // Unique constraint to prevent duplicate fee settings for the same major, level, year, and academic year
            $table->unique(['major_id', 'degree_level_id', 'academic_year_id', 'year_level'], 'tuition_fees_unique_constraint');
        });
        Schema::table('curriculum_subjects', function (Blueprint $table) {
            $table->foreignId('teacher_id')->nullable()->constrained('teachers')->onDelete('set null');
            $table->integer('credit')->default(0);
            $table->integer('hours')->default(0);
            $table->integer('sessions')->default(0);
        });


    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('subjects');
        Schema::dropIfExists('major_pricings');
        Schema::dropIfExists('major_degree_levels');
        Schema::dropIfExists('degree_levels');
        Schema::dropIfExists('majors');
        Schema::dropIfExists('departments');
        Schema::dropIfExists('faculties');
        Schema::dropIfExists('academic_semesters');
        Schema::dropIfExists('academic_years');
        Schema::dropIfExists('timetables_rooms');
        Schema::dropIfExists('user_information');
        Schema::enableForeignKeyConstraints();

    }
};
