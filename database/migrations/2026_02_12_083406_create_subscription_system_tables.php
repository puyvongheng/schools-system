<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('subscription_history');
        Schema::dropIfExists('user_subscriptions');
        Schema::dropIfExists('subscription_plans');
        Schema::dropIfExists('services');

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('service_name', 100);
            $table->string('service_code', 50)->unique();
            $table->text('description')->nullable();
            $table->string('icon')->nullable();         // emoji or icon key
            $table->string('color', 20)->nullable();    // brand color
            $table->string('category')->nullable();     // AI, Design, Video...
            $table->boolean('is_active')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained('services')->onDelete('cascade');
            $table->string('plan_name', 100);
            $table->string('plan_code', 50)->nullable();
            $table->decimal('price', 10, 2);
            $table->decimal('price_yearly', 10, 2)->nullable();
            $table->enum('billing_cycle', ['monthly', 'yearly', 'lifetime'])->default('monthly');
            $table->json('features')->nullable();
            $table->integer('max_users')->default(1);
            $table->bigInteger('storage_mb')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_popular')->default(false);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('user_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('plan_id')->constrained('subscription_plans')->onDelete('cascade');
            $table->string('license_key', 100)->unique()->nullable();
            $table->dateTime('starts_at');
            $table->dateTime('expires_at')->nullable();
            $table->enum('status', ['active', 'expired', 'cancelled', 'suspended', 'trial'])->default('active');
            $table->enum('billing_cycle', ['monthly', 'yearly', 'lifetime'])->default('monthly');
            $table->decimal('paid_amount', 10, 2)->nullable();
            $table->string('payment_method')->nullable();   // card, aba, wing...
            $table->string('transaction_ref')->nullable();
            $table->json('meta')->nullable();               // extra data
            $table->boolean('auto_renew')->default(true);
            $table->timestamps();
        });

        Schema::create('subscription_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->constrained('user_subscriptions')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('action');   // subscribed, renewed, cancelled, upgraded, expired
            $table->text('note')->nullable();
            $table->decimal('amount', 10, 2)->nullable();
            $table->string('performed_by')->nullable(); // admin / system / user
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_history');
        Schema::dropIfExists('user_subscriptions');
        Schema::dropIfExists('subscription_plans');
        Schema::dropIfExists('services');
    }
};

