<?php

namespace App\Http\Controllers\DigitalMarketplace;

use App\Http\Controllers\Controller;
use App\Models\DigitalMarketplace\DigitalProduct;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Storage;

class DigitalMarketplaceController extends Controller
{

    public function index()
    {
        $products = DigitalProduct::with(['user'])
            ->where('status', 'published')
            ->latest()
            ->get();

        $categories = \App\Models\DigitalMarketplace\DigitalMarketplaceCategory::with('children')
            ->whereNull('parent_id')
            ->where('is_active', true)
            ->orderBy('order')
            ->get();

        return Inertia::render('DigitalMarketplace/Index', [
            'products' => $products,
            'dbCategories' => $categories
        ]);
    }

    public function create()
    {
        $categories = \App\Models\DigitalMarketplace\DigitalMarketplaceCategory::with('children')
            ->whereNull('parent_id')
            ->where('is_active', true)
            ->get();
        return Inertia::render('DigitalMarketplace/CreateProduct', [
            'dbCategories' => $categories
        ]);
    }

    public function show(DigitalProduct $product)
    {
        $product->load(['user.digitalStore', 'store', 'series.episodes', 'assets']);

        // Fallback for old products without store_id
        if (!$product->store && $product->user->digitalStore) {
            $product->setRelation('store', $product->user->digitalStore);
        }

        $hasAccess = auth()->check() && \App\Models\DigitalMarketplace\DigitalUserAccess::where('user_id', auth()->id())
            ->where('product_id', $product->id)
            ->exists();

        $relatedProducts = DigitalProduct::with(['user'])
            ->where(function($q) use ($product) {
                if ($product->store_id) {
                    $q->where('store_id', $product->store_id);
                } else {
                    $q->where('user_id', $product->user_id);
                }
            })
            ->where('id', '!=', $product->id)
            ->where('status', 'published')
            ->take(4)
            ->get();

        $userAsset = null;

        if (auth()->check()) {
            $access = \App\Models\DigitalMarketplace\DigitalUserAccess::where('user_id', auth()->id())
                ->where('product_id', $product->id)
                ->first();

            $hasAccess = $access || $product->user_id === auth()->id() || auth()->user()->hasRole('Admin');

            if ($access && $product->type === 'account_pro') {
                $userAsset = $product->assets->where('id', $access->asset_id)->first();
            }
        }

        // If it's account_pro and not an admin/owner, hide other assets
        if ($product->type === 'account_pro' && !auth()->user()?->hasRole('Admin') && $product->user_id !== auth()->id()) {
            $product->setRelation('assets', $userAsset ? collect([$userAsset]) : collect());
        }

        return Inertia::render('DigitalMarketplace/ProductShow', [
            'product' => $product,
            'hasAccess' => $hasAccess,
            'userAsset' => $userAsset,
            'relatedProducts' => $relatedProducts
        ]);
    }

