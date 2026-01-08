<?php

namespace App\Http\Controllers\Ecommerce;

use App\Http\Controllers\Controller;
use App\Models\Ecommerce\ShopSlideshow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ShopSlideshowController extends Controller
{
    public function index($featureId = null)
    {
        try {
            $query = ShopSlideshow::orderBy('sort_order');

            if ($featureId !== null && $featureId != "null") {
                $query->where('feature_id', $featureId);
            }

            return $query->get();
        } catch (\Exception $e) {
            Log::error("Slideshow index error: " . $e->getMessage());
            return response()->json(['error' => 'Failed to load slides'], 500);
        }
    }



    public function reorder(Request $request)
    {
        // 1. Validate that we received an array
        $request->validate([
            'slides' => 'required|array',
            'slides.*.id' => 'required|integer',
            'slides.*.sort_order' => 'required|integer',
        ]);

        // 2. Loop through and update the order
        $slides = $request->input('slides');

        foreach ($slides as $slide) {
            ShopSlideshow::where('id', $slide['id'])
                ->update(['sort_order' => $slide['sort_order']]);
        }

        return response()->json(['success' => true, 'message' => 'Order updated']);
    }


    public function store(Request $request)
    {
        try {

            $request->validate([
                // 'feature_id' => 'required|integer',
                'image' => 'required|image|max:4096',
                'link' => 'nullable|string',
                'sort_order' => 'nullable|integer'
            ]);

            if (!$request->hasFile('image')) {
                return response()->json(['error' => 'Image upload required'], 422);
            }

            $path = $request->file('image')->store('slideshows', 'public');

            $slide = ShopSlideshow::create([
                // 'feature_id' => $request->feature_id,
                'image' => $path,
                'link' => $request->link,
                'sort_order' => $request->sort_order ?? 0,
            ]);

            return response()->json($slide, 201);
        } catch (\Exception $e) {
            Log::error("Slideshow store error: " . $e->getMessage());
            return response()->json(['error' => 'Failed to create slide'], 500);
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $slide = ShopSlideshow::findOrFail($id);

            $request->validate([
                'image' => 'nullable|image|max:4096',
                'link' => 'nullable|string',
                'sort_order' => 'nullable|integer'
            ]);

            // Upload new image if exists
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

            $slide->save();

            return response()->json($slide);
        } catch (\Exception $e) {
            Log::error("Slideshow update error: " . $e->getMessage());
            return response()->json(['error' => 'Failed to update slide'], 500);
        }
    }

    public function destroy($id)
    {
        try {
            $slide = ShopSlideshow::findOrFail($id);
            $slide->delete();

            return response()->json(['message' => 'Deleted successfully']);
        } catch (\Exception $e) {
            Log::error("Slideshow delete error: " . $e->getMessage());
            return response()->json(['error' => 'Failed to delete slide'], 500);
        }
    }
}
