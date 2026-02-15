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
        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('ឈ្មោះ');          
            $table->string('icon')->nullable()->comment('រូបតំណាង'); 
            $table->string('slug')->unique()->comment('ស្លាក'); 
            $table->text('description')->nullable()->comment('សារ'); 
            // $table->enum('status', ['active', 'inactive'])->default('active')->comment('ស្ថានភាព');
            $table->boolean('status')->default(true);

            $table->timestamps();
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('payment_methods');
    }
};
