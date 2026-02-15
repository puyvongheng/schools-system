<?php

namespace App\Http\Controllers\lms;

use App\Http\Controllers\Controller;
use App\Models\lms\LmsLocation;
use Illuminate\Http\Request;
use Inertia\Inertia;

class LmsLocationController extends Controller
{
    public function index()
    {
        return Inertia::render('lms/Location/Index', [
            'locations' => LmsLocation::latest()->get()
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'room' => 'nullable|string|max:255',
            'shelf' => 'nullable|string|max:255',
            'floor' => 'nullable|string|max:255',
        ]);

        LmsLocation::create($request->all());

        return back()->with('success', 'Location created successfully');
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'room' => 'nullable|string|max:255',
            'shelf' => 'nullable|string|max:255',
            'floor' => 'nullable|string|max:255',
        ]);

        $location = LmsLocation::findOrFail($id);
        $location->update($request->all());

        return back()->with('success', 'Location updated successfully');
    }

    public function destroy($id)
    {
        $location = LmsLocation::findOrFail($id);
        $location->delete();

        return back()->with('success', 'Location deleted successfully');
    }
}
