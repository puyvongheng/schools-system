<?php

namespace App\Http\Controllers\Ecommerce;

use App\Http\Controllers\Controller;
use App\Models\Ecommerce\Products\Category;
use App\Models\Ecommerce\SubCategory;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Str;  // <-- ADD THIS

class SubCategoryController extends Controller
{


    public function indexjson()
    {
   return SubCategory::all();
    }



    public function index()
    {
        return Inertia::render('Ecommerce/Category/SubCategories/Index', [
            'categories'      => Category::all(),
            'sub_categories'  => SubCategory::with('category')->get(),
        ]);
    }



    public function store(Request $request)
    {
        $request->validate([
            'category_id' => 'required',
            'name'        => 'required|unique:sub_categories,name',
        ]);

        SubCategory::create([
            'category_id' => $request->category_id,
            'name'        => $request->name,
            'slug'        => Str::slug($request->name),
            'description' => $request->description,
        ]);

        return back()->with('success', 'Sub Category Created');
    }

    public function update(Request $request, $id)
    {
        $sub = SubCategory::findOrFail($id);

        $request->validate([
            'category_id' => 'required',
            'name'        => 'required|unique:sub_categories,name,' . $id,
        ]);

        $sub->update([
            'category_id' => $request->category_id,
            'name'        => $request->name,
            'slug'        => Str::slug($request->name),
            'description' => $request->description,
        ]);

        return back()->with('success', 'Sub Category Updated');
    }

    public function destroy($id)
    {
        SubCategory::findOrFail($id)->delete();
        return back()->with('success', 'Sub Category Deleted');
    }
}
