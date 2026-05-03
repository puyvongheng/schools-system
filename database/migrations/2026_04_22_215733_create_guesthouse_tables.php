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


        Schema::create('guesthouse_amenities', function (Blueprint $table) {
            $table->id();
            $table->string('name');            // e.g. "Air Conditioning"
            $table->string('name_kh')->nullable(); // Khmer name
            $table->string('icon')->default('⭐'); // emoji or icon key
            $table->string('color')->default('blue'); // Ant Design tag color
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        // Global free-item templates catalog
        Schema::create('guesthouse_item_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('name_kh')->nullable();
            $table->text('description')->nullable();
            $table->string('image_path')->nullable();
            $table->string('default_condition')->default('good');
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });



        Schema::create('guesthouse_rooms', function (Blueprint $table) {
            $table->id();
            $table->string('room_number', 20)->unique();
            $table->enum('type', ['standard', 'deluxe', 'vip']);
            $table->decimal('hourly_price', 10, 2);
            $table->decimal('daily_price', 10, 2);
            $table->enum('status', ['available', 'occupied', 'cleaning', 'maintenance'])->default('available');
            $table->decimal('monthly_price', 10, 2)->nullable();
            $table->boolean('is_available_monthly')->default(false);
            $table->json('facilities')->nullable();
            $table->json('images')->nullable();
            $table->integer('sort_order')->default(0);
            $table->integer('x_coordinate')->default(0);
            $table->integer('y_coordinate')->default(0);
            $table->timestamps();
        });

        Schema::create('guesthouse_guests', function (Blueprint $table) {
            $table->id();
            $table->string('full_name', 100);
            $table->string('phone', 12)->nullable();
            $table->string('id_card', 50)->nullable();
            $table->string('nationality', 50)->nullable();
            $table->timestamps();
        });

        Schema::create('guesthouse_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guest_id')->constrained('guesthouse_guests')->onDelete('cascade');
            $table->foreignId('room_id')->constrained('guesthouse_rooms')->onDelete('cascade');
            $table->dateTime('check_in');
            $table->dateTime('check_out')->nullable();
            $table->enum('booking_type', ['hourly', 'daily']);
            $table->decimal('deposit_amount', 10, 2)->default(0);
            $table->integer('expected_duration')->nullable(); // hours or days based on type
            $table->timestamps();
        });

        Schema::create('guesthouse_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('guesthouse_bookings')->onDelete('cascade');
            $table->decimal('amount', 10, 2);
            $table->enum('payment_method', ['cash', 'aba', 'wing', 'card']);
            $table->enum('payment_status', ['paid', 'pending'])->default('paid');
            $table->dateTime('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('guesthouse_room_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('guesthouse_rooms')->onDelete('cascade');
            $table->string('old_status', 50);
            $table->string('new_status', 50);
            $table->timestamp('changed_at')->useCurrent();
        });

        Schema::create('guesthouse_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('guesthouse_bookings')->onDelete('cascade');
            $table->integer('total_hours')->default(0);
            $table->integer('total_days')->default(0);
            $table->decimal('total_amount', 10, 2);
            $table->timestamps();
        });

        Schema::create('guesthouse_utilities', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->decimal('price', 10, 2);
            $table->string('unit')->default('kWh');
            $table->timestamps();
        });

        Schema::create('guesthouse_room_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('guesthouse_rooms')->onDelete('cascade');
            $table->string('name');
            $table->integer('quantity')->default(1);
            $table->enum('condition', ['good', 'damaged', 'missing'])->default('good');
            $table->text('remark')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('guesthouse_room_items');
        Schema::dropIfExists('guesthouse_utilities');
        Schema::dropIfExists('guesthouse_invoices');
        Schema::dropIfExists('guesthouse_room_status_logs');
        Schema::dropIfExists('guesthouse_payments');
        Schema::dropIfExists('guesthouse_bookings');
        Schema::dropIfExists('guesthouse_guests');
        Schema::dropIfExists('guesthouse_rooms');
    }
};
