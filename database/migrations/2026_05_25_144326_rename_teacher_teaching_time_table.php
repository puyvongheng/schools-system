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
        Schema::rename('teacher_teaching_time', 'timetables_teacher_teaching_time');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::rename('timetables_teacher_teaching_time', 'teacher_teaching_time');
    }
};
