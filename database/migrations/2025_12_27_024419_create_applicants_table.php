<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
   
    public function up(): void
    {
       
        Schema::create('applicants', function (Blueprint $table) {
            $table->id(); 
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete()->after('id');
            $table->string('app_no', 50)->unique()->comment('លេខពាក្យ');


            $table->string('full_name_kh')->nullable()->comment('ឈ្មោះពេញជាភាសាខ្មែរ');
            $table->string('full_name_en')->nullable()->comment('ឈ្មោះពេញជាភាសាអង់គ្លេស');

            //mname
            $table->string('first_name')->nullable()->comment('ឈ្មោះ');
            $table->string('last_name')->nullable()->comment('នាម');


            $table->string('latin_first_name')->nullable()  ->comment('ឈ្មោះជាភាសាអង់គ្លេស');
            $table->string('latin_last_name')->nullable()->comment('នាមជាភាសាអង់គ្លេស');

            $table->string('job')->nullable()->comment('មុខរបរ');



            $table->enum('gender', ['male', 'female'])->nullable()->comment('ភេទ');
            $table->date('dob')->nullable()->comment('ថ្ងៃខែឆ្នាំកំណើត');
            $table->string('phone', 20)->nullable()->comment('លេខទូរស័ព្ទ');


            $table->string('photo')->nullable()->comment('រូបថត');


            //  for can get major and degree level
            $table->foreignId('major_degree_level_id')->nullable()->constrained('major_degree_levels')->nullOnDelete();

            //  for get academic year and tuition fee and other fee and discount majordegree level
            $table->foreignId('major_pricing_id')->nullable()->constrained('major_pricings')->nullOnDelete()->comment('តម្លៃសិក្សាដែលបានប្រើសម្រាប់ឆ្នាំសិក្សានេះ (សម្រាប់ lock តម្លៃ)');

            $table->foreignId('shift_id')->nullable()->constrained('study_shifts')->nullOnDelete();

            $table->text('note')->nullable()->comment('ហេតុផល');

            $table->enum('status', ['draft',    'pending', 'verified', 'admitted', 'rejected'])->default('pending')->comment('ស្ថានភាព');

            $table->timestamps();
        });

        // ===============================
        // 2️⃣ Applicant Details
        // ===============================
        Schema::create('applicant_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('applicant_id')->constrained('applicants')->cascadeOnDelete();

            // Parent info--------------mather and father----------
            $table->string('father_first_name')->nullable()->comment('ឈ្មោះឪពុក');
            $table->string('father_last_name')->nullable()->comment('នាមឪពុក');
            $table->string('father_phone')->nullable()->comment('លេខទូរស័ព្ទឪពុក');
            $table->string('father_job')->nullable()->comment('មុខរបរឪពុក');


            $table->string('mother_first_name')->nullable()->comment('ឈ្មោះម្ដាយ');
            $table->string('mother_last_name')->nullable()->comment('នាមម្ដាយ');
            $table->string('mother_phone')->nullable()->comment('លេខទូរស័ព្ទម្ដាយ');
            $table->string('mother_job')->nullable()->comment('មុខរបរម្ដាយ');

            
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
            $table->string('pob_province')->nullable()->comment('ខេត្តកំណើត');
            $table->string('pob_district')->nullable()->comment('ស្រុកកំណើត');
            $table->string('pob_commune')->nullable()->comment('ឃុំកំណើត');
            $table->string('pob_village')->nullable()->comment('ភូមិកំណើត');
            $table->text('pob_address_detail')->nullable()->comment('លំនៅភូមិកំណើត');
            // Current address
            $table->string('current_province')->nullable()->comment('ខេត្តបច្ចុប្បន្ន');
            $table->string('current_district')->nullable()->comment('ស្រុកបច្ចុប្បន្ន');
            $table->string('current_commune')->nullable()->comment('ឃុំបច្ចុប្បន្ន');
            $table->string('current_village')->nullable()->comment('ភូមិបច្ចុប្បន្ន');
            $table->text('current_address_detail')->nullable()->comment('លំនៅភូមិបច្ចុប្បន្ន');

            $table->timestamps();
        });

        // ===============================
        // 3️⃣ Applicant Payments
        // ===============================
        Schema::create('applicant_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('applicant_id')->constrained('applicants')->cascadeOnDelete();
            $table->decimal('amount', 10, 2)->default(0)->comment('ចំនួនទឹកប្រាក់');
            $table->enum('payment_method', ['aba', 'acleda', 'wing', 'cash'])->default('aba')->comment('វិធីបង់ប្រាក់');
            $table->foreignId('payment_method_id')->nullable()->constrained('payment_methods')->nullOnDelete()->comment('វិធីបង់ប្រាក់ពីតារាង payment_methods');
            $table->string('transaction_id', 100)->nullable()->comment('លេខអត្តសញ្ញាណប័ណ្ណ');
            $table->string('receipt_image')->nullable()->comment('រូបថតអត្តសញ្ញាណប័ណ្ណ');
            $table->enum('payment_status', ['pending', 'verified', 'rejected'])->default('pending')->comment('ស្ថានភាព');
            $table->dateTime('verified_at')->nullable()->comment('ថ្ងៃទីបង់ប្រាក់');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete()->comment('អ្នកបង់ប្រាក់');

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
