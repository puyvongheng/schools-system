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
        if (!Schema::hasColumn('student_registrations', 'major_degree_level_id')) {
            Schema::table('student_registrations', function (Blueprint $table) {
                $table->foreignId('major_degree_level_id')->nullable()->after('academic_year_id')->constrained('major_degree_levels')->onDelete('set null');
            });

            // 2. Data Migration: Populate major_degree_level_id
            $regs = DB::table('student_registrations')->get();
            foreach ($regs as $reg) {
                if (isset($reg->major_id) && isset($reg->degree_level_id)) {
                    $mdlId = DB::table('major_degree_levels')
                        ->where('major_id', $reg->major_id)
                        ->where('degree_level_id', $reg->degree_level_id)
                        ->value('id');
                    
                    if ($mdlId) {
                        DB::table('student_registrations')->where('id', $reg->id)->update(['major_degree_level_id' => $mdlId]);
                    }
                }
            }
        }

        // 3. Drop old columns
        Schema::table('student_registrations', function (Blueprint $table) {
            if (Schema::hasColumn('student_registrations', 'major_id')) {
                try {
                    $table->dropForeign(['major_id']);
                } catch (\Exception $e) {}
                $table->dropColumn('major_id');
            }
            if (Schema::hasColumn('student_registrations', 'degree_level_id')) {
                try {
                    $table->dropForeign(['degree_level_id']);
                } catch (\Exception $e) {}
                $table->dropColumn('degree_level_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('student_registrations', function (Blueprint $table) {
            $table->foreignId('major_id')->nullable()->constrained('majors');
            $table->foreignId('degree_level_id')->nullable()->constrained('degree_levels');
            $table->dropForeign(['major_degree_level_id']);
            $table->dropColumn('major_degree_level_id');
        });
    }
};
