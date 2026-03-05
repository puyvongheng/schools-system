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
        Schema::create('slideshows', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
        });


        Schema::create('shop_slideshows', function (Blueprint $table) {
                $table->id();
                $table->string('image')  ->comment('រូបភាព Banner ឬ Slide');
                $table->string('link')->nullable()->comment('Link ទៅ Product/Category/Promotion');
                $table->integer('sort_order')->default(0) ->comment('លំដាប់ Slide');
                $table->timestamps();
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('slideshows');
    }
};
