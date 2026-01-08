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
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // e.g., 'Pro'
            $table->string('slug')->unique(); // e.g., 'pro'
            $table->text('description')->nullable();

            // Pricing
            $table->decimal('price_monthly', 10, 2)->default(0);
            $table->decimal('price_yearly', 10, 2)->default(0);

            // Visuals for UI
            $table->boolean('is_popular')->default(false);
            $table->string('badge_text')->nullable(); // e.g., "Most Popular"

            $table->timestamps();
        });


        Schema::create('plan_features', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained()->cascadeOnDelete();
            $table->string('key'); // e.g., 'product_limit', 'ai_access'
            $table->string('value'); // e.g., '100', 'true', 'unlimited'
            $table->string('label'); // e.g., '100 Products'
            $table->timestamps();
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('plan_id')->constrained();

            $table->enum('cycle', ['monthly', 'yearly'])->default('monthly');
            $table->decimal('price_paid', 10, 2);

            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->timestamp('cancelled_at')->nullable(); // If user cancels auto-renew

            $table->enum('status', ['active', 'expired', 'cancelled'])->default('active');
            $table->string('payment_method'); // wallet, qr, card

            $table->timestamps();
        });

        Schema::create('promo_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique(); // e.g., "SUMMER2025"
            $table->enum('type', ['percent', 'fixed']); // 20% off or $10 off
            $table->decimal('value', 8, 2); // 20.00
            $table->integer('max_uses')->nullable();
            $table->integer('used_count')->default(0);
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};
