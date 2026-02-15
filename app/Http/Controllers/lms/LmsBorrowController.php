<?php

namespace App\Http\Controllers\lms;

use App\Http\Controllers\Controller;
use App\Models\lms\LmsBorrow;
use App\Models\lms\LmsBookCopy;
use App\Models\lms\LmsFine;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class LmsBorrowController extends Controller
{
    /**
     * List borrows for the current student or all if admin
     */
    public function index(Request $request)
    {
        $query = LmsBorrow::with(['bookCopy.book', 'user', 'fine']);

        if (!Auth::user()->hasRole('Admin')) {
            $query->where('user_id', Auth::id());
        }

        $borrows = $query->latest()->paginate(10);

        return Inertia::render('lms/Borrow/Index', [
            'borrows' => $borrows
        ]);
    }

    public function create()
    {
        return Inertia::render('lms/Borrow/Create', [
            'users' => \App\Models\User::all(),
        ]);
    }

    /**
     * Handle borrowing a book
     */
    public function borrow(Request $request)
    {
        $request->validate([
            'barcode' => 'required|exists:lms_book_copies,barcode',
            'user_id' => 'nullable|exists:users,id'
        ]);

        $copy = LmsBookCopy::where('barcode', $request->barcode)->first();
        
        // Use provided user_id if admin, otherwise use current session user
        $targetUserId = (Auth::user()->hasRole('Admin') && $request->user_id) 
            ? $request->user_id 
            : Auth::id();

        // Check if book is available
        if ($copy->status !== 'available') {
            return back()->with('error', 'This book copy is not available.');
        }

        // Check if user has overdue books
        $overdueCount = LmsBorrow::where('user_id', $targetUserId)
            ->where('status', ['borrowed', 'late'])
            ->where('due_date', '<', now())
            ->count();

        if ($overdueCount > 0) {
            return back()->with('error', 'The student has overdue books. Please return them first.');
        }

        $borrow = LmsBorrow::create([
            'book_copy_id' => $copy->id,
            'user_id' => $targetUserId,
            'borrow_date' => now(),
            'due_date' => now()->addDays(14), // Standard 2 week loan
            'status' => 'borrowed'
        ]);

        $copy->update(['status' => 'borrowed']);

        return back()->with('success', 'Book checked out successfully to student.');
    }

    /**
     * Handle returning a book
     */
    public function returnBook($id)
    {
        $borrow = LmsBorrow::findOrFail($id);
        
        if ($borrow->status !== 'borrowed') {
            return back()->with('error', 'Invalid operation.');
        }

        $borrow->update([
            'return_date' => now(),
            'status' => 'returned'
        ]);

        $borrow->bookCopy->update(['status' => 'available']);

        // Calculate Fine if late
        if (now() > $borrow->due_date) {
            $daysLate = now()->diffInDays($borrow->due_date);
            $fineAmount = $daysLate * 0.50; // $0.50 per day late

            LmsFine::create([
                'borrow_id' => $borrow->id,
                'amount' => $fineAmount,
                'is_paid' => false
            ]);

            return back()->with('warning', 'Book returned late. A fine of $' . $fineAmount . ' has been issued.');
        }

        return back()->with('success', 'Book returned successfully.');
    }

    /**
     * System: Recalculate late status and fines (can be called by cron)
     */
    public function updateSystemState()
    {
        $borrows = LmsBorrow::where('status', 'borrowed')
            ->where('due_date', '<', now())
            ->get();

        foreach ($borrows as $borrow) {
            $borrow->update(['status' => 'late']);
        }

        return response()->json(['message' => 'System state updated.']);
    }
}
