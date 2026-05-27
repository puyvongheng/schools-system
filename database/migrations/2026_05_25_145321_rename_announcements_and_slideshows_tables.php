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
        Schema::rename('announcements', 'content_announcements');
        Schema::rename('slideshows', 'content_slideshows');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::rename('content_announcements', 'announcements');
        Schema::rename('content_slideshows', 'slideshows');
    }
};
