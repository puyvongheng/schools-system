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



            Schema::create('shop_web_features', function (Blueprint $table) {
                $table->id();
                $table->foreignId('shop_id') ->constrained('shops') ->onDelete('cascade') ->comment('Shop ដែលមាន Feature នេះ');
                $table->string('type')->comment('ប្រភេទ Feature — banner, slideshow, ads_boost, featured_products, html_block');
                $table->string('title')->nullable() ->comment('ចំណងជើង Feature — ឧ. Flash Deal, Top Banner');
                $table->integer('sort_order')->default(0)->comment('លំដាប់បង្ហាញក្នុង UI');
                $table->boolean('is_active')->default(true) ->comment('បើក/បិទ Feature');
                $table->timestamps();
            });


            Schema::create('shop_featured_products', function (Blueprint $table) {
                $table->id();
                $table->foreignId('feature_id')->constrained('shop_web_features')->onDelete('cascade') ->comment('Feature ដែលមាន Featured Products');
                $table->foreignId('product_id') ->constrained('products') ->onDelete('cascade') ->comment('Product ដែលត្រូវបាន Featured');
                $table->integer('sort_order')->default(0) ->comment('លំដាប់ Product ក្នុង Section');
                $table->timestamps();
            });

            Schema::create('shop_slideshows', function (Blueprint $table) {
                $table->id();
                $table->foreignId('feature_id') ->constrained('shop_web_features') ->onDelete('cascade') ->comment('ភ្ជាប់ទៅ Feature មេ (slideshow)');
                $table->string('image')  ->comment('រូបភាព Banner ឬ Slide');
                $table->string('link')->nullable()->comment('Link ទៅ Product/Category/Promotion');
                $table->integer('sort_order')->default(0) ->comment('លំដាប់ Slide');
                $table->timestamps();
            });



            //anonymous stores / public markets​/ physical locations
            Schema::create('locations', function (Blueprint $table) {
                $table->id();
                $table->string('name');           // Example: Phnom Penh Mart
                $table->string('slug')->unique(); // URL-friendly
                $table->string('address')->nullable();
                $table->string('city')->nullable();
                $table->string('state')->nullable();
                $table->string('postal_code')->nullable();
                $table->string('country')->default('Cambodia');
                $table->enum('status', ['active', 'inactive'])->default('active');
                $table->timestamps();
            });
            
            //--------------shops page / locations / employees ----------------------//
            Schema::create('shops', function (Blueprint $table) {
                $table->id();
                // FK to users
                $table->foreignId('school_id')->nullable()->constrained('schools')->nullOnDelete(); // Optional: linked to a school
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('branch_id')->nullable()->constrained('brands')->nullOnDelete();
                $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete(); 
                // Shop info
                $table->string('name');                       // ឈ្មោះ Page លក់
                $table->string('slug')->unique();             // URL Friendly ex: my-shop-name
                $table->text('description')->nullable();      // ពណ៌នាអំពី Shop
                $table->string('logo')->nullable();           // Logo image
                $table->string('banner')->nullable();         // Banner image
                // Verification
                $table->boolean('is_verified')->default(false); // Verified or not
                $table->timestamp('verified_at')->nullable();   // Date/time of verification
                $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete(); // Admin verified
                // Status
                $table->enum('status', ['active', 'inactive'])->default('active');
                $table->timestamps();
            });

            Schema::create('shop_payment_methods', function (Blueprint $table) {
                $table->id();
                $table->foreignId('shop_id')->constrained('shops')->onDelete('cascade');
                $table->foreignId('payment_method_id')->constrained('payment_methods')->onDelete('cascade');
                $table->boolean('enabled')->default(true);
                // Shop-specific payment config
                $table->string('qr_image')->nullable();
                $table->string('bank_account')->nullable();
                $table->string('bank_name')->nullable();
                $table->string('phone_number')->nullable();
                
                $table->timestamps();
            });



            Schema::create('shop_settings', function (Blueprint $table) {
                $table->id();

                $table->foreignId('shop_id')->constrained('shops')->onDelete('cascade');
                // **Shop UI Theme**
                $table->string('theme')->default('default');
                // Example: default, dark, pink, modern, minimal
                // **Color Customizations**
                $table->string('primary_color')->nullable();   // #ff6600
                $table->string('secondary_color')->nullable(); // #333333
                $table->string('background_color')->nullable();
                $table->string('font_family')->nullable();
                // **Product Card UI**
                $table->enum('product_card_style', ['default', 'rounded', 'minimal', 'shadow', 'bordered']) ->default('default');
                // **Shop Layout type**
                $table->enum('layout_type', ['classic', 'modern', 'minimal', 'grid', 'list']) ->default('classic');

                // **Homepage Sections (Dynamic JSON)**
                $table->json('sections')->nullable();
           

                $table->timestamps();
            });




            // employees--------

            Schema::create('employees', function (Blueprint $table) {
             $table->id();
                $table->foreignId('user_id')->constrained()->onDelete('cascade'); // Link to users table
                $table->string('position')->nullable(); // Job position
              //  $table->enum('role', ['owner', 'manager', 'staff', 'cashier'])->default('staff'); // Role inside the shop
                $table->foreignId('shop_id')->nullable()->constrained()->onDelete('cascade'); // Assigned shop
                $table->enum('status', ['active', 'inactive'])->default('active');
                $table->enum('invite_status', ['pending', 'accepted', 'rejected'])->default('pending');
                $table->string('invite_token')->nullable()->unique(); // link token សម្រាប់ការអញ្ជើញ
                $table->timestamps();
            });
            Schema::create('employee_permissions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employee_id')->constrained('employees')->onDelete('cascade');
                $table->string('module'); // products, orders, customers, settings…
                $table->boolean('can_view')->default(true);
                $table->boolean('can_edit')->default(false);
                $table->boolean('can_delete')->default(false);
                $table->timestamps();
            });


            //--------------categories ----------------------//
            Schema::create('categories', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                // ឈ្មោះប្រភេទ: Example: ខោអាវ, អេឡិចត្រូនិក, អាហារ, កាហ្វេ
                $table->string('icon')->nullable();
                // រូបតំណាងទ្រង់ទ្រាយ SVG/PNG
                $table->string('slug')->unique(); // URL-friendly
                $table->text('description')->nullable();
                // self-referencing parent
                $table->foreignId('parent_id') ->nullable() ->constrained('categories') ->nullOnDelete();
                // Optional improvements
                $table->integer('sort_order')->default(0)->comment('តម្រៀបលំដាប់ Category ក្នុងលើ UI');
                $table->enum('status', ['active', 'inactive'])->default('active');
                $table->timestamps();
            });

            Schema::create('sub_categories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('category_id')->constrained('categories')->onDelete('cascade');      // Links sub-category to a main category
                $table->string('name');
                $table->string('icon')->nullable(); // Optional icon for category                
                // Example: Shirt, Pants, Coffee
                $table->string('slug')->unique(); // URL-friendly
                $table->text('description')->nullable();
                $table->timestamps();
            });

            Schema::create('product_labels', function (Blueprint $table) {
                $table->id();
                $table->string('name')->comment('ឈ្មោះ Label — ឧ. Flash Sale, Coming Soon, Best Seller');
                $table->string('slug')->unique()->comment('Slug សម្រាប់ប្រើក្នុង URL ឬ API');
                $table->string('color')->default('#FF0000');
                $table->string('bg_color')->default('#FFECEC');
                $table->string('icon')->nullable();
                $table->enum('status', ['active', 'inactive'])->default('active');
                $table->timestamps();
            });

            Schema::create('product_label_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_id') ->constrained('products') ->onDelete('cascade')->comment('ផលិតផលដែលត្រូវបានភ្ជាប់ Label');
                $table->foreignId('label_id') ->constrained('product_labels') ->onDelete('cascade')->comment('Label ដែលប្រើលើ Product');
                $table->timestamps();
            });

            Schema::create('promotions', function (Blueprint $table) {
                $table->id();

                $table->foreignId('shop_id') ->nullable() ->constrained('shops') ->onDelete('cascade') ->comment('shop_id = NULL → Promotion សម្រាប់ Platform ទាំងមូល (Global Event)');

                $table->string('name') ->comment('ឈ្មោះ Promotion — ឧ. 11.11 Flash Sale');

                $table->string('slug')->unique() ->comment('Slug សម្រាប់ Link / URL');

                $table->text('description')->nullable() ->comment('ពណ៌នាពី Promotion');

                $table->enum('type', ['label', 'flash_sale', 'bundle', 'discount'])   ->default('flash_sale') ->comment('ប្រភេទ Promotion — flash_sale, label, bundle, discount');

                $table->json('meta') ->nullable() ->comment('Data បន្ថែម — ឧ. discount_percent, rule, banner');

                $table->timestamp('start_at')->nullable()->comment('ពេលចាប់ផ្តើម Promotion');

                $table->timestamp('end_at')->nullable() ->comment('ពេលបញ្ចប់ Promotion');
                $table->enum('status', ['active', 'inactive']) ->default('active') ->comment('admin អាចបិទ/បើក Promotion');

                $table->timestamps();
            });



            Schema::create('promotion_product', function (Blueprint $table) {
                $table->id();

                $table->foreignId('promotion_id') ->constrained('promotions') ->onDelete('cascade')  ->comment('Promotion ដែលផលិតផលនេះស្ថិតនៅក្នុង');

                $table->foreignId('product_id') ->constrained('products') ->onDelete('cascade') ->comment('Product ដែលបានភ្ជាប់នឹង Promotion');

                $table->decimal('promo_price', 12, 2) ->nullable() ->comment('តម្លៃពិសេសសម្រាប់ Promotion — ប្រើលើ Flash Sale');
                $table->integer('promo_stock')  ->nullable()->comment('Stock ឯកជនសម្រាប់ Flash Sale / 11.11 (prevent oversell)');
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
                // Optional: sub-category
                $table->foreignId('sub_category_id')->nullable()->constrained('sub_categories')->nullOnDelete();
                $table->foreignId('shop_id')->constrained('shops')->onDelete('cascade');


                // todo  new
                $table->boolean('is_preorder')->default(false);
                $table->integer('preorder_limit')->nullable();   // max allowed
                $table->integer('preorder_sold')->default(0);     // how many already ordered
                $table->string('preorder_estimate')->nullable();  // ex: "7–14 days"




                $table->string('sku')->unique();
                $table->timestamps();
            });

            Schema::create('shop_product_groups', function (Blueprint $table) {
                $table->id();
                $table->foreignId('shop_id')->constrained('shops')->onDelete('cascade');
                $table->string('name'); // Example: Top, New, Best Seller, My New Product
                $table->string('slug')->unique();
                $table->string('description')->nullable();
                $table->boolean('is_system_default')->default(false); // true for Top/New/Best
                $table->enum('status', ['active', 'inactive'])->default('active');
                $table->timestamps();
            });
            Schema::create('shop_product_group_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('group_id')->constrained('shop_product_groups')->onDelete('cascade');
                $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
                $table->integer('sort_order')->default(0); // drag to reorder
                $table->timestamps();
            });

            Schema::create('product_details', function (Blueprint $table) {
                $table->id();
                $table->boolean('is_new')->default(true);
                // true = ថ្មី, false = ប្រើរួច
                // 🔗 តំណភ្ជាប់ទៅនឹង product
                $table->foreignId('product_id') ->constrained('products') ->onDelete('cascade');
                // 🏭 ព័ត៌មានទូទៅរបស់ផលិតផល
                $table->string('made_in')->nullable();          // កន្លែងផលិត: China, Cambodia, Korea
                $table->string('origin')->nullable();           // ប្រទេសដើម / ក្រុមហ៊ុនដើម
                $table->string('brand_name')->nullable();       // ម៉ាក (បើគ្មាន brand table)
                $table->string('barcode')->nullable();          // Barcode / QR
                $table->string('material')->nullable();         // សម្ភារៈ: Plastic, Metal, Wood
                // ⚖ ទម្ងន់ និងវិមាត្រ
                $table->decimal('weight', 10, 2)->nullable();   // ទម្ងន់ (g/kg)
                $table->string('dimensions')->nullable();       // វិមាត្រ 20x10x5 cm
                // 🛡 ធានារ៉ាប់រង
                $table->string('warranty_period')->nullable();  // 1 year, 6 months
                // 🧪 ព័ត៌មានពិសេស (optional)
                $table->string('ingredients')->nullable();      // គ្រឿងផ្សំ (Food / Cosmetic)
                $table->string('usage')->nullable();            // របៀបប្រើប្រាស់
                $table->string('storage_instructions')->nullable(); // របៀបរក្សាទុក
                // 🗓 កាលបរិច្ឆេទ (Food / Cosmetic / Medicine)
                $table->date('manufacture_date')->nullable();   // ថ្ងៃផលិត
                $table->date('expire_date')->nullable();        // ថ្ងៃផុតកំណត់
                $table->integer('shelf_life_months')->nullable(); // រយៈពេលប្រើបាន (ខែ)
                // 🛠 សេវាកម្មបន្ថែម
                $table->boolean('is_returnable')->default(true); // អាចដូរវិញបាន
                $table->integer('return_period_days')->nullable(); // ថ្ងៃត្រូវដូរ/ដកប្រាក់វិញ
                //​លក្ខណៈពិសេស
                $table->text('features')->nullable();           // Features list
                $table->text('technical_specs')->nullable();    // Specs (for electronics)
                // ==== SEO / Search Enhancement ====
                $table->string('keywords')->nullable();             // SEO keyword list
                $table->text('short_description')->nullable();      // Short description
                $table->longText('full_description')->nullable();   // Long full description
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
                        $table->string('image_path');
                        $table->boolean('is_primary')->default(false);
                        $table->timestamps();
                    });




            Schema::create('product_variant_stocks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_variant_id')->constrained('product_variants')->onDelete('cascade');

                $table->integer('stock')->default(0);  // Stock for non-expiry product
                $table->integer('min_stock')->default(0); // low stock alert

                $table->timestamps();
            });


            Schema::create('product_variant_batches', function (Blueprint $table) {
                $table->id();

                $table->foreignId('product_variant_id')
                    ->constrained('product_variants')
                    ->onDelete('cascade');

                $table->string('batch_number')->nullable(); // Batch code
                $table->date('expiry_date')->nullable();    // Expiry date for food

                $table->integer('stock')->default(0);       // Stock for this batch
                $table->integer('min_stock')->default(0);

                $table->timestamps();
            });

            Schema::create('stock_movements', function (Blueprint $table) {
                $table->id();

                $table->foreignId('product_variant_id') ->constrained('product_variants')->onDelete('cascade');
                $table->foreignId('batch_id')->nullable() ->constrained('product_variant_batches')->nullOnDelete();
                // simple product → batch_id = NULL
                // food product → batch_id is required
                $table->integer('quantity_change'); // +5 or -2
                $table->enum('type', ['in', 'out', 'adjust', 'cancel']);
                $table->string('source')->nullable();
                $table->unsignedBigInteger('ref_id')->nullable();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });



            // Product Options / Add-ons
            Schema::create('product_options', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_id')->constrained('products')->onDelete('cascade'); // Link to product
                $table->string('name'); // Example: "Gift Wrapping", "Extended Warranty"
                $table->enum('type', ['single', 'multiple'])->default('single');
                // ឈ្មោះជម្រើស, ឧទាហរណ៍: "ការវេចខ្ចប់អំណោយ", "ការធានាបន្ថែម"
                $table->boolean('required')->default(false); // whether option must be selected
                $table->timestamps();
            });

            // Option Values / Prices
            Schema::create('product_option_values', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_option_id')->constrained('product_options')->onDelete('cascade');
                $table->string('name');              // ឈ្មោះតម្លៃជម្រើស, ឧទាហរណ៍: "ការវេចខ្ចប់មូលដ្ឋាន", "ការវេចខ្ចប់ប្រណិត"
                $table->decimal('price', 10, 2)->default(0); // Additional price
                $table->timestamps();
            });

            // --- Stock Management ---//
            Schema::create('stocks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_variant_id')  ->constrained('product_variants')  ->onDelete('cascade');
                $table->foreignId('product_id') ->nullable() ->constrained('products') ->onDelete('cascade');
                $table->integer('quantity')->default(0);
                // ឃ្លាំង ឬ មុខទំនិញនៅទីណា
                $table->string('location')->nullable();
                // Date of import
                $table->date('import_date')->nullable();
                // Batch Code (A, B, C... auto generate or manual)
                $table->string('batch_code')->nullable();
                // តម្លៃដើម + លក់ដុំ + លក់រាយ
                $table->decimal('cost_price', 10, 2)->nullable();
                $table->decimal('wholesale_price', 10, 2)->nullable();
                $table->decimal('retail_price', 10, 2)->nullable();
                // កំណត់ការចូល-ចេញ stock
                $table->string('reference')->nullable();
                $table->timestamps();
            });







