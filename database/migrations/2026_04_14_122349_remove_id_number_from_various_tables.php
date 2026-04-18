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
        if (Schema::hasColumn('user_information', 'id_number')) {
            Schema::table('user_information', function (Blueprint $table) {
                $table->dropColumn('id_number');
            });
        }

        if (Schema::hasColumn('scholarship_candidates', 'id_number')) {
            Schema::table('scholarship_candidates', function (Blueprint $table) {
                $table->dropColumn('id_number');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasColumn('user_information', 'id_number')) {
            Schema::table('user_information', function (Blueprint $table) {
                $table->string('id_number')->nullable()->unique()->after('gender');
            });
        }

        if (!Schema::hasColumn('scholarship_candidates', 'id_number')) {
            Schema::table('scholarship_candidates', function (Blueprint $table) {
                $table->string('id_number')->unique()->after('dob');
            });
        }
    }
};
