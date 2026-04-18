<?php

namespace App\Http\Controllers\Ecommerce\Customer;
use App\Http\Controllers\Controller;
use App\Models\Ecommerce\Products\Category;
use Illuminate\Http\Request;
use App\Models\Ecommerce\Products\Product;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;

use App\Models\Ecommerce\Shop;

use Intervention\Image\ImageManager;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

use Intervention\Image\Encoders\WebpEncoder;  // <--- THIS IS CORRECT

class ProductController extends Controller
{
    public function searchSuggestions(Request $request)
    {

        $q = $request->q;
        if (!$q) {
            return response()->json([
                'categories' => [],
                'products' => [],
                'shops' => []
            ]);
        }
        

        $categories = Category::where('name', 'LIKE', "%$q%")
            ->limit(5)
            ->get(['id', 'name', 'icon', 'slug']);

        $products = Product::where('name', 'LIKE', "%$q%")
            ->limit(8)
            ->get(['id', 'name', 'price', 'image']);

        // Shops
        $shops = Shop::where('name', 'LIKE', "%$q%")
            ->limit(5)
            ->get(['id', 'name', 'logo', 'slug']);

        return response()->json([
            'categories' => $categories,
            'products'   => $products,
            'shops'      => $shops

        ]);
    }


    private function applyFilters($query, Request $request)
    {
        // Filter by category
        if ($request->category_id) {
            $query->where('category_id', $request->category_id);
        }

        // Filter by sub category
        if ($request->sub_category_id) {
            $query->where('sub_category_id', $request->sub_category_id);
        }

        // Filter by shop
        if ($request->shop_id) {
            $query->where('shop_id', $request->shop_id);
        }

        // Filter by slug
        if ($request->slug) {
            $query->where('slug', $request->slug);
        }

        // Search text
        if ($request->search) {
            $q = $request->search;

            $query->where(function ($qr) use ($q) {
                $qr->where('name', 'LIKE', "%$q%")
                    ->orWhere('description', 'LIKE', "%$q%");
            });
        }

        // Price range
        if ($request->min_price) {
            $query->where('price', '>=', $request->min_price);
        }

        if ($request->max_price) {
            $query->where('price', '<=', $request->max_price);
        }
    }


    // List all products
    public function index(Request $request)
    {
        // $query = Product::with([ ]);

        $products = Product::query()
            ->select('id', 'name', 'price', 'slug', 'image')
            ->orderBy('id', 'desc')
            ->simplePaginate(11);


        return response()->json($products);
    }

    public function categoryPage($slug, Request $request)
    {
        $category = Category::where('slug', $slug)->firstOrFail();
        // Load all subcategories
        $subCategories = Category::where('parent_id', $category->id)
            ->where('status', 'active')
            ->orderBy('sort_order')
            ->get(['id', 'name', 'slug', 'icon']);
        return inertia('Ecommerce/Category/CategoryPage', [
            'category'      => $category,
            'subCategories' => $subCategories
        ]);
    }

    // Show a single product
    public function show($id)
    {
        $product = Product::with(['category', 'variants' , 'variants.images' ,'shop'])->findOrFail($id);
        return response()->json($product);
    }

    // Show product by slug (SEO)
    public function showBySlug($slug)
    {
        $product = Product::with([
            'category',
            'variants.images',
            'shop',
            'ingredients'
        ])->where('slug', $slug)->firstOrFail();

        $user = Auth::user();
        $isWishlisted = false;
        $isFavorited = false;

        if ($user) {
            $isWishlisted = \App\Models\Ecommerce\Wishlists\Wishlist::where('user_id', $user->id)
                ->where('product_id', $product->id)
                ->exists();
            $isFavorited = \App\Models\Ecommerce\Wishlists\Favorite::where('user_id', $user->id)
                ->where('product_id', $product->id)
                ->exists();
        }

        $view = 'Ecommerce/Public/Show'; // Default for physical/food
        if ($product->product_type === 'course') {
            $view = 'Ecommerce/Public/CourseDetail';
        } elseif ($product->product_type === 'digital' || $product->product_type === 'print_on_demand') {
            $view = 'Ecommerce/Public/DigitalDetail';
        } elseif ($product->product_type === 'account') {
            $view = 'Ecommerce/Public/AccountDetail';
        }

        return Inertia::render($view, [
            'product' => $product,
            'shop' => $product->shop,
            'isWishlisted' => $isWishlisted,
            'isFavorited' => $isFavorited,
            'authUserId' => $user ? $user->id : null,
        ]);
    }



