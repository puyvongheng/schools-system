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
        Schema::create('evaluation_criteria_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::table('evaluation_criteria', function (Blueprint $table) {
            $table->unsignedBigInteger('criteria_group_id')->nullable()->after('category_id');

            $table->foreign('criteria_group_id')
                ->references('id')
                ->on('evaluation_criteria_groups')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('evaluation_criteria', function (Blueprint $table) {
            $table->dropForeign(['criteria_group_id']);
            $table->dropColumn('criteria_group_id');
        });

        Schema::dropIfExists('evaluation_criteria_groups');
    }
};
