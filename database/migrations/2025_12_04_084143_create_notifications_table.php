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

        Schema::create('user_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            // Allow or disable types of notifications
            $table->boolean('system_enabled')->default(true);
            $table->boolean('telegram_enabled')->default(true);
            $table->boolean('email_enabled')->default(true);
            $table->boolean('sound_enabled')->default(true);

            $table->timestamps();
        });

        Schema::create('telegram_users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');

            $table->string('telegram_chat_id')->unique();
            $table->boolean('active')->default(true);

            $table->timestamps();
        });


        
        Schema::create('scheduled_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            // Optional: bind to template or custom message
            $table->foreignId('template_id')
                ->nullable()
                ->constrained('notification_templates')
                ->nullOnDelete();
            // Event title & message (custom by user)
            $table->string('title');
            $table->text('message')->nullable();
            // Schedule type
            $table->enum('schedule_type', ['daily', 'weekly', 'monthly', 'once']);
            // One-time event
            $table->dateTime('run_at')->nullable();
            // Weekly
            $table->integer('day_of_week')->nullable(); // 1-7
            // Monthly
            $table->integer('day_of_month')->nullable(); // 1-31
            // Time (for daily/weekly/monthly)
            $table->time('time')->default('08:00:00');
            // For shared events
            $table->json('payload')->nullable(); // variables for template
            $table->boolean('active')->default(true);
            $table->timestamps();
        });



        Schema::create('scheduled_notifications', function (Blueprint $table) {
            $table->id();

            $table->string('name'); // example: Monthly Report Scheduler
            $table->foreignId('template_id')->constrained('notification_templates')->cascadeOnDelete();
            // schedule config
            $table->enum('schedule_type', ['daily', 'weekly', 'monthly', 'once']);
            $table->dateTime('run_at')->nullable(); // for one-time
            $table->integer('day_of_month')->nullable(); // ex: 1 = day 1
            $table->integer('day_of_week')->nullable(); // 1=Monday ... 7=Sunday
            $table->time('time')->default('08:00:00');

            // Filter who receive
            $table->json('target_users')->nullable();
            // ex: ["admin","manager"] or [5,10,22] user ids
            $table->boolean('active')->default(true);
            $table->timestamps();
        });



        Schema::create('khqr_settings', function (Blueprint $table) {
            $table->id();

            // Owner of this KHQR config
            $table->foreignId('school_id')->nullable()->constrained('schools')->nullOnDelete();
            $table->foreignId('shop_id')->nullable()->constrained('shops')->nullOnDelete();

            $table->string('merchant_id')->nullable();
            $table->string('account_number')->nullable();
            $table->string('store_label')->nullable();
            $table->string('terminal_label')->nullable();
            $table->string('city')->default('Phnom Penh');
            $table->string('currency')->default('USD');

            $table->integer('qr_expiry_minutes')->default(60);
            $table->string('secret_key')->nullable()->comment('For MD5 or validation');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });



        Schema::create('invoice_settings', function (Blueprint $table) {
            $table->id();

            // Who owns this config (school or shop)
            $table->foreignId('school_id')->nullable()->constrained('schools')->nullOnDelete();
            $table->foreignId('shop_id')->nullable()->constrained('shops')->nullOnDelete();

       
            $table->enum('number_reset_type', ['never', 'yearly', 'monthly'])
                ->default('yearly')->comment('Reset invoice number by year or month');
                
            $table->integer('current_invoice_number')->default(1);
            $table->integer('current_receipt_number')->default(1);

            $table->string('signature')->nullable()->comment('Signature image path');
            $table->string('footer_text')->nullable()->comment('Footer note');

            $table->boolean('show_logo')->default(true);
            $table->boolean('show_stamp')->default(false);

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