    public function adminStats()
    {
        $totalRevenue = \App\Models\DigitalMarketplace\DigitalOrder::where('status', 'paid')->sum('total_price');

        $topProducts = \App\Models\DigitalMarketplace\DigitalOrderItem::with('product')
            ->select('product_id', \Illuminate\Support\Facades\DB::raw('count(*) as total_sales'), \Illuminate\Support\Facades\DB::raw('sum(price) as revenue'))
            ->groupBy('product_id')
            ->orderBy('total_sales', 'desc')
            ->take(5)
            ->get();

        return Inertia::render('DigitalMarketplace/AdminStats', [
            'totalRevenue' => $totalRevenue,
            'topProducts' => $topProducts
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'type' => 'required|in:image,video,series,audio,file,account_pro',
            'category' => 'nullable|string|max:255',
            'child_category' => 'nullable|string|max:255',
            'price' => 'required|numeric|min:0',
            'is_free' => 'required|boolean',
            'thumbnail_file' => 'nullable|image|max:2048',
            'access_type' => 'required|in:one_time,subscription',
            'product_files.*' => 'nullable|file|max:512000', // 500MB max per file
            'episodes' => 'nullable|array',
            'episodes.*.title' => 'required_if:type,series|string|max:255',
            'episodes.*.video_file' => 'required_if:type,series|file|max:512000', // 500MB per episode
            'episodes.*.is_free' => 'boolean',
            'product_file_titles' => 'nullable|array',
            'product_file_titles.*' => 'nullable|string|max:255',
        ]);

        $validated['user_id'] = auth()->id();
        $validated['store_id'] = auth()->user()->digitalStore?->id;
        $validated['status'] = 'published';
        $validated['category'] = $request->category;
        $validated['child_category'] = $request->child_category;

        // Handle Thumbnail Upload
        if ($request->hasFile('thumbnail_file')) {
            $path = $request->file('thumbnail_file')->store('marketplace/thumbnails', 'public');
            $validated['thumbnail'] = Storage::disk('public')->url($path);
        }


        $product = DigitalProduct::create($validated);

        // Handle Series and Episodes
        if ($validated['type'] === 'series' && $request->has('episodes')) {
            $series = \App\Models\DigitalMarketplace\DigitalSeries::create([
                'product_id' => $product->id,
                'title' => $product->title,
                'description' => $product->description,
                'total_episodes' => count($request->episodes),
            ]);

            foreach ($request->file('episodes') as $index => $episodeData) {
                if (isset($episodeData['video_file'])) {
                    $path = $episodeData['video_file']->store('marketplace/episodes', 'public');
                    \App\Models\DigitalMarketplace\DigitalEpisode::create([
                        'series_id' => $series->id,
                        'episode_number' => $index + 1,
                        'title' => $request->episodes[$index]['title'],
                        'video_url' => Storage::disk('public')->url($path),
                        'is_free' => $request->episodes[$index]['is_free'] ?? false,
                    ]);
                }
            }

        }

        // Handle Product Assets Upload (for non-series or additional files)
        if ($request->hasFile('product_files')) {
            foreach ($request->file('product_files') as $index => $file) {
                $path = $file->store('marketplace/assets', 'public');
                \App\Models\DigitalMarketplace\DigitalProductAsset::create([
                    'product_id' => $product->id,
                    'title' => $request->product_file_titles[$index] ?? $product->title,
                    'file_type' => $validated['type'],
                    'file_url' => Storage::disk('public')->url($path),
                    'file_size' => $file->getSize(),
                ]);
            }
        }


        return redirect()->route('digital-marketplace.index')->with('success', 'Product created successfully.');
    }

    public function edit(DigitalProduct $product)
    {
        $product->load(['series.episodes', 'assets']);

        // Ensure only the owner or admin can edit
        if ($product->user_id !== auth()->id() && !auth()->user()->hasRole('Admin')) {
            return redirect()->back()->with('error', 'Unauthorized.');
        }

        $categories = \App\Models\DigitalMarketplace\DigitalMarketplaceCategory::with('children')
            ->whereNull('parent_id')
            ->where('is_active', true)
            ->get();
        return Inertia::render('DigitalMarketplace/EditProduct', [
            'product' => $product,
            'dbCategories' => $categories
        ]);
    }

    public function update(Request $request, DigitalProduct $product)
    {

        if ($product->user_id !== auth()->id() && !auth()->user()->hasRole('Admin')) {
            return redirect()->back()->with('error', 'Unauthorized.');
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'type' => 'required|in:image,video,series,audio,file,account_pro',
            'category' => 'nullable|string|max:255',
            'child_category' => 'nullable|string|max:255',
            'price' => 'required|numeric|min:0',
            'is_free' => 'required|boolean',
            'thumbnail_file' => 'nullable|image|max:2048',
            'access_type' => 'required|in:one_time,subscription',
            'product_files.*' => 'nullable|file|max:512000',
            'episodes' => 'nullable|array',
            'episodes.*.id' => 'nullable|integer',
            'episodes.*.title' => 'required_if:type,series|string|max:255',
            'episodes.*.video_file' => 'nullable|file|max:512000',
            'episodes.*.is_free' => 'boolean',
            'product_file_titles' => 'nullable|array',
            'product_file_titles.*' => 'nullable|string|max:255',
            'existing_asset_titles' => 'nullable|array',
            'existing_asset_titles.*' => 'nullable|string|max:255',
        ]);

