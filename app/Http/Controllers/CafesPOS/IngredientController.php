<?php

namespace App\Http\Controllers\CafesPOS;

use App\Http\Controllers\Controller;
use App\Models\CafesPOS\CafeProduct;
use App\Models\CafesPOS\CafeCategory;
use App\Models\CafesPOS\CafeTag;
use Illuminate\Http\Request;
use Inertia\Inertia;

class IngredientController extends Controller
{
    public function index()
    {
        // We assume ingredients are products that belong to categories marked as ingredients, 
        // OR we just show products and let the user categorize them.
        // For now, let's show items that have ingredients or are used as ingredients.

        $ingredients = CafeProduct::with(['category', 'stock', 'tags'])
            ->whereHas('category', function ($q) {
                $q->where('name', 'like', '%Ingredient%')
                    ->orWhere('name', 'like', '%Raw%')
                    ->orWhere('name', 'like', '%គ្រឿងផ្សំ%');
            })
            ->orWhereDoesntHave('category') // Show uncategorized as potential ingredients
            ->latest()
            ->get();

        $categories = CafeCategory::all();
        $tags = CafeTag::all();

        return Inertia::render('CafesPOS/Ingredients/Index', [
            'ingredients' => $ingredients,
            'categories' => $categories,
            'available_tags' => $tags
        ]);
    }
}
