<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Force drop index using raw SQL to ensure it's removed regardless of naming conventions
        try {
            DB::statement("ALTER TABLE student_attendances DROP INDEX uq_attendance");
        } catch (\Exception $e) {
            // Index might not exist
        }

        try {
            DB::statement("ALTER TABLE student_attendances DROP INDEX uq_student_subject_date");
        } catch (\Exception $e) {}

        // Re-ensure the correct unique index is present
        try {
            Schema::table('student_attendances', function (Blueprint $table) {
                // Drop if exists to recreate properly
                try { $table->dropUnique('student_attendance_master_unique'); } catch(\Exception $ex) {}
                
                $table->unique(['student_id', 'student_enrollment_id', 'subject_id', 'attendance_date', 'session'], 'student_attendance_master_unique');
            });
        } catch (\Exception $e) {}
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No-op
    }
};
