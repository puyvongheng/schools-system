<?php

namespace App\Http\Controllers\Educational;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\Educational\ExpenseCategory;

class ExpenseCategoryController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|unique:expense_categories,name',
        ]);

        ExpenseCategory::create($validated);

        return back()->with('success', 'Category created successfully');
    }

    public function update(Request $request, ExpenseCategory $category)
    {
        $validated = $request->validate([
            'name' => 'required|string|unique:expense_categories,name,' . $category->id,
        ]);

        $category->update($validated);

        return back()->with('success', 'Category updated successfully');
    }

    public function destroy(ExpenseCategory $category)
    {
        if ($category->expenses()->count() > 0) {
            return back()->with('error', 'Cannot delete category with associated expenses');
        }

        $category->delete();
        return back()->with('success', 'Category deleted successfully');
    }
}
