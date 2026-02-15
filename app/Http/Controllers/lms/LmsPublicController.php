<?php

namespace App\Http\Controllers\lms;

use App\Http\Controllers\Controller;
use App\Models\lms\LmsBook;
use App\Models\lms\LmsCategory;
use Illuminate\Http\Request;
use Inertia\Inertia;

class LmsPublicController extends Controller
{
    public function index(Request $request)
    {
        $query = LmsBook::with(['category', 'copies']);

        if ($request->search) {
            $query->where(function($q) use ($request) {
                $q->where('title', 'like', "%{$request->search}%")
                  ->orWhere('author', 'like', "%{$request->search}%");
            });
        }

        if ($request->category_id) {
            $query->where('category_id', $request->category_id);
        }

        $books = $query->latest()->paginate(12)->withQueryString();

        return Inertia::render('lms/Public/Index', [
            'books' => $books,
            'categories' => LmsCategory::all(),
            'filters' => $request->only(['search', 'category_id'])
        ]);
    }

    public function show($id)
    {
        $book = LmsBook::with(['category', 'copies.location'])->findOrFail($id);
        
        // Related books (same category)
        $related = LmsBook::where('category_id', $book->category_id)
            ->where('id', '!=', $book->id)
            ->limit(4)
            ->get();

        return Inertia::render('lms/Public/Show', [
            'book' => $book,
            'related' => $related
        ]);
    }
}
