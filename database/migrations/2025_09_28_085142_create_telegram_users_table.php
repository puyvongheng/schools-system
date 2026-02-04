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

        Schema::create('telegram_users', function (Blueprint $table) {
            $table->id();
            $table->string('telegram_id')->unique()->comment('លេខអត្តសញ្ញាណប័ណ្ណ'); 
            $table->string('username')->nullable()->comment('ឈ្មោះអត្តសញ្ញាណប័ណ្ណ');   
            $table->string('first_name')->nullable()->comment('ឈ្មោះអត្តសញ្ញាណប័ណ្ណ');
            $table->string('last_name')->nullable()->comment('នាមអត្តសញ្ញាណប័ណ្ណ');
            $table->string('photo_url')->nullable()->comment('រូបថតអត្តសញ្ញាណប័ណ្ណ'); 
            $table->timestamps();
        });
        
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('telegram_users');
    }
};
