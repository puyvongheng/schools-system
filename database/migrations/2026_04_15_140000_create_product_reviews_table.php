<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('product_reviews', function (Blueprint $blueprint) {
            $blueprint->id();
            $blueprint->foreignId('user_id')->constrained()->onDelete('cascade');
            $blueprint->foreignId('product_id')->constrained()->onDelete('cascade');
            $blueprint->unsignedTinyInteger('rating');
            $blueprint->text('comment')->nullable();
            $blueprint->json('images')->nullable();
            $blueprint->boolean('is_verified_purchase')->default(true);
            $blueprint->timestamps();
            
            // Unique review per user per product
            $blueprint->unique(['user_id', 'product_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('product_reviews');
    }
};
