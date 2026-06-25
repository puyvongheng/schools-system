<?php

namespace App\Http\Controllers;

use App\Models\Content\Slideshow;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware; // <--- កុំភ្លេច Import Cache
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class SlideshowController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('auth'),
            new Middleware('permission:system.banners.view', only: ['index']),
            new Middleware('permission:system.banners.create', only: ['store']),
            new Middleware('permission:system.banners.edit', only: ['update', 'reorder']),
            new Middleware('permission:system.banners.delete', only: ['destroy']),
        ];
    }

    // 1. Get Slides (Clean & Cached)
    public function index()
    {
        try {
            return Slideshow::getSlides();
        } catch (\Exception $e) {
            Log::error('Slideshow index error: '.$e->getMessage());

            return response()->json(['error' => 'Failed to load slides'], 500);
        }
    }

    // 2. Reorder (Manual Cache Clear)
    public function reorder(Request $request)
    {
        $request->validate([
            'slides' => 'required|array',
            'slides.*.id' => 'required|integer',
            'slides.*.sort_order' => 'required|integer',
        ]);

        $slides = $request->input('slides');

        foreach ($slides as $slide) {
            Slideshow::where('id', $slide['id'])
                ->update(['sort_order' => $slide['sort_order']]);
        }

        // *សំខាន់*: ដោយសារ update() មិន trigger Model Event, យើងត្រូវ Clear Cache ដោយដៃ
        Slideshow::clearCache();

        return response()->json(['success' => true, 'message' => 'Order updated']);
    }

    // 3. Store (Handle Limit Error)
    public function store(Request $request)
    {
        try {
            $request->validate([
                'image' => 'required|image|max:4096',
                'link' => 'nullable|string',
                'sort_order' => 'nullable|integer',
            ]);

            $path = $request->file('image')->store('slideshows', 'public');

            // ពេល create, Model នឹង check limit 20 មុនគេ
            $slide = Slideshow::create([
                'image' => $path,
                'link' => $request->link,
                'sort_order' => $request->sort_order ?? 0,
            ]);

            return response()->json($slide, 201);
        } catch (\Exception $e) {
            // ចាប់ Error ពី Model (ករណីលើស ២០)
            if ($e->getMessage() === 'Can not create more than 20 slides.') {
                return response()->json(['error' => $e->getMessage()], 422);
            }

            Log::error('Slideshow store error: '.$e->getMessage());

            return response()->json(['error' => 'Failed to create slide'], 500);
        }
    }

    // 4. Update (Auto Cache Clear via Model)
    public function update(Request $request, $id)
    {
        try {
            $slide = Slideshow::findOrFail($id);

            $request->validate([
                'image' => 'nullable|image|max:4096',
                'link' => 'nullable|string',
                'sort_order' => 'nullable|integer',
            ]);

            if ($request->hasFile('image')) {
                $path = $request->file('image')->store('slideshows', 'public');
                $slide->image = $path;
            }

            if ($request->has('link')) {
                $slide->link = $request->link;
            }
            if ($request->has('sort_order')) {
                $slide->sort_order = $request->sort_order;
            }

            $slide->save(); // Trigger 'saved' event -> Clear Cache

            return response()->json($slide);
        } catch (\Exception $e) {
            Log::error('Slideshow update error: '.$e->getMessage());

            return response()->json(['error' => 'Failed to update slide'], 500);
        }
    }

    // 5. Destroy (Auto Cache Clear via Model)
    public function destroy($id)
    {
        try {
            $slide = Slideshow::findOrFail($id);
            $slide->delete(); // Trigger 'deleted' event -> Clear Cache

            return response()->json(['message' => 'Deleted successfully']);
        } catch (\Exception $e) {
            Log::error('Slideshow delete error: '.$e->getMessage());

            return response()->json(['error' => 'Failed to delete slide'], 500);
        }
    }
}
