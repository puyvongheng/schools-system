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
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'orderNumber')) {
                $table->string('orderNumber')->nullable()->unique()->after('id');
            }
            if (!Schema::hasColumn('orders', 'shop_id')) {
                $table->foreignId('shop_id')->nullable()->after('user_id')->constrained('shops')->onDelete('cascade');
            }
            if (!Schema::hasColumn('orders', 'totalPrice')) {
                $table->decimal('totalPrice', 12, 2)->default(0)->after('shop_id');
            }
            if (!Schema::hasColumn('orders', 'subtotal')) {
                $table->decimal('subtotal', 12, 2)->default(0)->after('totalPrice');
            }
            if (!Schema::hasColumn('orders', 'discount')) {
                $table->decimal('discount', 12, 2)->default(0)->after('subtotal');
            }
            if (!Schema::hasColumn('orders', 'tax')) {
                $table->decimal('tax', 12, 2)->default(0)->after('discount');
            }
            if (!Schema::hasColumn('orders', 'shipping')) {
                $table->decimal('shipping', 12, 2)->default(0)->after('tax');
            }
        });

        Schema::table('order_items', function (Blueprint $table) {
            if (!Schema::hasColumn('order_items', 'product_id')) {
                $table->foreignId('product_id')->nullable()->after('order_id')->constrained('products')->onDelete('cascade');
            }
            if (!Schema::hasColumn('order_items', 'subtotal')) {
                $table->decimal('subtotal', 12, 2)->default(0)->after('price');
            }
            if (!Schema::hasColumn('order_items', 'discount')) {
                $table->decimal('discount', 12, 2)->default(0)->after('subtotal');
            }
            if (!Schema::hasColumn('order_items', 'total')) {
                $table->decimal('total', 12, 2)->default(0)->after('discount');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['orderNumber', 'shop_id', 'totalPrice', 'subtotal', 'discount', 'tax', 'shipping']);
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn(['product_id', 'subtotal', 'discount', 'total']);
        });
    }
};
