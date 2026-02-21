<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {



        if (!Schema::hasTable('user_information')) {
            Schema::create('user_information', function (Blueprint $table) {
            $table->id();
            $table->string('first_name')->nullable()->comment('ឈ្មោះ ដើមខ្មែរ');
            $table->string('last_name')->nullable()->comment('នាម ខ្មែរ');
            $table->string('latin_first_name')->nullable()->comment('ឈ្មោះ ដើមឡាតាំង');
            $table->string('latin_last_name')->nullable()->comment('នាម ឡាតាំង');
            $table->enum('gender', ['male', 'female', 'other'])->nullable()->comment('ភេទ');
            $table->date('dob')->nullable()->comment('ថ្ងៃ ខែ ឆ្នាំកំណើត');
            // Job & Contact
            $table->string('profession')->nullable()->comment('មុខរបរ'); 
            $table->string('phone')->nullable()->comment('ទូរស័ព្ទ');      
            $table->string('avatar')->nullable()->comment('ប្រវត្តិរូប'); 
            $table->string('cover')->nullable()->comment('រូបភាពគម្រប'); 
            



            $table->foreignId('mom_user_information_id')
                ->nullable()
                ->constrained('user_information')
                ->nullOnDelete();
            $table->foreignId('dad_user_information_id') ->nullable()
             ->constrained('user_information')  ->nullOnDelete();



            $table->foreignId('birth_address_id')->nullable()->constrained('addresses')->nullOnDelete()->comment('អាសយដ្ឋានកំណើត');
            $table->foreignId('current_address_id')->nullable()->constrained('addresses')->nullOnDelete()->comment('អាសយដ្ឋានបច្ចុប្បន្ន');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete()->after('id')->comment('អត្តសញ្ញាណអ្នកប្រើប្រាស់');
            $table->timestamps();
        });
        }

        if (!Schema::hasTable('teachers')) {
            Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique()->nullable()->comment('លេខសម្គាល់គ្រូ');
            $table->foreignId('user_information_id')->constrained('user_information')->onDelete('cascade')->comment('អត្តសញ្ញាណអ្នកប្រើប្រាស់');
            $table->enum('position', ['teacher', 'principal', 'head_of_department', 'vice_principal'])->default('teacher')->comment('តួនាទី');
            $table->timestamps();
        });
        }


        if (!Schema::hasTable('academic_years')) {
            Schema::create('academic_years', function (Blueprint $table) {
                $table->id();
                $table->string('name')->comment('ឆ្នាំសិក្សា e.g., 2025-2026');
                $table->string('generations')->comment('ជំនាន់ e.g.,16 ,17');
                $table->date('start_date')->nullable()->comment('ថ្ងៃ ខែ ឆ្នាំចាប់ផ្ដើម');
                $table->date('end_date')->nullable()->comment('ថ្ងៃ ខែ ឆ្នាំបញ្ចប់');
                $table->boolean('status')->default(true)->comment('ស្ថានភាព ');
                $table->timestamps();
            });
        }


        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique()->nullable()->comment('លេខសម្គាល់សិស្ស');
            $table->foreignId('user_information_id')->constrained('user_information')->onDelete('cascade')->comment('អត្តសញ្ញាណអ្នកប្រើប្រាស់');
            $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete()->comment('ឆ្នាំសិក្សាដែលតម្លៃនេះប្រើប្រាស់');

            $table->enum('verification_status', ['unverified',  'pending', 'verified', 'rejected',])->default('unverified')->comment('ស្ថានភាពផ្ទៀងផ្ទាត់');
            $table->enum('status', ['active', 'graduated', 'dropped', 'transferred', 'suspended',])->default('active')->comment('ស្ថានភាពសិក្សា');

            $table->timestamps();
        });


        Schema::create('student_educations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('high_school_name')->nullable()->comment('ឈ្មោះវិទ្យាល័យ');
            $table->year('high_school_year')->nullable()->comment('ឆ្នាំសិក្សា');
            $table->string('diploma_no')->nullable()->comment('លេខសញ្ញាបត្រ');
            $table->string('diploma_grade', 2)->nullable()->comment('ចំណាត់ថ្នាក់សញ្ញាបត្រ');
            $table->timestamps();
        });
        

        Schema::create('student_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('identity_card_no')->nullable()->comment('លេខអត្តសញ្ញាណប័ណ្ណ');
            $table->string('identity_card_photo')->nullable()->comment('រូបភាពអត្តសញ្ញាណប័ណ្ណ');
            $table->string('high_school_diploma_image')->nullable()->comment('រូបភាពសញ្ញាបត្រ');
            $table->timestamps();
        });




        Schema::create('semesters', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('ឈ្មោះឆមាស');
            $table->foreignId('academic_year_id')->constrained('academic_years')->onDelete('cascade')->comment('ឆ្នាំសិក្សា');
            $table->date('start_date')->nullable()->comment('ថ្ងៃ ខែ ឆ្នាំចាប់ផ្ដើម');
            $table->date('end_date')->nullable()->comment('ថ្ងៃ ខែ ឆ្នាំបញ្ចប់');
            $table->boolean('status')->default(true)->comment('ស្ថានភាព');

            $table->timestamps();
        });



        // វេនសិក្សា
        Schema::create('study_shifts', function (Blueprint $table) {
            $table->id();
            $table->string('name_kh')->comment('ឈ្មោះវេនជាភាសាខ្មែរ ឧ. ចន្ទ-សុក្រ / សៅ-អាទិត្យ');
            $table->string('name_en')->nullable()->comment('ឈ្មោះវេនជាភាសាអង់គ្លេស ឧ. Monday-Friday / Saturday-Sunday');
            $table->time('start_time')->nullable()->comment('ម៉ោងចាប់ផ្ដើម');
            $table->time('end_time')->nullable()->comment('ម៉ោងបញ្ចប់');
            $table->boolean('is_weekend')->default(false)->comment('ថ្ងៃចុងសប្ដាហ៍');
            $table->timestamps();
        });

        // មហាវិទ្យាល័យ
        Schema::create('faculties', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('ឈ្មោះមហាវិទ្យាល័យ');
            $table->foreignId('education_level_id')->constrained('education_levels')->onDelete('cascade')->comment('កម្រិតសិក្សា');
            $table->timestamps();
        });
        // មហាវិទ្យាល័យ → នាយកដ្ឋាន → 
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('ឈ្មោះនាយកដ្ឋាន');
            $table->foreignId('faculty_id')->constrained('faculties')->onDelete('cascade')->comment('មហាវិទ្យាល័យ');
            $table->timestamps();
        });



        // មហាវិទ្យាល័យ → នាយកដ្ឋាន → ជំនាញ
        Schema::create('majors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained('departments')->onDelete('cascade')->comment('នាយកដ្ឋាន');
            $table->string('name')->comment('ឈ្មោះជំនាញ ឧ. Computer Science, Accounting, English Literature');
            $table->string('code')->nullable()->comment('កូដជំនាញ ឧ. CS, ACC, ENG');
            $table->timestamps();
        });
        

        // សញ្ញាបត្រ
        Schema::create('degree_levels', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('ឈ្មោះសញ្ញាបត្រ ឧ. Associate, Bachelor, Master, PhD');
            $table->string('code')->nullable()->comment('កូដសញ្ញាបត្រ ឧ. ASC, BSC, MSC, PHD');
            $table->integer('duration_years')->default(4)->comment('រយៈពេលសិក្សា (4ឆ្នាំ)');
            $table->timestamps();
        });


        // ជំនាញ + សញ្ញាបត្រ
        Schema::create('major_degree_levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('major_id')->constrained('majors')->onDelete('cascade')->comment('ជំនាញសិក្សា')    ;
            $table->foreignId('degree_level_id')->constrained('degree_levels')->onDelete('cascade') ->comment('សញ្ញាបត្រ');
            $table->decimal('tuition_fee', 12, 2)->default(0)->comment('តម្លៃសិក្សា សម្រាប់សញ្ញាបត្រនេះ');
            $table->integer('duration_years')->nullable()->comment('រយៈពេលសិក្សា (ប្តូរបានតាមសញ្ញាបត្រ)');
            $table->boolean('is_active')->default(true)->comment('សកម្ម ឬមិនប្រើទៀត');
            $table->timestamps();
        });

        // ការកំណត់តម្លៃសិក្សាសម្រាប់ជំនាញ និងឆ្នាំសិក្សា ឆមាស សម្រាប់សិស្សធម្មតា និងអាហារូបករណ៍ និងបញ្ចុះតម្លៃ នៅសម័យចុះឈ្មោះ
        Schema::create('major_pricings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete()->comment('ឆ្នាំសិក្សាដែលតម្លៃនេះប្រើប្រាស់');
            $table->foreignId('major_degree_level_id')->constrained('major_degree_levels')->onDelete('cascade')->comment('ជំនាញ និងសញ្ញាបត្រដែលតម្លៃនេះប្រើប្រាស់');
            $table->decimal('tuition_fee', 12, 2)->default(0)->comment('តម្លៃសិក្សា (per semester or per year)');
            $table->enum('discount_type', ['percent', 'fixed'])->default('percent');
            $table->decimal('discount_value', 8, 2)->default(0);
            $table->boolean('is_active')->default(true)->comment('ប្រើតម្លៃនេះសម្រាប់ឆ្នាំបច្ចុប្បន្ន');
            $table->date('effective_date')->nullable()->comment('ថ្ងៃចាប់ផ្តើមប្រើតម្លៃនេះ');
            $table->date('expiry_date')->nullable()->comment('ថ្ងៃផុតកំណត់ប្រើតម្លៃនេះ');
            $table->integer('max_students')->nullable()->comment('ចំនួនសិស្សអតិបរមាដែលអាចចុះឈ្មោះតម្លៃនេះបាន (null = មិនកំណត់)');
            $table->timestamps();
        });




        // ការត្រាការចុះឈ្មោះសិក្សា 
        Schema::create('student_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->onDelete('cascade')->comment('សិស្សដែលបានចុះឈ្មោះ');
            $table->foreignId('academic_year_id')->constrained('academic_years')->onDelete('cascade')->comment('ឆ្នាំសិក្សា (ឧ. 2024-2025)');
            $table->foreignId('generation_id')->nullable()->constrained('academic_years')->nullOnDelete()->comment('ជំនាន់សិក្សា (ឧ. ជំនាន់ទី១៦)');
            $table->foreignId('major_id')->nullable()->constrained('majors')->nullOnDelete()->comment('ជំនាញសិក្សា (ឧ. Computer Science, Accounting)');
            $table->foreignId('major_pricing_id')->nullable()->constrained('major_pricings')->nullOnDelete()->comment('តម្លៃសិក្សាដែលបានប្រើសម្រាប់ឆ្នាំសិក្សានេះ (សម្រាប់ lock តម្លៃ)');
            $table->foreignId('major_degree_level_id')->constrained('major_degree_levels')->onDelete('cascade')->comment('ជំនាញ និងសញ្ញាបត្រដែលតម្លៃនេះប្រើប្រាស់');
            $table->foreignId('shift_id')->nullable()->constrained('study_shifts')->nullOnDelete()->comment('វេនសិក្សា (ឧ. ចន្ទ-សុក្រ, សៅរ៍-អាទិត្យ)');
            $table->enum('year_level', ['1', '2', '3', '4'])->nullable()->comment('ឆ្នាំសិក្សា (ឆ្នាំទី១,២,៣...)');
            $table->string('level_value')->nullable()->comment('ឈ្មោះថ្នាក់ ឧ. ថ្នាក់ទី១២, ឆ្នាំទី៣, Level A');
            $table->enum('status', ['pending',      'registered',   'active',    'graduated', 'dropped',     'transferred', 'suspended'])->default('pending')->comment(' ស្ថានភាពសិស្ស៖  pending=រង់ចាំចុះឈ្មោះ,  registered=បានចុះឈ្មោះ, active=សិក្សា,   graduated=បញ្ចប់, dropped=បោះបង់,  transferred=ផ្ទេរ,suspended=ព្យួរ');
            $table->timestamps();
        });


        // ការចុះឈ្មោះសិក្សា
        Schema::create('student_registers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->onDelete('cascade')->comment('សិស្សដែលបានចុះឈ្មោះ');
            $table->foreignId('student_enrollment_id') ->nullable() ->constrained('student_enrollments') ->nullOnDelete()->comment('ការចុះឈ្មោះសិក្សា (optional)');
            $table->decimal('tuition_fee', 12, 2)->default(0)->comment('តម្លៃសិក្សាសម្រាប់វគ្គសិក្សានេះ');
            $table->enum('status', ['pending', 'registered',    'ongoing',   'completed', 'dropped', 'failed'  ])->default('pending') ->comment('ស្ថានភាពវគ្គសិក្សា៖ registered=បានចុះឈ្មោះ,ongoing=កំពុងសិក្សា, completed=បញ្ចប់,dropped=បោះបង់,  failed=អនុញ្ញាតបរាជ័យ');
            $table->foreignId('major_pricing_id')->nullable() ->after('student_enrollment_id') ->constrained('major_pricings') ->nullOnDelete()->comment('តម្លៃសិក្សាដែលសិស្សបានជ្រើស');
            $table->timestamps();       
        });



        // មុខវិជ្ជា
        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->string('code')->nullable(); // e.g., "MATH101"
            $table->string('name')->comment('"Math", "Physics"');
            $table->foreignId('major_id')->nullable()->constrained('majors')->nullOnDelete();
            $table->integer('credit')->default(3)->comment('ចំនួនគ្រឿងវិស្ស័យ (credits)');
            $table->decimal('tuition_per_credit', 8, 2)->default(0)->comment('តម្លៃសិក្សា ក្នុងមួយគ្រឿងវិស្ស័យ');
            $table->timestamps();
        });


        // ការកំណត់គ្រូសម្រាប់មុខវិជ្ជា
        Schema::create('subject_teacher', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subject_id')->constrained('subjects')->onDelete('cascade');
            $table->foreignId('teacher_id')->constrained('teachers')->onDelete('cascade');
            $table->timestamps();
        });

                Schema::create('student_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->date('attendance_date');
            $table->enum('status', ['present','absent','late','excused'])->default('present');
            $table->text('remarks')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'subject_id', 'attendance_date'], 'uq_student_subject_date');
        });


        // ការបង់ប្រាក់របស់សិស្ស
        Schema::create('student_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
            $table->foreignId('student_enrollment_id')->nullable()->constrained('student_enrollments')->nullOnDelete()->comment('ការចុះឈ្មោះសិក្សាដែលការបង់ប្រាក់នេះទាក់ទង');
            $table->foreignId('major_id')->nullable()->constrained('majors')->nullOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete();
            $table->foreignId('major_pricing_id')->nullable()->constrained('major_pricings')->nullOnDelete();
            $table->foreignId('student_register_id')->nullable()->constrained('student_registers')->nullOnDelete()->comment('ការចុះវគ្គសិក្សាដែលការបង់ប្រាក់នេះទាក់ទង');

            $table->decimal('amount_due', 12, 2)->default(0)->comment('តម្លៃត្រូវបង់សរុប');
            $table->decimal('amount_paid', 12, 2)->default(0)->comment('ប្រាក់បានបង់'); 
            $table->decimal('balance', 12, 2)->default(0)->comment('ប្រាក់នៅសល់'); 
            $table->enum('payment_status', ['unpaid', 'partial', 'paid'])->default('unpaid')->comment('ស្ថានភាពបង់ប្រាក់៖ unpaid = មិនទាន់បង់, partial = បង់ខ្លះ, paid = បង់អស់រួច');
            $table->foreignId('payment_method_id')->nullable() ->constrained('payment_methods')->nullOnDelete() ->comment('វិធីបង់ប្រាក់ពីតារាង payment_methods');
            $table->string('payment_method')->nullable()->after('payment_status')->comment('Cash / ABA / Wing / etc');
            $table->string('transaction_ref')->nullable()->comment('លេខបង់ប្រាក់ ឬលេខវិក្កយបត្រ');
            $table->date('date_due')->nullable()->comment('ថ្ងៃផុតកំណត់ក្នុងការបង់ប្រាក់ (Due Date)');
            $table->date('payment_date')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete()->comment('អ្នកប្រើដែលបានបញ្ចូលការបង់ប្រាក់នេះ');
            $table->string('receipt_image')->nullable()->comment('ផ្លូវទៅឯកសាររូបថតវិក្កយបត្រ');
            $table->enum('verify_status', ['pending', 'verified', 'rejected'])->default('pending')->comment('ស្ថានភាពការពិនិត្យបង់ប្រាក់');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete()->comment('អ្នកដែលបានពិនិត្យមើលការបង់ប្រាក់');
            $table->timestamp('verified_at')->nullable()->comment('ថ្ងៃពិនិត្យមើល');
            $table->timestamps();
        });
    }

    /**
     * ការលុបតារាង
     */
    public function down(): void
    {
        Schema::disableForeignKeyConstraints(); //​ ការបិទ ការពារការលុបតារាង

        Schema::dropIfExists('student_payments');

        Schema::dropIfExists('subject_teacher');
        Schema::dropIfExists('subjects');

        Schema::dropIfExists('student_enrollments');
        Schema::dropIfExists('major_pricings');
        Schema::dropIfExists('major_degree_levels');
        Schema::dropIfExists('degree_levels');
        Schema::dropIfExists('majors');
        Schema::dropIfExists('departments');
        Schema::dropIfExists('faculties');
        Schema::dropIfExists('study_shifts');
        Schema::dropIfExists('semesters');
        Schema::dropIfExists('academic_years');


        Schema::dropIfExists('student_parents');
        Schema::dropIfExists('students');

        Schema::dropIfExists('student_registers');


        Schema::dropIfExists('teachers');

        Schema::dropIfExists('user_documents');
        Schema::dropIfExists('user_information');


        Schema::enableForeignKeyConstraints(); // ការបើក ការពារការលុបតារាង

    }
};
