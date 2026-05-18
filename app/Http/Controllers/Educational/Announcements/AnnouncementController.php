<?php

namespace App\Http\Controllers\Educational\Announcements;

use App\Http\Controllers\Controller;
use App\Models\Educational\Announcement\Announcement;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Storage;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class AnnouncementController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:academic.announcements.view', only: ['index', 'show']),
            new Middleware('permission:academic.announcements.create', only: ['create', 'store']),
            new Middleware('permission:academic.announcements.edit', only: ['edit', 'update']),
            new Middleware('permission:academic.announcements.delete', only: ['destroy']),
        ];
    }
    public function index()
    {
        return Inertia::render('Educational/Announcements/Index', [
            'announcements' => Announcement::active()->orderByDesc('publish_date')->paginate(10)
        ]);
    }

    public function create()
    {
        return Inertia::render('Educational/Announcements/Create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'type' => 'required|in:global,group',
            'publish_date' => 'nullable|date',
            'image' => 'nullable|image|max:2048',
        ]);
        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')
                ->store('announcements', 'public');
        }
        Announcement::create($validated);
        return redirect()->route('announcements.index')->with('success', 'ដំណឹងបានបង្កើតជោគជ័យ');
    }

    public function show(Announcement $announcement)
    {
        return Inertia::render('Educational/Announcements/Show', [
            'announcement' => $announcement,
        ]);
    }


    public function edit(Announcement $announcement)
    {
        return Inertia::render('Educational/Announcements/Edit', [
            'announcement' => $announcement,
        ]);
    }


    public function update(Request $request, Announcement $announcement)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'type' => 'required|in:global,group',
            'publish_date' => 'nullable|date',
            'image' => 'nullable|image|max:2048', // validation ទុកដដែល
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


    public function destroy(Announcement $announcement)
    {
        if ($announcement->image) {
            Storage::disk('public')->delete($announcement->image);
        }
        $announcement->delete();
        return redirect()->back()->with('success', 'ដំណឹងបានលុបរួចរាល់');
    }
}
