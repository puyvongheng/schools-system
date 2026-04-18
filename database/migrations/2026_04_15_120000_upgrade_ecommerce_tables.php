<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        // 1. Update Shops table
        Schema::table('shops', function (Blueprint $table) {
            if (!Schema::hasColumn('shops', 'shop_type')) {
                $table->enum('shop_type', ['standard', 'mall'])->default('standard')->after('status');
            }
        });

        // 2. Update Products table
        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'product_metadata')) {
                $table->json('product_metadata')->nullable()->after('product_type');
            }
        });

        // 3. Update Orders table
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'remarks')) {
                $table->text('remarks')->nullable()->after('total');
            }
            if (!Schema::hasColumn('orders', 'payment_flow')) {
                $table->enum('payment_flow', ['pre-pay', 'on-delivery'])->default('on-delivery')->after('remarks');
            }
        });

        // 4. Transform stock_logs to be polymorphic
        Schema::table('stock_logs', function (Blueprint $table) {
            if (!Schema::hasColumn('stock_logs', 'stockable_id')) {
                $table->unsignedBigInteger('stockable_id')->nullable()->after('id');
                $table->string('stockable_type')->nullable()->after('stockable_id');
            }
        });

        // Migrate existing stock logs data
        DB::table('stock_logs')->whereNotNull('product_variant_id')->update([
            'stockable_id' => DB::raw('product_variant_id'),
            'stockable_type' => 'App\Models\Ecommerce\Products\ProductVariant'
        ]);

        Schema::table('stock_logs', function (Blueprint $table) {
             // We keep product_variant_id for backward compatibility for a while, 
             // but make it nullable if it wasn't
             $table->unsignedBigInteger('product_variant_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('shops', function (Blueprint $table) {
            $table->dropColumn('shop_type');
        });
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('product_metadata');
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['remarks', 'payment_flow']);
        });
        Schema::table('stock_logs', function (Blueprint $table) {
            $table->dropColumn(['stockable_id', 'stockable_type']);
        });
    }
};
