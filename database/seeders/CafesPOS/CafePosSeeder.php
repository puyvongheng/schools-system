<?php

namespace Database\Seeders\CafesPOS;

use Illuminate\Database\Seeder;
use App\Models\CafesPOS\CafeCategory;
use App\Models\CafesPOS\CafeProduct;
use App\Models\CafesPOS\CafeTag;
use App\Models\CafesPOS\CafeTable;
use App\Models\CafesPOS\CafeStock;
use App\Models\CafesPOS\CafeOrder;
use App\Models\CafesPOS\CafeOrderItem;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class CafePosSeeder extends Seeder
{
    public function run()
    {
        // 0. Cleanup existing data to prevent unique constraints
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        CafeOrderItem::truncate();
        CafeOrder::truncate();
        CafeTable::truncate();
        CafeStock::truncate();
        CafeProduct::truncate();
        CafeCategory::truncate();
        CafeTag::truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $admin = User::first() ?? User::factory()->create();

        // 1. Categories (Bilingual Slugs)
        $categories = [
            ['name' => 'កាហ្វេក្តៅ (Hot Coffee)', 'slug' => 'hot-coffee'],
            ['name' => 'ភេសជ្ជៈត្រជាក់ (Iced Drinks)', 'slug' => 'iced-drinks'],
            ['name' => 'នំបុ័ង និងនំ (Pastries)', 'slug' => 'pastries'],
            ['name' => 'គ្រឿងផ្សំ (Ingredients)', 'slug' => 'ingredients'],
            ['name' => 'សម្ភារៈវេចខ្ចប់ (Packaging)', 'slug' => 'packaging'],
            ['name' => 'តែ (Tea Selection)', 'slug' => 'tea'],
        ];

        foreach ($categories as $cat) {
            CafeCategory::create($cat);
        }

        $cats = CafeCategory::all();
        $ingCat = CafeCategory::where('slug', 'ingredients')->first();
        $packCat = CafeCategory::where('slug', 'packaging')->first();
        $teaCat = CafeCategory::where('slug', 'tea')->first();

        // 2. Tags
        $tags = [
            ['name' => 'លក់ដាច់បំផុត', 'slug' => 'best-seller'],
            ['name' => 'មុខម្ហូបថ្មី', 'slug' => 'new-arrival'],
            ['name' => 'រសជាតិប្រចាំហាង', 'slug' => 'signature'],
            ['name' => 'សុខភាព', 'slug' => 'healthy'],
            ['name' => 'ត្រជាក់', 'slug' => 'cold'],
            ['name' => 'ក្តៅ', 'slug' => 'hot'],
        ];
        foreach ($tags as $tag) {
            CafeTag::create($tag);
        }
        $allTags = CafeTag::all();

        // 3. Raw Materials (Ingredients/Packaging) - 20+ items
        $rawMaterials = [
            ['name' => 'គ្រាប់កាហ្វេអារ៉ាប៊ីកា (Arabica Beans)', 'price' => 18.50, 'unit' => 'kg', 'cat' => $ingCat],
            ['name' => 'ទឹកដោះគោស្រស់ (Fresh Milk)', 'price' => 2.20, 'unit' => 'L', 'cat' => $ingCat],
            ['name' => 'ស្ករស (White Sugar)', 'price' => 1.00, 'unit' => 'kg', 'cat' => $ingCat],
            ['name' => 'កែវក្រដាស 12oz (Paper Cup)', 'price' => 0.05, 'unit' => 'pcs', 'cat' => $packCat],
            ['name' => 'បំពង់បឺត (Straws)', 'price' => 0.01, 'unit' => 'pcs', 'cat' => $packCat],
            ['name' => 'ទឹកស៊ីរ៉ូវ៉ានីឡា (Vanilla Syrup)', 'price' => 7.50, 'unit' => 'bottle', 'cat' => $ingCat],
            ['name' => 'ម្សៅម៉ាត់ឆា (Matcha Powder)', 'price' => 30.00, 'unit' => 'kg', 'cat' => $ingCat],
            ['name' => 'ម្សៅកាកាវ (Cocoa Powder)', 'price' => 14.00, 'unit' => 'kg', 'cat' => $ingCat],
            ['name' => 'ថង់យួរ (Plastic Bag)', 'price' => 0.02, 'unit' => 'pcs', 'cat' => $packCat],
            ['name' => 'ទឹកកក (Ice Cubes)', 'price' => 0.30, 'unit' => 'bag', 'cat' => $ingCat],
            ['name' => 'ទឹកដោះគោខាប់ (Condensed Milk)', 'price' => 1.50, 'unit' => 'can', 'cat' => $ingCat],
            ['name' => 'ម្សៅគ្រីម (Creamer)', 'price' => 4.00, 'unit' => 'kg', 'cat' => $ingCat],
            ['name' => 'ទឹកស៊ីរ៉ូការ៉ាមែល (Caramel Syrup)', 'price' => 8.00, 'unit' => 'bottle', 'cat' => $ingCat],
            ['name' => 'ស្លឹកតែបៃតង (Green Tea Leaves)', 'price' => 12.00, 'unit' => 'kg', 'cat' => $ingCat],
            ['name' => 'ទឹកបរិសុទ្ធ (Purified Water)', 'price' => 0.20, 'unit' => 'L', 'cat' => $ingCat],
            ['name' => 'កន្សែងជូតមាត់ (Napkins)', 'price' => 0.01, 'unit' => 'pcs', 'cat' => $packCat],
            ['name' => 'ស្លាបព្រាជ័រ (Plastic Spoon)', 'price' => 0.02, 'unit' => 'pcs', 'cat' => $packCat],
            ['name' => 'ប្រអប់នំ (Pastry Box)', 'price' => 0.15, 'unit' => 'pcs', 'cat' => $packCat],
            ['name' => 'ម្សៅឈិនណាម៉ុន (Cinnamon)', 'price' => 5.00, 'unit' => 'bottle', 'cat' => $ingCat],
            ['name' => 'ទឹកឃ្មុំ (Honey)', 'price' => 9.00, 'unit' => 'bottle', 'cat' => $ingCat],
        ];

        foreach ($rawMaterials as $raw) {
            $p = CafeProduct::create([
                'name' => $raw['name'],
                'category_id' => $raw['cat']->id,
                'price' => $raw['price'],
                'unit_name' => $raw['unit'],
                'is_available' => true,
            ]);
            CafeStock::create([
                'product_id' => $p->id,
                'qty' => rand(100, 500),
                'cost_price' => $raw['price'] * 0.75,
                'selling_price' => $raw['price']
            ]);
        }

        // 4. Menu Products (Bilingual) - 25+ items
        $menuItems = [
            ['name' => 'កាហ្វេខ្មៅទឹកកក (Iced Americano)', 'price' => 1.50, 'cat' => $cats[1]],
            ['name' => 'កាហ្វេទឹកដោះគោទឹកកក (Iced Latte)', 'price' => 2.00, 'cat' => $cats[1]],
            ['name' => 'កាហ្វេឡាតេក្តៅ (Hot Latte)', 'price' => 1.75, 'cat' => $cats[0]],
            ['name' => 'កាពូឈីណូ (Cappuccino)', 'price' => 2.25, 'cat' => $cats[0]],
            ['name' => 'ម៉ាត់ឆាឡាតេ (Matcha Latte)', 'price' => 2.50, 'cat' => $cats[1]],
            ['name' => 'ការ៉ាមែលម៉ាគីយ៉ាតូ (Caramel Macchiato)', 'price' => 2.75, 'cat' => $cats[1]],
            ['name' => 'នំក្រូសង់ (Butter Croissant)', 'price' => 1.50, 'cat' => $cats[2]],
            ['name' => 'នំសូកូឡា (Chocolate Danish)', 'price' => 1.75, 'cat' => $cats[2]],
            ['name' => 'តែបៃតងទឹកដោះគោ (Green Tea Milk)', 'price' => 2.00, 'cat' => $cats[1]],
            ['name' => 'ស្ដ្របឺរីសូដា (Strawberry Soda)', 'price' => 2.25, 'cat' => $cats[1]],
            ['name' => 'ផាសិនសូដា (Passion Soda)', 'price' => 2.00, 'cat' => $cats[1]],
            ['name' => 'កាហ្វេហត្ថលេខា (Signature Brew)', 'price' => 3.00, 'cat' => $cats[1]],
            ['name' => 'ម៉ូកាទឹកកក (Iced Mocha)', 'price' => 2.50, 'cat' => $cats[1]],
            ['name' => 'តែក្រូចឆ្មា (Lemon Tea)', 'price' => 1.75, 'cat' => $teaCat],
            ['name' => 'តែអ៊ូឡុង (Oolong Tea)', 'price' => 2.00, 'cat' => $teaCat],
            ['name' => 'តែទឹកឃ្មុំក្រូចឆ្មា (Honey Lemon Tea)', 'price' => 2.25, 'cat' => $teaCat],
            ['name' => 'នំខេកវ៉ានីឡា (Vanilla Cake)', 'price' => 2.50, 'cat' => $cats[2]],
            ['name' => 'នំខេកសូកូឡា (Chocolate Cake)', 'price' => 2.75, 'cat' => $cats[2]],
            ['name' => 'អេសប្រេសូ (Espresso Shot)', 'price' => 1.25, 'cat' => $cats[0]],
            ['name' => 'កាហ្វេខ្មៅក្តៅ (Hot Americano)', 'price' => 1.50, 'cat' => $cats[0]],
            ['name' => 'ប៊្លូបឺរីស្ម៊ូទី (Blueberry Smoothie)', 'price' => 3.00, 'cat' => $cats[1]],
            ['name' => 'ត្នោតម៉ាគីយ៉ាតូ (Palm Sugar Latte)', 'price' => 2.50, 'cat' => $cats[1]],
            ['name' => 'តែមេអំបៅ (Butterfly Pea Tea)', 'price' => 2.25, 'tea' => $teaCat],
            ['name' => 'នំកូគី (Cookie Set)', 'price' => 1.00, 'cat' => $cats[2]],
            ['name' => 'សូកូឡាក្តៅ (Hot Chocolate)', 'price' => 2.00, 'cat' => $cats[0]],
        ];

        foreach ($menuItems as $item) {
            $p = CafeProduct::create([
                'name' => $item['name'],
                'category_id' => ($item['cat'] ?? $item['tea'])->id,
                'price' => $item['price'],
                'unit_name' => 'កែវ (Cup)',
                'is_available' => true,
            ]);
            $p->tags()->sync($allTags->random(rand(1, 3))->pluck('id'));

            CafeStock::create([
                'product_id' => $p->id,
                'qty' => rand(20, 100),
                'cost_price' => $item['price'] * 0.45,
                'selling_price' => $item['price']
            ]);

            // Simple Recipe Links
            if (Str::contains($item['name'], 'ទឹកកក') || Str::contains($item['name'], 'Iced')) {
                $cup = CafeProduct::where('name', 'like', '%កែវក្រដាស%')->first();
                $ice = CafeProduct::where('name', 'like', '%ទឹកកក%')->first();
                if ($cup)
                    $p->ingredients()->create(['ingredient_id' => $cup->id, 'amount' => 1, 'unit' => 'pcs']);
                if ($ice)
                    $p->ingredients()->create(['ingredient_id' => $ice->id, 'amount' => 0.1, 'unit' => 'bag']);
            }
        }

        // 5. Tables - 20 items
        for ($i = 1; $i <= 20; $i++) {
            CafeTable::create([
                'table_number' => 'T-' . str_pad($i, 2, '0', STR_PAD_LEFT),
                'capacity' => [2, 2, 4, 4, 6, 8][rand(0, 5)],
                'status' => 'available',
            ]);
        }

        // 6. Orders - 30+ items
        $tables = CafeTable::all();
        $products = CafeProduct::whereIn('category_id', $cats->pluck('id'))->get();

        for ($j = 1; $j <= 30; $j++) {
            $subtotal = 0;
            $orderItemsArr = [];

            $itemCount = rand(1, 4);
            for ($k = 0; $k < $itemCount; $k++) {
                $p = $products->random();
                $qty = rand(1, 2);
                $subtotal += ($p->price * $qty);
                $orderItemsArr[] = [
                    'product_id' => $p->id,
                    'qty' => $qty,
                    'price' => $p->price,
                    'subtotal' => $p->price * $qty,
                ];
            }

            $order = CafeOrder::create([
                'user_id' => $admin->id,
                'table_id' => $tables->random()->id,
                'order_type' => ['dine_in', 'take_away', 'delivery'][rand(0, 2)],
                'status' => ['pending', 'preparing', 'served', 'paid'][rand(0, 3)],
                'subtotal' => $subtotal,
                'tax' => $subtotal * 0.1,
                'discount' => 0,
                'total' => $subtotal * 1.1,
                'created_at' => now()->subHours(rand(1, 48)),
            ]);

            foreach ($orderItemsArr as $oi) {
                $oi['order_id'] = $order->id;
                $oi['status'] = $order->status === 'paid' ? 'served' : 'preparing';
                CafeOrderItem::create($oi);
            }
        }
    }
}
