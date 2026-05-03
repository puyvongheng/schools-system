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
        Schema::table('cafes_pos_orders', function (Blueprint $table) {
            $table->dropForeign(['branch_id']);
            $table->dropColumn('branch_id');
        });

        Schema::table('cafes_pos_tables', function (Blueprint $table) {
            $table->dropForeign(['branch_id']);
            $table->dropColumn('branch_id');
        });

        Schema::table('cafes_pos_products', function (Blueprint $table) {
            $table->dropForeign(['branch_id']);
            $table->dropColumn('branch_id');
        });

        Schema::dropIfExists('cafes_pos_branches');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::create('cafes_pos_branches', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('address', 255)->nullable();
            $table->string('phone', 12)->nullable();
            $table->string('logo')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('cafes_pos_products', function (Blueprint $table) {
            $table->foreignId('branch_id')->nullable()->constrained('cafes_pos_branches')->onDelete('cascade');
        });

        Schema::table('cafes_pos_tables', function (Blueprint $table) {
            $table->foreignId('branch_id')->nullable()->constrained('cafes_pos_branches')->onDelete('cascade');
        });

        Schema::table('cafes_pos_orders', function (Blueprint $table) {
            $table->foreignId('branch_id')->nullable()->constrained('cafes_pos_branches')->onDelete('cascade');
        });
    }
};
