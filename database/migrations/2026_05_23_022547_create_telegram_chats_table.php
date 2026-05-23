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
        Schema::create('telegram_chats', function (Blueprint $table) {
            $table->id();
            // ភ្ជាប់ទៅកាន់ users_telegram (បើលុបគណនី Telegram User ឱ្យលុប Group ចោល - Cascade)
            $table->foreignId('telegram_user_id')->constrained('users_telegram')->onDelete('cascade');
            $table->string('chat_id')->unique(); // ផ្ទុក Telegram Chat ID (មានសញ្ញាដក - នៅពីមុខសម្រាប់ Group/Channel)
            $table->string('title'); // ឈ្មោះ Group/Channel
            $table->string('photo_url')->nullable(); // រូបភាព Group/Channel
            $table->enum('type', ['person', 'group', 'supergroup', 'channel'])->default('group');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('telegram_chats');
    }
};
