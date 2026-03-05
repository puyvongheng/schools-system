<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
   
    public function up(): void
    {
        Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique()->nullable()->comment('លេខសម្គាល់គ្រូ');
            $table->foreignId('user_information_id')->unique() ->constrained('user_information')->onDelete('cascade')->comment('អត្តសញ្ញាណអ្នកប្រើប្រាស់');
            $table->enum('position', ['teacher', 'principal', 'head_of_department', 'vice_principal'])->default('teacher')->comment('តួនាទី');
            $table->timestamps();
        });
        Schema::create('subject_teacher', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subject_id')->constrained('subjects')->onDelete('cascade');
            $table->foreignId('teacher_id')->constrained('teachers')->onDelete('cascade');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher');
    }
};
