<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {


        // ── 2. Products / Menu items ─────────────────────────────────────────────
        Schema::create('cafes_pos_products', function (Blueprint $table) {
            $table->id();

            $table->string('name', 150);
            $table->string('category', 80)->nullable();
            $table->decimal('price', 10, 2);
            $table->string('unit_name')->nullable(); // e.g., Bag, Bottle
            $table->string('subunit_name')->nullable(); // e.g., Gram, Piece
            $table->decimal('conversion_factor', 10, 2)->default(1); // e.g., 1 Bag = 1000 Grams
            $table->string('image')->nullable();
            $table->json('tags')->nullable();
            $table->boolean('is_available')->default(true);
            $table->timestamps();
        });

        // ── 3. Seating tables ────────────────────────────────────────────────────
        Schema::create('cafes_pos_tables', function (Blueprint $table) {
            $table->id();

            $table->string('table_number', 20);
            $table->integer('capacity')->default(2);
            $table->enum('status', ['available', 'occupied', 'reserved'])->default('available');
            $table->timestamps();
        });

        // ── 4. Orders ────────────────────────────────────────────────────────────
        Schema::create('cafes_pos_orders', function (Blueprint $table) {
            $table->id();

            $table->foreignId('table_id')->nullable()->constrained('cafes_pos_tables')->onDelete('set null');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->enum('order_type', ['dine_in', 'take_away', 'delivery', 'online']);
            $table->enum('status', ['pending', 'preparing', 'served', 'paid', 'cancelled'])->default('pending');
            $table->decimal('subtotal', 10, 2)->default(0);
            $table->decimal('tax', 10, 2)->default(0);
            $table->decimal('discount', 10, 2)->default(0);
            $table->decimal('total', 10, 2)->default(0);
            $table->timestamps();
        });

        // ── 5. Order items ───────────────────────────────────────────────────────
        Schema::create('cafes_pos_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('cafes_pos_orders')->onDelete('cascade');
            $table->foreignId('product_id')->constrained('cafes_pos_products')->onDelete('cascade');
            $table->integer('qty');
            $table->decimal('price', 10, 2);
            $table->decimal('subtotal', 10, 2);
            $table->enum('status', ['pending', 'preparing', 'completed', 'cancelled'])->default('pending');
            $table->timestamps();
        });

        // ── 6. Payments ──────────────────────────────────────────────────────────
        Schema::create('cafes_pos_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('cafes_pos_orders')->onDelete('cascade');
            $table->enum('method', ['cash', 'aba', 'wing', 'card']);
            $table->decimal('amount', 10, 2);
            $table->dateTime('paid_at')->nullable();
            $table->timestamps();
        });

        // ── 7. Stock ─────────────────────────────────────────────────────────────
        Schema::create('cafes_pos_stock', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('cafes_pos_products')->onDelete('cascade');
            $table->integer('qty')->default(0);
            $table->decimal('cost_price', 10, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('cafes_pos_product_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('cafes_pos_products')->onDelete('cascade');
            $table->string('supplier_name')->nullable();
            $table->date('purchase_date')->nullable();
            $table->date('expiry_date')->nullable();
            $table->decimal('cost_price', 12, 2)->default(0);
            $table->decimal('selling_price', 12, 2)->default(0);
            $table->integer('qty_units')->default(0);
            $table->integer('qty_subunits')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('cafes_pos_product_ingredients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('cafes_pos_products')->onDelete('cascade'); // The finished product (e.g. Latte)
            $table->foreignId('ingredient_id')->constrained('cafes_pos_products')->onDelete('cascade'); // The ingredient (e.g. Coffee Beans)
            $table->decimal('amount', 10, 2); // Qty needed
            $table->string('unit')->nullable(); // e.g. Grams
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cafes_pos_product_ingredients');
        Schema::dropIfExists('cafes_pos_product_batches');
        Schema::dropIfExists('cafes_pos_stock');
        Schema::dropIfExists('cafes_pos_payments');
        Schema::dropIfExists('cafes_pos_order_items');
        Schema::dropIfExists('cafes_pos_orders');
        Schema::dropIfExists('cafes_pos_tables');
        Schema::dropIfExists('cafes_pos_products');

    }
};
