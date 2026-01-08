<?php

namespace App\Http\Controllers;

use App\Models\Ecommerce\Product;
use App\Models\Ecommerce\Shop;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class SitemapController extends Controller
{
    // កំណត់ចំនួន Link ក្នុងមួយ File (៥ម៉ឺន ជាកម្រិតអតិបរមារបស់ Google)
    const PER_PAGE = 50000;

    // ១. ផែនទីមេ (Sitemap Index)
    public function index()
    {
        // ប្រើ Cache ដើម្បីកុំឱ្យ Count ក្នុង Database រាល់ពេលមានមនុស្សចូលមើល
        $counts = Cache::remember('sitemap_counts', 3600, function () {
            return [
                'shops' => Shop::count(),
                'products' => Product::count(),
            ];
        });

        $shopPages = ceil($counts['shops'] / self::PER_PAGE);
        $productPages = ceil($counts['products'] / self::PER_PAGE);

        return response()->view('sitemap.index', [
            'shopPages' => $shopPages,
            'productPages' => $productPages,
        ])->header('Content-Type', 'text/xml');
    }

    // ២. ផែនទីសម្រាប់ "ហាង" (Shops) - បានដក sales_count ចេញដើម្បីបំបាត់ Error
    public function shops($page = 1)
    {
        $shops = Cache::remember("sitemap_shops_page_{$page}", 86400, function () use ($page) {
            return Shop::select('slug', 'updated_at', 'created_at') // ដក sales_count ចេញពីទីនេះ
                ->orderBy('id', 'asc')
                ->skip(($page - 1) * self::PER_PAGE)
                ->take(self::PER_PAGE)
                ->get();
        });

        return response()->view('sitemap.shops', compact('shops'))
            ->header('Content-Type', 'text/xml');
    }

    // ៣. ផែនទីសម្រាប់ "ផលិតផល" (Products)
    public function products($page = 1)
    {
        $products = Cache::remember("sitemap_products_page_{$page}", 86400, function () use ($page) {
            return Product::select('slug', 'updated_at', 'created_at')
                ->orderBy('id', 'asc')
                ->skip(($page - 1) * self::PER_PAGE)
                ->take(self::PER_PAGE)
                ->get();
        });

        return response()->view('sitemap.products', compact('products'))
            ->header('Content-Type', 'text/xml');
    }





    public function general()
    {

        // ទំព័រគោលៗដែលបងចង់ឱ្យ Google ស្គាល់
        // Define all pages you want in sitemap
        $pages = [
            ['url' => '/', 'changefreq' => 'daily', 'priority' => '1.0'],
            ['url' => 'company-info/about-us', 'changefreq' => 'monthly', 'priority' => '0.8'],
            ['url' => 'company-info/privacy-policy', 'changefreq' => 'monthly', 'priority' => '0.8'],
            ['url' => 'customer-care/contact-us', 'changefreq' => 'monthly', 'priority' => '0.8'],
            ['url' => 'customer-care/help-center', 'changefreq' => 'monthly', 'priority' => '0.8'],
            // Add more pages dynamically if needed
        ];

        return response()->view('sitemap.general', compact('pages'))
            ->header('Content-Type', 'text/xml');
    }


}
