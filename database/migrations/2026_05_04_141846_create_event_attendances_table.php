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
        Schema::create('event_attendances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('participant_id');
            $table->dateTime('check_in_time')->useCurrent();
            $table->dateTime('check_out_time')->nullable();
            $table->string('qr_code')->nullable();
            $table->timestamps();

            $table->foreign('participant_id')->references('id')->on('event_participants')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('event_attendances');
    }
};
