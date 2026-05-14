<?php

namespace App\Http\Controllers\Educational\Events;

use App\Http\Controllers\Controller;
use App\Models\Educational\Events\Event;
use App\Models\Educational\Events\EventParticipant;
use App\Models\Educational\Events\EventAttendance;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class EventController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:academic.events.view', only: ['index', 'show', 'export']),
            new Middleware('permission:academic.events.create', only: ['store']),
            new Middleware('permission:academic.events.edit', only: ['update', 'bulkUpdate']),
            new Middleware('permission:academic.events.delete', only: ['destroy']),
        ];
    }
    public function index()
    {
        $events = Event::withCount('participants')
            ->with(['creator.userInformation'])
            ->latest()
            ->paginate(10);

        return Inertia::render('Educational/Events/Index', [
            'events' => $events
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'start_time' => 'required|date',
            'location' => 'nullable|string',
            'participant_limit' => 'nullable|integer|min:1',
            'attachment' => 'nullable|file|mimes:pdf,ppt,pptx|max:10240',
            'thumbnail' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);
        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('Educational/Events/attachments', 'public');
        }
        $thumbnailPath = null;
        if ($request->hasFile('thumbnail')) {
            $thumbnailPath = $request->file('thumbnail')->store('Educational/Events/thumbnails', 'public');
        }

        Event::create([
            'title' => $request->title,
            'description' => $request->description,
            'location' => $request->location,
            'start_time' => $request->start_time,
            'end_time' => $request->end_time,
            'participant_limit' => $request->participant_limit,
            'attachment_path' => $attachmentPath,
            'thumbnail_path' => $thumbnailPath,
            'qr_token' => Str::random(32),
            'created_by' => auth()->id(),
        ]);

        return back()->with('success', 'ព្រឹត្តិការណ៍ត្រូវបានបង្កើតជោគជ័យ');
    }

    public function update(Request $request, Event $event)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'start_time' => 'required|date',
            'location' => 'nullable|string',
            'participant_limit' => 'nullable|integer|min:1',
            'attachment' => 'nullable|file|mimes:pdf,ppt,pptx|max:10240',
            'thumbnail' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $data = $request->only(['title', 'description', 'location', 'start_time', 'end_time', 'participant_limit', 'is_active']);

        if ($request->hasFile('attachment')) {
            if ($event->attachment_path)
                \Storage::disk('public')->delete($event->attachment_path);
            $data['attachment_path'] = $request->file('attachment')->store('Educational/Events/attachments', 'public');
        }

        if ($request->hasFile('thumbnail')) {
            if ($event->thumbnail_path)
                \Storage::disk('public')->delete($event->thumbnail_path);
            $data['thumbnail_path'] = $request->file('thumbnail')->store('Educational/Events/thumbnails', 'public');
        }

        $event->update($data);

        return back()->with('success', 'ព្រឹត្តិការណ៍ត្រូវបានកែប្រែជោគជ័យ');
    }

    public function show(Request $request, Event $event)
    {
        $query = EventParticipant::where('event_id', $event->id)
            ->with(['user.userInformation', 'attendance']);

        // Filtering
        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                    ->orWhere('phone', 'like', "%{$request->search}%")
                    ->orWhere('organization', 'like', "%{$request->search}%")
                    ->orWhereHas('user.userInformation', function ($sq) use ($request) {
                        $sq->where('first_name', 'like', "%{$request->search}%")
                            ->orWhere('last_name', 'like', "%{$request->search}%")
                            ->orWhere('latin_first_name', 'like', "%{$request->search}%")
                            ->orWhere('latin_last_name', 'like', "%{$request->search}%");
                    });
            });
        }

        if ($request->status) {
            $query->where('status', $request->status);
        }

        if ($request->type) {
            $query->where('type', $request->type);
        }

        // Sorting
        $sortField = $request->sort_field ?? 'created_at';
        $sortOrder = $request->sort_order ?? 'desc';
        $query->orderBy($sortField, $sortOrder);

        $participants = $query->get();

        return Inertia::render('Educational/Events/Show', [
            'event' => $event,
            'participants' => $participants,
            'filters' => $request->only(['search', 'status', 'type', 'sort_field', 'sort_order']),
            'qr_url' => route('events.scan', $event->qr_token)
        ]);
    }

    public function export(Request $request, Event $event)
    {
        $type = $request->format === 'csv' ? \Maatwebsite\Excel\Excel::CSV : \Maatwebsite\Excel\Excel::XLSX;
        $filename = "participants_{$event->id}_" . now()->format('YmdHis') . '.' . ($request->format ?? 'xlsx');

        return \Maatwebsite\Excel\Facades\Excel::download(new class($event->id) implements \Maatwebsite\Excel\Concerns\FromQuery, \Maatwebsite\Excel\Concerns\WithMapping, \Maatwebsite\Excel\Concerns\WithHeadings {
            public function __construct(private $eventId) {}

            public function query()
            {
                return EventParticipant::where('event_id', $this->eventId)
                    ->with(['user.userInformation', 'attendance']);
            }

            public function headings(): array
            {
                return ['ឈ្មោះ / Name', 'ប្រភេទ / Type', 'អង្គភាព / Org', 'លេខទូរស័ព្ទ / Phone', 'ម៉ោងចូល / Check-in', 'ម៉ោងចេញ / Check-out', 'ស្ថានភាព / Status'];
            }

            public function map($p): array
            {
                $name = $p->type === 'student' 
                    ? ($p->user->userInformation->full_name ?? $p->user->name) 
                    : $p->name;
                
                return [
                    $name,
                    $p->type,
                    $p->organization ?? '-',
                    $p->phone ?? '-',
                    $p->attendance?->check_in_time ? \Carbon\Carbon::parse($p->attendance->check_in_time)->format('H:i:s') : '-',
                    $p->attendance?->check_out_time ? \Carbon\Carbon::parse($p->attendance->check_out_time)->format('H:i:s') : '-',
                    $p->status
                ];
            }
        }, $filename, $type);
    }

    public function bulkUpdate(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'status' => 'required|string|in:checked_in,checked_out'
        ]);

        EventParticipant::whereIn('id', $request->ids)->update(['status' => $request->status]);
        
        if ($request->status === 'checked_out') {
            foreach ($request->ids as $id) {
                $participant = EventParticipant::find($id);
                if ($participant && $participant->attendance) {
                    $participant->attendance->update(['check_out_time' => now()]);
                }
            }
        }

        return back()->with('success', 'បានធ្វើបច្ចុប្បន្នភាពជោគជ័យ');
    }

    /**
     * Public route for scanning QR
     */
    public function scanQR($token)
    {
        $event = Event::where('qr_token', $token)
            ->where('is_active', true)
            ->withCount('participants')
            ->firstOrFail();

        // If not logged in, redirect to external registration
        if (!auth()->check()) {
            return Inertia::render('Educational/Events/Public/ExternalRegister', [
                'event' => $event
            ]);
        }

        $user = auth()->user();

        // Check if student already participated
        $participant = EventParticipant::where('event_id', $event->id)
            ->where('user_id', $user->id)
            ->first();

        // Check Limit (Only for new participants)
        if (!$participant && $event->participant_limit && $event->participants_count >= $event->participant_limit) {
            return Inertia::render('Educational/Events/Public/Full', [
                'event' => $event
            ]);
        }

        // Show Check-in/Check-out confirmation page with Photo/GPS
        return Inertia::render('Educational/Events/Public/CheckIn', [
            'event' => $event,
            'participant' => $participant,
            'user' => $user
        ]);
    }

    public function processCheckIn(Request $request, $token)
    {
        $event = Event::where('qr_token', $token)->firstOrFail();
        $user = auth()->user();

        // Handle Photo Upload
        $photoPath = null;
        if ($request->photo) {
            $image = $request->photo; // Base64
            $image = str_replace('data:image/png;base64,', '', $image);
            $image = str_replace('data:image/jpeg;base64,', '', $image);
            $image = str_replace(' ', '+', $image);
            $imageName = 'Educational/Events/attendance/' . Str::random(10) . '.png';
            \Storage::disk('public')->put($imageName, base64_decode($image));
            $photoPath = $imageName;
        }

        $participant = EventParticipant::where('event_id', $event->id)
            ->where('user_id', $user->id)
            ->first();

        if (!$participant) {
            $participant = EventParticipant::create([
                'event_id' => $event->id,
                'user_id' => $user->id,
                'type' => 'student',
                'status' => 'checked_in'
            ]);

            EventAttendance::create([
                'participant_id' => $participant->id,
                'check_in_time' => now(),
                'latitude' => $request->latitude,
                'longitude' => $request->longitude,
                'check_in_photo' => $photoPath
            ]);

            return Inertia::render('Educational/Events/Public/Success', [
                'message' => 'បានចូលរួម (Check-in) ជោគជ័យ',
                'event' => $event
            ]);
        } else {
            if ($participant->status === 'checked_in') {
                $participant->update(['status' => 'checked_out']);
                $participant->attendance()->update(['check_out_time' => now()]);

                return Inertia::render('Educational/Events/Public/Success', [
                    'message' => 'បានចាកចេញ (Check-out) ជោគជ័យ',
                    'event' => $event
                ]);
            }
        }

        return back();
    }

    public function registerExternal(Request $request, $token)
    {
        $event = Event::where('qr_token', $token)->withCount('participants')->firstOrFail();

        // Check Limit
        if ($event->participant_limit && $event->participants_count >= $event->participant_limit) {
            return Inertia::render('Educational/Events/Public/Full', [
                'event' => $event
            ]);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string',
        ]);

        // Handle Photo Upload
        $photoPath = null;
        if ($request->photo) {
            $image = $request->photo; // Base64
            $image = str_replace('data:image/png;base64,', '', $image);
            $image = str_replace('data:image/jpeg;base64,', '', $image);
            $image = str_replace(' ', '+', $image);
            $imageName = 'Educational/Events/attendance/' . Str::random(10) . '.png';
            \Storage::disk('public')->put($imageName, base64_decode($image));
            $photoPath = $imageName;
        }

        $participant = EventParticipant::create([
            'event_id' => $event->id,
            'name' => $request->name,
            'gender' => $request->gender,
            'phone' => $request->phone,
            'organization' => $request->organization,
            'type' => 'external',
            'status' => 'checked_in'
        ]);

        EventAttendance::create([
            'participant_id' => $participant->id,
            'check_in_time' => now(),
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'check_in_photo' => $photoPath
        ]);

        return Inertia::render('Educational/Events/Public/Success', [
            'message' => 'ចុះឈ្មោះ និងចូលរួមជោគជ័យ',
            'event' => $event
        ]);
    }

    public function destroy(Event $event)
    {
        $event->delete();
        return back()->with('success', 'បានលុបជោគជ័យ');
    }
}
