<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * សិក្សាអំពីការបង្កើតតារាងទាក់ទងនឹង DMS    គ្រប់គ្រងកន្លែងស្នាក់នៅសិស្ស
     */
    public function up(): void
    {
        // Dormitories
        Schema::create('dms_dormitories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('Dormitory Name');
            $table->string('location')->nullable();
            $table->integer('total_rooms')->default(0);
            $table->timestamps();
        });

        // Rooms
        Schema::create('dms_rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dormitory_id')->constrained('dms_dormitories')->cascadeOnDelete();
            $table->string('room_number');
            $table->integer('capacity')->default(1);
            $table->timestamps();
        });

        // Beds
        Schema::create('dms_beds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('dms_rooms')->cascadeOnDelete();
            $table->string('bed_number');
            $table->timestamps();
        });

        // Student Room Assignments
        Schema::create('dms_student_room_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('bed_id')->constrained('dms_beds')->cascadeOnDelete();
            $table->timestamp('assigned_at')->useCurrent();
            $table->timestamp('check_out_at')->nullable();
            $table->timestamps();
        });

        // Utilities
        Schema::create('dms_utilities', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('Electricity or Water');
            $table->decimal('rate_per_unit', 10, 2);
            $table->timestamps();
        });

        // Billing Records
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

        // Check-in / Check-out Logs
        Schema::create('dms_check_in_out_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('bed_id')->constrained('dms_beds')->cascadeOnDelete();
            $table->dateTime('check_in')->nullable();
            $table->dateTime('check_out')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::disableForeignKeyConstraints();

        Schema::dropIfExists('dms_check_in_out_logs');
        Schema::dropIfExists('dms_billing_records');
        Schema::dropIfExists('dms_utilities');
        Schema::dropIfExists('dms_student_room_assignments');
        Schema::dropIfExists('dms_beds');
        Schema::dropIfExists('dms_rooms');
        Schema::dropIfExists('dms_dormitories');

        Schema::enableForeignKeyConstraints();
    }
};
