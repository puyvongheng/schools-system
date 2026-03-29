<?php

namespace App\Http\Controllers\Ecommerce\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ecommerce\Products\Attribute;
use App\Models\Ecommerce\Products\AttributeValue;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;

class AttributeController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $shopId = session('active_shop_id');
        
        $myShops = \App\Models\Ecommerce\Shop::where('user_id', $user->id)
            ->orWhereHas('employees', function ($q) use ($user) {
                $q->where('user_id', $user->id);
            })
            ->get();

        if (!$shopId) {
            if ($myShops->count() === 1) {
                $shopId = $myShops->first()->id;
                session(['active_shop_id' => $shopId]);
            } else {
                return Inertia::render('Ecommerce/Admin/Attribute/Index', [
                    'error' => 'No active shop selected.',
                    'myShops' => $myShops
                ]);
            }
        }

        $attributes = Attribute::with('values')
            ->where('shop_id', $shopId)
            ->latest()
            ->get();

        return Inertia::render('Ecommerce/Admin/Attribute/Index', [
            'attributes' => $attributes,
            'shop_id' => $shopId
        ]);
    }

    public function store(Request $request)
    {
        $shopId = session('active_shop_id');
        
        $request->validate([
            'name' => 'required|string|max:255',
            'values' => 'nullable|array',
            'values.*' => 'required|string|max:255',
        ]);

        $attribute = Attribute::create([
            'name' => $request->name,
            'shop_id' => $shopId,
        ]);

        if ($request->has('values')) {
            foreach ($request->values as $value) {
                $attribute->values()->create(['value' => $value]);
            }
        }

        return redirect()->back()->with('success', 'Attribute created successfully');
    }

    public function update(Request $request, $id)
    {
        $attribute = Attribute::findOrFail($id);
        
        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $attribute->update([
            'name' => $request->name,
        ]);

        return redirect()->back()->with('success', 'Attribute updated successfully');
    }

    public function destroy($id)
    {
        $attribute = Attribute::findOrFail($id);
        $attribute->delete();

        return redirect()->back()->with('success', 'Attribute deleted successfully');
    }

    // Value management
    public function storeValue(Request $request, $attributeId)
    {
        $request->validate([
            'value' => 'required|string|max:255',
        ]);

        $attribute = Attribute::findOrFail($attributeId);
        $attribute->values()->create(['value' => $request->value]);

        return redirect()->back()->with('success', 'Value added successfully');
    }

    public function updateValue(Request $request, $id)
    {
        $request->validate([
            'value' => 'required|string|max:255',
        ]);

        $value = AttributeValue::findOrFail($id);
        $value->update(['value' => $request->value]);

        return redirect()->back()->with('success', 'Value updated successfully');
    }

    public function destroyValue($id)
    {
        $value = AttributeValue::findOrFail($id);
        $value->delete();

        return redirect()->back()->with('success', 'Value deleted successfully');
    }

    public function listJson()
    {
        $shopId = session('active_shop_id');
        if (!$shopId) return response()->json([]);

        $attributes = Attribute::with('values')
            ->where('shop_id', $shopId)
            ->get();

        return response()->json($attributes);
    }
}
