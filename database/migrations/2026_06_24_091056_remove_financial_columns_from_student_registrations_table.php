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
        Schema::table('student_registrations', function (Blueprint $table) {
            $table->dropColumn([
                'total_fee',
                'discount_amount',
                'scholarship_percentage',
                'final_fee',
                'status',
                'remarks',
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('student_registrations', function (Blueprint $table) {
            $table->decimal('total_fee', 10, 2)->default(0);
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->decimal('scholarship_percentage', 5, 2)->default(0);
            $table->decimal('final_fee', 10, 2)->default(0);
            $table->string('status')->default('pending');
            $table->text('remarks')->nullable();
        });
    }
};
