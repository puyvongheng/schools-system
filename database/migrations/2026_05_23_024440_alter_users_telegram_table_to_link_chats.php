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
        Schema::table('users_telegram', function (Blueprint $table) {
            // Drop old profile columns
            if (Illuminate\Support\Facades\DB::getDriverName() !== 'sqlite') {
                if (Schema::hasColumn('users_telegram', 'telegram_id')) {
                    $table->dropColumn('telegram_id');
                }
                if (Schema::hasColumn('users_telegram', 'username')) {
                    $table->dropColumn('username');
                }
                if (Schema::hasColumn('users_telegram', 'first_name')) {
                    $table->dropColumn('first_name');
                }
                if (Schema::hasColumn('users_telegram', 'last_name')) {
                    $table->dropColumn('last_name');
                }
                if (Schema::hasColumn('users_telegram', 'photo_url')) {
                    $table->dropColumn('photo_url');
                }
            }

            // Add the new foreign key to telegram_chats
            $table->foreignId('telegram_chat_id')->nullable()->constrained('telegram_chats')->cascadeOnDelete();
        });

        Schema::table('telegram_chats', function (Blueprint $table) {
            if (Schema::hasColumn('telegram_chats', 'telegram_user_id')) {
                $table->dropForeign(['telegram_user_id']);
                $table->dropColumn('telegram_user_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users_telegram', function (Blueprint $table) {
            $table->dropForeign(['telegram_chat_id']);
            $table->dropColumn('telegram_chat_id');
            
            $table->bigInteger('telegram_id')->unique()->nullable();
            $table->string('username')->nullable();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('photo_url')->nullable();
        });
    }
};
