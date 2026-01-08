<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{

    public function up(): void
    {
        Schema::create('page_settings', function (Blueprint $table) {
            $table->id();
            $table->string('page_name')->unique(); // Name of the page, e.g., 'registration', 'home'
            $table->string('page_url')->nullable(); // URL or route of the page
            $table->boolean('page_open')->default(true); // true = page open, false = page closed
            $table->integer('max_registrations')->nullable(); // Only for registration page
            $table->text('notes')->nullable(); // Free text for admin notes
            $table->timestamps();
        });
        DB::table('page_settings')->insert([
            [
                'page_name' => 'registration',
                'page_url' => '/registration',
                'page_open' => true,
                'max_registrations' => null,
                'notes' => 'Settings for registration page',
                'created_at' => now(),
                'updated_at' => now(),
            ]
        ]);

    }

    public function down(): void
    {
        Schema::dropIfExists('page_settings');
    }
};
