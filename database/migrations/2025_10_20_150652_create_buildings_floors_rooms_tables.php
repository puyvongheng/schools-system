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

        // -------------------
        // Rooms
        // -------------------
        Schema::create('buildings', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('ឈ្មោះអគារ');
            $table->foreignId('school_id')->nullable()->constrained('schools')->nullOnDelete();
            $table->integer('floors')->default(1)->comment('ចំនួនជាន់');
            $table->timestamps();
        });
        Schema::create('floors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('building_id')->constrained('buildings')->onDelete('cascade');
            $table->string('name')->comment('ឈ្មោះជាន់');
            $table->integer('floor_number')->comment('លេខជាន់');
            $table->integer('width')->default(10)->comment('ទទឹង');
            $table->integer('height')->default(12)->comment('កម្ពស់');
            $table->timestamps();
        });

        if (!Schema::hasTable('rooms')) {
            Schema::create('rooms', function (Blueprint $table) {
                $table->id();
                $table->string('name')->comment('ឈ្មោះបន្ទប់');
                $table->foreignId('floor_id')->constrained('floors')->onDelete('cascade');
                // Room dimensions for design canvas
                $table->integer('x')->nullable()->comment('ទីតាំង X');
                $table->integer('y')->nullable()->comment('ទីតាំង Y');
                $table->integer('width')->default(3)->comment('ទទឹង');
                $table->integer('height')->default(3)->comment('កម្ពស់');
                $table->text('extra')->nullable()->comment('ព័ត៌មានបន្ថែម');
                $table->timestamps();
            });
        }





        Schema::create('item_types', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('ឈ្មោះប្រភេទ');
            $table->string('icon')->nullable()->comment('រូបតំណាង');
            $table->timestamps();
        });
        Schema::create('room_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->onDelete('cascade'); 
            $table->foreignId('item_type_id')->constrained('item_types')->onDelete('restrict'); 
            $table->string('code')->nullable()->comment('លេខកូដ'); 
            $table->integer('x')->nullable()->comment('ទីតាំង X'); 
            $table->integer('y')->nullable()->comment('ទីតាំង Y'); 
            $table->integer('width')->default(1)->comment('ទទឹង'); 
            $table->integer('height')->default(1)->comment('កម្ពស់'); 
            $table->integer('rotation')->default(0)->comment('បង្វិល'); 
            $table->boolean('is_occupied')->default(false)->comment('ស្ថានភាព'); 
            $table->text('extra')->nullable()->comment('ព័ត៌មានបន្ថែម'); 
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // បិទ Foreign Key ដើម្បីអាចលុបតារាងបានគ្រប់លំដាប់
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('student_desks');
        Schema::dropIfExists('room_items');
        Schema::dropIfExists('item_types');
        Schema::dropIfExists('rooms');
        Schema::dropIfExists('floors');
        Schema::dropIfExists('buildings');
        Schema::enableForeignKeyConstraints();
    }
};
