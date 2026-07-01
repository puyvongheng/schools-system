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
        Schema::table('user_information', function (Blueprint $table) {
            $table->dropForeign(['telegram_chat_id']);
            $table->dropColumn('telegram_chat_id');
        });

        Schema::dropIfExists('telegram_chats');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Down migration remains empty as we don't want to restore dropped tables.
    }
};
