<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DigitalMarketplaceCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            // Accounts
            ['parent_type' => 'account_pro', 'name' => 'Facebook', 'color' => '#1877F2', 'icon' => 'FacebookOutlined'],
            ['parent_type' => 'account_pro', 'name' => 'TikTok', 'color' => '#000000', 'icon' => 'CompassOutlined'],
            ['parent_type' => 'account_pro', 'name' => 'YouTube', 'color' => '#FF0000', 'icon' => 'YoutubeOutlined'],
            ['parent_type' => 'account_pro', 'name' => 'Telegram', 'color' => '#0088cc', 'icon' => 'GlobalOutlined'],
            ['parent_type' => 'account_pro', 'name' => 'Instagram', 'color' => '#E4405F', 'icon' => 'InstagramOutlined'],
            ['parent_type' => 'account_pro', 'name' => 'Netflix', 'color' => '#E50914', 'icon' => 'PlayCircleOutlined'],
            ['parent_type' => 'account_pro', 'name' => 'Canva', 'color' => '#00C4CC', 'icon' => 'CloudOutlined'],
            
            // Videos
            ['parent_type' => 'video', 'name' => 'Movie', 'color' => '#4f46e5', 'icon' => 'PlayCircleOutlined'],
            ['parent_type' => 'video', 'name' => 'Song', 'color' => '#ec4899', 'icon' => 'CustomerServiceOutlined'],
            ['parent_type' => 'video', 'name' => '18+', 'color' => '#ef4444', 'icon' => 'KeyOutlined'],
            ['parent_type' => 'video', 'name' => 'Tutorial', 'color' => '#10b981', 'icon' => 'PlaySquareOutlined'],
            
            // Series
            ['parent_type' => 'series', 'name' => 'Course', 'color' => '#4f46e5', 'icon' => 'PlaySquareOutlined'],
            ['parent_type' => 'series', 'name' => 'Bootcamp', 'color' => '#8b5cf6', 'icon' => 'PlayCircleOutlined'],
            ['parent_type' => 'series', 'name' => 'Masterclass', 'color' => '#f59e0b', 'icon' => 'StarOutlined'],
            
            // Images
            ['parent_type' => 'image', 'name' => 'Stock Photo', 'color' => '#3b82f6', 'icon' => 'PictureOutlined'],
            ['parent_type' => 'image', 'name' => 'AI Art', 'color' => '#8b5cf6', 'icon' => 'CloudOutlined'],
            
            // Files
            ['parent_type' => 'file', 'name' => 'Software', 'color' => '#4f46e5', 'icon' => 'CodeOutlined'],
            ['parent_type' => 'file', 'name' => 'Ebook', 'color' => '#10b981', 'icon' => 'FileTextOutlined'],
        ];

        foreach ($categories as $cat) {
            $parent = \App\Models\DigitalMarketplace\DigitalMarketplaceCategory::updateOrCreate(
                ['parent_type' => $cat['parent_type'], 'name' => $cat['name']],
                $cat
            );

            // Add child categories for Course
            if ($cat['name'] === 'Course' && $cat['parent_type'] === 'series') {
                $children = [
                    ['name' => 'Python', 'color' => '#3776ab', 'icon' => 'CodeOutlined'],
                    ['name' => 'JavaScript', 'color' => '#f7df1e', 'icon' => 'CodeOutlined'],
                    ['name' => 'PHP', 'color' => '#777bb4', 'icon' => 'CodeOutlined'],
                    ['name' => 'Laravel', 'color' => '#ff2d20', 'icon' => 'CodeOutlined'],
                    ['name' => 'React', 'color' => '#61dafb', 'icon' => 'CodeOutlined'],
                    ['name' => 'Vue.js', 'color' => '#42b883', 'icon' => 'CodeOutlined'],
                    ['name' => 'Flutter', 'color' => '#02569b', 'icon' => 'MobileOutlined'],
                    ['name' => 'Java', 'color' => '#007396', 'icon' => 'CodeOutlined'],
                    ['name' => 'C++', 'color' => '#00599c', 'icon' => 'CodeOutlined'],
                    ['name' => 'UI/UX Design', 'color' => '#ff61f6', 'icon' => 'EditOutlined'],
                    ['name' => 'Digital Marketing', 'color' => '#f59e0b', 'icon' => 'LineChartOutlined'],
                ];

                foreach ($children as $child) {
                    \App\Models\DigitalMarketplace\DigitalMarketplaceCategory::updateOrCreate(
                        ['parent_id' => $parent->id, 'name' => $child['name']],
                        array_merge($child, ['parent_type' => 'series'])
                    );
                }
            }

            // Add child categories for Movie
            // Add child categories for Movie
            if ($cat['name'] === 'Movie' && $cat['parent_type'] === 'video') {
                $children = [
                    ['name' => 'ម រឿងថ្មីៗ', 'color' => '#facc15', 'icon' => 'StarOutlined'],
                    ['name' => 'រឿងទាំងអស់', 'color' => '#64748b', 'icon' => 'AppstoreOutlined'],
                    ['name' => 'រឿងឥណ្ឌា', 'color' => '#ea580c', 'icon' => 'GlobalOutlined'],
                    ['name' => 'រឿងហ្វីលីពីន', 'color' => '#3b82f6', 'icon' => 'GlobalOutlined'],
                    ['name' => 'រឿងកូរ៉េ', 'color' => '#ec4899', 'icon' => 'GlobalOutlined'],
                    ['name' => 'វ៉ៃគ្នាបាញ់ប្រហារ', 'color' => '#b91c1c', 'icon' => 'FireOutlined'],
                    ['name' => 'រឿងខ្មោច', 'color' => '#7c3aed', 'icon' => 'GhostOutlined'],
                    ['name' => 'រឿងចិន', 'color' => '#ef4444', 'icon' => 'GlobalOutlined'],
                    ['name' => 'រឿងសត្វចម្លែក', 'color' => '#166534', 'icon' => 'BugOutlined'],
                    ['name' => 'រឿងជប៉ុន', 'color' => '#e11d48', 'icon' => 'GlobalOutlined'],
                    ['name' => 'រឿងឥណ្ឌូនេស៊ី', 'color' => '#0ea5e9', 'icon' => 'GlobalOutlined'],
                    ['name' => 'រឿងស្នេហា', 'color' => '#db2777', 'icon' => 'HeartOutlined'],
                    ['name' => 'រឿងគំនូរជីវចល', 'color' => '#8b5cf6', 'icon' => 'PlayCircleOutlined'],
                    ['name' => 'រឿងមនោសញ្ចេតនា18+', 'color' => '#991b1b', 'icon' => 'LockOutlined'],
                    ['name' => 'និយាយខ្មែរ', 'color' => '#10b981', 'icon' => 'AudioOutlined'],
                    ['name' => 'អក្សរខ្មែរ', 'color' => '#06b6d4', 'icon' => 'FileTextOutlined'],
                    ['name' => 'Action', 'color' => '#dc2626', 'icon' => 'FireOutlined'],
                    ['name' => 'ឥតគិតថ្លៃ Free', 'color' => '#22c55e', 'icon' => 'GiftOutlined'],
                    ['name' => 'គិតតម្លៃ Paid', 'color' => '#f59e0b', 'icon' => 'DollarOutlined'],
                    ['name' => 'ភាគ ហូលីវូត', 'color' => '#312e81', 'icon' => 'VideoCameraOutlined'],
                    ['name' => 'ភាគកូរ៉េ', 'color' => '#be185d', 'icon' => 'VideoCameraOutlined'],
                    ['name' => 'ភាគ ចិន', 'color' => '#991b1b', 'icon' => 'VideoCameraOutlined'],
                    ['name' => 'ភាគ ជប៉ុន', 'color' => '#7f1d1d', 'icon' => 'VideoCameraOutlined'],
                    ['name' => 'ភាគ Anime', 'color' => '#4338ca', 'icon' => 'PlaySquareOutlined'],
                    ['name' => 'ភាគ donghua', 'color' => '#1e1b4b', 'icon' => 'PlaySquareOutlined'],
                    ['name' => 'MARVEL', 'color' => '#ed1d24', 'icon' => 'RocketOutlined'],
                    ['name' => 'អឺរ៉ុប', 'color' => '#1d4ed8', 'icon' => 'GlobalOutlined'],
                    ['name' => 'អាមេរិក', 'color' => '#1e3a8a', 'icon' => 'GlobalOutlined'],
                    ['name' => 'វៀតណាម', 'color' => '#b91c1c', 'icon' => 'GlobalOutlined'],
                ];

                foreach ($children as $child) {
                    \App\Models\DigitalMarketplace\DigitalMarketplaceCategory::updateOrCreate(
                        ['parent_id' => $parent->id, 'name' => $child['name']],
                        array_merge($child, ['parent_type' => 'video'])
                    );
                }
            }

            // Add child categories for Accounts (Duration/Type)
            if ($cat['parent_type'] === 'account_pro') {
                $children = [];
                if ($cat['name'] === 'Netflix') {
                    $children = [
                        ['name' => '1 Month', 'color' => '#E50914', 'icon' => 'ClockCircleOutlined'],
                        ['name' => '3 Months', 'color' => '#E50914', 'icon' => 'ClockCircleOutlined'],
                        ['name' => '6 Months', 'color' => '#E50914', 'icon' => 'ClockCircleOutlined'],
                        ['name' => '1 Year', 'color' => '#E50914', 'icon' => 'StarOutlined'],
                        ['name' => 'Premium 4K', 'color' => '#000000', 'icon' => 'ThunderboltOutlined'],
                        ['name' => 'Shared Account', 'color' => '#64748b', 'icon' => 'TeamOutlined'],
                    ];
                } elseif ($cat['name'] === 'YouTube') {
                    $children = [
                        ['name' => 'YouTube Premium', 'color' => '#FF0000', 'icon' => 'StarOutlined'],
                        ['name' => 'Family Plan', 'color' => '#FF0000', 'icon' => 'TeamOutlined'],
                        ['name' => 'Individual Plan', 'color' => '#FF0000', 'icon' => 'UserOutlined'],
                    ];
                } elseif ($cat['name'] === 'Canva') {
                    $children = [
                        ['name' => 'Pro Lifetime', 'color' => '#00C4CC', 'icon' => 'StarOutlined'],
                        ['name' => 'Pro 1 Year', 'color' => '#00C4CC', 'icon' => 'ClockCircleOutlined'],
                    ];
                }

                foreach ($children as $child) {
                    \App\Models\DigitalMarketplace\DigitalMarketplaceCategory::updateOrCreate(
                        ['parent_id' => $parent->id, 'name' => $child['name']],
                        array_merge($child, ['parent_type' => 'account_pro'])
                    );
                }
            }

            // Add child categories for Images
            if ($cat['parent_type'] === 'image') {
                $children = [];
                if ($cat['name'] === 'Stock Photo') {
                    $children = [
                        ['name' => 'Nature', 'color' => '#10b981', 'icon' => 'PictureOutlined'],
                        ['name' => 'People', 'color' => '#3b82f6', 'icon' => 'UserOutlined'],
                        ['name' => 'Technology', 'color' => '#6366f1', 'icon' => 'ThunderboltOutlined'],
                        ['name' => 'Food', 'color' => '#f59e0b', 'icon' => 'FireOutlined'],
                        ['name' => 'Architecture', 'color' => '#64748b', 'icon' => 'AppstoreOutlined'],
                        ['name' => 'Travel', 'color' => '#06b6d4', 'icon' => 'GlobalOutlined'],
                    ];
                } elseif ($cat['name'] === 'AI Art') {
                    $children = [
                        ['name' => 'Midjourney', 'color' => '#8b5cf6', 'icon' => 'CloudOutlined'],
                        ['name' => 'Cyberpunk', 'color' => '#ec4899', 'icon' => 'RocketOutlined'],
                        ['name' => '3D Render', 'color' => '#0ea5e9', 'icon' => 'AppstoreOutlined'],
                    ];
                }

                foreach ($children as $child) {
                    \App\Models\DigitalMarketplace\DigitalMarketplaceCategory::updateOrCreate(
                        ['parent_id' => $parent->id, 'name' => $child['name']],
                        array_merge($child, ['parent_type' => 'image'])
                    );
                }
            }

            // Add child categories for Files (Software/Ebooks)
            if ($cat['parent_type'] === 'file') {
                $children = [];
                if ($cat['name'] === 'Software') {
                    $children = [
                        ['name' => 'Windows', 'color' => '#0078d4', 'icon' => 'WindowsOutlined'],
                        ['name' => 'Mac OS', 'color' => '#1b1b1b', 'icon' => 'AppleOutlined'],
                        ['name' => 'Android', 'color' => '#3ddc84', 'icon' => 'AndroidOutlined'],
                        ['name' => 'iOS', 'color' => '#000000', 'icon' => 'AppleOutlined'],
                        ['name' => 'Adobe CC', 'color' => '#ff0000', 'icon' => 'EditOutlined'],
                        ['name' => 'Microsoft Office', 'color' => '#d83b01', 'icon' => 'FileWordOutlined'],
                        ['name' => 'Antivirus', 'color' => '#00a4ef', 'icon' => 'SafetyOutlined'],
                    ];
                } elseif ($cat['name'] === 'Ebook') {
                    $children = [
                        ['name' => 'Programming', 'color' => '#4f46e5', 'icon' => 'CodeOutlined'],
                        ['name' => 'Business', 'color' => '#10b981', 'icon' => 'LineChartOutlined'],
                        ['name' => 'Novel', 'color' => '#ec4899', 'icon' => 'ReadOutlined'],
                        ['name' => 'Academic', 'color' => '#f59e0b', 'icon' => 'BookOutlined'],
                    ];
                }

                foreach ($children as $child) {
                    \App\Models\DigitalMarketplace\DigitalMarketplaceCategory::updateOrCreate(
                        ['parent_id' => $parent->id, 'name' => $child['name']],
                        array_merge($child, ['parent_type' => 'file'])
                    );
                }
            }
        }
    }
}
