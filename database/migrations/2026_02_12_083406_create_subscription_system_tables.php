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
      Schema::create('services', function (Blueprint $table) {
        $table->id();
        $table->string('service_name', 100);
        $table->string('service_code', 50)->unique();
        $table->text('description')->nullable();
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('subscription_plans', function (Blueprint $table) {
        $table->id();
        $table->foreignId('service_id')
              ->constrained('services')
              ->onDelete('cascade');

        $table->string('plan_name', 100);
        $table->decimal('price', 10, 2);
        $table->enum('billing_cycle', ['monthly', 'yearly', 'lifetime']);
        $table->json('features')->nullable();
        $table->timestamps();
    });

    Schema::create('user_subscriptions', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
        $table->foreignId('plan_id') ->constrained('subscription_plans')->onDelete('cascade');
        $table->string('license_key', 100)->unique();
        $table->dateTime('starts_at');
        $table->dateTime('expires_at')->nullable();
        $table->enum('status', ['active', 'expired', 'suspended']) ->default('active');
        $table->timestamps();
    });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('services');
        Schema::dropIfExists('subscription_plans');
        Schema::dropIfExists('user_subscriptions');
    }
};
