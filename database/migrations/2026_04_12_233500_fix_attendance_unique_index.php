<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Add column if it doesn't exist
        if (!Schema::hasColumn('student_attendances', 'session')) {
            Schema::table('student_attendances', function (Blueprint $table) {
                $table->integer('session')->default(1)->after('attendance_date')->comment('1, 2, 3...');
            });
        }

        // 2. Drop EVERY possible unique index that doesn't include 'session'
        $indicesToDrop = [
            'uq_attendance', // The one causing the current error
            'uq_student_subject_date',
            'student_attendances_student_id_subject_id_attendance_date_unique',
            'student_attendances_student_enrollment_id_subject_id_attendance_date_unique',
        ];

        foreach ($indicesToDrop as $index) {
            $this->dropIndexIfExists($index);
        }

        // 3. Add the definitive new unique index including 'session'
        try {
            Schema::table('student_attendances', function (Blueprint $table) {
                $table->unique(['student_id', 'student_enrollment_id', 'subject_id', 'attendance_date', 'session'], 'student_attendance_master_unique');
            });
        } catch (\Exception $e) {
            // Log or ignore if already exists
        }
    }

    private function dropIndexIfExists($indexName)
    {
        try {
            Schema::table('student_attendances', function (Blueprint $table) use ($indexName) {
                $table->dropUnique($indexName);
            });
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    public function down(): void
    {
        try {
            Schema::table('student_attendances', function (Blueprint $table) {
                $table->dropUnique('student_attendance_master_unique');
                if (Schema::hasColumn('student_attendances', 'session')) {
                    $table->dropColumn('session');
                }
            });
        } catch (\Exception $e) {}
    }
};
