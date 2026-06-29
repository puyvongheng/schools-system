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
        Schema::table('curriculums', function (Blueprint $table) {
            $table->dropForeign(['telegram_chat_id']);
            $table->dropColumn('telegram_chat_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('curriculums', function (Blueprint $table) {
            $table->foreignId('telegram_chat_id')->nullable()->constrained('telegram_chats')->nullOnDelete()->comment('Telegram Group for this class/curriculum');
        });
    }
};
