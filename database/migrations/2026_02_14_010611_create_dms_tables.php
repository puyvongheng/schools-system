<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Study about creating tables related to DMS (Dormitory Management System)
     */
    public function up(): void
    {
        // 1. Dormitories
        Schema::create('dms_dormitories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('Dormitory Name');
            $table->string('location')->nullable();
            $table->integer('total_rooms')->default(0);
            $table->timestamps();
        });

        // 2. Rooms
        Schema::create('dms_rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dormitory_id')->constrained('dms_dormitories')->cascadeOnDelete();
            $table->string('room_number');
            $table->integer('capacity')->default(1);
            $table->timestamps();
        });

        // 3. Beds
        Schema::create('dms_beds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('dms_rooms')->cascadeOnDelete();
            $table->string('bed_number');
            $table->string('type')->default('single');
            $table->string('position')->nullable();
            $table->timestamps();
        });

        // 4. Student Room Assignments
        Schema::create('dms_student_room_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('bed_id')->constrained('dms_beds')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->cascadeOnDelete();
            $table->decimal('admin_fee', 10, 2)->default(0);
            $table->timestamp('assigned_at')->useCurrent();
            $table->timestamp('check_out_at')->nullable();
            $table->timestamps();
        });

        // 5. Academic Year Fees
        Schema::create('dms_academic_year_fees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->string('fee_name')->default('Administration Fee');
            $table->decimal('amount', 10, 2)->default(10.00);
            $table->timestamps();
        });

        // 6. Utilities
        Schema::create('dms_utilities', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('Electricity or Water');
            $table->decimal('rate_per_unit', 10, 2);
            $table->timestamps();
        });

        // 7. Billing Records
        Schema::create('dms_billing_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('dms_rooms')->cascadeOnDelete();
            $table->char('month_year', 7)->comment('YYYY-MM');
            $table->decimal('electricity_units', 8, 2)->default(0);
            $table->decimal('water_units', 8, 2)->default(0);
            $table->decimal('total_amount', 10, 2)->default(0);
            $table->timestamp('generated_at')->useCurrent();
            $table->timestamps();
        });

        // 8. Check-in / Check-out Logs
        Schema::create('dms_check_in_out_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('bed_id')->constrained('dms_beds')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->cascadeOnDelete();
            $table->dateTime('check_in')->nullable();
            $table->dateTime('check_out')->nullable();
            $table->timestamps();
        });

        // 9. Integrate DMS with Core Payments
        if (Schema::hasTable('student_payments')) {
            Schema::table('student_payments', function (Blueprint $table) {
                if (!Schema::hasColumn('student_payments', 'dms_student_room_assignment_id')) {
                    $table->foreignId('dms_student_room_assignment_id')->nullable()->after('student_registration_id')->constrained('dms_student_room_assignments')->nullOnDelete();
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::disableForeignKeyConstraints();

        if (Schema::hasTable('student_payments')) {
            Schema::table('student_payments', function (Blueprint $table) {
                if (Schema::hasColumn('student_payments', 'dms_student_room_assignment_id')) {
                    $table->dropForeign(['dms_student_room_assignment_id']);
                    $table->dropColumn('dms_student_room_assignment_id');
                }
            });
        }

        Schema::dropIfExists('dms_check_in_out_logs');
        Schema::dropIfExists('dms_billing_records');
        Schema::dropIfExists('dms_utilities');
        Schema::dropIfExists('dms_academic_year_fees');
        Schema::dropIfExists('dms_student_room_assignments');
        Schema::dropIfExists('dms_beds');
        Schema::dropIfExists('dms_rooms');
        Schema::dropIfExists('dms_dormitories');

        Schema::enableForeignKeyConstraints();
    }
};
