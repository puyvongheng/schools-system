<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
        |--------------------------------------------------------------------------
        | LMS Locations
        |--------------------------------------------------------------------------
        */
        Schema::create('lms_locations', function (Blueprint $table) {
            $table->id();
            $table->string('room')->nullable()->comment('បន្ទប់');
            $table->string('shelf')->nullable()->comment('ធ្នើ');
            $table->string('floor')->nullable()->comment('ជាន់');
            $table->timestamps();
        });

        /*
        |--------------------------------------------------------------------------
        | LMS Categories
        |--------------------------------------------------------------------------
        */
        Schema::create('lms_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('ប្រភេទសៀវភៅ');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        /*
        |--------------------------------------------------------------------------
        | LMS Books
        |--------------------------------------------------------------------------
        */
        Schema::create('lms_books', function (Blueprint $table) {
            $table->id();
            $table->string('title')->comment('ចំណងជើង');
            $table->string('author')->nullable()->comment('អ្នកនិពន្ធ');
            $table->string('isbn')->nullable()->unique();
            $table->foreignId('category_id')
                  ->constrained('lms_categories')
                  ->cascadeOnDelete();
            $table->text('description')->nullable();
            $table->string('cover_image')->nullable();
            $table->timestamps();
        });

        /*
        |--------------------------------------------------------------------------
        | LMS Book Copies
        |--------------------------------------------------------------------------
        */
        Schema::create('lms_book_copies', function (Blueprint $table) {
            $table->id();

            $table->foreignId('book_id')
                  ->constrained('lms_books')
                  ->cascadeOnDelete();

            $table->foreignId('location_id')
                  ->constrained('lms_locations')
                  ->cascadeOnDelete();

            $table->string('barcode')->unique()->comment('Barcode សៀវភៅ');

            $table->enum('status', ['available','borrowed','lost','damaged'])
                  ->default('available');

            $table->timestamps();
        });

        /*
        |--------------------------------------------------------------------------
        | LMS Borrows
        |--------------------------------------------------------------------------
        */
        Schema::create('lms_borrows', function (Blueprint $table) {
            $table->id();

            $table->foreignId('book_copy_id')
                  ->constrained('lms_book_copies')
                  ->cascadeOnDelete();

            $table->foreignId('user_id')
                  ->constrained()
                  ->cascadeOnDelete();

            $table->date('borrow_date');
            $table->date('due_date');
            $table->date('return_date')->nullable();

            $table->enum('status', ['borrowed','returned','late'])
                  ->default('borrowed');

            $table->timestamps();
        });

        /*
        |--------------------------------------------------------------------------
        | LMS Fines
        |--------------------------------------------------------------------------
        */
        Schema::create('lms_fines', function (Blueprint $table) {
            $table->id();

            $table->foreignId('borrow_id')
                  ->constrained('lms_borrows')
                  ->cascadeOnDelete();

            $table->decimal('amount', 8, 2)->comment('ចំនួនប្រាក់ពិន័យ');
            $table->boolean('is_paid')->default(false);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lms_fines');
        Schema::dropIfExists('lms_borrows');
        Schema::dropIfExists('lms_book_copies');
        Schema::dropIfExists('lms_books');
        Schema::dropIfExists('lms_categories');
        Schema::dropIfExists('lms_locations');
    }
};
