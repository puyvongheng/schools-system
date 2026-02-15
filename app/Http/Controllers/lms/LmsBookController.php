<?php

namespace App\Http\Controllers\lms;

use App\Http\Controllers\Controller;
use App\Models\lms\LmsBook;
use App\Models\lms\LmsCategory;
use App\Models\lms\LmsBookCopy;
use App\Models\lms\LmsLocation;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Storage;

class LmsBookController extends Controller
{
    public function index(Request $request)
    {
        $query = LmsBook::with(['category', 'copies']);

        if ($request->search) {
            $query->where('title', 'like', "%{$request->search}%")
                  ->orWhere('author', 'like', "%{$request->search}%")
                  ->orWhere('isbn', 'like', "%{$request->search}%");
        }

        if ($request->category_id) {
            $query->where('category_id', $request->category_id);
        }

        $books = $query->latest()->paginate(10)->withQueryString();

        return Inertia::render('lms/Book/Index', [
            'books' => $books,
            'categories' => LmsCategory::all(),
            'filters' => $request->only(['search', 'category_id'])
        ]);
    }

    public function create()
    {
        return Inertia::render('lms/Book/Form', [
            'categories' => LmsCategory::all(),
            'locations' => LmsLocation::all(),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'author' => 'nullable|string|max:255',
            'isbn' => 'nullable|string|unique:lms_books,isbn',
            'category_id' => 'required|exists:lms_categories,id',
            'description' => 'nullable|string',
            'cover_image' => 'nullable|image|max:2048',
            'copies' => 'required|array|min:1',
            'copies.*.barcode' => 'required|string|unique:lms_book_copies,barcode',
            'copies.*.location_id' => 'required|exists:lms_locations,id',
        ]);

        $imagePath = null;
        if ($request->hasFile('cover_image')) {
            $imagePath = $request->file('cover_image')->store('lms/covers', 'public');
        }

        $book = LmsBook::create([
            'title' => $request->title,
            'author' => $request->author,
            'isbn' => $request->isbn,
            'category_id' => $request->category_id,
            'description' => $request->description,
            'cover_image' => $imagePath,
        ]);

        foreach ($request->copies as $copy) {
            $book->copies()->create([
                'barcode' => $copy['barcode'],
                'location_id' => $copy['location_id'],
                'status' => 'available'
            ]);
        }

        return redirect()->route('lms.books.index')->with('success', 'Book created successfully.');
    }

    public function edit($id)
    {
        $book = LmsBook::with('copies')->findOrFail($id);
        return Inertia::render('lms/Book/Form', [
            'item' => $book,
            'categories' => LmsCategory::all(),
            'locations' => LmsLocation::all(),
        ]);
    }

    public function update(Request $request, $id)
    {
        $book = LmsBook::findOrFail($id);

        $request->validate([
            'title' => 'required|string|max:255',
            'author' => 'nullable|string|max:255',
            'isbn' => 'nullable|string|unique:lms_books,isbn,' . $id,
            'category_id' => 'required|exists:lms_categories,id',
            'description' => 'nullable|string',
            'cover_image' => 'nullable|image|max:2048',
        ]);

        $data = $request->only(['title', 'author', 'isbn', 'category_id', 'description']);

        if ($request->hasFile('cover_image')) {
            if ($book->cover_image) {
                Storage::disk('public')->delete($book->cover_image);
            }
            $data['cover_image'] = $request->file('cover_image')->store('lms/covers', 'public');
        }

        $book->update($data);

        return redirect()->route('lms.books.index')->with('success', 'Book updated successfully.');
    }

    public function destroy($id)
    {
        $book = LmsBook::findOrFail($id);
        if ($book->cover_image) {
            Storage::disk('public')->delete($book->cover_image);
        }
        $book->delete();
        return response()->json(['success' => true]);
    }
}
