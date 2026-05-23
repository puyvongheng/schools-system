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
        Schema::table('users', function (Blueprint $table) {
            $columnsToDrop = [
                'two_factor_enabled',
                'two_factor_code',
                'two_factor_expires_at',
                'notify_telegram',
                'notify_email',
                'notify_system',
                'notify_login_email',
                'notify_login_telegram',
                'notify_login_system',
            ];

            foreach ($columnsToDrop as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('two_factor_enabled')->default(false);
            $table->string('two_factor_code')->nullable();
            $table->timestamp('two_factor_expires_at')->nullable();
            $table->boolean('notify_telegram')->default(false);
            $table->boolean('notify_email')->default(false);
            $table->boolean('notify_system')->default(true);
            $table->boolean('notify_login_email')->default(false);
            $table->boolean('notify_login_telegram')->default(false);
            $table->boolean('notify_login_system')->default(false);
        });
    }
};
