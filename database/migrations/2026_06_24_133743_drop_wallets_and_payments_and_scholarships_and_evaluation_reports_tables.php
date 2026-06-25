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
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('student_payments');
        Schema::dropIfExists('student_scholarships');
        Schema::dropIfExists('scholarship_candidates');
        Schema::dropIfExists('scholarships');
        Schema::dropIfExists('payment_methods');
        Schema::dropIfExists('wallets');
        Schema::dropIfExists('evaluation_reports');
        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
