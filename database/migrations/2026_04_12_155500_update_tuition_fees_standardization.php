<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Add major_degree_level_id column if it doesn't exist
        if (!Schema::hasColumn('tuition_fees', 'major_degree_level_id')) {
            Schema::table('tuition_fees', function (Blueprint $table) {
                $table->foreignId('major_degree_level_id')->nullable()->after('id')->constrained('major_degree_levels')->onDelete('cascade');
            });

            // 2. Data Migration: Populate major_degree_level_id 
            $fees = DB::table('tuition_fees')->get();
            foreach ($fees as $fee) {
                if (isset($fee->major_id) && isset($fee->degree_level_id)) {
                    $mdlId = DB::table('major_degree_levels')
                        ->where('major_id', $fee->major_id)
                        ->where('degree_level_id', $fee->degree_level_id)
                        ->value('id');
                    
                    if ($mdlId) {
                        DB::table('tuition_fees')->where('id', $fee->id)->update(['major_degree_level_id' => $mdlId]);
                    }
                }
            }
        }

        // 3. Drop old columns and update constraints
        Schema::table('tuition_fees', function (Blueprint $table) {
            // Drop old foreign keys first
            if (Schema::hasColumn('tuition_fees', 'major_id')) {
                try {
                    $table->dropForeign(['major_id']);
                } catch (\Exception $e) {}
            }
            if (Schema::hasColumn('tuition_fees', 'degree_level_id')) {
                try {
                    $table->dropForeign(['degree_level_id']);
                } catch (\Exception $e) {}
            }
        });

        Schema::table('tuition_fees', function (Blueprint $table) {
            // Now drop unique constraint
            try {
                $table->dropUnique('tuition_fees_unique_constraint');
            } catch (\Exception $e) {}
            
            // Drop columns
            if (Schema::hasColumn('tuition_fees', 'major_id')) {
                $table->dropColumn('major_id');
            }
            if (Schema::hasColumn('tuition_fees', 'degree_level_id')) {
                $table->dropColumn('degree_level_id');
            }
            
            // Make column non-nullable
            $table->unsignedBigInteger('major_degree_level_id')->nullable(false)->change();
            
            // Add new unique constraint
            $table->unique(['major_degree_level_id', 'academic_year_id', 'year_level'], 'tuition_fees_unique_constraint');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tuition_fees', function (Blueprint $table) {
            $table->dropUnique('tuition_fees_unique_constraint');
            // Re-add old columns (without data restoration for simplicity in down migration)
            $table->foreignId('major_id')->nullable()->constrained('majors')->onDelete('cascade');
            $table->foreignId('degree_level_id')->nullable()->constrained('degree_levels')->onDelete('cascade');
            
            $table->dropForeign(['major_degree_level_id']);
            $table->dropColumn('major_degree_level_id');
            $table->unique(['major_id', 'degree_level_id', 'academic_year_id', 'year_level'], 'tuition_fees_unique_constraint');
        });
    }
};
