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
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('message')->nullable();


            $table->string('icon')->nullable();               // 🟦 🎓 ✨
            $table->json('tags')->nullable();                // ["student","system"]
            $table->json('meta')->nullable();                // {"student_code":"STU-123"}
            $table->string('category')->nullable();          // student_registration
            $table->integer('priority')->default(1);         // 1=normal, 2=high

            

            $table->timestamp('expires_at')->nullable();
            $table->json('actions')->nullable();   
                    
            $table->enum('type', ['system', 'warning', 'telegram', 'email'])->default('system');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();
        });

        Schema::create('user_notifications', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('notification_id')->constrained('notifications')->onDelete('cascade');

            $table->boolean('is_read')->default(false);
            $table->boolean('send_status')->default(true); // user allowed receive this notification?
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('telegram_users');
        Schema::dropIfExists('user_settings');
        Schema::dropIfExists('user_notifications');
        Schema::dropIfExists('notifications');
    
    }
};
