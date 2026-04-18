<?php

namespace App\Http\Controllers\Ecommerce\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ecommerce\Products\Ingredient;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Storage;

class IngredientController extends Controller
{
    public function index()
    {
        $ingredients = Ingredient::latest()->paginate(20);
        return Inertia::render('Ecommerce/Admin/Ingredient/Index', [
            'ingredients' => $ingredients
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'image' => 'nullable|image|max:2048'
        ]);

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('ingredients', 'public');
        }

        Ingredient::create($data);

        return back()->with('success', 'Ingredient created successfully');
    }

    public function update(Request $request, Ingredient $ingredient)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'image' => 'nullable' // Can be file or string (path)
        ]);

        if ($request->hasFile('image')) {
            if ($ingredient->image) {
                Storage::disk('public')->delete($ingredient->image);
            }
            $data['image'] = $request->file('image')->store('ingredients', 'public');
        } else {
            unset($data['image']);
        }

        $ingredient->update($data);

        return back()->with('success', 'Ingredient updated successfully');
    }

    public function destroy(Ingredient $ingredient)
    {
        if ($ingredient->image) {
            Storage::disk('public')->delete($ingredient->image);
        }
        $ingredient->delete();
        return back()->with('success', 'Ingredient deleted successfully');
    }

    public function getAll()
    {
        return response()->json(Ingredient::all());
    }

    public function addStock(Request $request, $id)
    {
        $request->validate([
            'quantity' => 'required|numeric',
            'reason' => 'nullable|string',
        ]);

        $ingredient = Ingredient::findOrFail($id);
        $oldStock = $ingredient->stock_quantity;
        $newStock = $oldStock + $request->quantity;

        \DB::transaction(function () use ($ingredient, $request, $oldStock, $newStock) {
            $ingredient->update(['stock_quantity' => $newStock]);

            \App\Models\Ecommerce\Products\StockLog::create([
                'stockable_id' => $ingredient->id,
                'stockable_type' => get_class($ingredient),
                'user_id' => auth()->id(),
                'type' => 'add',
                'quantity' => $request->quantity,
                'old_stock' => $oldStock,
                'new_stock' => $newStock,
                'reason' => $request->reason ?? 'Ingredient Stock Addition',
            ]);
        });

        return back()->with('success', 'Ingredient stock added successfully');
    }
}
