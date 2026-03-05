<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Ecommerce\Products\Category;
use App\Models\Ecommerce\SubCategory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;



class CategorySeeder extends Seeder
{
    // Run this seeder:
    // php artisan db:seed --class=CategorySeeder

    public function run(): void
    {


        // // Fix FK error by disabling constraints
        // DB::statement('SET FOREIGN_KEY_CHECKS=0;');

        // SubCategory::query()->delete();
        // Category::query()->delete();

        // DB::statement('SET FOREIGN_KEY_CHECKS=1;');


        // // Clear old data (prevent duplicate slug errors)
        // SubCategory::truncate();
        // Category::truncate();

        $categories = [
            /* -------------------------------------------------------
               ELECTRONICS
            -------------------------------------------------------- */
            [
                'name' => 'Electronics',
                'slug' => 'electronics',
                'icon' => 'electronics',
                'description' => 'Phones, Laptops, Tablets, Gadgets',
                'sub' => [
                    ['name' => 'Phones',          'icon' => 'phone'],
                    ['name' => 'Laptops',         'icon' => 'laptop'],
                    ['name' => 'Tablets',         'icon' => 'tablet'],
                    ['name' => 'Gaming Devices',  'icon' => 'gamingDevices'],
                ]
            ],

            /* -------------------------------------------------------
               FASHION
            -------------------------------------------------------- */
            [
                'name' => 'Fashion',
                'slug' => 'fashion',
                'icon' => 'fashion',
                'description' => 'Clothes, Shoes, Accessories',
                'sub' => [
                    ['name' => 'Men Clothing',    'icon' => 'menClothing'],
                    ['name' => 'Women Clothing',  'icon' => 'womenClothing'],
                    ['name' => 'Shoes',           'icon' => 'shoes'],
                    ['name' => 'Bags',            'icon' => 'bags'],
                ]
            ],

            /* -------------------------------------------------------
               HOME & LIVING
            -------------------------------------------------------- */
            [
                'name' => 'Home & Living',
                'slug' => 'home-living',
                'icon' => 'homeLiving',
                'description' => 'Furniture, Kitchen, Home Decor',
                'sub' => [
                    ['name' => 'Furniture',   'icon' => 'furniture'],
                    ['name' => 'Kitchen',     'icon' => 'kitchen'],
                    ['name' => 'Bedding',     'icon' => 'bedding'],
                    ['name' => 'Home Decor',  'icon' => 'homeDecor'],
                ]
            ],

            /* -------------------------------------------------------
               GAMING
            -------------------------------------------------------- */
            [
                'name' => 'Gaming',
                'slug' => 'gaming',
                'icon' => 'gameController',
                'description' => 'Games, Consoles, Controllers',
                'sub' => [
                    ['name' => 'Game Consoles', 'icon' => 'gameConsoles'],
                    ['name' => 'PC Gaming',     'icon' => 'pcGaming'],
                    ['name' => 'Controllers',   'icon' => 'controllers'],
                    ['name' => 'Accessories',   'icon' => 'accessoriesGaming'],
                ]
            ],

            /* -------------------------------------------------------
               GROCERY
            -------------------------------------------------------- */
            [
                'name' => 'Grocery',
                'slug' => 'grocery',
                'icon' => 'groceryFood',
                'description' => 'Food & Drinks',
                'sub' => [
                    ['name' => 'Drinks',      'icon' => 'drinks'],
                    ['name' => 'Snacks',      'icon' => 'snacks'],
                    ['name' => 'Fresh Food',  'icon' => 'freshFood'],
                    ['name' => 'Cooking',     'icon' => 'cooking'],
                ]
            ],

            /* -------------------------------------------------------
               BABY
            -------------------------------------------------------- */
            [
                'name' => 'Baby',
                'slug' => 'baby',
                'icon' => 'babyBottle',
                'description' => 'Baby clothes, food, toys',
                'sub' => [
                    ['name' => 'Baby Clothes', 'icon' => 'babyClothes'],
                    ['name' => 'Baby Toys',    'icon' => 'babyToys'],
                    ['name' => 'Baby Food',    'icon' => 'babyFood'],
                    ['name' => 'Baby Care',    'icon' => 'babyCare'],
                ]
            ],

            /* -------------------------------------------------------
               BEAUTY
            -------------------------------------------------------- */
            [
                'name' => 'Beauty',
                'slug' => 'beauty',
                'icon' => 'cosmetics',
                'description' => 'Makeup, Skin care, Hair care',
                'sub' => [
                    ['name' => 'Makeup',      'icon' => 'makeup'],
                    ['name' => 'Skin Care',   'icon' => 'skinCare'],
                    ['name' => 'Hair Care',   'icon' => 'hairCare'],
                    ['name' => 'Perfume',     'icon' => 'perfume'],
                ]
            ],

            /* -------------------------------------------------------
               BOOKS
            -------------------------------------------------------- */
            [
                'name' => 'Books',
                'slug' => 'books',
                'icon' => 'book',
                'description' => 'Books & Stationery',
                'sub' => [
                    ['name' => 'Fiction',       'icon' => 'fiction'],
                    ['name' => 'Non-Fiction',   'icon' => 'nonFiction'],
                    ['name' => 'School Books',  'icon' => 'schoolBooks'],
                    ['name' => 'Comics',        'icon' => 'comics'],
                ]
            ],

            /* -------------------------------------------------------
               ACCESSORIES
            -------------------------------------------------------- */
            [
                'name' => 'Accessories',
                'slug' => 'accessories',
                'icon' => 'headphones',
                'description' => 'Headphones, Smartwatch, Jewelry',
                'sub' => [
                    ['name' => 'Headphones',   'icon' => 'acc_headphones'],
                    ['name' => 'Smartwatch',   'icon' => 'acc_smartwatch'],
                    ['name' => 'Jewelry',      'icon' => 'acc_jewelry'],
                    ['name' => 'Glasses',      'icon' => 'acc_glasses'],
                ]
            ],

            /* -------------------------------------------------------
               AUTO & MOTOR
            -------------------------------------------------------- */
            [
                'name' => 'Auto & Motor',
                'slug' => 'auto-motor',
                'icon' => 'autoMotor',
                'description' => 'Motor Parts & Tools',
                'sub' => [
                    ['name' => 'Tools',          'icon' => 'tools_sub'],
                    ['name' => 'Motor Parts',    'icon' => 'motorParts'],
                    ['name' => 'Car Accessories', 'icon' => 'carAccessories'],
                    ['name' => 'Cleaning Tools', 'icon' => 'cleaningTools'],
                ]
            ],
        ];

        /* -------------------------------------------------------
           INSERT INTO DATABASE
        -------------------------------------------------------- */
        foreach ($categories as $cat) {

            $category = Category::create([
                'name'        => $cat['name'],
                'slug'        => $cat['slug'],
                'icon'        => $cat['icon'],
                'description' => $cat['description'],
            ]);

            // Insert sub categories
            foreach ($cat['sub'] as $sub) {
                SubCategory::create([
                    'category_id' => $category->id,
                    'name'        => $sub['name'],
                    'slug'        => Str::slug($sub['name']),
                    'icon'        => $sub['icon'],   // <-- added
                    'description' => $sub['name'] . ' category'
                ]);
            }
        }
    }
}
