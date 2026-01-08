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
        Schema::create('system_settings', function (Blueprint $table) {
            $table->id();
            // Basic site info
            $table->string('site_name')->nullable();
            $table->string('favicon')->nullable();  // store file path or URL
            $table->string('logo')->nullable();     // store file path or URL
            $table->text('description')->nullable();
            // Web type: admin, school, shop, blog
            $table->enum('type', ['admin', 'school', 'shop', 'blog'])->default('admin');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('system_settings');
    }
};
