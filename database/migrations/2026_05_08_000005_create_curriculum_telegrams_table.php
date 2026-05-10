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
        Schema::create('curriculum_telegrams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('curriculum_id')->constrained('curriculums')->onDelete('cascade');
            $table->string('chat_id')->comment('Telegram Chat ID or Channel ID');
            $table->string('thread_id')->nullable()->comment('For Telegram Groups with Topics');
            $table->string('type')->default('student')->comment('student, parent, teacher, admin');
            $table->string('group_name')->nullable();
            $table->string('invite_link')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('curriculum_telegrams');
    }
};
