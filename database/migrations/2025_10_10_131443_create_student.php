<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique()->nullable()->comment('លេខសម្គាល់សិស្ស');
            $table->foreignId('user_information_id')->unique()->constrained('user_information')->onDelete('cascade')->comment('អត្តសញ្ញាណអ្នកប្រើប្រាស់');
            $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete()->comment('ឆ្នាំសិក្សាដែលតម្លៃនេះប្រើប្រាស់');
            $table->enum('verification_status', ['unverified', 'pending', 'verified', 'rejected',])->default('unverified')->comment('ស្ថានភាពផ្ទៀងផ្ទាត់');
            $table->enum('status', ['active', 'graduated', 'dropped', 'transferred', 'suspended',])->default('active')->comment('ស្ថានភាពសិក្សា');
            $table->timestamps();
            $table->softDeletes();

        });

        Schema::create('student_educations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('high_school_name', 100)->nullable()->comment('ឈ្មោះវិទ្យាល័យ');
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


        Schema::create('curriculums', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')
                ->constrained('academic_years')
                ->restrictOnDelete()
                ->comment('ឆ្នាំសិក្សា ex: 2024-2025');

            $table->foreignId('generation_id')->nullable()->constrained('academic_years')->nullOnDelete()->comment('ជំនាន់សិក្សា (ឧ. ជំនាន់ទី១៦)');


            $table->foreignId('semester_id')->nullable()->constrained('semesters')->nullOnDelete();

            $table->foreignId('semester_id')
                ->constrained('semesters')
                ->restrictOnDelete();

            $table->foreignId('major_degree_level_id')
                ->constrained('major_degree_levels')
                ->restrictOnDelete()
                ->comment('ជំនាញ + សញ្ញាបត្រ ex: ជំនាញ + សញ្ញាបត្រ');

            $table->foreignId('shift_id')
                ->constrained('study_shifts')
                ->restrictOnDelete()
                ->comment('វេនសិក្សា (ឧ. ចន្ទ-សុក្រ, សៅរ៍-អាទិត្យ)');

            $table->integer('year_level')
                ->comment('ឆ្នាំសិក្សា (1,2,3,4)');


            // តម្លៃបត់បែនតាម Curriculum
            $table->integer('max_students')->nullable()->comment('ចំនួនសិស្សអតិបរមា');
            $table->string('group')->nullable()->comment('ក្រុម');
            $table->boolean('is_active')->default(true)->comment('សកម្មភាព ex: true, false');
            $table->timestamps();
        });

        Schema::create('curriculum_subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('curriculum_id')->constrained('curriculums')->onDelete('cascade')->comment('កម្មវិធីសិក្សា');
            $table->foreignId('subject_id')->constrained('subjects')->onDelete('cascade')->comment('មុខវិជ្ជា');
            $table->boolean('is_required')->default(true)->comment('ជាវិជ្ជាចាំបាច់ ឬជាជម្រើស ex: true, false');
            $table->integer('order')->nullable()->comment('លំដាប់រៀន ex: 1,2,3,4');
            $table->timestamps();
        });



        Schema::create('curriculum_leaders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('curriculum_id')->constrained('curriculums')->onDelete('cascade');
            $table->foreignId('student_id')->constrained('students');
            $table->enum('role', ['monitor', 'vice_monitor']); // តួនាទី
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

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



        Schema::create('student_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->onDelete('cascade')->comment('សិស្សដែលបានចុះឈ្មោះ');
            $table->enum('status', ['pending', 'registered', 'active', 'graduated', 'dropped', 'transferred', 'suspended'])->default('pending')->comment(' ស្ថានភាពសិស្ស៖  pending=រង់ចាំចុះឈ្មោះ,  registered=បានចុះឈ្មោះ, active=សិក្សា,   graduated=បញ្ចប់, dropped=បោះបង់,  transferred=ផ្ទេរ,suspended=ព្យួរ');
            $table->foreignId('curriculum_id')
                ->nullable()
                ->constrained('curriculums')
                ->nullOnDelete();
            $table->foreignId('semester_id')->nullable()->constrained('semesters')->nullOnDelete()->comment('ឆមាស');
            $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete()->comment('ឆ្នាំសិក្សា');
            $table->decimal('total_fee_to_pay', 12, 2)->default(0)->comment('តម្លៃសរុប');
            $table->decimal('discount', 12, 2)->default(0)->comment('បញ្ចុះតម្លៃ');
            $table->decimal('final_fee', 12, 2)->default(0)->comment('តម្លៃចុងក្រោយដែលត្រូវបង់');
            $table->unsignedBigInteger('student_registration_id')->nullable();
            $table->foreign('student_registration_id')
                ->references('id')
                ->on('student_registrations')
                ->onDelete('set null');


            $table->text('remarks')->nullable()->comment('សម្គាល់');
            $table->timestamps();
        });






        Schema::create('student_payments', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_ref')->nullable()->comment('លេខបង់ប្រាក់ ឬលេខវិក្កយបត្រ');
            $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
            $table->foreignId('student_enrollment_id')->nullable()->constrained('student_enrollments')->nullOnDelete()->comment('ការចុះឈ្មោះសិក្សាដែលការបង់ប្រាក់នេះទាក់ទង');
            $table->decimal('amount_due', 12, 2)->default(0)->comment('តម្លៃត្រូវបង់សរុប');
            $table->decimal('amount_paid', 12, 2)->default(0)->comment('ប្រាក់បានបង់');
            $table->decimal('balance', 12, 2)->default(0)->comment('ប្រាក់នៅសល់');
            $table->enum('payment_status', ['unpaid', 'partial', 'paid'])->default('unpaid')->comment('ស្ថានភាពបង់ប្រាក់៖ unpaid = មិនទាន់បង់, partial = បង់ខ្លះ, paid = បង់អស់រួច');
            $table->foreignId('payment_method_id')->nullable()->constrained('payment_methods')->nullOnDelete()->comment('វិធីបង់ប្រាក់ពីតារាង payment_methods');
            $table->date('date_due')->nullable()->comment('ថ្ងៃផុតកំណត់ក្នុងការបង់ប្រាក់ (Due Date)');
            $table->date('payment_date')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete()->comment('អ្នកប្រើដែលបានបញ្ចូលការបង់ប្រាក់នេះ');
            $table->string('receipt_image')->nullable()->comment('ផ្លូវទៅឯកសាររូបថតវិក្កយបត្រ');
            $table->enum('verify_status', ['pending', 'verified', 'rejected'])->default('pending')->comment('ស្ថានភាពការពិនិត្យបង់ប្រាក់');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete()->comment('អ្នកដែលបានពិនិត្យមើលការបង់ប្រាក់');
            $table->timestamp('verified_at')->nullable()->comment('ថ្ងៃពិនិត្យមើល');
            $table->string('description')->comment('ឧ. បង់ថ្លៃសិក្សា ឆ្នាំទី១ ឆមាសទី១');
            $table->text('remarks')->nullable();
            $table->foreignId('student_registration_id')->nullable()->constrained('student_registrations')->nullOnDelete();

            $table->timestamps();
        });
    }


    // Tableកែសម្រួលដើម្បីឱ្យដើរទាំង ២ ប្រព័ន្ធstudent_educationsប្ដូរពី high_school ទៅជា previous_school (ប្រើបានទាំងសិស្សបឋម និងនិស្សិត)។student_registrationsរក្សាទុកដដែល ព្រោះ payment_term គ្របដណ្ដប់បានទាំងបង់តាមខែ និងតាមឆមាស។

    public function down(): void
    {
        Schema::dropIfExists('student');

    }
};
