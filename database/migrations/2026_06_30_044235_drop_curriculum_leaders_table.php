<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::dropIfExists('curriculum_leaders');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Down migration remains empty as we do not want to restore dropped tables.
    }
};
