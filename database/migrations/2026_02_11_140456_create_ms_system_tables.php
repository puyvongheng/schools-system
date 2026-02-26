<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

    /**
     * ការបង្កើតតារាង ms system ​សម្រាប់ ការជជែកគ្នា ​និង​ការផ្ញើសារ excample ឆាតក្នុងប្រព័ន្ធ
     */
    public function up(): void
    {
        /*
        |--------------------------------------------------------------------------
        | MS Conversations (បន្ទប់ជជែក)
        |--------------------------------------------------------------------------
        */
        Schema::create('ms_conversations', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['private','group'])->default('private')->comment('ប្រភេទជជែក');
            $table->string('name')->nullable()->comment('ឈ្មោះ Group');
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });

        /*
        |--------------------------------------------------------------------------
        | MS Conversation Users (អ្នកចូលរួម)
        |--------------------------------------------------------------------------
        */
        Schema::create('ms_conversation_users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')
                  ->constrained('ms_conversations')
                  ->cascadeOnDelete();
            $table->foreignId('user_id')
                  ->constrained('users')
                  ->cascadeOnDelete();
            $table->timestamp('joined_at')->useCurrent();

            $table->unique(['conversation_id','user_id']);
        });

        /*
        |--------------------------------------------------------------------------
        | MS Messages (សារ)
        |--------------------------------------------------------------------------
        */
        Schema::create('ms_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')
                  ->constrained('ms_conversations')
                  ->cascadeOnDelete();
            $table->foreignId('sender_id')
                  ->constrained('users')
                  ->cascadeOnDelete();
            $table->text('message')->nullable()
                  ->comment('ខ្លឹមសារសារ');
            $table->enum('message_type',['text','image','file'])
                  ->default('text');
            $table->timestamps();
        });

        /*
        |--------------------------------------------------------------------------
        | MS Message Attachments (ឯកសារភ្ជាប់)
        |--------------------------------------------------------------------------
        */
        Schema::create('ms_message_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('message_id')
                  ->constrained('ms_messages')
                  ->cascadeOnDelete();
            $table->string('file_path')
                  ->comment('ទីតាំងឯកសារ');
            $table->string('file_type')->nullable();
            $table->timestamps();
        });

        /*
        |--------------------------------------------------------------------------
        | MS Message Reads (ស្ថានភាពអាន)
        |--------------------------------------------------------------------------
        */
        Schema::create('ms_message_reads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('message_id')
                  ->constrained('ms_messages')
                  ->cascadeOnDelete();
            $table->foreignId('user_id')
                  ->constrained('users')
                  ->cascadeOnDelete();
            $table->timestamp('read_at')->useCurrent();

            $table->unique(['message_id','user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ms_message_reads');
        Schema::dropIfExists('ms_message_attachments');
        Schema::dropIfExists('ms_messages');
        Schema::dropIfExists('ms_conversation_users');
        Schema::dropIfExists('ms_conversations');
    }
};
