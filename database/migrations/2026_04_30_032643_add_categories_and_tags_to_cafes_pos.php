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
        // Create Categories table
        if (!Schema::hasTable('cafes_pos_categories')) {
            Schema::create('cafes_pos_categories', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100);
                $table->string('slug', 100)->unique()->nullable();
                $table->string('icon', 50)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // Create Tags table
        if (!Schema::hasTable('cafes_pos_tags')) {
            Schema::create('cafes_pos_tags', function (Blueprint $table) {
                $table->id();
                $table->string('name', 50);
                $table->string('slug', 50)->unique()->nullable();
                $table->string('color', 20)->nullable();
                $table->timestamps();
            });
        }

        // Update Products table
        Schema::table('cafes_pos_products', function (Blueprint $table) {
            if (Schema::hasColumn('cafes_pos_products', 'category')) {
                $table->dropColumn('category');
            }
            
            if (!Schema::hasColumn('cafes_pos_products', 'category_id')) {
                $table->foreignId('category_id')->nullable()->constrained('cafes_pos_categories')->onDelete('set null');
            }
        });

        // Create Pivot table for tags
        if (!Schema::hasTable('cafes_pos_product_tag')) {
            Schema::create('cafes_pos_product_tag', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_id')->constrained('cafes_pos_products')->onDelete('cascade');
                $table->foreignId('tag_id')->constrained('cafes_pos_tags')->onDelete('cascade');
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cafes_pos_product_tag');
        
        Schema::table('cafes_pos_products', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
            $table->dropColumn('category_id');
            $table->string('category', 80)->nullable();
        });

        Schema::dropIfExists('cafes_pos_tags');
        Schema::dropIfExists('cafes_pos_categories');
    }
};
