<?php

namespace App\Http\Controllers\Ecommerce;
use App\Http\Controllers\Controller;
use App\Models\Ecommerce\Category;
use Illuminate\Http\Request;
use App\Models\Ecommerce\Product;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;

use App\Models\Ecommerce\Shop;

use Intervention\Image\ImageManager;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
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
        // ->paginate(10);


        // $this->applyFilters($query, $request);
        // $products = $query->orderBy('id', 'desc')->paginate(10);
        // ======== TRANSFORM OUTPUT ========
        // $products->getCollection()->transform(function ($p) {

        //     $isExternal = str_starts_with($p->image, 'http');

        //     if ($isExternal) {
        //         return [
        //             'id'           => $p->id,
        //             'name'         => $p->name,
        //             'price'        => $p->price,
        //             'slug'        => $p->slug, // no signed route
        //             'image'        => $p->image, // no signed route
        //         ];
        //     }

        //     // LOCAL FILE → use signed watermark route
        //     $signedImage = url()->temporarySignedRoute(
        //         'watermark',
        //         now()->addMinutes(5),
        //         [
        //             'filename' => basename($p->image),
        //             'size'     => request()->get('image_size', '200')
        //         ]
        //     );

        //     return [
        //         'id'             => $p->id,
        //         'name'           => $p->name,
        //         'price'          => $p->price,
        //         'image'          => $signedImage,
        //         'slug'        => $p->slug, // no signed route
        //     ];
        // });
        return response()->json($products);
    }

    public function categoryPage($slug, Request $request)
    {
        $category = \App\Models\Ecommerce\Category::where('slug', $slug)->firstOrFail();
        // Load all subcategories
        $subCategories = \App\Models\Ecommerce\Category::where('parent_id', $category->id)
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
            'shop'
        ])->where('slug', $slug)->firstOrFail();


        // $product = Cache::remember("product.slug.$slug", 3600, function () use ($slug) {
        //     return Product::where('slug', $slug)->firstOrFail();
        // });


        return Inertia::render('Ecommerce/Product/Show', [
            'product' => $product,
            'shop' => $product->shop, // fix here
        ]);
    }

    

    // Show products for the current user/shop
    public function myProducts(Request $request)
    {
        // 🏪 Active shop
        $activeShopId = session('active_shop_id');
        $user = Auth::user();

        if (!$activeShopId) {
            $activeShopId = optional($user->shops()->first())->id
                ?? optional($user->shop)->id;
        }

        if (!$activeShopId) {
            return response()->json([
                'error' => 'អ្នកមិនទាន់មានហាងសម្រាប់បង្ហាញផលិតផលទេ។'
            ], 404);
        }

        // 🟦 Load shop + brand
        $shop = Shop::with('brand')->find($activeShopId);

        // 🟥 Load products
        $products = Product::with(['category:id,name', 'subCategory:id,name'])
            ->where('shop_id', $activeShopId)
            ->orderBy('id', 'desc')
            ->get();

        // 🟩 Transform output
        $imageSize = $request->get('image_size', '200'); // default size

        $products = $products->map(function ($p) use ($imageSize) {

            // Check if image is external
            $isExternal = str_starts_with($p->image, 'http');

            if ($isExternal) {
                $imageUrl = $p->image; // external → no watermark
            } else {
                // Local file → Generate signed watermark URL
                $imageUrl = url()->temporarySignedRoute(
                    'watermark',
                    now()->addMinutes(5),
                    [
                        'filename' => basename($p->image),
                        'size' => $imageSize
                    ]
                );
            }

            return [
                'id'           => $p->id,
                'name'         => $p->name,
                'price'        => $p->price,
                'image'        => $imageUrl,
                'category'     => $p->category->name ?? null,
                'sub_category' => $p->subCategory->name ?? null,

                // Timestamps
                'created_at'           => $p->created_at,
                'created_at_human'     => $p->created_at->diffForHumans(),
                'created_at_formatted' => $p->created_at->format('Y-m-d H:i'),
            ];
        });

        return response()->json([
            'active_shop_id' => $activeShopId,
            'shop'           => $shop,
            'brand'          => $shop?->brand,
            'products'       => $products,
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

    public function  myProductDetail($id)
    {
        $product = Product::with('variants')->findOrFail($id);
        $stocks = Product::with('variants.stocks')->findOrFail($id);
        return inertia('Ecommerce/Product/ProductDetail', [
            'product'  => $product,
            'variants' => $product->variants,
            'stocks' => $stocks,
        ]);
    }




}
