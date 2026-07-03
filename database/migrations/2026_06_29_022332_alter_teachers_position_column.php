<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teachers', function (Blueprint $table) {
            $table->string('position', 100)->default('teacher')->change();
        });

        DB::table('teachers')->where('position', 'principal')->update(['position' => 'rector']);
        DB::table('teachers')->where('position', 'vice_principal')->update(['position' => 'vice_rector']);
    }

    public function down(): void
    {
        Schema::table('teachers', function (Blueprint $table) {
            $table->enum('position', ['teacher', 'principal', 'head_of_department', 'vice_principal'])->default('teacher')->change();
        });
    }
};
