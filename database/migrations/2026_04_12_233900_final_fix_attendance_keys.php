<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_attendances', function (Blueprint $table) {
            // 1. Drop foreign keys first (they block dropping the unique index)
            try { $table->dropForeign('fk_attendance_enroll'); } catch (\Exception $e) {}
            try { $table->dropForeign('fk_attendance_subject'); } catch (\Exception $e) {}
            
            // 2. Now drop the problematic unique index
            try { $table->dropUnique('uq_attendance'); } catch (\Exception $e) {}
            try { $table->dropIndex('uq_attendance'); } catch (\Exception $e) {}

            // 3. Re-add foreign keys (Laravel will auto-create necessary non-unique indexes)
            try {
                $table->foreign('student_enrollment_id', 'fk_attendance_enroll')
                      ->references('id')->on('student_enrollments')->onDelete('cascade');
                $table->foreign('subject_id', 'fk_attendance_subject')
                      ->references('id')->on('subjects')->onDelete('cascade');
            } catch (\Exception $e) {}

            // 4. Ensure master unique index is correctly defined with 'session'
            try {
                // Drop any existing attempts
                try { $table->dropUnique('student_attendance_master_unique'); } catch (\Exception $ex) {}
                try { $table->dropUnique('student_subject_date_session_unique'); } catch (\Exception $ex) {}

                $table->unique(['student_id', 'subject_id', 'attendance_date', 'session'], 'uq_student_attendance_master');
            } catch (\Exception $e) {}
        });
    }

    public function down(): void
    {
        // No-op
    }
};
