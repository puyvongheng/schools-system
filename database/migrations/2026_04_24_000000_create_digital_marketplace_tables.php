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
        // 1. Products
        Schema::create('digital_marketplace_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('title');
            $table->text('description')->nullable();
            $table->enum('type', ['image', 'video', 'series', 'audio', 'file', 'account_pro']);
            $table->decimal('price', 10, 2)->default(0);
            $table->boolean('is_free')->default(false);
            $table->string('thumbnail')->nullable();
            $table->enum('access_type', ['one_time', 'subscription'])->default('one_time');
            $table->string('slug')->nullable();
            $table->foreignId('category_id')->nullable();
            $table->foreignId('child_category_id')->nullable();
            $table->timestamps();
        });

        // 2. Series
        Schema::create('digital_marketplace_series', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('digital_marketplace_products')->onDelete('cascade');
            $table->string('title');
            $table->text('description')->nullable();
            $table->integer('total_episodes')->default(0);
            $table->timestamps();
        });

        // 3. Episodes
        Schema::create('digital_marketplace_episodes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('series_id')->constrained('digital_marketplace_series')->onDelete('cascade');
            $table->integer('episode_number');
            $table->string('title');
            $table->text('video_url')->nullable();
            $table->integer('duration')->nullable(); // in seconds
            $table->boolean('is_free')->default(false);
            $table->timestamps();
        });

        // 4. Product Assets
        Schema::create('digital_marketplace_product_assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('digital_marketplace_products')->onDelete('cascade');
            $table->enum('file_type', ['image', 'video', 'series', 'audio', 'file', 'account_pro', 'document']);
            $table->text('file_url');
            $table->bigInteger('file_size')->nullable();
            $table->string('title')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        // 5. Subscriptions
        Schema::create('digital_marketplace_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('plan_name');
            $table->decimal('price', 10, 2);
            $table->date('start_date');
            $table->date('end_date');
            $table->enum('status', ['active', 'expired', 'cancelled'])->default('active');
            $table->timestamps();
        });

        // 6. Orders
        Schema::create('digital_marketplace_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->decimal('total_price', 10, 2);
            $table->enum('status', ['pending', 'paid', 'cancelled'])->default('pending');
            $table->timestamps();
        });

        // 7. Order Items
        Schema::create('digital_marketplace_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('digital_marketplace_orders')->onDelete('cascade');
            $table->foreignId('product_id')->constrained('digital_marketplace_products')->onDelete('cascade');
            $table->decimal('price', 10, 2);
            $table->timestamps();
        });

        // 8. Payments
        Schema::create('digital_marketplace_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('digital_marketplace_orders')->onDelete('cascade');
            $table->string('method'); // e.g., 'ABA', 'Wing', 'Wallet'
            $table->string('transaction_id')->nullable();
            $table->decimal('amount', 10, 2);
            $table->enum('status', ['pending', 'success', 'failed'])->default('pending');
            $table->timestamps();
        });

        // 9. User Access
        Schema::create('digital_marketplace_user_access', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('product_id')->constrained('digital_marketplace_products')->onDelete('cascade');
            $table->foreignId('asset_id')->nullable()->constrained('digital_marketplace_product_assets')->onDelete('set null');
            $table->enum('access_type', ['purchase', 'subscription']);
            $table->timestamp('granted_at')->useCurrent();
            $table->timestamps();
        });

        // 10. Categories
        Schema::create('digital_marketplace_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->foreignId('parent_id')->nullable()->constrained('digital_marketplace_categories')->onDelete('cascade');
            $table->string('icon')->nullable();
            $table->timestamps();
        });

        // 11. Stores
        Schema::create('digital_marketplace_stores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('logo')->nullable();
            $table->string('banner')->nullable();
            $table->string('brand_color')->default('#000000');
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('digital_marketplace_stores');
        Schema::dropIfExists('digital_marketplace_categories');
        Schema::dropIfExists('digital_marketplace_user_access');
        Schema::dropIfExists('digital_marketplace_payments');
        Schema::dropIfExists('digital_marketplace_order_items');
        Schema::dropIfExists('digital_marketplace_orders');
        Schema::dropIfExists('digital_marketplace_subscriptions');
        Schema::dropIfExists('digital_marketplace_product_assets');
        Schema::dropIfExists('digital_marketplace_episodes');
        Schema::dropIfExists('digital_marketplace_series');
        Schema::dropIfExists('digital_marketplace_products');
    }
};
