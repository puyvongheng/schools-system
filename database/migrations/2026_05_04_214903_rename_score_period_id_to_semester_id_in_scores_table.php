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
        if (Schema::hasColumn('scores', 'score_period_id')) {
            Schema::table('scores', function (Blueprint $table) {
                $table->renameColumn('score_period_id', 'semester_id');
            });
        }

        if (Schema::hasColumn('score_summaries', 'score_period_id')) {
            Schema::table('score_summaries', function (Blueprint $table) {
                $table->renameColumn('score_period_id', 'semester_id');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('scores', 'semester_id')) {
            Schema::table('scores', function (Blueprint $table) {
                $table->renameColumn('semester_id', 'score_period_id');
            });
        }

        if (Schema::hasColumn('score_summaries', 'semester_id')) {
            Schema::table('score_summaries', function (Blueprint $table) {
                $table->renameColumn('semester_id', 'score_period_id');
            });
        }
    }
};
