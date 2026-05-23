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
        // 1. Add telegram_chat_id to user_information table
        Schema::table('user_information', function (Blueprint $table) {
            $table->foreignId('telegram_chat_id')->nullable()->constrained('telegram_chats')->nullOnDelete();
        });

        // 2. Drop users_telegram table
        Schema::dropIfExists('users_telegram');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Recreate users_telegram table
        Schema::create('users_telegram', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_information_id')->constrained('user_information')->cascadeOnDelete();
            $table->foreignId('telegram_chat_id')->nullable()->constrained('telegram_chats')->cascadeOnDelete();
            $table->timestamps();
        });

        // Remove telegram_chat_id from user_information
        Schema::table('user_information', function (Blueprint $table) {
            $table->dropForeign(['telegram_chat_id']);
            $table->dropColumn('telegram_chat_id');
        });
    }
};