// todo new 
            Schema::create('inventory_levels', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_variant_id')->constrained()->onDelete('cascade');
                $table->foreignId('shop_id')->constrained()->onDelete('cascade');

                $table->integer('stock')->default(0);
                $table->integer('min_stock')->default(0);

                $table->string('location')->nullable(); // warehouse/bin code
                $table->timestamps();
            });
            Schema::create('inventory_batches', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_variant_id')->constrained()->onDelete('cascade');
                $table->foreignId('shop_id')->constrained()->onDelete('cascade');

                $table->string('batch_number')->nullable();
                $table->date('expiry_date')->nullable();

                $table->integer('stock')->default(0);
                $table->integer('min_stock')->default(0);

                $table->timestamps();
            });

            Schema::create('inventory_movements', function (Blueprint $table) {
                $table->id();

                $table->foreignId('product_variant_id')->constrained()->onDelete('cascade');
                $table->foreignId('batch_id')->nullable()->constrained('inventory_batches')->nullOnDelete();
                $table->foreignId('shop_id')->constrained()->onDelete('cascade');

                $table->enum('change_type', ['in', 'out', 'adjust', 'cancel', 'return']);
                $table->integer('quantity_change'); // +5 / -3

                $table->integer('old_stock')->nullable();
                $table->integer('new_stock')->nullable();

                // reference to any related module
                $table->unsignedBigInteger('ref_id')->nullable();
                $table->string('ref_type')->nullable(); // order, restock, refund, manual

                $table->string('note')->nullable();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();

                $table->timestamps();
            });









            // ----------------- Shopping Cart -----------------//
            // CART: one per user​User has only 1 cart.
            Schema::create('carts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained()->onDelete('cascade');
                $table->string('session_id')->nullable(); // allow guest cart
                $table->timestamps();
            });

            Schema::create('cart_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('cart_id')->constrained()->onDelete('cascade');
                $table->foreignId('product_variant_id')->constrained()->onDelete('cascade');
                $table->integer('quantity')->default(1);
                $table->timestamps();
            });

            // --- Shipping / Delivery ---//​អាចបំបែកដាក់ក្រៅបាន
            Schema::create('shipping_methods', function (Blueprint $table) {
                $table->id();
                $table->string('name'); // Example: Standard, Express, Pickup
                $table->decimal('price', 10, 2)->default(0);
                $table->enum('status', ['active', 'inactive'])->default('active');
                $table->timestamps();
            });

            Schema::create('shop_shipping_settings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('shop_id')->constrained('shops')->onDelete('cascade');
                $table->foreignId('shipping_method_id')->constrained('shipping_methods')->onDelete('cascade');
                $table->decimal('price', 10, 2)->default(0); // 💰 តម្លៃ Shop កំណត់ផ្ទាល់ខ្លួន
                // optional
                $table->decimal('free_shipping_min', 10, 2)->nullable();
                // ផ្តល់ជូនដឹកថែម Free បើ Order ≥ X
                $table->enum('status', ['active', 'inactive'])->default('active');
                $table->timestamps();
            });


            Schema::create('shipping_addresses', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->onDelete('cascade'); // 1 user → មាន addresses ច្រើន
                // 1 user → អាចមានអាសយដ្ឋានច្រើន (Home, Work, Other)
                $table->string('name');         // ឈ្មោះអ្នកទទួល
                $table->string('phone');                // លេខទំនាក់ទំនង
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
                $table->id(); //// buyer_type (Student, Teacher, etc) + buyer_id
                $table->foreignId('student_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('teacher_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('user_id')->nullable()->constrained()->onDelete('set null');
                // ជម្រើសលើផលិតផល (gift wrap, warranty, extra options ...)
                $table->foreignId('product_option_value_id')->nullable()->constrained('product_option_values')->nullOnDelete();
                $table->foreignId('shipping_address_id')->nullable()->constrained('shipping_addresses')->nullOnDelete();
                // ស្ថានភាពការបញ្ជាទិញ
                $table->foreignId('order_status_id')->nullable() ->constrained('order_statuses') ->nullOnDelete();
                 $table->decimal('total', 12, 2);
                $table->timestamps();
            });


            // Order Total = Sum of all Order Item Totals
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
                // credit = receive/add money
                // debit = spend/transfer/pay
                $table->enum('source', ['topup', 'transfer', 'payment', 'refund', 'system']);
                $table->enum('status', ['pending', 'completed', 'failed', 'refunded', 'cancelled'])->default('pending');
                $table->string('reference')->unique();   // TXID like ABA  
                $table->string('hash')->nullable();      // md5/wallet signature
                $table->text('notes')->nullable();
                $table->timestamps();
            });

            Schema::create('khqr_payments', function (Blueprint $table) {
                $table->id();
                // $table->foreignId('order_id')->constrained('orders')->onDelete('cascade');
                $table->foreignId('user_id')->constrained()->onDelete('cascade'); // payer / requestor
                $table->string('qr_string', 2000); // the full KHQR payload / URI
                $table->decimal('amount', 12, 2)->default(0);
                $table->string('md5_signature', 255)->nullable();
                $table->enum('status', ['pending', 'success', 'failed', 'expired'])->default('pending');
                $table->timestamp('expires_at')->nullable();
                $table->boolean('used')->default(false);
                $table->string('bank_reference')->nullable(); // e.g. bank callback ref
                $table->timestamps();
                // index for quick lookup by token/md5 or order
                // $table->index('order_id');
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


            //មានក៏បានអត់ក៏បាន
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

            // --- Coupons / Discounts រកលុយ ---
            Schema::create('coupons', function (Blueprint $table) {
                $table->id();
                $table->string('code')->unique();
                $table->foreignId('shop_id')->nullable()->constrained()->onDelete('cascade'); // បញ្ជាក់ shop
                $table->decimal('discount', 10, 2)->nullable();
                $table->enum('type', ['percentage', 'fixed'])->default('fixed');
                $table->date('valid_from')->nullable();
                $table->date('valid_to')->nullable();
                $table->enum('status', ['active', 'inactive'])->default('active');
                $table->timestamps();
            });

            Schema::create('product_referrals', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_id')->constrained()->onDelete('cascade'); // ផលិតផលដែលចែក
                $table->foreignId('user_id')->constrained()->onDelete('cascade');    // អ្នកប្រើដែលចែក
                $table->string('referral_code')->unique();                             // កូដតាមដានពិសេស
                $table->decimal('commission_rate', 5, 2)->nullable();                  // % កម្រៃ បើទទេ → ប្រើកំណត់ពី shop
                $table->foreignId('shop_id')->nullable()->constrained()->onDelete('set null'); // Shop owner ចេញកម្រៃ
                $table->timestamps();
            });


            Schema::create('subscription_plans', function (Blueprint $table) {
                $table->id();
                $table->string('name'); // Example: Basic, Premium, Pro
                $table->text('description')->nullable();
                $table->decimal('price', 10, 2)->default(0); // Monthly price
                $table->enum('duration', ['monthly', 'yearly', 'lifetime'])->default('monthly'); // រយៈពេល
                $table->integer('max_products')->nullable(); // ចំនួនអតិបរមាផលិតផល
                $table->integer('max_employees')->nullable(); // ចំនួនអតិបរមា​បុគ្គលិក
                $table->boolean('can_verify_shop')->default(false); // អាចបាន verify ស្វ័យប្រវត្តិ
                $table->boolean('can_post_ads')->default(false); // អាចដាក់ ads
                $table->boolean('highlight_products')->default(false); // featured products
                $table->enum('status', ['active', 'inactive'])->default('active');
                $table->timestamps();
            });

            Schema::create('subscriptions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->onDelete('cascade'); // អ្នកជាវ
                $table->foreignId('shop_id')->nullable()->constrained('shops')->nullOnDelete(); // សម្រាប់ owner shop
                $table->foreignId('subscription_plan_id')->constrained('subscription_plans')->onDelete('cascade');
                $table->timestamp('start_date')->default(now());
                $table->timestamp('end_date')->nullable(); // ផុតកំណត់
                $table->boolean('is_active')->default(true);
                $table->enum('payment_status', ['pending', 'paid', 'failed'])->default('pending');
                $table->timestamps();
            });

            Schema::create('subscription_features', function (Blueprint $table) {
                $table->id();
                $table->foreignId('subscription_plan_id')->constrained('subscription_plans')->onDelete('cascade');
                $table->string('feature_name'); // Example: "Access Dashboard", "Add Employees"
                $table->text('description')->nullable();
                $table->timestamps();
            });

            Schema::create('followers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->onDelete('cascade'); // អ្នកដែលបាន follow
                $table->foreignId('follower_id')->constrained('users')->onDelete('cascade'); // អ្នក follow
                $table->foreignId('shop_id')->nullable()->constrained('shops')->onDelete('cascade'); // shop being followed
                $table->timestamps();
            });

            Schema::create('posts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->onDelete('cascade'); // អ្នកបង្កើត post
                $table->foreignId('shop_id')->nullable()->constrained()->nullOnDelete(); // optional: post ពី shop
                $table->foreignId('school_id')->nullable()->constrained()->nullOnDelete(); // optional: post ពី school
                $table->text('content')->nullable(); // អត្ថបទ
                $table->string('image')->nullable(); // រូបភាព optional
                $table->string('video')->nullable(); // វីដេអូ optional
                $table->enum('type', ['post', 'product_share'])->default('post'); // post ធម្មតា ឬ share product
                $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete(); // product ដែលបាន share
                $table->enum('visibility', ['public', 'followers', 'private'])->default('public');
                $table->timestamps();
            });


            Schema::create('post_likes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('post_id')->constrained()->onDelete('cascade');
                $table->foreignId('user_id')->constrained()->onDelete('cascade');
                $table->timestamps();
            });
            Schema::create('post_comments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('post_id')->constrained()->onDelete('cascade');
                $table->foreignId('user_id')->constrained()->onDelete('cascade');
                $table->text('comment');
                $table->timestamps();
            });
            Schema::create('product_shares', function (Blueprint $table) {
                $table->id();
                $table->foreignId('post_id')->constrained('posts')->onDelete('cascade'); // link ជាមួយ post
                $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
                $table->foreignId('user_id')->constrained('users')->onDelete('cascade'); // អ្នក share product
                $table->decimal('commission_rate', 5, 2)->default(0); // % កម្រៃ
                $table->decimal('earned', 12, 2)->default(0);         // ចំនួនប្រាក់ដែលរកបាន
                $table->timestamps();
            });


            // --- Currencies Table ---
            Schema::create('currencies', function (Blueprint $table) {
                $table->id();
                $table->string('code')->unique();      // Example: USD, KHR, THB
                $table->string('name');                // Example: US Dollar, Riel, Thai Baht
                $table->decimal('exchange_rate', 12, 4)->default(1); // rate relative to default currency (e.g., USD)
                $table->string('symbol')->nullable(); // $, ៛, ฿, ¥
                $table->decimal('rate', 18, 6)->default(1);
                $table->enum('status', ['active', 'inactive'])->default('active');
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
            Schema::dropIfExists('sub_categories');
            Schema::dropIfExists('categories');

            Schema::dropIfExists('shops');
            Schema::dropIfExists('locations');

            Schema::dropIfExists('brands');

            Schema::dropIfExists('currencies');
            Schema::dropIfExists('shipping_methods');
            Schema::dropIfExists('shipping_addresses');

            Schema::enableForeignKeyConstraints();
        }

    };
