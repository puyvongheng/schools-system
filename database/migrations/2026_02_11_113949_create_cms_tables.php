<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    // ខ្ញុំបានបង្កើតតារាងនេះឡើងដើម្បីងាយស្រួលក្នុងការគ្រប់គ្រងមាតិកា
    public function up(): void
    {
        // តារាងមាតិកា
        Schema::create('cms_posts', function (Blueprint $table) {
            $table->id();
            $table->string('title')->comment('ចំណងជើង');
            $table->string('slug')->unique()->comment('URL');
            $table->longText('content')->nullable()->comment('មាតិកា');
            $table->string('type')->default('news')->comment('ប្រភេទ');
            $table->enum('status', ['draft', 'published'])->default('draft')->comment('ស្ថានភាព');
            $table->string('featured_image')->nullable()->comment('រូបភាពមេ');
            $table->boolean('is_featured')->default(false)->comment('បង្ហាញពិសេស');
            $table->timestamp('published_at')->nullable()->comment('ថ្ងៃបង្ហោះ');
            $table->foreignId('user_id')->constrained()->cascadeOnDelete()->comment('អ្នកបង្កើត');
            $table->timestamps();
        });

        Schema::create('cms_post_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained('cms_posts')->cascadeOnDelete();
            $table->string('image_path')->comment('ទីតាំងរូបភាព');
            $table->integer('sort_order')->default(0)->comment('លំដាប់');
            $table->timestamps();
        });
        Schema::create('cms_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('ឈ្មោះប្រភេទ');
            $table->string('slug')->unique()->comment('URL');
            $table->text('description')->nullable()->comment('ពិពណ៌នា');
            $table->timestamps();
        });
        Schema::create('cms_tags', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('ឈ្មោះស្លាក');
            $table->string('slug')->unique()->comment('URL');
            $table->timestamps();
        });
        Schema::create('cms_category_post', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained('cms_posts')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('cms_categories')->cascadeOnDelete();
        });
        Schema::create('cms_post_tag', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained('cms_posts')->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained('cms_tags')->cascadeOnDelete();
        });
        Schema::create('cms_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained('cms_posts')->cascadeOnDelete();
            $table->string('name')->comment('ឈ្មោះអ្នកមតិយោបល់');
            $table->string('email')->nullable()->comment('អ៊ីមែល');
            $table->text('message')->comment('ខ្លឹមសារមតិយោបល់');
            $table->boolean('is_approved')->default(false)->comment('អនុម័តឬអត់');
            $table->timestamps();
        });
        Schema::create('cms_post_likes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained('cms_posts')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['post_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_post_likes');
        Schema::dropIfExists('cms_comments');
        Schema::dropIfExists('cms_post_tag');
        Schema::dropIfExists('cms_category_post');
        Schema::dropIfExists('cms_post_images');
        Schema::dropIfExists('cms_tags');
        Schema::dropIfExists('cms_categories');
        Schema::dropIfExists('cms_posts');
    }
};