        // Handle Thumbnail Update
        if ($request->hasFile('thumbnail_file')) {
            // Optional: delete old thumbnail from public
            if ($product->thumbnail) {
                $oldPath = str_replace(Storage::disk('public')->url(''), '', $product->thumbnail);
                Storage::disk('public')->delete($oldPath);
            }
            $path = $request->file('thumbnail_file')->store('marketplace/thumbnails', 'public');
            $validated['thumbnail'] = Storage::disk('public')->url($path);
        }


        $product->update($validated);
        $product->update([
            'category' => $request->category,
            'child_category' => $request->child_category
        ]);

        // Handle Series and Episodes
        if ($validated['type'] === 'series' && $request->has('episodes')) {
            $series = \App\Models\DigitalMarketplace\DigitalSeries::updateOrCreate(
                ['product_id' => $product->id],
                [
                    'title' => $product->title,
                    'description' => $product->description,
                    'total_episodes' => count($request->episodes),
                ]
            );

            $keepEpisodeIds = [];

            foreach ($request->episodes as $index => $episodeData) {
                $episodeId = $episodeData['id'] ?? null;
                $episode = null;

                if ($episodeId) {
                    $episode = \App\Models\DigitalMarketplace\DigitalEpisode::find($episodeId);
                }

                $videoUrl = $episode ? $episode->video_url : '';

                // Handle Video Upload if new file provided
                if ($request->hasFile("episodes.$index.video_file")) {
                    $file = $request->file("episodes.$index.video_file");
                    $path = $file->store('marketplace/episodes', 'public');
                    $videoUrl = Storage::disk('public')->url($path);
                }


                $newEpisode = \App\Models\DigitalMarketplace\DigitalEpisode::updateOrCreate(
                    ['id' => $episodeId],
                    [
                        'series_id' => $series->id,
                        'episode_number' => $index + 1,
                        'title' => $episodeData['title'],
                        'video_url' => $videoUrl,
                        'is_free' => $episodeData['is_free'] ?? false,
                    ]
                );

                $keepEpisodeIds[] = $newEpisode->id;
            }

            // Delete episodes that were removed
            \App\Models\DigitalMarketplace\DigitalEpisode::where('series_id', $series->id)
                ->whereNotIn('id', $keepEpisodeIds)
                ->delete();
        }

        // Update Existing Asset Titles
        if ($request->has('existing_asset_titles')) {
            foreach ($request->existing_asset_titles as $assetId => $title) {
                \App\Models\DigitalMarketplace\DigitalProductAsset::where('id', $assetId)
                    ->where('product_id', $product->id)
                    ->update(['title' => $title]);
            }
        }

        // Handle Product Assets Upload (Append new ones)
        if ($request->hasFile('product_files')) {
            foreach ($request->file('product_files') as $index => $file) {
                $path = $file->store('marketplace/assets', 'public');
                \App\Models\DigitalMarketplace\DigitalProductAsset::create([
                    'product_id' => $product->id,
                    'title' => $request->product_file_titles[$index] ?? $product->title,
                    'file_type' => $validated['type'],
                    'file_url' => Storage::disk('public')->url($path),
                    'file_size' => $file->getSize(),
                ]);
            }
        }


