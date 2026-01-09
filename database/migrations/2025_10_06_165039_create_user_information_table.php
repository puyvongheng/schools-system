<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {

        // 2. Create schools without education_level_id FK
        Schema::create('schools', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique()->nullable();
            $table->foreignId('brand_id')->nullable()->constrained('brands')->nullOnDelete();
            $table->string('address')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->enum('type', [
                'university',
                'high_school',
                'training_center',
                'tvet'
            ])->default('university')->comment('ប្រភេទសាលា');
            // Add creator & head
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); // User who created the school
            $table->boolean('is_main_branch')->default(false);
            $table->timestamps();
        });

        Schema::create('school_payment_methods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->onDelete('cascade');
            $table->foreignId('payment_method_id')->constrained('payment_methods')->onDelete('cascade');
            $table->boolean('enabled')->default(true);
            // OPTIONAL: School-specific data
            $table->string('qr_image')->nullable()->comment('QR របស់សាលា');
            $table->string('bank_account')->nullable();
            $table->string('bank_name')->nullable();
            $table->string('phone_number')->nullable(); // For Wing/TrueMoney
            $table->timestamps();
        });

        
        Schema::create('education_levels', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('ឈ្មោះកម្រិតសិក្សា ឧ. Primary, High School, Bachelor, Master');
            $table->string('code')->nullable()->comment('កូដកម្រិតសិក្សា ឧ. HS, BD, MD');
            $table->text('description')->nullable()->comment('បរិយាយបន្ថែមអំពីកម្រិតសិក្សា');
            $table->foreignId('school_id')->nullable()->constrained('schools')->nullOnDelete()->comment('សាលាដែលស្ថិតក្នុងកម្រិតសិក្សានេះ');
            $table->timestamps();
        });



        if (!Schema::hasTable('user_information')) {
            Schema::create('user_information', function (Blueprint $table) {
            $table->id();
            //mname
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('latin_first_name')->nullable();
            $table->string('latin_last_name')->nullable();
            // Additional personal details
            $table->enum('gender', ['male', 'female', 'other'])->nullable();
            $table->date('dob')->nullable(); // date of birth
            // Job & Contact
            $table->string('profession')->nullable(); // មុខរបរ
            $table->string('phone')->nullable();      // ទូរស័ព្ទ
            // Media
            $table->string('avatar')->nullable(); // profile image
            $table->string('cover')->nullable();  // cover/banner image
            // Contact
            $table->foreignId('contact_id')->nullable()->constrained('contacts')->nullOnDelete();
            $table->foreignId('birth_address_id')->nullable()->constrained('addresses')->nullOnDelete();
            $table->foreignId('current_address_id')->nullable()->constrained('addresses')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete()->after('id');
            $table->timestamps();
        });
        }
        if (!Schema::hasTable('teachers')) {
            Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique()->nullable(); // e.g., "RHS-PNP"
            $table->foreignId('user_information_id')->constrained('user_information')->onDelete('cascade');
            $table->foreignId('school_id')->nullable()->constrained('schools')->nullOnDelete();
            $table->enum('position', ['teacher', 'principal', 'head_of_department', 'vice_principal'])->default('teacher');
            $table->timestamps();
        });
        }


        if (!Schema::hasTable('academic_years')) {
            Schema::create('academic_years', function (Blueprint $table) {
                $table->id();
                $table->foreignId('education_level_id')->constrained('education_levels')->onDelete('cascade'); // Primary/University/ShortCourse
                $table->foreignId('school_id')->nullable()->constrained('schools')->nullOnDelete();
                $table->string('name'); // e.g., "2025-2026"
                $table->string('generations'); // ១៦
                $table->boolean('is_summer')->default(false);
                $table->date('start_date')->nullable();
                $table->date('end_date')->nullable();
                $table->timestamps();
            });
        }


        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique()->nullable(); // e.g., "RHS-PNP"
            $table->foreignId('user_information_id')->constrained('user_information')->onDelete('cascade');
            $table->foreignId('school_id')->nullable()->constrained('schools')->nullOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete()->comment('ឆ្នាំសិក្សាដែលតម្លៃនេះប្រើប្រាស់');
            // ប្រភេទសិស្ស (ប្រើ enum)
            $table->enum('student_type', [
                'normal',        // សិស្សធម្មតា
                'scholarship',   // សិស្សអាហារូបករណ៍
                'exchange',      // សិស្សប្តូរពិសោធន៍
                'special',       // សិស្សពិសេស (ឧ. អនុស្សាវរីយ៍ ឬ VIP)
           ])->default('normal')->comment('ប្រភេទសិស្ស');
            // ស្ថានភាពផ្ទៀងផ្ទាត់
            $table->enum('verification_status', [
                'unverified',    // មិនទាន់ផ្ទៀងផ្ទាត់
                'pending',       // កំពុងរង់ចាំ
                'verified',      // ផ្ទៀងផ្ទាត់រួច
                'rejected',      // បដិសេធ
            ])->default('unverified')->comment('ស្ថានភាពផ្ទៀងផ្ទាត់');
            // ស្ថានភាពសិក្សា (សកម្ម, បញ្ចប់, បោះបង់)
            $table->enum('status', [
                'active',        // កំពុងសិក្សា
                'graduated',     // បញ្ចប់សិក្សា
                'dropped',       // បោះបង់សិក្សា
                'transferred',   // ផ្ទេរទៅសាលាផ្សេង
                'suspended',     // ព្យួរការសិក្សា
            ])->default('active')->comment('ស្ថានភាពសិក្សា');

            $table->timestamps();
        });


        Schema::create('student_educations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('high_school_name')->nullable();
            $table->year('high_school_year')->nullable();
            $table->string('diploma_no')->nullable();
            $table->string('diploma_grade', 2)->nullable();
            $table->timestamps();
        });
        

        Schema::create('student_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('identity_card_no')->nullable();
            $table->string('identity_card_photo')->nullable();
            $table->string('high_school_diploma_image')->nullable();
            $table->timestamps();
        });






        if (!Schema::hasTable('user_documents')) {
            Schema::create('user_documents', function (Blueprint $table) {
                $table->id();
                // អ្នកប្រើប្រាស់ / ពាក់ព័ន្ធទៅ user_information
                $table->foreignId('user_information_id')->nullable()->constrained('user_information')->nullOnDelete();
                // ប្រភេទឯកសារ
                $table->enum('document_type', [
                    'id_card',
                    'passport',
                    'family_book',
                    'birth_certificate',
                    'diploma',
                    'transcript',
                    'photo',          // profile photo / portrait
                    'other'
                ])->default('other')->comment('ប្រភេទឯកសារ');
                $table->string('file_path')->nullable()->comment('storage path ឧ. storage/app/public/documents/...');
                $table->string('file_name')->nullable()->comment('original file name');
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }


        
        if (!Schema::hasTable('student_parents')) {
            Schema::create('student_parents', function (Blueprint $table) {
                $table->id();
                $table->string('code')->unique()->nullable();
                // ⭐ MOM or DAD
                $table->enum('type', ['mom', 'dad'])->default('mom');
                $table->foreignId('student_id')->constrained()->onDelete('cascade');
                $table->foreignId('user_information_id')->constrained('user_information')->onDelete('cascade');
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->timestamps();
            });
        }

        Schema::create('student_scholarships', function (Blueprint $table) {
            $table->id();
            // សិស្សដែលទទួលអាហារូបករណ៍
            $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
            // សាលាដែលផ្តល់អាហារូបករណ៍
            $table->foreignId('school_id')->nullable()->constrained('schools')->nullOnDelete();
            // ប្រភេទអាហារូបករណ៍
            $table->enum('type', ['none', 'partial', 'full'])->default('none')->comment('ប្រភេទអាហារូបករណ៍');
            // រយៈពេល (ឧ. 4 ឆ្នាំ)
            $table->integer('duration_years')->default(4)->comment('រយៈពេលអាហារូបករណ៍ (ឆ្នាំ)');
            // ឆ្នាំសិក្សា និងកាលបរិច្ឆេទចាប់ផ្តើម/បញ្ចប់
            $table->string('academic_year')->nullable()->comment('ឧ. 2024-2025');
            $table->date('granted_date')->nullable()->comment('ថ្ងៃចាប់ផ្តើមអាហារូបករណ៍');
            $table->date('expired_date')->nullable()->comment('ថ្ងៃផុតកំណត់អាហារូបករណ៍');
            // ព័ត៌មានបន្ថែម
            $table->text('description')->nullable();
            // តើអាហារូបករណ៍នៅសកម្មឬទេ
            $table->boolean('is_active')->default(true)->comment('សកម្ម ឬផុតកំណត់');
            $table->timestamps();
        });


        // ✅ student_transfers — តារាងប្រវត្តិផ្ទេរ
        Schema::create('student_transfers', function (Blueprint $table) {
            $table->id();
            // សិស្សដែលផ្ទេរ
            $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
            // សាលាចាស់ និងថ្មី
            $table->foreignId('old_school_id')->nullable()->constrained('schools')->nullOnDelete();
            $table->foreignId('new_school_id')->nullable()->constrained('schools')->nullOnDelete();
            $table->string('old_school_name_kh')->nullable()->comment('ឈ្មោះសាលាចាស់ជាភាសាខ្មែរ');
            $table->string('new_school_name_kh')->nullable()->comment('ឈ្មោះសាលាថ្មីជាភាសាខ្មែរ');
            // ឈ្មោះសាលា និងវិទ្យាល័យជាភាសាខ្មែរ (ថេរទុកសម្រាប់ប្រវត្តិ)
            $table->string('high_school_name_kh')->nullable()->comment('ឈ្មោះវិទ្យាល័យជាភាសាខ្មែរ');
            $table->year('high_school_graduation_year')->nullable()->comment('ឆ្នាំបញ្ចប់វិទ្យាល័យ');
            // មូលហេតុផ្ទេរ និងថ្ងៃផ្ទេរ
            $table->text('reason')->nullable();
            $table->enum('status', [
                'active',
                'graduated',
                'transferred',
                'dropped',
                'suspended',
            ])->default('active')->comment('ស្ថានភាពសិស្ស');
            $table->timestamp('transferred_at')->useCurrent()->comment('ថ្ងៃផ្ទេរ');
            $table->timestamps();
        });


        Schema::create('semesters', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Semester 1, Semester 2
            $table->foreignId('academic_year_id')->constrained('academic_years')->onDelete('cascade');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->timestamps();
        });

        Schema::create('terms', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Term 1, Term 2, Term 3
            $table->foreignId('semester_id')->constrained('semesters')->onDelete('cascade');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->timestamps();
        });


        // study_shifts
        Schema::create('study_shifts', function (Blueprint $table) {
            $table->id();
            $table->string('name_kh')->comment('ឈ្មោះវេនជាភាសាខ្មែរ ឧ. ចន្ទ-សុក្រ / សៅ-អាទិត្យ');
            $table->string('name_en')->nullable();
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->boolean('is_weekend')->default(false);
            $table->timestamps();
        });

        // generations
        Schema::create('generations', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('ឧ. ជំនាន់ទី១៦');
            $table->year('start_year')->nullable();
            $table->foreignId('academic_year_id')->constrained('academic_years')->onDelete('cascade');
            $table->year('end_year')->nullable();
            $table->timestamps();
        });




       

        // school_id→ Faculties → 
        Schema::create('faculties', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // e.g., "Science Faculty", "Arts Faculty"
            $table->foreignId('education_level_id')->constrained('education_levels')->onDelete('cascade'); // Primary/University/ShortCourse
            $table->foreignId('school_id')->nullable()->constrained('schools')->nullOnDelete();
            $table->timestamps();
        });
        // Faculties → Departments → 
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // e.g., "Department of Physics", "Department of Literature"
            $table->foreignId('faculty_id')->constrained('faculties')->onDelete('cascade');
            $table->timestamps();
        });



        // Faculties → Departments → Majors → (ជំនាញ)
        Schema::create('majors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained('departments')->onDelete('cascade');
            $table->string('name')->comment('ឈ្មោះជំនាញ ឧ. Computer Science, Accounting, English Literature');
            $table->string('code')->nullable()->comment('កូដជំនាញ ឧ. CS, ACC, ENG');
            $table->timestamps();
        });
        

        Schema::create('degree_levels', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('ឈ្មោះសញ្ញាបត្រ ឧ. Associate, Bachelor, Master, PhD');
            $table->string('code')->nullable()->comment('កូដសញ្ញាបត្រ ឧ. ASC, BSC, MSC, PHD');
            $table->integer('duration_years')->default(4)->comment('រយៈពេលសិក្សា (4ឆ្នាំ)');
            $table->timestamps();
        });


        // register need  major_degree_levels  +
        Schema::create('major_degree_levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('major_id')->constrained('majors')->onDelete('cascade')->comment('ជំនាញសិក្សា')    ;
            $table->foreignId('degree_level_id')->constrained('degree_levels')->onDelete('cascade') ->comment('សញ្ញាបត្រ');
            $table->decimal('tuition_fee', 12, 2)->default(0)->comment('តម្លៃសិក្សា សម្រាប់សញ្ញាបត្រនេះ');
            $table->integer('duration_years')->nullable()->comment('រយៈពេលសិក្សា (ប្តូរបានតាមសញ្ញាបត្រ)');
            $table->boolean('is_active')->default(true)->comment('សកម្ម ឬមិនប្រើទៀត');
            $table->timestamps();
        });

        // ​admin កំណត់តម្លៃសិក្សាសម្រាប់ជំនាញ និងឆ្នាំសិក្សា ឆមាស សម្រាប់សិស្សធម្មតា និងអាហារូបករណ៍ និងបញ្ចុះតម្លៃ នៅសម័យចុះឈ្មោះ
        Schema::create('major_pricings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete()->comment('ឆ្នាំសិក្សាដែលតម្លៃនេះប្រើប្រាស់');
            // majordegreelavels
            $table->foreignId('major_degree_level_id')->constrained('major_degree_levels')->onDelete('cascade')->comment('ជំនាញ និងសញ្ញាបត្រដែលតម្លៃនេះប្រើប្រាស់');
            $table->decimal('tuition_fee', 12, 2)->default(0)->comment('តម្លៃសិក្សា (per semester or per year)');
            // $table->enum('student_type', ['normal', 'scholarship'])->default('normal');
            // $table->decimal('registration_fee', 12, 2)->default(0)->comment('ថ្លៃចុះឈ្មោះ');
            // $table->decimal('other_fees', 12, 2)->default(0)->comment('ថ្លៃផ្សេងៗ');
            $table->enum('discount_type', ['percent', 'fixed'])->default('percent');
            $table->decimal('discount_value', 8, 2)->default(0);
            // តម្លៃសរុបបន្ទាប់ពីបញ្ចុះតម្លៃ
            // $table->decimal('final_fee', 12, 2)->default(0);
            $table->boolean('is_active')->default(true)->comment('ប្រើតម្លៃនេះសម្រាប់ឆ្នាំបច្ចុប្បន្ន');
            // កាកំណត់ចំនួនស្សិ្សចុះឈ្មោះ
            $table->date('effective_date')->nullable()->comment('ថ្ងៃចាប់ផ្តើមប្រើតម្លៃនេះ');
            $table->date('expiry_date')->nullable()->comment('ថ្ងៃផុតកំណត់ប្រើតម្លៃនេះ');
            $table->integer('max_students')->nullable()->comment('ចំនួនសិស្សអតិបរមាដែលអាចចុះឈ្មោះតម្លៃនេះបាន (null = មិនកំណត់)');
            $table->timestamps();
        });

        // student_enrollments  ត្រូវតែមានសម្រាប់កតត្រាការចុះឈ្មោះសិក្សា  
        Schema::create('student_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->onDelete('cascade')->comment('សិស្សដែលបានចុះឈ្មោះ');
            $table->foreignId('academic_year_id')->constrained('academic_years')->onDelete('cascade')->comment('ឆ្នាំសិក្សា (ឧ. 2024-2025)');
            $table->foreignId('generation_id')->nullable()->constrained('generations')->nullOnDelete()->comment('ជំនាន់សិក្សា (ឧ. ជំនាន់ទី១៦)');
            $table->foreignId('major_id')->nullable()->constrained('majors')->nullOnDelete()->comment('ជំនាញសិក្សា (ឧ. Computer Science, Accounting)');
            $table->foreignId('major_pricing_id')->nullable()->constrained('major_pricings')->nullOnDelete()->comment('តម្លៃសិក្សាដែលបានប្រើសម្រាប់ឆ្នាំសិក្សានេះ (សម្រាប់ lock តម្លៃ)');
           
            $table->foreignId('shift_id')->nullable()->constrained('study_shifts')->nullOnDelete()->comment('វេនសិក្សា (ឧ. ចន្ទ-សុក្រ, សៅរ៍-អាទិត្យ)');
           
            $table->enum('year_level', ['1', '2', '3', '4'])->nullable()->comment('ឆ្នាំសិក្សា (ឆ្នាំទី១,២,៣...)');
            $table->enum('student_type', ['normal', 'scholarship'])->default('normal')->comment('ប្រភេទសិស្ស (ធម្មតា ឬ អាហារូបករណ៍)');
            $table->enum('level_type', ['grade', 'year', 'level'])->nullable()->comment('ប្រភេទថ្នាក់៖ Grade=វិទ្យាល័យ, Year=សាកលវិទ្យាល័យ, Level=វគ្គបណ្តុះបណ្តាល');
            $table->string('level_value')->nullable()->comment('ឈ្មោះថ្នាក់ ឧ. ថ្នាក់ទី១២, ឆ្នាំទី៣, Level A');
            $table->enum('status', [ 'pending',      'registered',   'active',    'graduated', 'dropped',     'transferred', 'suspended'    
            ])->default('pending')->comment(' ស្ថានភាពសិស្ស៖  pending=រង់ចាំចុះឈ្មោះ,  registered=បានចុះឈ្មោះ, active=សិក្សា,   graduated=បញ្ចប់, dropped=បោះបង់,  transferred=ផ្ទេរ,suspended=ព្យួរ'   );
    
            $table->boolean('is_current')->default(true)->comment('true = ឆ្នាំសិក្សាបច្ចុប្បន្ន');
            $table->timestamps();
        });

        Schema::create('student_registers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->onDelete('cascade')->comment('សិស្សដែលបានចុះឈ្មោះ');
            $table->foreignId('student_enrollment_id') ->nullable() ->constrained('student_enrollments') ->nullOnDelete()->comment('ការចុះឈ្មោះសិក្សា (optional)');
            $table->decimal('tuition_fee', 12, 2)->default(0)->comment('តម្លៃសិក្សាសម្រាប់វគ្គសិក្សានេះ');
            $table->enum('status', ['pending', 'registered',    'ongoing',   'completed', 'dropped', 'failed'  ])->default('pending') ->comment('ស្ថានភាពវគ្គសិក្សា៖ registered=បានចុះឈ្មោះ,ongoing=កំពុងសិក្សា, completed=បញ្ចប់,dropped=បោះបង់,  failed=អនុញ្ញាតបរាជ័យ');
            $table->foreignId('major_pricing_id')->nullable() ->after('student_enrollment_id') ->constrained('major_pricings') ->nullOnDelete()->comment('តម្លៃសិក្សាដែលសិស្សបានជ្រើស');
            $table->timestamps();       
        });

        Schema::create('student_register_semesters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_register_id') ->constrained('student_registers')  ->onDelete('cascade');
            $table->enum('semester', ['1', '2'])->comment('ឆមាសទី១ ឬ ឆមាសទី២');
            $table->decimal('semester_fee', 12, 2)->default(0);
            $table->enum('status', [  'pending','ongoing', 'completed', 'failed' ])->default('pending');
            $table->timestamps();
        });

        



        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // e.g., "Full-time", "Short course"
            $table->string('description')->nullable(); // បរិយាយ
            $table->foreignId('major_id')->nullable()->constrained('majors')->nullOnDelete();
            $table->decimal('normal_price', 12, 2)->default(0)->comment('តម្លៃសិក្សាសម្រាប់សិស្សធម្មតា');
            $table->decimal('scholarship_price', 12, 2)->default(0)->comment('តម្លៃសិក្សាសម្រាប់សិស្សអាហារូបករណ៍');
            $table->enum('discount_type', ['percent', 'fixed'])->default('percent')->comment('ប្រភេទបញ្ចុះតម្លៃ (percent ឬ fixed)');
            $table->decimal('discount_value', 8, 2)->default(0)->comment('តម្លៃបញ្ចុះតម្លៃ (% ឬ ចំនួន)');
            // តម្លៃសរុបបន្ទាប់ពីបញ្ចុះតម្លៃ (optional)
            $table->decimal('final_price', 12, 2)->nullable()->comment('តម្លៃបន្ទាប់ពីបញ្ចុះតម្លៃ');
            $table->decimal('price', 12, 2)->default(0); // តម្លៃវគ្គសិក្សា
            $table->integer('duration_weeks')->nullable(); // រយៈពេលវគ្គសិក្សា ជាសប្តាហ៍
            $table->string('duration_text')->nullable(); // optional: "3 months", "6 weeks" display text
            $table->enum('type', ['full_time', 'short_course', 'online', 'offline'])->default('full_time'); // ប្រភេទវគ្គ
            $table->timestamps();
        });

        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->string('code')->nullable(); // e.g., "MATH101"
            $table->string('name')->comment('"Math", "Physics"');
            $table->foreignId('major_id')->nullable()->constrained('majors')->nullOnDelete();
            $table->integer('credit')->default(3)->comment('ចំនួនគ្រឿងវិស្ស័យ (credits)');
            $table->decimal('tuition_per_credit', 8, 2)->default(0)->comment('តម្លៃសិក្សា ក្នុងមួយគ្រឿងវិស្ស័យ');
            $table->timestamps();
        });
        

        //course​១ មាន subject ច្រើន subject មួយអាចមានcourseច្រើន
        Schema::create('course_subject', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->onDelete('cascade');
            $table->foreignId('subject_id')->constrained('subjects')->onDelete('cascade');
            $table->timestamps();
        });

        
        Schema::create('subject_teacher', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subject_id')->constrained('subjects')->onDelete('cascade');
            $table->foreignId('teacher_id')->constrained('teachers')->onDelete('cascade');
            $table->timestamps();
        });
        

        //កាបង់ប្រាក់ student_payments==studen_register
        Schema::create('student_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
            $table->foreignId('student_enrollment_id')->nullable()->constrained('student_enrollments')->nullOnDelete()->comment('ការចុះឈ្មោះសិក្សាដែលការបង់ប្រាក់នេះទាក់ទង');
            $table->foreignId('major_id')->nullable()->constrained('majors')->nullOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete();
            $table->foreignId('major_pricing_id')->nullable()->constrained('major_pricings')->nullOnDelete();
            $table->foreignId('student_register_id')->nullable()->constrained('student_registers')->nullOnDelete()->comment('ការចុះវគ្គសិក្សាដែលការបង់ប្រាក់នេះទាក់ទង');

            $table->decimal('amount_due', 12, 2)->default(0); // តម្លៃត្រូវបង់សរុប
            $table->decimal('amount_paid', 12, 2)->default(0); // ប្រាក់បានបង់
            $table->decimal('balance', 12, 2)->default(0); // ប្រាក់នៅសល់
            $table->enum('payment_status', ['unpaid', 'partial', 'paid'])->default('unpaid')->comment('ស្ថានភាពបង់ប្រាក់៖ unpaid = មិនទាន់បង់, partial = បង់ខ្លះ, paid = បង់អស់រួច');
            $table->foreignId('payment_method_id')->nullable() ->constrained('payment_methods')->nullOnDelete() ->comment('វិធីបង់ប្រាក់ពីតារាង payment_methods');
            $table->string('payment_method') ->nullable()
                ->after('payment_status')
                ->comment('Cash / ABA / Wing / etc');
            $table->string('transaction_ref')->nullable()->comment('លេខបង់ប្រាក់ ឬលេខវិក្កយបត្រ');
            $table->date('date_due')->nullable()->comment('ថ្ងៃផុតកំណត់ក្នុងការបង់ប្រាក់ (Due Date)');
            $table->date('payment_date')->nullable();

            // 👤 បង់ដោយអ្នកណា (User ID)
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete()
                ->comment('អ្នកប្រើដែលបានបញ្ចូលការបង់ប្រាក់នេះ');

            // 🧾 រូបថតវិក្កយបត្រ (Receipt)
            $table->string('receipt_image')->nullable()->comment('ផ្លូវទៅឯកសាររូបថតវិក្កយបត្រ');

            // ✅ Verify Info
            $table->enum('verify_status', ['pending', 'verified', 'rejected'])->default('pending')->comment('ស្ថានភាពការពិនិត្យបង់ប្រាក់');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete()->comment('អ្នកដែលបានពិនិត្យមើលការបង់ប្រាក់');
            $table->timestamp('verified_at')->nullable()->comment('ថ្ងៃពិនិត្យមើល');

            $table->timestamps();
        });


        

        // តារាងផាកពិន័យបង់យឺត
        Schema::create('payment_penalties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_payment_id')->constrained('student_payments')->onDelete('cascade');
            $table->decimal('amount', 12, 2)->comment('ចំនួនផាកពិន័យ');
            $table->string('reason')->nullable()->comment('មូលហេតុផាកពិន័យ (ឧ. បង់យឺត)');
            $table->date('applied_at')->comment('ថ្ងៃផាកពិន័យ');
            $table->boolean('paid')->default(false)->comment('បានបង់ផាកពិន័យរួចឬនៅ');
            $table->timestamps();
        });

      

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::disableForeignKeyConstraints(); // Disable FK checks

        // 💰 បង់ប្រាក់
        Schema::dropIfExists('payment_penalties');
        Schema::dropIfExists('student_payments');

        // 📚 ពិន្ទុ និងវគ្គសិក្សា
        Schema::dropIfExists('subject_teacher');
        Schema::dropIfExists('course_subject');
        Schema::dropIfExists('subjects');
        Schema::dropIfExists('courses');

        // 🏫 ការចុះឈ្មោះ និងតម្លៃសិក្សា
        Schema::dropIfExists('student_enrollments');
        Schema::dropIfExists('major_pricings');
        Schema::dropIfExists('major_degree_levels');
        Schema::dropIfExists('degree_levels');
        Schema::dropIfExists('majors');
        Schema::dropIfExists('departments');
        Schema::dropIfExists('faculties');
        Schema::dropIfExists('generations');
        Schema::dropIfExists('study_shifts');
        Schema::dropIfExists('terms');
        Schema::dropIfExists('semesters');
        Schema::dropIfExists('academic_years');

        // 👨‍🎓 សិស្ស និងឪពុកម្តាយ
        Schema::dropIfExists('student_transfers');
        Schema::dropIfExists('student_scholarships');
        Schema::dropIfExists('student_parents');
        Schema::dropIfExists('students');

        Schema::dropIfExists('student_registers');

        
        // 👨‍🏫 គ្រូ
        Schema::dropIfExists('teachers');

        // 🧍ព័ត៌មានអ្នកប្រើ
        Schema::dropIfExists('user_documents');
        Schema::dropIfExists('user_information');

        // 🏫 សាលា និងកម្រិតសិក្សា
        Schema::dropIfExists('education_levels');
        Schema::dropIfExists('schools');

        Schema::enableForeignKeyConstraints(); // Enable FK checks

    }
};
