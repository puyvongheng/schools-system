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
            $table->string('name'); // e.g., "Building A"
            $table->foreignId('school_id')->nullable()->constrained('schools')->nullOnDelete();
            $table->integer('floors')->default(1); // number of floors
            $table->timestamps();
        });
        Schema::create('floors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('building_id')->constrained('buildings')->onDelete('cascade');
            $table->string('name'); // e.g., "Floor 1"
            $table->integer('floor_number'); // 1,2,3...
            $table->integer('width')->default(10); // optional grid width
            $table->integer('height')->default(12); // optional grid height
            $table->timestamps();
        });
        if (!Schema::hasTable('rooms')) {
            Schema::create('rooms', function (Blueprint $table) {
                $table->id();
                $table->string('name'); // "Room 101"
                $table->foreignId('floor_id')->constrained('floors')->onDelete('cascade');
                // Room dimensions for design canvas
                $table->integer('x')->nullable(); // position in floor layout
                $table->integer('y')->nullable();
                $table->integer('width')->default(3); // room width in grid
                $table->integer('height')->default(3); // room height in grid
                $table->text('extra')->nullable(); // JSON for notes, background color, etc.
                $table->timestamps();
            });
        }
        Schema::create('item_types', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // desk, long_table, computer, air_conditioner, chair, etc.
            $table->string('icon')->nullable(); // optional icon or image for UI
            $table->timestamps();
        });
        Schema::create('room_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->onDelete('cascade'); // Room this item belongs to
            $table->foreignId('item_type_id')->constrained('item_types')->onDelete('restrict'); // type of item (desk, chair, etc.)
            $table->string('code')->nullable(); // optional: A1, B2, etc.  
            $table->integer('x')->nullable(); // X position in grid or pixels
            $table->integer('y')->nullable(); // Y position in grid or pixels
            $table->integer('width')->default(1); // width in grid units
            $table->integer('height')->default(1); // height in grid units
            $table->integer('rotation')->default(0); // rotation in degrees (0, 90, 180, 270)
            $table->boolean('is_occupied')->default(false); // only relevant for desks
            $table->text('extra')->nullable(); // JSON for extra info: color, material, notes
            $table->timestamps();
        });
        Schema::create('student_desks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->onDelete('cascade'); // សិស្ស១
            $table->foreignId('room_item_id')->constrained('room_items')->onDelete('cascade'); // Only desks tuk 1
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
