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
      Schema::create('ingredients', function (Blueprint $table) {
    $table->id();
    $table->string('name')->comment('ឈ្មោះគ្រឿងផ្សំ');
    $table->string('image')->nullable()->comment('រូបភាពគ្រឿងផ្សំ');
    $table->timestamps();
});
Schema::create('ingredient_product', function (Blueprint $table) {
    $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
    $table->foreignId('ingredient_id')->constrained('ingredients')->onDelete('cascade');
    $table->string('quantity')->nullable()->comment('ចំនួន/ទម្ងន់');
    $table->primary(['product_id', 'ingredient_id']);
});
Schema::create('ingredient_variant', function (Blueprint $table) {
    $table->foreignId('product_variant_id')->constrained('product_variants')->onDelete('cascade');
    $table->foreignId('ingredient_id')->constrained('ingredients')->onDelete('cascade');
    $table->string('quantity')->nullable()->comment('ចំនួន/ទម្ងន់');
    $table->primary(['product_variant_id', 'ingredient_id']);
});




    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            //
        });
    }
};
