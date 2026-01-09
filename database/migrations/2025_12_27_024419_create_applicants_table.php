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
        // ===============================
        // 1️⃣ Applicants
        // ===============================
        Schema::create('applicants', function (Blueprint $table) {
            $table->id(); // shorthand for bigIncrements('id')
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete()->after('id');
            $table->string('app_no', 50)->unique();


            // stusdent information

            $table->string('full_name_kh')->nullable();
            $table->string('full_name_en')->nullable();

            //mname
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();


            $table->string('latin_first_name')->nullable();
            $table->string('latin_last_name')->nullable();

            $table->string('job')->nullable();



            $table->enum('gender', ['male', 'female'])->nullable();
            $table->date('dob')->nullable();
            $table->string('phone', 20)->nullable();


            $table->string('photo')->nullable();

            $table->foreignId('school_id')->nullable()->constrained('schools')->nullOnDelete();

            //  for can get major and degree level
            $table->foreignId('major_degree_level_id')->nullable()->constrained('major_degree_levels')->nullOnDelete();

            //  for get academic year and tuition fee and other fee and discount majordegree level
            $table->foreignId('major_pricing_id')->nullable()->constrained('major_pricings')->nullOnDelete()->comment('តម្លៃសិក្សាដែលបានប្រើសម្រាប់ឆ្នាំសិក្សានេះ (សម្រាប់ lock តម្លៃ)');

            $table->foreignId('shift_id')->nullable()->constrained('study_shifts')->nullOnDelete();

            $table->text('note')->nullable(); // ដាក់ហេតុផល

            $table->enum('status', ['draft',    'pending', 'verified', 'admitted', 'rejected'])->default('pending');

            $table->timestamps();
        });

        // ===============================
        // 2️⃣ Applicant Details
        // ===============================
        Schema::create('applicant_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('applicant_id')->constrained('applicants')->cascadeOnDelete();

            // Parent info--------------mather and father----------
            $table->string('father_first_name')->nullable();
            $table->string('father_last_name')->nullable();
            $table->string('father_phone')->nullable();
            $table->string('father_job')->nullable();


            $table->string('mother_first_name')->nullable();
            $table->string('mother_last_name')->nullable();
            $table->string('mother_phone')->nullable();
            $table->string('mother_job')->nullable();

            
            // $table->string('emergency_phone')->comment('លេខទូរស័ព្ទអាសន្ន');

            // Education info
            $table->string('high_school_name')->nullable()->comment('ឈ្មោះវិទ្យាល័យ');
            $table->year('high_school_year')->nullable()->comment('ឆ្នាំបញ្ចប់បាក់ឌុប');
            $table->string('diploma_no')->nullable()->comment('លេខសញ្ញាបត្រ');
            $table->string('diploma_grade', 2)->nullable()->comment('និទ្ទេស A, B, C...');


            // ID / Birth certificate
            $table->string('identity_card_no')->nullable()->comment('លេខអត្តសញ្ញាណប័ណ្ណ');
            $table->string('identity_card_photo')->nullable()->comment('រូបថតអត្តសញ្ញាណប័ណ្ណ');
            $table->string('high_school_diploma_image')->nullable()->comment('រូបថតសញ្ញាបត្រមធ្យមសិក្សា');


            // Place of birth
            $table->string('pob_province')->nullable();
            $table->string('pob_district')->nullable();
            $table->string('pob_commune')->nullable();
            $table->string('pob_village')->nullable();
            $table->text('pob_address_detail')->nullable();
            // Current address
            $table->string('current_province')->nullable();
            $table->string('current_district')->nullable();
            $table->string('current_commune')->nullable();
            $table->string('current_village')->nullable();
            $table->text('current_address_detail')->nullable();

            $table->timestamps();
        });

        // ===============================
        // 3️⃣ Applicant Payments
        // ===============================
        Schema::create('applicant_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('applicant_id')->constrained('applicants')->cascadeOnDelete();
            $table->decimal('amount', 10, 2)->default(0);
            $table->enum('payment_method', ['aba', 'acleda', 'wing', 'cash'])->default('aba');
            $table->foreignId('payment_method_id')->nullable()->constrained('payment_methods')->nullOnDelete()->comment('វិធីបង់ប្រាក់ពីតារាង payment_methods');

            $table->string('transaction_id', 100)->nullable();
            $table->string('receipt_image')->nullable();
            $table->enum('payment_status', ['pending', 'verified', 'rejected'])->default('pending');
            $table->dateTime('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();
        });

        
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // ត្រូវលុបតាមលំដាប់លំដោយ ដើម្បីកុំឱ្យជាប់ Foreign Key constraint
        Schema::dropIfExists('applicant_payments');
        Schema::dropIfExists('applicants');
    }
};
