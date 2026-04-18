<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('shop_followers', function (Blueprint $blueprint) {
            $blueprint->id();
            $blueprint->foreignId('user_id')->constrained()->onDelete('cascade');
            $blueprint->foreignId('shop_id')->constrained()->onDelete('cascade');
            $blueprint->timestamps();
            
            $blueprint->unique(['user_id', 'shop_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('shop_followers');
    }
};
