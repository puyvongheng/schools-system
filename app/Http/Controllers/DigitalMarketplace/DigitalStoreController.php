<?php

namespace App\Http\Controllers\DigitalMarketplace;

use App\Http\Controllers\Controller;
use App\Models\DigitalMarketplace\DigitalStore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;

class DigitalStoreController extends Controller
{
    public function myStore()
    {
        $store = auth()->user()->digitalStore;
        
        return Inertia::render('DigitalMarketplace/Store/MyStore', [
            'store' => $store
        ]);
    }

    public function setup(Request $request)
    {
        // Check if user already has a store
        if (auth()->user()->digitalStore) {
            return redirect()->back()->with('error', 'You already have a store.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'logo_file' => 'nullable|image|max:2048',
            'banner_file' => 'nullable|image|max:5120',
            'brand_color' => 'nullable|string|max:30',
        ]);

        $validated['user_id'] = auth()->id();
        $validated['slug'] = Str::slug($validated['name']) . '-' . rand(1000, 9999);
        
        // If admin, make it official
        if (auth()->user()->hasRole('Admin')) {
            $validated['is_official'] = true;
        }

        if ($request->hasFile('logo_file')) {
            $path = $request->file('logo_file')->store('marketplace/stores/logos', 'public');
            $validated['logo'] = Storage::disk('public')->url($path);
        }

        if ($request->hasFile('banner_file')) {
            $path = $request->file('banner_file')->store('marketplace/stores/banners', 'public');
            $validated['banner'] = Storage::disk('public')->url($path);
        }

        DigitalStore::create($validated);

        return redirect()->back()->with('success', 'Store created successfully!');
    }

    public function update(Request $request)
    {
        $store = auth()->user()->digitalStore;
        if (!$store) return redirect()->back()->with('error', 'Store not found.');

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'logo_file' => 'nullable|image|max:2048',
            'banner_file' => 'nullable|image|max:5120',
            'brand_color' => 'nullable|string|max:30',
        ]);

        if ($request->hasFile('logo_file')) {
            $path = $request->file('logo_file')->store('marketplace/stores/logos', 'public');
            $validated['logo'] = Storage::disk('public')->url($path);
        }

        if ($request->hasFile('banner_file')) {
            $path = $request->file('banner_file')->store('marketplace/stores/banners', 'public');
            $validated['banner'] = Storage::disk('public')->url($path);
        }

        $store->update($validated);

        return redirect()->back()->with('success', 'Store updated!');
    }

    public function show($slug)
    {
        $store = DigitalStore::with(['user', 'products' => function($q) {
            $q->where('status', 'published')->with('user')->latest();
        }])->where('slug', $slug)->firstOrFail();
        
        // Get unique categories (Sub-categories) from this store's products
        $storeCategories = $store->products->pluck('category')->unique()->values();
        
        return Inertia::render('DigitalMarketplace/Store/Show', [
            'store' => $store,
            'storeCategories' => $storeCategories
        ]);
    }
}
