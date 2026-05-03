<?php

namespace Database\Seeders;

use App\Models\DigitalMarketplace\DigitalProduct;
use App\Models\DigitalMarketplace\DigitalStore;
use App\Models\DigitalMarketplace\DigitalSeries;
use App\Models\DigitalMarketplace\DigitalEpisode;
use App\Models\DigitalMarketplace\DigitalProductAsset;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DigitalMarketplaceSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::first();
        if (!$user) return;

        // 1. Create a Store for the User
        $store = DigitalStore::updateOrCreate(
            ['user_id' => $user->id],
            [
                'name' => 'Khmer Digital Official Store',
                'slug' => 'khmer-digital-hub',
                'description' => 'Your one-stop shop for movies, accounts, and courses.',
                'brand_color' => '#4f46e5',
                'is_official' => true,
                'status' => 'active'
            ]
        );

        // 2. Clear existing products to start fresh (optional)
        // DigitalProduct::truncate(); 

        $products = [
            // MOVIES (Netflix Style)
            [
                'title' => 'រឿង ហង្សក្រហម (The Red Phoenix)',
                'description' => 'A legendary Khmer action movie with stunning visual effects.',
                'type' => 'video',
                'category' => 'Movie',
                'child_category' => 'វ៉ៃគ្នាបាញ់ប្រហារ',
                'price' => 0,
                'is_free' => true,
                'thumbnail' => 'https://images.unsplash.com/photo-1536440136628-849c177e76a1?auto=format&fit=crop&q=80&w=800',
                'status' => 'published',
            ],
            [
                'title' => 'អាថ៌កំបាំងភ្នំគូលែន',
                'description' => 'Mystery and horror in the deep jungles of Cambodia.',
                'type' => 'video',
                'category' => 'Movie',
                'child_category' => 'រឿងខ្មោច',
                'price' => 5.00,
                'is_free' => false,
                'thumbnail' => 'https://images.unsplash.com/photo-1509248961158-e54f6934749c?auto=format&fit=crop&q=80&w=800',
                'status' => 'published',
            ],
            [
                'title' => 'The King of India (Dubbed)',
                'description' => 'Epic Indian action drama dubbed in Khmer.',
                'type' => 'video',
                'category' => 'Movie',
                'child_category' => 'និយាយខ្មែរ',
                'price' => 2.50,
                'is_free' => false,
                'thumbnail' => 'https://images.unsplash.com/photo-1533929736458-ca588d08c8be?auto=format&fit=crop&q=80&w=800',
                'status' => 'published',
            ],

            // PRO ACCOUNTS
            [
                'title' => 'Netflix Premium 4K (1 Month)',
                'description' => 'Private profile, Shared account, 4K Ultra HD.',
                'type' => 'account_pro',
                'category' => 'Netflix',
                'child_category' => '1 Month',
                'price' => 3.50,
                'is_free' => false,
                'thumbnail' => 'https://images.unsplash.com/photo-1522869635100-9f4c5e86aa37?auto=format&fit=crop&q=80&w=800',
                'status' => 'published',
            ],
            [
                'title' => 'Canva Pro Lifetime Access',
                'description' => 'Join our team team plan and enjoy lifetime Canva Pro features.',
                'type' => 'account_pro',
                'category' => 'Canva',
                'child_category' => 'Premium',
                'price' => 10.00,
                'is_free' => false,
                'thumbnail' => 'https://images.unsplash.com/photo-1626785774573-4b799315345d?auto=format&fit=crop&q=80&w=800',
                'status' => 'published',
            ],

            // COURSES (Series)
            [
                'title' => 'Laravel + Vue Mastery 2024',
                'description' => 'Learn how to build advanced web applications from scratch.',
                'type' => 'series',
                'category' => 'Course',
                'child_category' => 'Web Development',
                'price' => 49.00,
                'is_free' => false,
                'thumbnail' => 'https://images.unsplash.com/photo-1587620962725-abab7fe55159?auto=format&fit=crop&q=80&w=800',
                'status' => 'published',
            ],

            // IMAGES
            [
                'title' => 'Angkor Wat at Sunrise (HDR)',
                'description' => 'Beautiful high-resolution photograph of Angkor Wat.',
                'type' => 'image',
                'category' => 'Stock Photo',
                'child_category' => 'Nature',
                'price' => 0,
                'is_free' => true,
                'thumbnail' => 'https://images.unsplash.com/photo-1544644181-1484b3fdfc62?auto=format&fit=crop&q=80&w=800',
                'status' => 'published',
            ],

            // AUDIO
            [
                'title' => 'Epic Cinematic Trailer Music',
                'description' => 'Powerful orchestral music for your film projects.',
                'type' => 'audio',
                'category' => 'Music',
                'child_category' => 'Cinematic',
                'price' => 15.00,
                'is_free' => false,
                'thumbnail' => 'https://images.unsplash.com/photo-1470225620780-dba8ba36b745?auto=format&fit=crop&q=80&w=800',
                'status' => 'published',
            ],
        ];

        foreach ($products as $pData) {
            $pData['user_id'] = $user->id;
            $pData['store_id'] = $store->id;
            $pData['access_type'] = $pData['type'] === 'account_pro' ? 'subscription' : 'one_time';
            
            $product = DigitalProduct::create($pData);

            // Add assets based on type
            if ($product->type === 'video') {
                DigitalProductAsset::create([
                    'product_id' => $product->id,
                    'file_type' => 'video',
                    'file_url' => 'https://www.w3schools.com/html/mov_bbb.mp4',
                    'metadata' => ['quality' => '1080p']
                ]);
            } elseif ($product->type === 'image') {
                DigitalProductAsset::create([
                    'product_id' => $product->id,
                    'file_type' => 'image',
                    'file_url' => $product->thumbnail,
                ]);
            } elseif ($product->type === 'audio') {
                DigitalProductAsset::create([
                    'product_id' => $product->id,
                    'file_type' => 'audio',
                    'file_url' => 'https://www.w3schools.com/python/horse.mp3',
                ]);
            } elseif ($product->type === 'series') {
                $series = DigitalSeries::create([
                    'product_id' => $product->id,
                    'title' => 'Complete Course Content'
                ]);

                DigitalEpisode::create([
                    'series_id' => $series->id,
                    'title' => 'Introduction to the Framework',
                    'episode_number' => 1,
                    'video_url' => 'https://www.w3schools.com/html/mov_bbb.mp4',
                    'is_free' => true
                ]);

                DigitalEpisode::create([
                    'series_id' => $series->id,
                    'title' => 'Building Your First App',
                    'episode_number' => 2,
                    'video_url' => 'https://www.w3schools.com/html/movie.mp4',
                    'is_free' => false
                ]);
            }
        }
    }
}
