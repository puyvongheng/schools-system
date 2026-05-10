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
        Schema::table('score_summaries', function (Blueprint $table) {
            // Drop old foreign key pointing to score_periods
            // Based on SHOW CREATE TABLE, the name is 'score_summaries_score_period_id_foreign'
            try {
                $table->dropForeign('score_summaries_score_period_id_foreign');
            } catch (\Exception $e) {}

            // Add new foreign key pointing to semesters
            $table->foreign('semester_id')->references('id')->on('semesters')->cascadeOnDelete();

            // Make average nullable for individual subject summaries
            $table->decimal('average', 5, 2)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('score_summaries', function (Blueprint $table) {
            $table->dropForeign(['semester_id']);
            $table->foreign('semester_id')->references('id')->on('score_periods')->cascadeOnDelete();
        });
    }
};
