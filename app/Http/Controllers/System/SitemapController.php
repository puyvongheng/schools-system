<?php
namespace App\Http\Controllers;
use App\Models\Ecommerce\Products\Product;
use App\Models\Ecommerce\Shop;
use Illuminate\Support\Facades\Cache;
use Illuminate\Http\Response;
class SitemapController extends Controller
{
    /**
     * Google Sitemap Limit
     * 50,000 URLs per sitemap file
     */
    const PER_PAGE = 50000;

    /**
     * 1️⃣ Sitemap Index
     * /sitemap.xml
     */
    public function index(): Response
    {
        $counts = Cache::remember(
            'sitemap:counts',
            now()->addHours(6),
            function () {
                return [
                    'shops'    => Shop::count(),
                    'products' => Product::count(),
                ];
            }
        );

        $shopPages    = (int) ceil($counts['shops'] / self::PER_PAGE);
        $productPages = (int) ceil($counts['products'] / self::PER_PAGE);

        return response()
            ->view('sitemap.index', compact('shopPages', 'productPages'))
            ->header('Content-Type', 'text/xml; charset=UTF-8');
    }

    /**
     * 2️⃣ Shops Sitemap
     * /sitemap/shops/{page}.xml
     */
    public function shops(int $page = 1): Response
    {
        $cacheKey = "sitemap:shops:page:{$page}";

        $shops = Cache::remember(
            $cacheKey,
            now()->addDay(),
            function () use ($page) {
                return Shop::select('slug', 'updated_at', 'created_at')
                    ->orderBy('id')
                    ->skip(($page - 1) * self::PER_PAGE)
                    ->take(self::PER_PAGE)
                    ->get();
            }
        );

        return response()
            ->view('sitemap.shops', compact('shops'))
            ->header('Content-Type', 'text/xml; charset=UTF-8');
    }

    /**
     * 3️⃣ Products Sitemap
     * /sitemap/products/{page}.xml
     */
    public function products(int $page = 1): Response
    {
        $cacheKey = "sitemap:products:page:{$page}";

        $products = Cache::remember(
            $cacheKey,
            now()->addDay(),
            function () use ($page) {
                return Product::select('slug', 'updated_at', 'created_at')
                    ->orderBy('id')
                    ->skip(($page - 1) * self::PER_PAGE)
                    ->take(self::PER_PAGE)
                    ->get();
            }
        );

        return response()
            ->view('sitemap.products', compact('products'))
            ->header('Content-Type', 'text/xml; charset=UTF-8');
    }

    /**
     * 4️⃣ General / Static Pages Sitemap
     * /sitemap/general.xml
     */
    public function general(): Response
    {
        $pages = Cache::rememberForever('sitemap:general_pages', function () {
            return [
                [
                    'url'        => url('/'),
                    'changefreq' => 'daily',
                    'priority'   => '1.0',
                ],
                [
                    'url'        => url('/company-info/about-us'),
                    'changefreq' => 'monthly',
                    'priority'   => '0.8',
                ],
                [
                    'url'        => url('/company-info/privacy-policy'),
                    'changefreq' => 'yearly',
                    'priority'   => '0.6',
                ],
                [
                    'url'        => url('/customer-care/contact-us'),
                    'changefreq' => 'yearly',
                    'priority'   => '0.6',
                ],
                [
                    'url'        => url('/customer-care/help-center'),
                    'changefreq' => 'monthly',
                    'priority'   => '0.7',
                ],
            ];
        });

        return response()
            ->view('sitemap.general', compact('pages'))
            ->header('Content-Type', 'text/xml; charset=UTF-8');
    }
}
