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
        Schema::table('dms_student_room_assignments', function (Blueprint $table) {
            $table->decimal('admin_fee', 10, 2)->default(0)->after('academic_year_id');
        });
    }

    public function down(): void
    {
        Schema::table('dms_student_room_assignments', function (Blueprint $table) {
            $table->dropColumn('admin_fee');
        });
    }
};
