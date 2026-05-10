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
        Schema::table('evaluations', function (Blueprint $table) {
            $table->string('hashed_student_token')->nullable()->unique()->after('student_id');
            // យើងអនុញ្ញាតឱ្យ student_id ទៅជា nullable សម្រាប់ករណី Anonymous ខ្លាំង
            $table->unsignedBigInteger('student_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('evaluations', function (Blueprint $table) {
            $table->dropColumn('hashed_student_token');
            $table->unsignedBigInteger('student_id')->nullable(false)->change();
        });
    }
};
