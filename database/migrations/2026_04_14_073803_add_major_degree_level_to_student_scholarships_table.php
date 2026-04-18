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
        Schema::table('student_scholarships', function (Blueprint $table) {
            $table->foreignId('major_degree_level_id')->nullable()->after('scholarship_id')->constrained('major_degree_levels')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('student_scholarships', function (Blueprint $table) {
            $table->dropForeign(['major_degree_level_id']);
            $table->dropColumn('major_degree_level_id');
        });
    }
};
