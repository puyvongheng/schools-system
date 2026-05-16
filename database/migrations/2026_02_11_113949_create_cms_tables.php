<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Optimized CMS migrations: all CMS tables in one file.
     */
    public function up(): void
    {
        // 1. Categories
        Schema::create('cms_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('ឈ្មោះប្រភេទ');
            $table->string('slug')->unique()->comment('URL');
            $table->text('description')->nullable()->comment('ពិពណ៌នា');
            $table->timestamps();
        });

        // 2. Posts
        Schema::create('cms_posts', function (Blueprint $table) {
            $table->id();
            $table->string('title')->comment('ចំណងជើង');
            $table->string('slug')->unique()->comment('URL');
            $table->longText('content')->nullable()->comment('មាតិកា');
            $table->foreignId('category_id')->nullable()->constrained('cms_categories')->nullOnDelete();
            $table->enum('status', ['draft', 'published'])->default('draft')->comment('ស្ថានភាព');
            $table->string('featured_image')->nullable()->comment('រូបភាពមេ');
            $table->boolean('is_featured')->default(false)->comment('បង្ហាញពិសេស');
            $table->timestamp('published_at')->nullable()->comment('ថ្ងៃបង្ហោះ');
            $table->foreignId('user_id')->constrained()->cascadeOnDelete()->comment('អ្នកបង្កើត');
            $table->timestamps();
        });

        // 3. Post Images (Gallery)
        Schema::create('cms_post_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained('cms_posts')->cascadeOnDelete();
            $table->string('image_path')->comment('ទីតាំងរូបភាព');
            $table->integer('sort_order')->default(0)->comment('លំដាប់');
            $table->timestamps();
        });

        // 4. Tags
        Schema::create('cms_tags', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('ឈ្មោះស្លាក');
            $table->string('slug')->unique()->comment('URL');
            $table->timestamps();
        });

        // 5. Pivot: Category Post (Many-to-Many if needed)
        Schema::create('cms_category_post', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained('cms_posts')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('cms_categories')->cascadeOnDelete();
        });

        // 6. Pivot: Post Tag
        Schema::create('cms_post_tag', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained('cms_posts')->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained('cms_tags')->cascadeOnDelete();
        });

        // 7. Comments
        Schema::create('cms_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained('cms_posts')->cascadeOnDelete();
            $table->string('name')->comment('ឈ្មោះអ្នកមតិយោបល់');
            $table->string('email')->nullable()->comment('អ៊ីមែល');
            $table->text('message')->comment('ខ្លឹមសារមតិយោបល់');
            $table->boolean('is_approved')->default(false)->comment('អនុម័តឬអត់');
            $table->timestamps();
        });

        // 8. Likes
        Schema::create('cms_post_likes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained('cms_posts')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['post_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cms_post_likes');
        Schema::dropIfExists('cms_comments');
        Schema::dropIfExists('cms_post_tag');
        Schema::dropIfExists('cms_category_post');
        Schema::dropIfExists('cms_tags');
        Schema::dropIfExists('cms_post_images');
        Schema::dropIfExists('cms_posts');
        Schema::dropIfExists('cms_categories');
    }
};
