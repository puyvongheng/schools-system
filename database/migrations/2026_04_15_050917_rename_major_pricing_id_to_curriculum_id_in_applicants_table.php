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
        Schema::table('applicants', function (Blueprint $table) {
            $table->dropForeign(['major_pricing_id']);
            $table->renameColumn('major_pricing_id', 'curriculum_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('applicants', function (Blueprint $table) {
            $table->renameColumn('curriculum_id', 'major_pricing_id');
            $table->foreign('major_pricing_id')->references('id')->on('major_pricings')->nullOnDelete();
        });
    }
};
