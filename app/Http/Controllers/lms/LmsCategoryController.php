<?php

namespace App\Http\Controllers\lms;

use App\Http\Controllers\Controller;
use App\Models\lms\LmsCategory;
use Illuminate\Http\Request;
use Inertia\Inertia;

class LmsCategoryController extends Controller
{
    public function index()
    {
        return Inertia::render('lms/Category/Index', [
            'categories' => LmsCategory::latest()->get()
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string'
        ]);

        LmsCategory::create($request->all());

        return back()->with('success', 'Category created successfully');
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string'
        ]);

        $category = LmsCategory::findOrFail($id);
        $category->update($request->all());

        return back()->with('success', 'Category updated successfully');
    }

    public function destroy($id)
    {
        $category = LmsCategory::findOrFail($id);
        $category->delete();

        return back()->with('success', 'Category deleted successfully');
    }
}
