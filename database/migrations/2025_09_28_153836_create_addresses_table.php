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
        Schema::create('addresses', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable()->comment('ឈ្មោះអាសយដ្ឋាន');
            $table->string('address_line1')->nullable()->comment('លេខផ្ទះ ផ្លូវ');

            $table->string('village')->nullable()->comment('ភូមិ');
            $table->string('commune')->nullable()->comment('ឃុំ / សង្កាត់');
            $table->string('district')->nullable()->comment('ស្រុក / ខណ្ឌ');
            $table->string('province')->nullable()->comment('ខេត្ត / រាជធានី');
            $table->string('city')->nullable()->comment('ទីក្រុង');

            $table->string('country')->nullable()->comment('ប្រទេស');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {

        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('addresses');
        Schema::enableForeignKeyConstraints();    }
};