        return redirect()->route('digital-marketplace.index')->with('success', 'Product updated successfully.');
    }

    public function destroy(DigitalProduct $product)
    {
        $product->load(['series.episodes', 'assets']);

        if ($product->user_id !== auth()->id() && !auth()->user()->hasRole('Admin')) {
            return redirect()->back()->with('error', 'Unauthorized.');
        }

        // Cleanup Public Files
        if ($product->thumbnail) {
            $path = str_replace(Storage::disk('public')->url(''), '', $product->thumbnail);
            Storage::disk('public')->delete($path);
        }

        foreach ($product->assets as $asset) {
            $path = str_replace(Storage::disk('public')->url(''), '', $asset->file_url);
            Storage::disk('public')->delete($path);
        }

        if ($product->series->isNotEmpty()) {
            foreach ($product->series as $series) {
                foreach ($series->episodes as $episode) {
                    $path = str_replace(Storage::disk('public')->url(''), '', $episode->video_url);
                    Storage::disk('public')->delete($path);
                }
            }
        }

        $product->delete();

        return redirect()->route('digital-marketplace.index')->with('success', 'Product deleted successfully.');
    }

    public function destroyAsset($id)
    {
        $asset = \App\Models\DigitalMarketplace\DigitalProductAsset::findOrFail($id);
        $product = DigitalProduct::findOrFail($asset->product_id);

        if ($product->user_id !== auth()->id() && !auth()->user()->hasRole('Admin')) {
            return redirect()->back()->with('error', 'Unauthorized.');
        }

        // Cleanup File
        if ($asset->file_url) {
            $path = str_replace(Storage::disk('public')->url(''), '', $asset->file_url);
            Storage::disk('public')->delete($path);
        }

        $asset->delete();

        return redirect()->back()->with('success', 'Asset removed successfully.');
    }

    public function purchase(Request $request, DigitalProduct $product)
    {
        $user = auth()->user();

        // Check if already purchased (except for account_pro which might allow multiple if they are different accounts, 
        // but user said "ទីញម្តងបានតែ១" - buy one at a time. Usually for digital goods you only buy once, 
        // but for accounts you might want to buy another one. 
        // However, let's stick to the stock logic.)

        $availableAsset = null;
        if ($product->type === 'account_pro') {
            $availableAsset = \App\Models\DigitalMarketplace\DigitalProductAsset::where('product_id', $product->id)
                ->where('status', 'available')
                ->first();

            if (!$availableAsset) {
                return redirect()->back()->with('error', 'Sorry, this item is out of stock.');
            }
        }

        // Create Order
        $order = \App\Models\DigitalMarketplace\DigitalOrder::create([
            'user_id' => $user->id,
            'total_price' => $product->price,
            'status' => $product->is_free ? 'paid' : 'pending',
        ]);

        // Create Order Item
        \App\Models\DigitalMarketplace\DigitalOrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'price' => $product->price,
        ]);

        // If free or price is 0, grant access immediately
        if ($product->is_free || $product->price <= 0) {
            \App\Models\DigitalMarketplace\DigitalUserAccess::create([
                'user_id' => $user->id,
                'product_id' => $product->id,
                'asset_id' => $availableAsset ? $availableAsset->id : null,
                'access_type' => 'purchase',
                'granted_at' => now(),
            ]);

            if ($availableAsset) {
                $availableAsset->update(['status' => 'sold']);
            }

            return redirect()->back()->with('success', 'Product added to your library!');
        }

        // For paid products, usually redirect to payment
        // Here we'll just simulate a successful payment creation
        \App\Models\DigitalMarketplace\DigitalPayment::create([
            'order_id' => $order->id,
            'method' => 'Wallet',
            'amount' => $product->price,
            'status' => 'pending',
        ]);

        // In a real app, you'd mark asset as sold ONLY after successful payment.
        // For this demo, let's assume we reserve it if it's account_pro? 
        // Or just let the payment callback handle it.
        // For simplicity, let's reserve it now if it's account_pro to prevent double sell.
        if ($availableAsset) {
            $availableAsset->update(['status' => 'sold']);
            // Link it to something so we know which order reserved it? 
            // We'll just assume the first one to create the order gets it for now.
        }

        return redirect()->back()->with('success', 'Order created! Please complete payment.');
    }
}
