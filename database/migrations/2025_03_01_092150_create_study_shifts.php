<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void
    {
        Schema::create('study_shifts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 30)->comment('ឈ្មោះវេនជាភាសាខ្មែរ ឧ. ចន្ទ-សុក្រ / សៅ-អាទិត្យ');
            $table->time('start_time')->nullable()->comment('ម៉ោងចាប់ផ្ដើម');
            $table->time('end_time')->nullable()->comment('ម៉ោងបញ្ចប់');
            $table->boolean('is_weekend')->default(false)->comment('ថ្ងៃចុងសប្ដាហ៍');
            $table->timestamps();
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('study_shifts');
    }
};
