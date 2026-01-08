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
        Schema::create('brands', function (Blueprint $table) {
            $table->id();                      // បង្កើត ID ផ្ទាល់ខ្លួនសម្រាប់ brand (Primary Key)
            $table->string('name');            // ឈ្មោះ brand//  // ឈ្មោះសាខា
            $table->string('slug')->unique();  // slug URL-friendly (តួអក្សរ​អាចប្រើក្នុង URL) ដែលមិនអាចចំលងបាន
            $table->string('logo')->nullable(); // រូបតំណាង logo របស់ brand (អាចទទេ)
            // Verification
            $table->boolean('is_verified')->default(false); // Verified or not
            $table->timestamp('verified_at')->nullable();   // Date/time of verification
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete(); // Admin verified
            $table->timestamps();              // បង្កើត created_at និង updated_at ដោយស្វ័យប្រវត្តិ
        });
        
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('brands');
    }
};
