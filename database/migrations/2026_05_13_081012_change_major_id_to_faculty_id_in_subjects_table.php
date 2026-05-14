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
        Schema::table('subjects', function (Blueprint $table) {
            // Add faculty_id
            if (!Schema::hasColumn('subjects', 'faculty_id')) {
                $table->foreignId('faculty_id')->nullable()->after('name')->constrained('faculties')->onDelete('cascade');
            }

            // Remove major_id
            if (Schema::hasColumn('subjects', 'major_id')) {
                $table->dropForeign(['major_id']);
                $table->dropColumn('major_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('subjects', function (Blueprint $table) {
            if (!Schema::hasColumn('subjects', 'major_id')) {
                $table->foreignId('major_id')->nullable()->after('faculty_id')->constrained('majors')->onDelete('cascade');
            }
            if (Schema::hasColumn('subjects', 'faculty_id')) {
                $table->dropForeign(['faculty_id']);
                $table->dropColumn('faculty_id');
            }
        });
    }
};
