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
        // Parking Permits
        Schema::create('vpms_parking_permits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('holder_id')->comment('Student or Staff ID');
            $table->enum('holder_type', ['student','staff']);
            $table->string('permit_number')->unique();
            $table->date('valid_from');
            $table->date('valid_to');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Vehicles
        Schema::create('vpms_vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('permit_id')->constrained('vpms_parking_permits')->cascadeOnDelete();
            $table->string('license_plate')->unique();
            $table->enum('vehicle_type', ['car','motorbike','other'])->default('car');
            $table->string('model')->nullable();
            $table->string('color')->nullable();
            $table->timestamps();
        });

        // Parking Logs
        Schema::create('vpms_parking_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained('vpms_vehicles')->cascadeOnDelete();
            $table->dateTime('entry_time')->nullable();
            $table->dateTime('exit_time')->nullable();
            $table->string('gate_name')->nullable();
            $table->timestamps();
        });

        // Visitors
        Schema::create('vpms_visitors', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->string('purpose')->nullable();
            $table->dateTime('check_in')->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->dateTime('check_out')->nullable();
            $table->unsignedBigInteger('host_id')->nullable()->comment('Optional: Staff or Student ID being visited');
            $table->enum('host_type', ['student','staff'])->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::disableForeignKeyConstraints();

        Schema::dropIfExists('vpms_visitors');
        Schema::dropIfExists('vpms_parking_logs');
        Schema::dropIfExists('vpms_vehicles');
        Schema::dropIfExists('vpms_parking_permits');

        Schema::enableForeignKeyConstraints();
    }
};
