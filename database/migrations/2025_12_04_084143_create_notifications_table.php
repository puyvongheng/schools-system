<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->string('title')->comment('ចំណងជើង ex: ស្សិកសាចុះឈ្មោះ');
            $table->text('message')->nullable()->comment('សារ');
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('user_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade')->comment('អ្នកទទួល');
            $table->foreignId('notification_id')->constrained('notifications')->onDelete('cascade')->comment('សារ');
            $table->boolean('is_read')->default(false)->comment('អាន ឬមិនទាន់អាន');
            $table->boolean('send_status')->default(true)->comment('ផ្ញើ ឬមិនទាន់ផ្ញើ');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('telegram_users');
        Schema::dropIfExists('user_settings');
        Schema::dropIfExists('user_notifications');
        Schema::dropIfExists('notifications');

    }
};
