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
        Schema::table('evaluation_forms', function (Blueprint $table) {
            $table->boolean('requires_login')->default(false)->after('is_active');
            $table->integer('response_limit')->nullable()->after('requires_login');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('evaluation_forms', function (Blueprint $table) {
            $table->dropColumn(['requires_login', 'response_limit']);
        });
    }
};
