<?php

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;
use Spatie\Activitylog\Models\Activity;

class ActivityLogController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:system.monitor.view'),
        ];
    }

    public function index(Request $request)
    {
        $query = Activity::with('causer','subject');

        // Filter by user email (causer or subject)
        if ($request->filled('email')) {
            $email = $request->email;
            $query->where(function ($q) use ($email) {
                $q->whereHasMorph('causer', [\App\Models\User::class], function ($sq) use ($email) {
                    $sq->where('email', 'like', "%{$email}%");
                })->orWhereHasMorph('subject', [\App\Models\User::class], function ($sq) use ($email) {
                    $sq->where('email', 'like', "%{$email}%");
                });
            });
        }

        // Filter by Action (Event)
        if ($request->filled('event')) {
            $query->where('event', $request->event);
        }

        // Filter by Date
        if ($request->filled('date_range')) {
            $range = $request->date_range; // Expected format: [start, end]
            if (is_array($range) && count($range) === 2) {
                $query->whereBetween('created_at', [$range[0], $range[1]]);
            }
        }

        // Filter by Causer Type
        if ($request->filled('causer_type')) {
            $query->where('causer_type', 'like', "%{$request->causer_type}%");
        }

        // Filter by Subject Type
        if ($request->filled('subject_type')) {
            $query->where('subject_type', 'like', "%{$request->subject_type}%");
        }

        // Filter by Log Name
        if ($request->filled('log_name')) {
            $query->where('log_name', $request->log_name);
        }

        // Sorting
        $query->latest();

        $activities = $query->paginate(20)->withQueryString()->through(function ($a) {

            return [
                'id' => $a->id,
                'log_name' => $a->log_name,
                'description' => $a->description,
                'subject_type' => class_basename($a->subject_type),
                'subject_id' => $a->subject->id ?? null,

                'subject_name' => $a->subject ? ($a->subject->userInformation?->full_name ?? $a->subject->name) : 'System',
                'subject_avatar' => $a->subject?->userInformation?->avatar,
                'subject_email' => $a->subject?->email,
                

                'causer_id' => $a->causer_id,
                'causer_type' => class_basename($a->causer_type),
                'causer_name' => $a->causer ? ($a->causer->userInformation?->full_name ?? $a->causer->name) : 'System',
                'causer_avatar' => $a->causer?->userInformation?->avatar,
                'causer_email' => $a->causer?->email,
                'properties' => $a->properties,
                'event' => $a->event,
                'created_at' => $a->created_at->format('Y-m-d H:i:s'),
            ];
        });

        // Get unique log names and events for filter options
        $logNames = Activity::select('log_name')->distinct()->pluck('log_name');
        $events = Activity::select('event')->whereNotNull('event')->distinct()->pluck('event');

        return Inertia::render('System/ActivityLog', [
            'activities' => $activities,
            'filters' => $request->all(['email', 'event', 'date_range', 'causer_type', 'subject_type', 'log_name']),
            'logNames' => $logNames,
            'events' => $events,
        ]);
    }
}
