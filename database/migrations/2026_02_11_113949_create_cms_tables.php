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
       // តារាងមាតិកា
        Schema::create('cms_posts', function (Blueprint $table) {
            $table->id();
            $table->string('title'); // ចំណងជើង
            $table->string('slug')->unique(); // URL
            $table->longText('content')->nullable(); // មាតិកា
            $table->string('type')->default('news'); // ប្រភេទ
            $table->enum('status', ['draft', 'published'])->default('draft'); // ស្ថានភាព
             $table->string('featured_image')->nullable()->comment('រូបភាពមេ');

            $table->boolean('is_featured')->default(false); // បង្ហាញពិសេស
            $table->timestamp('published_at')->nullable(); // ថ្ងៃបង្ហោះ
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // អ្នកបង្កើត
            $table->timestamps();
        });


        Schema::create('cms_post_images', function (Blueprint $table) {
    $table->id();
    $table->foreignId('post_id')->constrained('cms_posts')->cascadeOnDelete();
    $table->string('image_path');
    $table->integer('sort_order')->default(0);
    $table->timestamps();
});



        // តារាងប្រភេទ (Category)
        Schema::create('cms_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // ឈ្មោះប្រភេទ
            $table->string('slug')->unique();
            $table->text('description')->nullable(); // ពិពណ៌នា
            $table->timestamps();
        });

        // តារាងស្លាក (Tag)
        Schema::create('cms_tags', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // ឈ្មោះស្លាក
            $table->string('slug')->unique();
            $table->timestamps();
        });

        // Pivot: ភ្ជាប់ Post និង Category
        Schema::create('cms_category_post', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
        });

        // Pivot: ភ្ជាប់ Post និង Tag
        Schema::create('cms_post_tag', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
        });

        // តារាងមតិយោបល់ (Comments)
        Schema::create('cms_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete(); // ទាក់ទង Post
            $table->string('name'); // ឈ្មោះអ្នកមតិយោបល់
            $table->string('email')->nullable(); // អ៊ីមែល
            $table->text('message'); // ខ្លឹមសារមតិយោបល់
            $table->boolean('is_approved')->default(false); // អនុម័តឬអត់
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
        Schema::dropIfExists('comments');
        Schema::dropIfExists('post_tag');
        Schema::dropIfExists('category_post');
        Schema::dropIfExists('tags');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('posts');
    }
};
