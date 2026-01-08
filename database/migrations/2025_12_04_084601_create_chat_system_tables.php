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

        // ------------------- Chat Channels ------------------- //
        Schema::create('chat_channels', function (Blueprint $table) {

            $table->id();
            // 🏪 ភ្ជាប់ទៅហាង (ប្រើសម្រាប់ Buyer–Seller Chat ឬ ខល Support)
            $table->foreignId('shop_id')->nullable()->constrained('shops')->nullOnDelete()->comment('ID ហាង ប្រសិនបើជា chat របស់ហាង');
            // 🏫 ភ្ជាប់ទៅសាលា (ប្រើសម្រាប់ Class Chat / Teacher–Student)
            $table->foreignId('school_id')->nullable()->constrained('schools')->nullOnDelete()->comment('ID សាលា ប្រសិនបើជា chat របស់សាលា');
            // 👥 ឈ្មោះជាក្រុម (Group Chat)
            $table->string('name')->nullable()->comment('ឈ្មោះក្រុម chat');
            // 🖼 រូបក្រុម
            $table->string('avatar')->nullable()->comment('រូបតំណាងក្រុម chat');
            // 👤 មនុស្សបង្កើតក្រុម (Owner)
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete()->comment('អ្នកបង្កើតក្រុម chat');
            // 🔑 UUID សម្រាប់ប្រើជាផ្លូវការunique uuid for WebSocket room
            $table->string('channel_uuid')->unique()->comment('UUID សម្រាប់ room chat');
            // ✨ ប្រភេទ Channel
            $table->enum('type', ['private', 'group'])->default('private')->comment('private = 1-on-1, group = chat ជាក្រុម');
            $table->timestamps();
        });



        // ------------------- Chat Participants ------------------- //
        Schema::create('chat_participants', function (Blueprint $table) {
            $table->id();
            // 📌 Channel ID
            $table->foreignId('channel_id')->constrained('chat_channels')->onDelete('cascade')->comment('Channel ដែល user ចូលរួម');
            // 👤 User ID
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade')->comment('អ្នកប្រើដែលចូលរួមក្នុងក្រុម');
            // 🎖 Role ក្នុងក្រុម
            $table->enum('role', ['owner', 'admin', 'member'])->default('member')->comment('តួនាទីក្នុងក្រុម: owner/admin/member');
            $table->timestamp('joined_at')->useCurrent()->comment('ថ្ងៃ join ចូលបទមួយ');
            $table->timestamp('left_at')->nullable()->comment('ថ្ងៃចាកចេញពីក្រុម');
            $table->timestamps();
        });


        // ------------------ Chat Messages ------------------- //
        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            // 📌 Channel ID
            $table->foreignId('channel_id')->constrained('chat_channels')->onDelete('cascade')->comment('Channel ដែល message នេះស្ថិតនៅ');
            // 👤 Sender ID
            $table->foreignId('sender_id')->constrained('users')->onDelete('cascade')->comment('អ្នកផ្ញើសារ');
            // 🛡 សារ​បានចាក់សោ (encrypted)
            $table->text('message_encrypted')->nullable()->comment('សារ​ដែល​បានចាក់សោ');
            // ✍ សារ​មិនបានចាក់សោ (plain)
            $table->text('message_plain')->nullable()->comment('សារ​សរសេរធម្មតា (មិនបានចាក់សោ)');
            // 🔘 Flag
            $table->boolean('is_encrypted')->default(true)->comment('true = encrypted, false = plain');
            // 🎨 ប្រភេទសារ
            $table->string('message_type')->default('text')->comment('ប្រភេទសារ: text, emoji, sticker, image, video, audio, file, system');
            // 📎 Attachment (sticker ID, image path, file, video…)
            $table->string('attachment')->nullable()->comment('ឯកសារ ឬ path រូបភាព/video/audio/sticker');
            // ⏱ Audio / Video duration
            $table->integer('duration')->nullable()->comment('រយៈពេលសម្លេង ឬ វីដេអូ (វិនាទី)');
            // 📄 File info

            $table->string('file_name')->nullable()->comment('ឈ្មោះ file ប្រសិនបើមាន');
            $table->bigInteger('file_size')->nullable()->comment('ទំហំ file (bytes)');
            // 👁️ Read status
            $table->boolean('is_read')->default(false)->comment('១ = អានរួច, ០ = មិនទាន់អាន');
            $table->timestamp('read_at')->nullable()->comment('ពេលវេលាអាន message');
            $table->timestamps();
        });
        Schema::create('chat_message_seen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('message_id')->constrained('chat_messages')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->timestamp('seen_at')->nullable();
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {

        
    }
};
