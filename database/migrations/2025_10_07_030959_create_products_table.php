    <?php

    use Illuminate\Database\Migrations\Migration;
    use Illuminate\Database\Schema\Blueprint;
    use Illuminate\Support\Facades\Schema;

    return new class extends Migration
    {
       
        //​ file migration នេះគឺសម្រាប់បង្កើតតារាងទាក់ទងនឹង shop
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
                $table->string('name')->comment('ឈ្មោះហាង');                      
                $table->string('slug')->unique()->comment('URL Friendly ex: my-shop-name');            
                $table->text('description')->nullable()->comment('បរិយាយអំពី Shop');   
                $table->string('logo')->nullable()->comment('Logo image');        
                $table->string('banner')->nullable()->comment('Banner image');    
                $table->boolean('is_verified')->default(false)->comment('Verified or not'); 
                $table->timestamp('verified_at')->nullable()->comment('Date/time of verification');   
                $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete()->comment('Admin verified'); 
                $table->enum('status', ['active', 'inactive'])->default('active')->comment('Status of shop');
                $table->double('lat')->nullable()->comment('Latitude of shop');
                $table->double('lng')->nullable()->comment('Longitude of shop');
                $table->timestamps();
            });

                 
            // តុក
            Schema::create('shop_tables', function (Blueprint $table) {
                $table->id();
                $table->foreignId('shop_id')->constrained()->onDelete('cascade');
                $table->integer('number_table')->comment('លេខតុ');
                $table->integer('capacity')->comment('ចំនួនអ្នកអង្គុយ');
                $table->timestamps();
            });



            // បុគ្គលិក
            Schema::create('employees', function (Blueprint $table) {
             $table->id();
                $table->foreignId('user_id')->constrained()->onDelete('cascade'); 
                $table->string('position')->nullable()->comment('តួនាទី ex: Manager, Staff'); 
                $table->foreignId('shop_id')->nullable()->constrained()->onDelete('cascade')->comment('ហាងដែលបុគ្គលិកនេះធ្វើការ');
                $table->enum('status', ['active', 'inactive'])->default('active')->comment('ស្ថានភាព');
                $table->enum('invite_status', ['pending', 'accepted', 'rejected'])->default('pending')->comment('ស្ថានភាពនៃការអញ្ជើញ');
                $table->string('invite_token')->nullable()->unique()->comment('link token សម្រាប់ការអញ្ជើញ');
                $table->timestamps();
            });



            // ប្រភេទមុខម្ហូប
            Schema::create('categories', function (Blueprint $table) {
                $table->id();
                $table->string('name')->comment('ឈ្មោះ Category');
                $table->string('icon')->nullable()->comment('រូបភាព Category');
                $table->string('slug')->unique()->comment('URL Friendly ex: my-category-name');
                $table->text('description')->nullable()->comment('បរិយាយអំពី Category');
                $table->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete()->comment('Category parent');
                $table->integer('sort_order')->default(0)->comment('លំដាប់ Category ក្នុងលើ UI');
                $table->enum('status', ['active', 'inactive'])->default('active');
                $table->timestamps();
            });

       
            


            
            // attribute
            Schema::create('attributes', function (Blueprint $table) {
                    $table->id();
                    $table->string('name')->comment('ex: Color, Size, Material, Type'); 
                    $table->foreignId('shop_id')->nullable()->constrained()->onDelete('cascade'); // បើចង់ឱ្យ Store នីមួយៗបង្កើតខ្លួនឯងបាន
                    $table->timestamps();
            });

            // លម្អិត attribute
            Schema::create('attribute_values', function (Blueprint $table) {
                    $table->id();
                    $table->foreignId('attribute_id')->constrained()->onDelete('cascade');
                    $table->string('value') ->comment('ex: Red, Blue, XL, Cotton'); 
                    $table->timestamps();
            });

            

            // លម្អិត category
            Schema::create('category_attributes', function (Blueprint $table) {
                    $table->id();
                    $table->foreignId('category_id')->constrained()->onDelete('cascade');
                    $table->foreignId('attribute_id')->constrained()->onDelete('cascade');
                    $table->timestamps();
            });







            // ផលិតផល
            Schema::create('products', function (Blueprint $table) {
                $table->id();
                $table->string('name') ->comment('ឈ្មោះផលិតផល'); 
                $table->string('image')->nullable() ->comment('រូបភាពផលិតផល'); 
                $table->string('slug')->unique() ->comment('URL Friendly'); 
                $table->text('description')->nullable() ->comment('បរិយាយផលិតផល');
                $table->text('shortDescription')->nullable() ->comment('បរិយាយផលិតផល');
                $table->integer('qty')->default(0) ->comment('ចំនួនផលិតផល');

                $table->integer('views')->default(0) ->comment('ចំនួនមើល');
                $table->integer('salesCount')->default(0) ->comment('ចំនួនលក់');
                $table->decimal('averageRating', 3, 2)->default(0.00) ->comment('ពិន្ទុជាមធ្យម');
                $table->integer('reviewCount')->default(0) ->comment('ចំនួនអ្នកรีวิว');

                $table->decimal('price', 10, 2) ->comment('តម្លៃផលិតផល'); 
                $table->json('gallery')->nullable()->after('image');

                $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
                $table->foreignId('shop_id')->constrained('shops')->onDelete('cascade');
                $table->string('sku')->unique();
                $table->timestamps();
            });


  


            Schema::create('product_variants', function (Blueprint $table) {
                    $table->id();
                    $table->foreignId('product_id')->constrained()->onDelete('cascade');

                            $table->string('sku')->nullable()->unique()->comment('លេខកូដផលិតផល');
                            $table->decimal('price', 10, 2)->nullable()->comment('តម្លៃផលិតផល');
                            $table->integer('stock_quantity')->default(0)->comment('ចំនួនផលិតផល');

                    $table->string('image')->nullable()->comment('រូបភាពផលិតផល');
                    $table->timestamps();
            });

             
            // លម្អិត variant
            Schema::create('variant_attribute_values', function (Blueprint $table) {
                    $table->id();
                    $table->foreignId('product_variant_id')->constrained('product_variants')->onDelete('cascade');
                    $table->foreignId('attribute_value_id')->constrained('attribute_values')->onDelete('cascade');
            });


            // ប្រវត្តិស្តុក
            Schema::create('stock_logs', function (Blueprint $table) {
                        $table->id();
                        $table->foreignId('product_variant_id')->constrained('product_variants')->onDelete('cascade');
                        $table->foreignId('user_id')->nullable()->constrained(); 
                        $table->enum('type', ['add', 'remove', 'sale', 'adjustment'])->default('adjustment')->comment('ប្រភេទនៃការកែប្រែ'); 
                        $table->integer('quantity')->comment('ចំនួនប្រែប្រួល (+10 ឬ -5)'); 
                        $table->integer('old_stock')->comment('ចំនួនមុនពេលកែប្រែ');
                        $table->integer('new_stock')->comment('ចំនួនក្រោយពេលកែប្រែ');
                        $table->text('reason')->nullable()->comment('មូលហេតុ'); 
                        $table->timestamps();
                });








            Schema::create('ingredients', function (Blueprint $table) {
                $table->id();
                $table->string('name')->comment('ឈ្មោះគ្រឿងផ្សំ');
                $table->string('image')->nullable()->comment('រូបភាពគ្រឿងផ្សំ');
                //    $table->integer('stock_quantity')->default(0)->comment('ចំនួនស្តុកគ្រឿងផ្សំ');
                $table->string('unit')->default('pcs')->comment('Unit (g, pcs, ml, ...)'); // optional
          
                $table->decimal('stock_quantity', 10, 2)->default(0)->after('image');

                $table->timestamps();
            });
            
            Schema::create('ingredient_product', function (Blueprint $table) {
                $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
                $table->foreignId('ingredient_id')->constrained('ingredients')->onDelete('cascade');
                $table->string('quantity')->nullable()->comment('ចំនួន/ទម្ងន់');
                $table->primary(['product_id', 'ingredient_id']);
            });

            Schema::create('ingredient_usage', function (Blueprint $table) {
                $table->id();
                $table->foreignId('ingredient_id')->constrained('ingredients')->onDelete('cascade');
                $table->foreignId('product_id')->nullable()->constrained('products')->onDelete('cascade');
                $table->foreignId('product_variant_id')->nullable()->constrained('product_variants')->onDelete('cascade');
                $table->decimal('quantity', 12, 4)->comment('Amount used');
                $table->timestamps();
            });

            Schema::create('ingredient_variant', function (Blueprint $table) {
                $table->foreignId('product_variant_id')->constrained('product_variants')->onDelete('cascade');
                $table->foreignId('ingredient_id')->constrained('ingredients')->onDelete('cascade');
                $table->string('quantity')->nullable()->comment('ចំនួន/ទម្ងន់');
                $table->primary(['product_variant_id', 'ingredient_id']);
            });

               // Ingredient Usage Table (Track consumption)
            Schema::create('ingredient_usage', function (Blueprint $table) {
                $table->id();
                $table->foreignId('ingredient_id')->constrained('ingredients')->onDelete('cascade');
                $table->foreignId('product_id')->nullable()->constrained('products')->onDelete('cascade');
                $table->foreignId('product_variant_id')->nullable()->constrained('product_variants')->onDelete('cascade');
                $table->string('quantity')->comment('ចំនួនដែលប្រើ');
                $table->timestamps();
            });


      
            
            // ----------------- លក់ -----------------//
            // រទេះរុញ
            Schema::create('carts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained()->onDelete('cascade');
                $table->timestamps();
            });
            // លម្អិតរទេះរុញ
            Schema::create('cart_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('cart_id')->constrained()->onDelete('cascade');
                $table->foreignId('product_variant_id')->constrained()->onDelete('cascade');
                $table->integer('quantity')->default(1);
                $table->timestamps();
            });

            // វិធីដឹកជញ្ជូន
            Schema::create('shipping_methods', function (Blueprint $table) {
                $table->id();
                $table->string('name'); // Example: Standard, Express, Pickup
                $table->decimal('price', 10, 2)->default(0);
                $table->enum('status', ['active', 'inactive'])->default('active');
                $table->timestamps();
            });


            // អាសយដ្ឋានដឹកជញ្ជូន
            Schema::create('shipping_addresses', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->onDelete('cascade'); 
                $table->string('name')->comment('ឈ្មោះអ្នកទទួល');      
                $table->string('phone')->comment('លេខទូរស័ព្ទ');               
                $table->string('address_line1')->comment('អាសយដ្ឋាន');
                $table->string('address_line2')->nullable()->comment('អាសយដ្ឋាន');
                $table->boolean('is_default')->default(false);
                $table->timestamps();
            });




            // ស្ថានភាពការបញ្ជាទិញ
            Schema::create('order_statuses', function (Blueprint $table) {
                $table->id();
                $table->string('key')->unique()->comment('លេខកូដ');   
                $table->string('label')->comment('ឈ្មោះ');           
                $table->string('color')->default('#999')->comment('ពណ៌');   
                $table->string('icon')->nullable()->comment('រូប');         
                $table->integer('order')->default(0)->comment('លំដាប់');       
                $table->timestamps();
            });


            // --------------- Orders------------------ ---//
            //ការបញ្ជាទិញ
            Schema::create('orders', function (Blueprint $table) {
                $table->id();
                $table->string('orderNumber')->nullable()->unique()->after('id');
                $table->decimal('totalPrice', 12, 2)->default(0)->after('shop_id');
                $table->decimal('subtotal', 12, 2)->default(0)->after('totalPrice');
                $table->decimal('discount', 12, 2)->default(0)->after('subtotal');
                $table->decimal('shipping', 12, 2)->default(0)->after('tax');
                $table->decimal('tax', 12, 2)->default(0)->after('discount');
                $table->decimal('total', 12, 2)->comment('តម្លៃសរុប');

                $table->string('table_number')->nullable()->after('service_type');
                $table->string('tracking_number')->nullable()->after('table_number');

                $table->foreignId('user_id')->nullable()->constrained()->onDelete('set null');
                $table->foreignId('shipping_address_id')->nullable()->constrained('shipping_addresses')->nullOnDelete();
                $table->foreignId('order_status_id')->nullable() ->constrained('order_statuses') ->nullOnDelete();
                $table->foreignId('shop_id')->nullable()->after('user_id')->constrained('shops')->onDelete('cascade');





                $table->timestamps();
            });


            //លម្អិតការបញ្ជាទិញ
            Schema::create('order_items', function (Blueprint $table) {
                $table->id();
                $table->integer('quantity')->default(1)->comment('ចំនួន');
                $table->decimal('price', 10, 2)->comment('តម្លៃ');
                $table->decimal('subtotal', 12, 2)->default(0)->after('price');
                $table->decimal('discount', 12, 2)->default(0)->after('subtotal');
                $table->decimal('total', 12, 2)->default(0)->after('discount');

                $table->foreignId('order_id')->constrained()->onDelete('cascade');
                $table->foreignId('product_id')->nullable()->after('order_id')->constrained('products')->onDelete('cascade');
                $table->foreignId('product_variant_id')->constrained()->onDelete('cascade');
                $table->timestamps();
            });



        // ==================== tracking ====================  
         // ស្ថានភាពដឹកជញ្ជូន
            Schema::create('shipping_statuses', function (Blueprint $table) {
                $table->id();
                $table->string('code')->unique()->comment('លេខកូដ');
                $table->string('label')->comment('ឈ្មោះ');
                $table->string('color')->default('#4b5563')->comment('ពណ៌'); 
                $table->string('icon')->nullable()->comment('រូបសញ្ញា');         
                $table->integer('sort_order')->default(0)->comment('លំដាប់តម្រៀប');   
                $table->boolean('is_active')->default(true)->comment('សកម្ម');
                $table->timestamps();
            });


            // ការដឹកជញ្ជូន
            Schema::create('order_shipments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_id')->constrained('orders')->onDelete('cascade');
                $table->foreignId('shipping_method_id')->constrained('shipping_methods')->onDelete('cascade');
                $table->string('tracking_number')->nullable()->comment('លេខតាមដាន');
                $table->foreignId('shipping_status_id')->nullable()->constrained('shipping_statuses');
                $table->text('notes')->nullable()->comment('បញ្ជាក់ពីការដឹកជញ្ជូន');
                $table->timestamps();
            }); 

            //កាលវិភាគដឹកជញ្ជូន

            Schema::create('shipment_status_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_shipment_id') ->constrained('order_shipments')->onDelete('cascade');
                $table->foreignId('shipping_status_id')->constrained('shipping_statuses') ->onDelete('restrict')->comment('លេខកូដ');
                $table->string('message')->nullable()->comment('សារ');
                $table->string('location')->nullable()->comment('ទីតាំង');
                $table->string('title')->nullable()->comment('ចំណងជើង');     
                $table->text('description')->nullable()->comment('បរិយាយ'); 
                $table->timestamp('time_at')->nullable()->comment('ពេលវេលា');
                $table->timestamps();
            });




            // ====================  Wallet payment ==================== 
            //កាបូបលុយ
            Schema::create('wallets', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->onDelete('cascade'); 
                $table->decimal('balance', 12, 2)->default(0);
                $table->timestamps();
            });


            //ប្រាក់បង់
            Schema::create('payments', function (Blueprint $table) {
                $table->id();
                $table->decimal('amount', 12, 2);
                $table->enum('status', ['pending', 'completed', 'failed', 'refunded'])->default('pending');
                $table->text('notes')->nullable();
                $table->foreignId('order_id')->constrained('orders')->onDelete('cascade');
                $table->foreignId('payment_method_id')->nullable()->constrained('payment_methods')->onDelete('set null');
                $table->timestamps();
            });



            //ប្រវត្តិប្រតិបត្តិការ
            Schema::create('transactions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->onDelete('cascade'); // buyer or seller    មនុស្សដែលធ្វើប្រតិបត្តិការ
                $table->decimal('amount', 12, 2); // ចំនួនលុយដាក់ / ដក
                $table->enum('type', ['credit', 'debit']);
                $table->foreignId('payment_method_id')->nullable()->after('user_id')->constrained('payment_methods')->onDelete('set null');

                $table->enum('source', ['topup', 'transfer', 'payment', 'refund', 'system']);
                $table->enum('status', ['pending', 'completed', 'failed', 'refunded', 'cancelled'])->default('pending');
                $table->string('reference')->unique();   
                $table->string('hash')->nullable();    
                $table->text('notes')->nullable();
                $table->timestamps();
            });


     

            // ====================  Reviews / Ratings ==================== ---//
            //ការវាយតម្លៃផលិតផល
            Schema::create('reviews', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_id')->constrained()->onDelete('cascade')->comment('ផលិតផល');
                $table->foreignId('user_id')->constrained()->onDelete('cascade')->comment('អ្នកប្រើប្រាស់');
                $table->tinyInteger('rating')->comment('ពិន្ទុ'); 
                $table->text('comment')->nullable()->comment('មតិយោបល់');
                $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending')->comment('ស្ថានភាព');
                $table->timestamps();
            });

            //រូបភាពវាយតម្លៃផលិតផល
            Schema::create('review_images', function (Blueprint $table) {
                $table->id();
                $table->foreignId('review_id')->constrained()->onDelete('cascade');
                $table->string('image');
                $table->timestamps();
            });

                  Schema::create('review_replies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('review_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->text('reply');
            $table->boolean('is_seller')->default(false);
            $table->timestamps();
        });

        Schema::create('review_likes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('review_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->timestamps();
            $table->unique(['review_id', 'user_id']);
        });



            // ====================  Wishlist /fav ==================== ---
            //បញ្ជីដែលចង់បាន
            Schema::create('wishlists', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->onDelete('cascade');
                $table->foreignId('product_id')->constrained()->onDelete('cascade');
                $table->timestamps();
            });
            //បញ្ជីដែលចូលចិត្ត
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
