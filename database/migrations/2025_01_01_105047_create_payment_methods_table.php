<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration
{
 
    public function up(): void
    {
        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('ឈ្មោះ');          
            $table->string('icon')->nullable()->comment('រូបតំណាង'); 
            $table->string('slug')->unique()->comment('ស្លាក'); 
            $table->text('description')->nullable()->comment('សារ'); 
            $table->boolean('status')->default(true);
            // បន្ថែម SoftDeletes (សំខាន់សម្រាប់ទិន្នន័យហិរញ្ញវត្ថុ)
            $table->softDeletes();
            $table->timestamps();
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('payment_methods');
    }
};
