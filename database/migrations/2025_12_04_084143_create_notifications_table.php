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
            $table->string('title')->comment('ចំណងជើង ex: ស្សិកសាចុះឈ្មោះ');
            $table->text('message')->nullable()->comment('សារ');


            $table->string('icon')->nullable()->comment('រូបតំណាង');               
            $table->json('tags')->nullable()->comment('ស្លាក');              
            $table->json('meta')->nullable()->comment('ទិន្នន័យបន្ថែម');         
            $table->string('category')->nullable()->comment('ប្រភេទ');       
            $table->integer('priority')->default(1)->comment('លំដាប់');         

            

            $table->timestamp('expires_at')->nullable();
            $table->json('actions')->nullable()->comment('ទិន្នន័យបន្ថែម');   
                    
            $table->enum('type', ['system', 'warning', 'telegram', 'email'])->default('system')->comment('ប្រភេទ');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete()->comment('អ្នកបង្កើត');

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
