<?php

namespace App\Http\Controllers\Ecommerce\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ecommerce\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;



class ProductController extends Controller
{
    // =========================
    // LIST
    // =========================
    public function index(Request $request)
    {
        $search = $request->get('search');

        $products = Product::query()
            ->when(
                $search,
                fn($q) =>
                $q->where('name', 'like', "%{$search}%")
            )
            ->latest()
            ->get()
            ->map(fn($p) => [
                'id' => $p->id,
                'name' => $p->name,
                'price' => $p->price,
                'image' => $p->image,
            ]);

        return Inertia::render(
            'Ecommerce/Admin/Product/Index',
            [
                'products' => $products,
                'filters' => [
                    'search' => $search,
                ],
            ]
        );
    }

    // =========================
    // SHOW
    // =========================
    public function show($id)
    {
        $product = Product::findOrFail($id);

        return Inertia::render(
            'Ecommerce/Admin/Product/Show',
            [
                'product' => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'price' => $product->price,
                    'image' => $product->image,
                    'description' => $product->description,
                ],
            ]
        );
    }
}
