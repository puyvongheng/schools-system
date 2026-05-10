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
        Schema::table('student_payments', function (Blueprint $table) {
            $table->foreignId('dms_student_room_assignment_id')->nullable()->after('student_registration_id')->constrained('dms_student_room_assignments')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('student_payments', function (Blueprint $table) {
            $table->dropForeign(['dms_student_room_assignment_id']);
            $table->dropColumn('dms_student_room_assignment_id');
        });
    }
};
