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
        Schema::table('student_enrollments', function (Blueprint $table) {
            $table->dropForeign(['student_registration_id']);
            $table->dropColumn('student_registration_id');
        });

        Schema::dropIfExists('student_registrations');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No down migration is needed since we are permanently removing this.
    }
};
