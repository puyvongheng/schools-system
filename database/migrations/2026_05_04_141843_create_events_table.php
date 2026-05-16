<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Create Events Table
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('location')->nullable();
            $table->dateTime('start_time');
            $table->dateTime('end_time')->nullable();
            $table->string('qr_token')->unique();
            $table->foreignId('created_by')->constrained('users')->onDelete('cascade');
            $table->integer('participant_limit')->nullable();
            $table->string('attachment_path')->nullable();
            $table->string('thumbnail_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 2. Create Event Participants Table
        Schema::create('event_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('events')->onDelete('cascade');
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('cascade');
            // External info
            $table->string('name')->nullable();
            $table->string('gender')->nullable();
            $table->string('phone')->nullable();
            $table->string('organization')->nullable();
            $table->enum('type', ['student', 'external'])->default('student');
            $table->enum('status', ['checked_in', 'checked_out'])->default('checked_in');
            $table->timestamps();
            $table->unique(['event_id', 'user_id']);
        });

        // 3. Create Event Attendances Table
        Schema::create('event_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participant_id')->constrained('event_participants')->onDelete('cascade');
            $table->dateTime('check_in_time')->useCurrent();
            $table->dateTime('check_out_time')->nullable();
            $table->string('qr_code')->nullable();
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();
            $table->string('check_in_photo')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('event_attendances');
        Schema::dropIfExists('event_participants');
        Schema::dropIfExists('events');
    }
};
