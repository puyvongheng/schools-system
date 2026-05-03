<?php

namespace Database\Seeders\CMS;

use Illuminate\Database\Seeder;
use App\Models\cms\CmsPost;
use App\Models\cms\CmsCategory;
use App\Models\cms\CmsTag;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class CmsSeeder extends Seeder
{
    public function run()
    {
        // 0. Cleanup
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::table('cms_category_post')->truncate();
        DB::table('cms_post_tag')->truncate();
        CmsPost::truncate();
        CmsCategory::truncate();
        CmsTag::truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $admin = User::first() ?? User::factory()->create();

        // 1. Categories - 20 items (Khmer)
        $khmerCategories = [
            'ព័ត៌មានជាតិ',
            'ព័ត៌មានអន្តរជាតិ',
            'សេដ្ឋកិច្ច និងធុរកិច្ច',
            'បច្ចេកវិទ្យា الحديث',
            'ការអប់រំ និងការងារ',
            'សុខភាព និងសម្រស់',
            'កីឡាជាតិ',
            'កីឡាអន្តរជាតិ',
            'សិល្បៈ និងកម្សាន្ត',
            'ទេសចរណ៍ និងវប្បធម៌',
            'ច្បាប់ និងសង្គម',
            'បរិស្ថាន និងធម្មជាតិ',
            'កសិកម្មសម័យថ្មី',
            'អចលនទ្រព្យ',
            'រថយន្ត និងគ្រឿងមាស៊ីន',
            'ម្ហូបអាហារ និងភេសជ្ជៈ',
            'បច្ចេកវិទ្យាវៃឆ្លាត',
            'ជីវិត និងគ្រួសារ',
            'ចំណេះដឹងទូទៅ',
            'ព័ត៌មានសង្ខេប'
        ];

        foreach ($khmerCategories as $idx => $name) {
            CmsCategory::create([
                'name' => $name,
                'slug' => 'category-' . ($idx + 1), // Using English slugs to avoid DB issues with Khmer
                'description' => 'ការពិពណ៌នាអំពី ' . $name,
            ]);
        }
        $categories = CmsCategory::all();

        // 2. Tags - 25 items (Khmer)
        $khmerTags = [
            'កម្ពុជា',
            'ភ្នំពេញ',
            'អាស៊ាន',
            'យុវជន',
            'ចំណេះដឹង',
            'ជោគជ័យ',
            'អាជីវកម្ម',
            'អ្នកវិនិយោគ',
            'ឌីជីថល',
            'សេវាសាធារណៈ',
            'មន្ត្រីរាជការ',
            'កីឡាករ',
            'តារាល្បី',
            'ភាពយន្ត',
            'ចម្រៀង',
            'ប្លែកៗ',
            'ការណែនាំ',
            'បទពិសោធន៍',
            'ថ្មីៗ',
            'ទាន់ហេតុការណ៍',
            'ពេញនិយម',
            'អភិវឌ្ឍន៍',
            'សមិទ្ធផល',
            'សន្តិសុខ',
            'សន្តិភាព'
        ];

        foreach ($khmerTags as $idx => $name) {
            CmsTag::create([
                'name' => $name,
                'slug' => 'tag-' . ($idx + 1),
            ]);
        }
        $tags = CmsTag::all();

        // 3. Posts - 40 items (Khmer)
        $postTitles = [
            'កម្ពុជាសម្រេចបានសមិទ្ធផលថ្មីក្នុងវិស័យបច្ចេកវិទ្យា',
            'ការវិនិយោគក្នុងស្រុកកើនឡើង ១៥% ក្នុងឆមាសដំបូង',
            'មគ្គុទ្ទេសក៍ទេសចរណ៍ថ្មីសម្រាប់ខេត្តសៀមរាប',
            'របៀបថែរក្សាសុខភាពក្នុងរដូវវស្សា',
            'បច្ចេកវិទ្យា AI កំពុងផ្លាស់ប្តូរការងាររបស់យុវជន',
            'ពិព័រណ៍ម្ហូបអាហារខ្មែរនឹងប្រព្រឹត្តទៅនៅភ្នំពេញ',
            'ការសិក្សាពីចម្ងាយ៖ បញ្ហាប្រឈម និងដំណោះស្រាយ',
            'ក្រុមជម្រើសជាតិកម្ពុជាត្រៀមខ្លួនសម្រាប់ការប្រកួតបន្ទាប់',
            'មហោស្រពភាពយន្តអាស៊ីនឹងមកដល់ឆាប់ៗនេះ',
            'គន្លឹះជោគជ័យក្នុងអាជីវកម្មខ្នាតតូច និងមធ្យម',
        ];

        for ($i = 1; $i <= 40; $i++) {
            $titleBase = $postTitles[rand(0, count($postTitles) - 1)];
            $title = ($i > 10) ? $titleBase . ' ភាគទី ' . $i : $titleBase;

            $post = CmsPost::create([
                'title' => $title,
                'slug' => 'post-' . $i . '-' . Str::random(5),
                'content' => 'នេះគឺជាខ្លឹមសារលម្អិតនៃអត្ថបទដែលមានចំណងជើងថា "' . $title . '"។ នៅក្នុងអត្ថបទនេះ យើងនឹងលើកយកចំណុចសំខាន់ៗមួយចំនួនមកពិភាក្សា... ' . Str::repeat(' អត្ថបទនេះផ្តល់នូវចំណេះដឹងសំខាន់ៗសម្រាប់អ្នកអានគ្រប់មជ្ឈដ្ឋាន។', 5),
                'type' => rand(0, 1) ? 'news' : 'article',
                'status' => 'published',
                'featured_image' => 'https://picsum.photos/seed/post' . $i . '/800/450',
                'is_featured' => ($i <= 5),
                'published_at' => now()->subDays(rand(1, 30)),
                'user_id' => $admin->id,
            ]);

            // Sync random categories and tags
            $post->categories()->sync($categories->random(rand(1, 3))->pluck('id'));
            $post->tags()->sync($tags->random(rand(2, 5))->pluck('id'));

            // Optional: Add simple images
            for ($k = 1; $k <= 2; $k++) {
                DB::table('cms_post_images')->insert([
                    'post_id' => $post->id,
                    'image_path' => 'https://picsum.photos/seed/post' . $i . 'img' . $k . '/800/450',
                    'sort_order' => $k,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }
}
