<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('teachers')
            ->whereNotIn('position', ['teacher', 'management'])
            ->update(['position' => 'management']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