    // Show products for the current user/shop
    public function myProducts(Request $request)
    {
    
        $user = Auth::user();
     


        $products = Product::with(['category:id,name'])
            ->when($search, function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%");
            })
            ->latest()
            ->get()
            ->map(fn($p) => [
                'id' => $p->id,
                'name' => $p->name,
                'price' => $p->price,
                'image' => $p->image,
                'category_name' => $p->category?->name,
            ]);

        return Inertia::render('Ecommerce/Product/Products', [
            'products' => $products,
            'filters' => [
                'search' => $search
            ],
        ]);
    }


    function generateUniqueSlug($name)
    {
        $slug = Str::slug($name);
        $count = Product::where('slug', 'LIKE', "$slug%")->count();

        return $count ? $slug . '-' . ($count + 1) : $slug;
    }
    // Add a new product
    public function store(Request $request)
    {
        // 1. Validation
        $productData = $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'sku' => 'nullable|string|max:100', // Removed unique for now to handle generation logic below

            // Main Product Image (File OR URL)
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'image_url' => 'nullable|url',

            // Variants
            'variants' => 'nullable|array',
            'variants.*.variant_name' => 'required|string|max:255',
            'variants.*.price' => 'required|numeric|min:0',
            'variants.*.stock' => 'required|integer|min:0',
            'variants.*.sku' => 'nullable|string|max:100',

            // Variant Image (File OR URL)
            'variants.*.image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'variants.*.image_url' => 'nullable|url',
        ]);

        $user = Auth::user();

        // 2. Determine active shop
        $activeShopId = session('active_shop_id')
            ?? optional($user->shops()->first())->id
            ?? optional($user->shop)->id;

        if (!$activeShopId) {
            return response()->json([
                'error' => 'មិនមានហាងសកម្មទេ! សូមជ្រើសហាងមុនពេលបន្ថែមផលិតផល។'
            ], 403);
        }

        // 3. Verify access
        $hasAccess =
            $user->shops()->where('id', $activeShopId)->exists() ||
            \App\Models\Ecommerce\Employee::where('user_id', $user->id)
            ->where('shop_id', $activeShopId)
            ->exists();

        if (!$hasAccess) {
            return response()->json([
                'error' => 'អ្នកមិនមានសិទ្ធិបន្ថែមផលិតផលលើហាងនេះទេ។'
            ], 403);
        }

        // 4. Prepare Main Product Data
        $productData['slug'] = $this->generateUniqueSlug($productData['name']);
        $productData['shop_id'] = $activeShopId;
        $productData['sku'] = $productData['sku'] ?? 'SKU-' . strtoupper(Str::random(8));

        // Logic: Prioritize Uploaded File > External URL
        if ($request->hasFile('image')) {
            $productData['image'] = $request->file('image')->store('products', 'public');
        } elseif ($request->filled('image_url')) {
            $productData['image'] = $request->input('image_url');
        }

        // 5. Create Product
        $product = Product::create($productData);

        // 6. Handle Variants
        if (!empty($productData['variants'])) {
            foreach ($productData['variants'] as $v) {

                // Create Variant Record
                $variant = $product->variants()->create([
                    'variant_name' => $v['variant_name'],
                    'price' => $v['price'],
                    'stock' => $v['stock'],
                    'sku' => $v['sku'] ?? 'VAR-' . strtoupper(Str::random(6)),
                ]);

                // Handle Variant Image (File OR URL)
                $variantImagePath = null;

                if (isset($v['image']) && $v['image'] instanceof \Illuminate\Http\UploadedFile) {
                    $variantImagePath = $v['image']->store('products', 'public');
                } elseif (!empty($v['image_url'])) {
                    $variantImagePath = $v['image_url'];
                }

                // If an image exists, save it to the relation
                if ($variantImagePath) {
                    $variant->images()->create([
                        'image_path' => $variantImagePath,
                        'is_primary' => true, // Assuming this is the main image for this variant
                    ]);
                }
            }
        }

        return response()->json($product->load('variants.images'), 201);
    }

    // Update 
    public function update(Request $request, $id)
    {
        $product = Product::findOrFail($id);

        $data = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'category_id' => 'sometimes|required|exists:categories,id',
            'description' => 'nullable|string',
            'price' => 'sometimes|required|numeric|min:0',
            'stock' => 'sometimes|required|integer|min:0',
            'sku' => 'nullable|string|max:100|unique:products,sku,' . $product->id,
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('products', 'public');
        }

        $product->update($data);
        return response()->json($product);
    }

    // Delete 
    public function destroy($id)
    {
        $product = Product::findOrFail($id);
        // Optionally delete image from storage
        if ($product->image && \Storage::disk('public')->exists($product->image)) {
            \Storage::disk('public')->delete($product->image);
        }

        $product->delete();
        return response()->json(['message' => 'Product deleted successfully']);
    }

    public function watermark(Request $request, $filename)
    {
        $sizeParam = $request->query('size', 'auto');

        // ១. បង្កើត Cache Path (ទុកក្នុង storage/app/public/cache/products)
        // យើងប្រើ size ធ្វើជា prefix ដើម្បីបែងចែករូបភាពដែល resize រួច
        $cachePath = "cache/products/{$sizeParam}_{$filename}.webp";

        // ២. ឆែកមើលក្នុង Cache ជាមុនសិន (បើមាន ឱ្យវាទៅបាត់ មិនបាច់ Process ថ្មី)
        if (Storage::disk('public')->exists($cachePath)) {
            $data = Storage::disk('public')->get($cachePath);
            return $this->imageResponse($data);
        }

        // ៣. បើគ្មាន Cache ទេ ទើបចាប់ផ្ដើមទាញរូបដើមមក Process
        $originalPath = storage_path('app/public/products/' . $filename);
        if (!file_exists($originalPath)) {
            abort(404, "រកមិនឃើញរូបភាពដើមឡើយ");
        }

        $manager = new ImageManager(new \Intervention\Image\Drivers\Gd\Driver());
        $image = $manager->read($originalPath);

        // --- Dynamic Resizing ---
        if (preg_match('/^(\d+)x(\d+)$/', $sizeParam, $m)) {
            $image->resize(intval($m[1]), intval($m[2]));
        } else if (is_numeric($sizeParam)) {
            $image->scaleDown(intval($sizeParam));
        } else if (preg_match('/^x(\d+)$/', $sizeParam, $m)) {
            $image->scaleDown(height: intval($m[1]));
        }

        // --- ដាក់ Watermark ---
        $watermarkPath = public_path('img/watermark/watermark_prouct.png');
        if (file_exists($watermarkPath)) {
            $watermark = $manager->read($watermarkPath);
            // កំណត់ទំហំ Watermark ឱ្យសមាមាត្រនឹងរូបភាព (ឧទាហរណ៍ ៨០% នៃទទឹងរូប)
            $watermark->scaleDown(intval($image->width() * 0.8));
            $image->place($watermark, 'center', 0, 0, 30); // ដាក់ចំកណ្ដាល អង្គប់ ៣០%
        }

        // ៤. Encode ជា WebP (Quality 75 គឺល្អបំផុតសម្រាប់ផលិតផល)
        $encoded = $image->encode(new WebpEncoder(75));

        // ៥. រក្សាទុកក្នុង Cache សម្រាប់ប្រើលើកក្រោយ
        Storage::disk('public')->put($cachePath, $encoded->toString());

        return $this->imageResponse($encoded->toString());
    }

    /**
     * បន្ថែម Header ដើម្បីឱ្យ Browser ជួយ Cache ទុកក្នុងម៉ាស៊ីន User
     */
    private function imageResponse($data)
    {
        return response($data, 200)
            ->header('Content-Type', 'image/webp')
            ->header('Cache-Control', 'public, max-age=31536000, immutable')
            ->header('Pragma', 'cache');
    }




    private function getImageUrl($image, $size = null, $text = null)
    {
        if (empty($image)) {
            return null;
        }
        // Detect external URL (picsum, facebook, google, cdn, etc.)
        if (str_starts_with($image, 'http://') || str_starts_with($image, 'https://')) {
            return $image; // return original, no watermark
        }
        // Local image → Signed Watermark URL
        $params = ['filename' => basename($image)];
        if ($size) {
            $params['size'] = $size;
        }

        return url()->temporarySignedRoute(
            'watermark',
            now()->addMinutes(5),
            $params
        );

    }


    public function myProduct(Request $request)
    {
        $search = $request->get('search', '');
        $user = Auth::user();
        // 🏪 Find active shop
        $activeShopId = session('active_shop_id')
            ?? optional($user->shops()->first())->id?? optional($user->shop)->id;
        if (!$activeShopId) {
            return inertia('Ecommerce/Product/Products', [
                'products' => [],
                'error' => 'No active shop found'
            ]);
        }

        $products = Product::with('category')
            ->where('shop_id', $activeShopId)   // <--- important filter
            ->when($search, function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%");
            })
            ->orderBy('id', 'desc')
            ->get()
            ->map(function ($p) {
                return [
                    'id'            => $p->id,
                    'name'          => $p->name,
                    'price'         => $p->price,
                    'image'         => $this->getImageUrl($p->image, '200x200'),
                    'category_name' => $p->category?->name,
                    'created_at'    => $p->created_at->format('Y-m-d'),
                ];
            });

        return inertia('Ecommerce/Product/Products', [
            'products' => $products,
            'active_shop_id' => $activeShopId
        ]);
    }

    public function myProductDetail($id)
    {
        $product = Product::with('variants')->findOrFail($id);
        $stocks = Product::with('variants.stocks')->findOrFail($id);
        return inertia('Ecommerce/Admin/ProductDetail', [
            'product'  => $product,
            'variants' => $product->variants,
            'stocks' => $stocks,
        ]);
    }

    public function publicIndex($category_slug = null)
    {
        $categories = Category::whereNull('parent_id')
            ->where('status', 'active')
            ->with(['children' => fn($q) => $q->where('status', 'active')->orderBy('sort_order')->take(10)])
            ->orderBy('sort_order')
            ->get(['id', 'name', 'slug', 'icon']);

        $activeCategory = null;
        $breadcrumbs = [];

        if ($category_slug) {
            $activeCategory = Category::where('slug', $category_slug)
                ->with(['children' => fn($q) => $q->where('status', 'active')->orderBy('sort_order')])
                ->first();

            if ($activeCategory) {
                $curr = $activeCategory;
                while ($curr) {
                    array_unshift($breadcrumbs, ['id' => $curr->id, 'name' => $curr->name, 'slug' => $curr->slug]);
                    $curr = $curr->parent;
                }
            }
        }

        $topShopsQuery = Shop::where('status', 'active')->withCount('products')->orderBy('products_count', 'desc')->limit(3)->get();
        if ($topShopsQuery->isEmpty()) {
            $topShopsQuery = Shop::withCount('products')->orderBy('products_count', 'desc')->limit(3)->get();
        }
        $topShops = $topShopsQuery->map(fn($shop) => [
            'id'        => $shop->id,
            'name'      => $shop->name,
            'logo'      => $shop->logo ? asset('storage/' . $shop->logo) : 'https://api.dicebear.com/7.x/shapes/svg?seed=' . $shop->slug,
            'rating'    => 4.5 + (rand(0, 8) / 10),
            'products'  => $shop->products_count,
            'followers' => rand(5000, 35000),
            'verified'  => true,
            'color'     => ['#1890ff', '#eb2f96', '#52c41a'][array_rand(['#1890ff', '#eb2f96', '#52c41a'])],
        ]);

        
        $productTypes = [
            ['name' => 'Print-on-Demand', 'key' => 'print_on_demand', 'image' => 'https://static.cdn.printful.com/static/v729/images/homepage/printful-products.png', 'path' => '/Print-on-Demand', 'description' => 'Customized products with your own logo.'],
            ['name' => 'Digital Products', 'key' => 'digital', 'image' => 'https://images.unsplash.com/photo-1611162617474-5b21e879e113?auto=format&fit=crop&q=80&w=400', 'path' => '/Digital Products', 'description' => 'Files, ebooks, and software.'],
            ['name' => 'Online Courses', 'key' => 'online_course', 'image' => 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?auto=format&fit=crop&q=80&w=400', 'path' => '/Online Courses', 'description' => 'Learn from professional instructors.'],
            ['name' => 'Physical Products', 'key' => 'physical', 'image' => 'https://images.unsplash.com/photo-1549463591-24c18d2bd327?auto=format&fit=crop&q=80&w=400', 'path' => '/Physical products', 'description' => 'Items shipped directly to you.'],
            ['name' => 'Freelancing', 'key' => 'freelancing', 'image' => 'https://images.unsplash.com/photo-1454165833767-027508496b4c?auto=format&fit=crop&q=80&w=400', 'path' => '/Freelancing', 'description' => 'Hire experts for your projects.'],
            ['name' => 'AI Products', 'key' => 'ai_product', 'image' => 'https://images.unsplash.com/photo-1677442136019-21780ecad995?auto=format&fit=crop&q=80&w=400', 'path' => '/AI Products', 'description' => 'Tools and services powered by AI.'],
        ];

        return Inertia::render('Ecommerce/Public/Index', [
            'initialCategories'     => $categories,
            'initialActiveCategory' => $activeCategory,
            'breadcrumbs'           => $breadcrumbs,
            'topShops'              => $topShops,
            'productTypes'          => $productTypes,
            'seoTitle'              => ($activeCategory ? $activeCategory->name : 'Shop') . ' | KoyKoy Online',
            'seoDescription'        => 'Explore unique Print-on-Demand, Digital, Physical, AI, and Freelancing products.',
        ]);
    }

    public function typeIndex(Request $request, $type = null)
    {
        // If type is still null, check from request
        $type = $type ?? $request->type;

        $query = Product::where('product_type', $type)
            ->with(['category', 'shop']);

        // Optional: filter by sub-category if provided (e.g., ?sub=apparel)
        if ($request->sub) {
            $query->where('shortDescription', 'like', '%' . $request->sub . '%');
        }

        $products = $query->latest()->paginate(24);

        $subTypes = [];
        if ($type === 'print_on_demand') {
            $subTypes = [
                ['name' => 'Apparel Printing', 'kh_name' => 'សម្លៀកបំពាក់', 'image' => 'https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?auto=format&fit=crop&q=80&w=200', 'key' => 'apparel'],
                ['name' => 'Home & Gift', 'kh_name' => 'ផ្ទះ និង កាដូ', 'image' => 'https://images.unsplash.com/photo-1574914629385-a35a112ec7ad?auto=format&fit=crop&q=80&w=200', 'key' => 'home_gift'],
                ['name' => 'Wall Art', 'kh_name' => 'រូបភាពបិទជញ្ជាំង', 'image' => 'https://images.unsplash.com/photo-1513519247388-193ad513d7e4?auto=format&fit=crop&q=80&w=200', 'key' => 'wall_art'],
                ['name' => 'Print Shop', 'kh_name' => 'បោះពុម្ពធម្មតា', 'image' => 'https://images.unsplash.com/photo-1563227812-0ea4c22e6cc8?auto=format&fit=crop&q=80&w=200', 'key' => 'general'],
                ['name' => 'Menu Printing', 'kh_name' => 'ម៉ឺនុយ', 'image' => 'https://images.unsplash.com/photo-1544256718-3bcf237f3974?auto=format&fit=crop&q=80&w=200', 'key' => 'menu'],
                ['name' => 'Photo Printing', 'kh_name' => 'បោកជម្រះរូបថត', 'image' => 'https://images.unsplash.com/photo-1554048612-da68b5e4c871?auto=format&fit=crop&q=80&w=200', 'key' => 'photo'],
            ];
        } elseif ($type === 'digital') {
            $subTypes = [
                ['name' => 'eBooks', 'kh_name' => 'សៀវភៅអេឡិចត្រូនិក', 'image' => 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=200', 'key' => 'ebooks'],
                ['name' => 'Templates', 'kh_name' => 'គំរូឯកសារ', 'image' => 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?auto=format&fit=crop&q=80&w=200', 'key' => 'templates'],
                ['name' => 'Design Assets', 'kh_name' => 'ធនធានរចនា', 'image' => 'https://images.unsplash.com/photo-1558655146-d09347e92766?auto=format&fit=crop&q=80&w=200', 'key' => 'design_assets'],
                ['name' => 'Stock Photos & Video', 'kh_name' => 'រូបភាព និង វីដេអូ', 'image' => 'https://images.unsplash.com/photo-1492691523567-6170c3295db6?auto=format&fit=crop&q=80&w=200', 'key' => 'stock_media'],
                ['name' => 'Software Licenses', 'kh_name' => 'សោអាជ្ញាប័ណ្ណ', 'image' => 'https://images.unsplash.com/photo-1563986768609-322da13575f3?auto=format&fit=crop&q=80&w=200', 'key' => 'license_keys'],
                ['name' => 'Streaming (Netflix, Spotify)', 'kh_name' => 'គណនីកម្សាន្ត', 'image' => 'https://images.unsplash.com/photo-1522869635100-9f4c5e86aa37?auto=format&fit=crop&q=80&w=200', 'key' => 'streaming'],
                ['name' => 'Design Tools (Canva, CapCut)', 'kh_name' => 'ឧបករណ៍រចនា', 'image' => 'https://images.unsplash.com/photo-1626785774573-4b799315345d?auto=format&fit=crop&q=80&w=200', 'key' => 'design_tools'],
                ['name' => 'AI Tools (ChatGPT, Midjourney)', 'kh_name' => 'ឧបករណ៍បង្កើន AI', 'image' => 'https://images.unsplash.com/photo-1675271591211-126ad94e495d?auto=format&fit=crop&q=80&w=200', 'key' => 'ai_tools'],
                ['name' => 'Digital Planners', 'kh_name' => 'ប្លង់គ្រោងឌីជីថល', 'image' => 'https://images.unsplash.com/photo-1517842645767-c639042777db?auto=format&fit=crop&q=80&w=200', 'key' => 'planners'],
            ];
        }

        return Inertia::render('Ecommerce/Public/TypeIndex', [
            'products' => $products,
            'type'     => $type,
            'subTypes' => $subTypes,
            'currentSub' => $request->sub,
            'seoTitle' => ucwords(str_replace('_', ' ', $type)) . ' | KoyKoy Online',
        ]);
    }

    public function podDetail($id)
    {
        $product = Product::with(['category', 'shop', 'variants.images'])->findOrFail($id);

        return Inertia::render('Ecommerce/Public/PodDetail', [
            'product' => $product,
            'mockup'  => [
                'can_upload_logo' => true,
                'preview_enabled' => true,
            ],
            'seoTitle' => 'Customize ' . $product->name . ' | Print-on-Demand',
        ]);
    }

    public function digitalDetail($id)
    {
        $product = Product::with(['category', 'shop', 'variants.images'])->findOrFail($id);

        return Inertia::render('Ecommerce/Public/DigitalDetail', [
            'product' => $product,
            'isPurchased' => false,
            'seoTitle' => $product->name . ' | Digital Product',
        ]);
    }

    public function searchIndex()
    {
        $query = request('q');
        $categories = Category::whereNull('parent_id')->get(['id', 'name']);
        return Inertia::render('Ecommerce/Search/Index', [
            'query' => $query,
            'categories' => $categories
        ]);
    }

}
