<?php

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;

use App\Models\Brand;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule; // Import Rule
use Inertia\Inertia;
use Illuminate\Support\Facades\Storage;

class BrandController extends Controller
{
    public function index()
    {
        // Using 'latest()' for pagination or sorting is usually better
        $brands = Brand::latest()->get();

        return Inertia::render('Brand/Index', [
            'brands' => $brands
        ]);
    }

    // Note: create() and edit() are technically not needed 
    // because you are using a Modal, but Resource creates them by default.
    public function create()
    { /* return view if needed */
    }
    public function edit(Brand $brand)
    { /* return view if needed */
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:brands,name',
            'slug' => 'nullable|string|max:255|unique:brands,slug', // Added slug validation
            'logo' => 'nullable|file|image|max:2048',
        ]);

        $data = [
            'name' => $request->name,
            // Use provided slug, or generate from name
            'slug' => $request->slug ? Str::slug($request->slug) : Str::slug($request->name),
        ];

        if ($request->hasFile('logo')) {
            $data['logo'] = $request->file('logo')->store('brands', 'public');
        }

        Brand::create($data);

        return redirect()->back()->with('success', 'Brand created successfully!');
    }

    public function update(Request $request, Brand $brand)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('brands')->ignore($brand->id)],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('brands')->ignore($brand->id)],
            'logo' => 'nullable|file|image|max:2048',
        ]);

        $data = [
            'name' => $request->name,
            // Use provided slug, or generate from name
            'slug' => $request->slug ? Str::slug($request->slug) : Str::slug($request->name),
        ];

        if ($request->hasFile('logo')) {
            // Optional: Delete old image
            if ($brand->logo) {
                Storage::disk('public')->delete($brand->logo);
            }
            $data['logo'] = $request->file('logo')->store('brands', 'public');
        }

        $brand->update($data);

        return redirect()->back()->with('success', 'Brand updated successfully!');
    }

    public function destroy(Brand $brand)
    {
        if ($brand->logo) {
            Storage::disk('public')->delete($brand->logo);
        }
        $brand->delete();
        return redirect()->back()->with('success', 'Brand deleted successfully!');
    }
}
