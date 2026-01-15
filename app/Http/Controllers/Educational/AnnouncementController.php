<?php

namespace App\Http\Controllers\Educational;

use App\Http\Controllers\Controller;
use App\Models\Educational\Announcement;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Storage;

class AnnouncementController extends Controller
{
    /**
     * Display a listing of announcements
     */
    public function index()
    {
        $announcements = Announcement::active()
            ->orderByDesc('publish_date')
            ->paginate(10);

        return Inertia::render('Educational/Announcements/Index', [
            'announcements' => $announcements,
        ]);
    }

    /**
     * Show the form for creating a new announcement
     */
    public function create()
    {
        return Inertia::render('Educational/Announcements/Create');
    }

    /**
     * Store a newly created announcement
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title'        => 'required|string|max:255',
            'content'      => 'required|string',
            'type'         => 'required|in:global,group',
            'publish_date' => 'nullable|date',
            'image'        => 'nullable|image|max:2048',
        ]);

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')
                ->store('announcements', 'public');
        }

        Announcement::create($validated);

        return redirect()
            ->route('announcements.index')
            ->with('success', 'ដំណឹងបានបង្កើតជោគជ័យ');
    }

    /**
     * Display the specified announcement
     */
    public function show(Announcement $announcement)
    {
        return Inertia::render('Educational/Announcements/Show', [
            'announcement' => $announcement,
        ]);
    }

    /**
     * Show the form for editing the specified announcement
     */
    public function edit(Announcement $announcement)
    {
        return Inertia::render('Educational/Announcements/Edit', [
            'announcement' => $announcement,
        ]);
    }

    /**
     * Update the specified announcement
     */
    public function update(Request $request, Announcement $announcement)
    {
        $validated = $request->validate([
            'title'        => 'required|string|max:255',
            'content'      => 'required|string',
            'type'         => 'required|in:global,group',
            'publish_date' => 'nullable|date',
            'image'        => 'nullable|image|max:2048', // validation ទុកដដែល
        ]);

        if ($request->hasFile('image')) {
            // លុបរូបចាស់
            if ($announcement->image) {
                Storage::disk('public')->delete($announcement->image);
            }
            $validated['image'] = $request->file('image')->store('announcements', 'public');
        }

        $announcement->update($validated);
        return redirect()
            ->route('announcements.index')
            ->with('success', 'ដំណឹងបានកែប្រែជោគជ័យ');
    }

    /**
     * Remove the specified announcement
     */
    public function destroy(Announcement $announcement)
    {
        if ($announcement->image) {
            Storage::disk('public')->delete($announcement->image);
        }

        $announcement->delete();

        return redirect()
            ->back()
            ->with('success', 'ដំណឹងបានលុបរួចរាល់');
    }
}
