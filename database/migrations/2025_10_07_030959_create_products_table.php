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


            Schema::create('shop_slideshows', function (Blueprint $table) {
                $table->id();
                $table->string('image')  ->comment('រូបភាព Banner ឬ Slide');
                $table->string('link')->nullable()->comment('Link ទៅ Product/Category/Promotion');
                $table->integer('sort_order')->default(0) ->comment('លំដាប់ Slide');
                $table->timestamps();
            });



            Schema::create('shops', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->string('name');                      
                $table->string('slug')->unique();             // URL Friendly ex: my-shop-name
                $table->text('description')->nullable();      // ពណ៌នាអំពី Shop
                $table->string('logo')->nullable();           // Logo image
                $table->string('banner')->nullable();         // Banner image
                $table->boolean('is_verified')->default(false); // Verified or not
                $table->timestamp('verified_at')->nullable();   // Date/time of verification
                $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete(); // Admin verified
                $table->enum('status', ['active', 'inactive'])->default('active');
                $table->timestamps();
            });

            Schema::create('employees', function (Blueprint $table) {
             $table->id();
                $table->foreignId('user_id')->constrained()->onDelete('cascade'); // Link to users table
                $table->string('position')->nullable(); // Job position
                $table->foreignId('shop_id')->nullable()->constrained()->onDelete('cascade'); // Assigned shop
                $table->enum('status', ['active', 'inactive'])->default('active');
                $table->enum('invite_status', ['pending', 'accepted', 'rejected'])->default('pending');
                $table->string('invite_token')->nullable()->unique(); // link token សម្រាប់ការអញ្ជើញ
                $table->timestamps();
            });

            Schema::create('categories', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('icon')->nullable();
                $table->string('slug')->unique();
                $table->text('description')->nullable();
                $table->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete();
                $table->integer('sort_order')->default(0)->comment('តម្រៀបលំដាប់ Category ក្នុងលើ UI');
                $table->enum('status', ['active', 'inactive'])->default('active');
                $table->timestamps();
            });





            // --- Products ---
            Schema::create('products', function (Blueprint $table) {
                $table->id();
                $table->string('name'); //title
                $table->string('image')->nullable(); // Main image
                $table->string('slug')->unique(); // URL Friendly
                $table->text('description')->nullable();
                $table->decimal('price', 10, 2); // Base price
                $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
                $table->foreignId('shop_id')->constrained('shops')->onDelete('cascade');
                $table->string('sku')->unique();
                $table->timestamps();
            });


  

            Schema::create('product_variants', function (Blueprint $table) {
                        $table->id();
                        $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
                        $table->string('sku')->unique();
                        $table->decimal('price', 10, 2); // Price for this variant
                        // $table->integer('stock')->default(0); // Variant-specific stock
                        $table->string('variant_name')->nullable(); // Example: "Red / XL"
                        // Barcode (for POS)
                        $table->string('barcode')->nullable();
                        // ⭐ Variant Attributes
                        $table->string('color')->nullable();          // Red, Blue, Black
                        $table->string('size')->nullable();           // M, L, XL, 40cm x 20cm
                        $table->string('material')->nullable();       // Cotton, Leather, Plastic
                        // Status
                        $table->enum('status', ['active', 'inactive'])->default('active');
                        $table->timestamps();
                    });

                    Schema::create('product_variant_images', function (Blueprint $table) {
                        $table->id();
                $table->foreignId('product_variant_id')->constrained('product_variants')->onDelete('cascade');
                $table->text('image_url')->nullable();

                $table->boolean('is_primary')->default(false);
                        $table->timestamps();
                    });




            Schema::create('product_options', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_id')->constrained('products')->onDelete('cascade'); // Link to product
                $table->string('name'); // Example: "Gift Wrapping", "Extended Warranty"
                $table->enum('type', ['single', 'multiple'])->default('single');
                // ឈ្មោះជម្រើស, ឧទាហរណ៍: "ការវេចខ្ចប់អំណោយ", "ការធានាបន្ថែម"
                $table->boolean('required')->default(false); // whether option must be selected
                $table->timestamps();
            });

            Schema::create('product_option_values', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_option_id')->constrained('product_options')->onDelete('cascade');
                $table->string('name');              // ឈ្មោះតម្លៃជម្រើស, ឧទាហរណ៍: "ការវេចខ្ចប់មូលដ្ឋាន", "ការវេចខ្ចប់ប្រណិត"
                $table->decimal('price', 10, 2)->default(0); // Additional price
                $table->timestamps();
            });


            Schema::create('stocks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_variant_id')  ->constrained('product_variants')  ->onDelete('cascade');
                $table->foreignId('product_id') ->nullable() ->constrained('products') ->onDelete('cascade');
                $table->integer('quantity')->default(0);
                // ឃ្លាំង ឬ មុខទំនិញនៅទីណា
                $table->string('location')->nullable();
                // Date of import
                $table->date('import_date')->nullable();
                $table->string('batch_code')->nullable();
                $table->decimal('cost_price', 10, 2)->nullable();
                $table->decimal('wholesale_price', 10, 2)->nullable();
                $table->decimal('retail_price', 10, 2)->nullable();
                $table->string('reference')->nullable();
                $table->timestamps();
            });







      



            // ----------------- Shopping Cart -----------------//
            Schema::create('carts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained()->onDelete('cascade');
                $table->timestamps();
            });
            Schema::create('cart_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('cart_id')->constrained()->onDelete('cascade');
                $table->foreignId('product_variant_id')->constrained()->onDelete('cascade');
                $table->integer('quantity')->default(1);
                $table->timestamps();
            });

            Schema::create('shipping_methods', function (Blueprint $table) {
                $table->id();
                $table->string('name'); // Example: Standard, Express, Pickup
                $table->decimal('price', 10, 2)->default(0);
                $table->enum('status', ['active', 'inactive'])->default('active');
                $table->timestamps();
            });

            Schema::create('shipping_addresses', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->onDelete('cascade'); 
                $table->string('name');      
                $table->string('phone');               
                $table->string('address_line1');
                $table->string('address_line2')->nullable();
                $table->string('city');
                $table->string('state')->nullable();
                $table->string('postal_code')->nullable();
                $table->string('country')->default('Cambodia');
                $table->boolean('is_default')->default(false);
                $table->timestamps();
            });


            Schema::create('order_statuses', function (Blueprint $table) {
                $table->id();
                $table->string('key')->unique();   // ex: pending, paid, preparing, shipped, delivered...
                $table->string('label');           // ex: "កំពុងរង់ចាំ", "បានបង់ប្រាក់", "បានដឹកចេញ"
                $table->string('color')->default('#999');   // UI color
                $table->string('icon')->nullable();         // optional icon name
                $table->integer('order')->default(0);       // sequence (0,1,2,3,...)
                $table->timestamps();
            });


            // --------------- Orders------------------ ---//
            Schema::create('orders', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained()->onDelete('set null');
                $table->foreignId('product_option_value_id')->nullable()->constrained('product_option_values')->nullOnDelete();
                $table->foreignId('shipping_address_id')->nullable()->constrained('shipping_addresses')->nullOnDelete();
                $table->foreignId('order_status_id')->nullable() ->constrained('order_statuses') ->nullOnDelete();
                 $table->decimal('total', 12, 2);
                $table->timestamps();
            });


            Schema::create('order_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_id')->constrained()->onDelete('cascade');
                $table->foreignId('product_variant_id')->constrained()->onDelete('cascade');
                $table->integer('quantity');
                $table->decimal('price', 10, 2);
                $table->timestamps();
            });




            Schema::create('shipping_statuses', function (Blueprint $table) {
                $table->id();
                $table->string('code')->unique();
                // pending, shipped, delivered, in_transit, etc.
                $table->string('label');
                // កំពុងរៀបចំ, កំពុងដឹក, ដល់ហើយ...
                $table->string('color')->default('#4b5563');  // Tailwind/HEX Color
                $table->string('icon')->nullable();           // antd icon name
                $table->integer('sort_order')->default(0);    // សម្រាប់តម្រៀប
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });


            Schema::create('order_shipments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_id')->constrained('orders')->onDelete('cascade');
                $table->foreignId('shipping_method_id')->constrained('shipping_methods')->onDelete('cascade');
                // មធ្យោបាយដឹកជញ្ជូន (Standard, Express, Pickup...)
                $table->string('tracking_number')->nullable(); // លេខតាមដាន
                $table->foreignId('shipping_status_id')->nullable()->constrained('shipping_statuses');
                $table->text('notes')->nullable(); // បញ្ជាក់ពីការដឹកជញ្ជូន (optional)
                $table->timestamps();
            });

            Schema::create('shipment_status_logs', function (Blueprint $table) {
                $table->id();
                // ភ្ជាប់ទៅ order_shipments
                $table->foreignId('order_shipment_id') ->constrained('order_shipments') ->onDelete('cascade');
                // ស្ថានភាពដឹកជញ្ជូន
                $table->foreignId('shipping_status_id')->constrained('shipping_statuses') ->onDelete('restrict');
                $table->string('message')->nullable();
                // Example: "Package arrived at Phnom Penh Center"
                $table->string('location')->nullable();
                // ព័ត៌មានបន្ថែម
                $table->string('title')->nullable();      // "ដឹកចេញពីឃ្លាំង"
                $table->text('description')->nullable();  // ព័ត៌មានលម្អិត
                // Timestamp មកពីប្រព័ន្ធដឹកជញ្ជូន ABA / J&T / Flash
                $table->timestamp('time_at')->nullable();
                $table->timestamps();
            });


            // --- Payments / Transactions / Wallet ---​​   can used for school for shol for ..//
            Schema::create('wallets', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->onDelete('cascade'); // Owner of wallet (student, teacher, seller, etc.)
                $table->decimal('balance', 12, 2)->default(0);
                $table->timestamps();
            });

            Schema::create('payments', function (Blueprint $table) {
                $table->id();
                $table->decimal('amount', 12, 2);
                $table->enum('status', ['pending', 'completed', 'failed', 'refunded'])->default('pending');
                $table->text('notes')->nullable();
                $table->foreignId('order_id')->constrained('orders')->onDelete('cascade');
                $table->foreignId('payment_method_id')->nullable()->constrained('payment_methods')->onDelete('set null');
                $table->timestamps();
            });


            Schema::create('transactions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->onDelete('cascade'); // buyer or seller    មនុស្សដែលធ្វើប្រតិបត្តិការ
                $table->decimal('amount', 12, 2); // ចំនួនលុយដាក់ / ដក
                $table->enum('type', ['credit', 'debit']);
                $table->foreignId('payment_method_id')->nullable()->after('user_id')->constrained('payment_methods')->onDelete('set null');

                $table->enum('source', ['topup', 'transfer', 'payment', 'refund', 'system']);
                $table->enum('status', ['pending', 'completed', 'failed', 'refunded', 'cancelled'])->default('pending');
                $table->string('reference')->unique();   // TXID like ABA  
                $table->string('hash')->nullable();      // md5/wallet signature
                $table->text('notes')->nullable();
                $table->timestamps();
            });


            Schema::create('khqr_payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->onDelete('cascade'); 
                $table->string('qr_string', 2000); 
                $table->decimal('amount', 12, 2)->default(0);
                $table->string('md5_signature', 255)->nullable();
                $table->enum('status', ['pending', 'success', 'failed', 'expired'])->default('pending');
                $table->timestamp('expires_at')->nullable();
                $table->boolean('used')->default(false);
                $table->string('bank_reference')->nullable(); // e.g. bank callback ref
                $table->timestamps();
                $table->index('md5_signature');
                $table->index(['user_id', 'status']);
            });


            // ----------------------- Reviews / Ratings-------------------- ---//
            Schema::create('reviews', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_id')->constrained()->onDelete('cascade');
                $table->foreignId('user_id')->constrained()->onDelete('cascade');
                $table->tinyInteger('rating'); // 1-5
                $table->text('comment')->nullable();
                $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
                $table->timestamps();
            });
            Schema::create('review_images', function (Blueprint $table) {
                $table->id();
                $table->foreignId('review_id')->constrained()->onDelete('cascade');
                $table->string('image');
                $table->timestamps();
            });

            // --- Wishlist /fav ---
            Schema::create('wishlists', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->onDelete('cascade');
                $table->foreignId('product_id')->constrained()->onDelete('cascade');
                $table->timestamps();
            });
            Schema::create('favorites', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->onDelete('cascade');
                $table->foreignId('product_id')->constrained()->onDelete('cascade');
                $table->timestamps();
            });
        }

        /**
         * Reverse the migrations.
         */
        public function down(): void
        {
            Schema::disableForeignKeyConstraints();
            Schema::dropIfExists('employees');
            // Child tables first
            Schema::dropIfExists('product_variant_images');
            Schema::dropIfExists('product_variants');
            Schema::dropIfExists('products');

            Schema::dropIfExists('cart_items');
            Schema::dropIfExists('carts');

            Schema::dropIfExists('order_items');
            Schema::dropIfExists('orders');
            Schema::dropIfExists('order_shipments');

            Schema::dropIfExists('reviews');
            Schema::dropIfExists('review_images');

            Schema::dropIfExists('wishlists');
            Schema::dropIfExists('favorites');

            Schema::dropIfExists('stocks');

            Schema::dropIfExists('payments');
            Schema::dropIfExists('payment_methods');
            Schema::dropIfExists('transactions');
            Schema::dropIfExists('wallets');
            Schema::dropIfExists('coupons');
            Schema::dropIfExists('product_referrals');
            Schema::dropIfExists('categories');

            Schema::dropIfExists('shops');

            Schema::dropIfExists('shipping_methods');
            Schema::dropIfExists('shipping_addresses');

            Schema::enableForeignKeyConstraints();
        }

    };
