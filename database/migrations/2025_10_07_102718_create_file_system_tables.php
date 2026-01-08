<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // -----------------------------
        // Folders
        // -----------------------------
        Schema::create('folders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('parent_id')->nullable()->constrained('folders')->onDelete('cascade');
            $table->string('name');
            $table->boolean('is_public')->default(false);
            $table->timestamps();
        });

        // -----------------------------
        // Files
        // -----------------------------
        Schema::create('files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('folder_id')->constrained('folders')->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->string('path');
            $table->bigInteger('size')->nullable();
            $table->string('type')->nullable();
            $table->boolean('is_public')->default(false);
            $table->timestamps();
        });

        // -----------------------------
        // Educational Experiences
        // -----------------------------

        if (!Schema::hasTable('educational_experiences')) {
            Schema::create('educational_experiences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_information_id')->constrained('user_information')->onDelete('cascade');
            $table->string('school_name');
            $table->string('degree')->nullable();
            $table->string('field_of_study')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

        // -----------------------------
        // Work Experiences
        // -----------------------------
        Schema::create('work_experiences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_information_id')->constrained('user_information')->onDelete('cascade');
            $table->string('company_name');
            $table->string('position')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });
        // -----------------------------
        // Projects linked to work experiences
        // -----------------------------
        Schema::create('work_experience_projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_experience_id')
                ->constrained('work_experiences')
                ->onDelete('cascade');
            // Folder link (NOT NULL)
            $table->foreignId('folder_id')
                ->constrained('folders')
                ->onDelete('cascade');
            $table->string('title'); // e.g., "Company Website"
            $table->text('description')->nullable();
            $table->string('type')->nullable(); // e.g., "Web", "Mobile", etc.
            $table->json('technologies')->nullable(); // e.g., ["Laravel", "Vue"]
            $table->string('cover_image')->nullable();
            $table->boolean('is_public')->default(true);
            $table->timestamps();
        });

        // -----------------------------
        // Skills
        // -----------------------------
        Schema::create('skills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_information_id')->constrained('user_information')->onDelete('cascade');
            $table->string('name');
            $table->enum('level', ['beginner', 'intermediate', 'advanced', 'expert'])->nullable();
            $table->unsignedTinyInteger('level_percentage')->nullable(); // 0 - 100%
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('skills');
        Schema::dropIfExists('work_experience_projects');
        Schema::dropIfExists('work_experiences');
        Schema::dropIfExists('educational_experiences');
        Schema::dropIfExists('files');
        Schema::dropIfExists('folders');
    }
};
