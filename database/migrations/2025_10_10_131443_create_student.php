<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique()->nullable()->comment('លេខសម្គាល់សិស្ស');
            $table->foreignId('user_information_id')->unique()->constrained('user_information')->onDelete('cascade')->comment('អត្តសញ្ញាណអ្នកប្រើប្រាស់');
            $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete()->comment('ឆ្នាំសិក្សាដែលតម្លៃនេះប្រើប្រាស់');
            $table->enum('verification_status', ['unverified', 'pending', 'verified', 'rejected',])->default('unverified')->comment('ស្ថានភាពផ្ទៀងផ្ទាត់');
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

        Schema::create('student_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->onDelete('cascade')->comment('សិស្សដែលបានចុះឈ្មោះ');
            $table->enum('status', ['pending', 'registered', 'active', 'graduated', 'dropped', 'transferred', 'suspended'])->default('pending')->comment(' ស្ថានភាពសិស្ស៖  pending=រង់ចាំចុះឈ្មោះ,  registered=បានចុះឈ្មោះ, active=សិក្សា,   graduated=បញ្ចប់, dropped=បោះបង់,  transferred=ផ្ទេរ,suspended=ព្យួរ');
            $table->foreignId('curriculum_id')->nullable()->constrained('curriculums')->nullOnDelete()->comment('កម្មវិធីសិក្សា');
            $table->foreignId('semester_id')->nullable()->constrained('semesters')->nullOnDelete()->comment('ឆមាស');
            $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete()->comment('ឆ្នាំសិក្សា');
            $table->decimal('total_fee_to_pay', 12, 2)->default(0)->comment('តម្លៃសរុប');
            $table->decimal('discount', 12, 2)->default(0)->comment('បញ្ចុះតម្លៃ');
            $table->decimal('final_fee', 12, 2)->default(0)->comment('តម្លៃចុងក្រោយដែលត្រូវបង់');
            $blueprint->unsignedBigInteger('student_registration_id')->nullable()->after('student_id');
            $blueprint->foreign('student_registration_id')->references('id')->on('student_registrations')->onDelete('set null');


            $table->text('remarks')->nullable()->comment('សម្គាល់');
            $table->timestamps();
        });



        Schema::create('student_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('student_enrollment_id')->constrained('student_enrollments')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->date('attendance_date');
            $table->enum('status', ['present', 'absent', 'late', 'excused'])->default('present');
            $table->text('remarks')->nullable();
            $table->timestamps();
            $table->unique(['student_id', 'subject_id', 'attendance_date'], 'uq_student_subject_date');


            $table->foreignId('student_id')->nullable()->after('id')->constrained('students')->cascadeOnDelete();

            $table->enum('status', ['present', 'absent', 'late', 'excused', 'teacher_absent'])->default('present')->change();
            $table->unsignedBigInteger('time_slots_id')->nullable()->after('subject_id');
            $table->foreign('time_slots_id')->references('id')->on('time_slots')->onDelete('cascade');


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
            $table->string('payment_method')->nullable()->after('payment_status')->comment('Cash / ABA / Wing / etc');
            $table->date('date_due')->nullable()->comment('ថ្ងៃផុតកំណត់ក្នុងការបង់ប្រាក់ (Due Date)');
            $table->date('payment_date')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete()->comment('អ្នកប្រើដែលបានបញ្ចូលការបង់ប្រាក់នេះ');
            $table->string('receipt_image')->nullable()->comment('ផ្លូវទៅឯកសាររូបថតវិក្កយបត្រ');
            $table->enum('verify_status', ['pending', 'verified', 'rejected'])->default('pending')->comment('ស្ថានភាពការពិនិត្យបង់ប្រាក់');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete()->comment('អ្នកដែលបានពិនិត្យមើលការបង់ប្រាក់');
            $table->timestamp('verified_at')->nullable()->comment('ថ្ងៃពិនិត្យមើល');
            $table->string('description')->comment('ឧ. បង់ថ្លៃសិក្សា ឆ្នាំទី១ ឆមាសទី១');
            $table->text('remarks')->nullable();
            $table->enum('billing_cycle', ['full_year', 'semester_1', 'semester_2', 'other'])->comment('វដ្តនៃការបង់');


            $blueprint->unsignedBigInteger('student_registration_id')->nullable()->after('student_enrollment_id');
            $blueprint->foreign('student_registration_id')->references('id')->on('student_registrations')->onDelete('set null');




            $table->timestamps();
        });
    }


    public function down(): void
    {
        Schema::dropIfExists('student');
    }
};
