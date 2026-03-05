<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SystemSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

class SystemController extends Controller
{
    // ===========================
    // GET SETTINGS
    // ===========================
    public function settings()
    {
        return response()->json(
            SystemSetting::pluck('value', 'key')
        );
    }

    // ===========================
    // UPDATE SETTING
    // ===========================
    public function updateSetting(Request $req)
    {
        $req->validate([
            'key' => 'required',
            'value' => 'required'
        ]);

        SystemSetting::set($req->key, $req->value);

        return response()->json(['success' => true]);
    }

    // ===========================
    // ACTIVE SESSION COUNT
    // ===========================
    public function activeSessions()
    {
        $count = DB::table('sessions')->count();

        return response()->json(['active_sessions' => $count]);
    }

    // ===========================
    // LIMIT ACTIVE USERS
    // ===========================
    public function checkCapacity()
    {
        $limit = SystemSetting::get('max_active_users', 200);
        $active = DB::table('sessions')->distinct('user_id')->count('user_id');

        if ($active >= $limit) {
            return response()->json(['error' => 'System at full capacity'], 429);
        }

        return true;
    }

    // ===========================
    // CLEAN IDLE SESSIONS
    // ===========================
    public function cleanIdleSessions()
    {
        $timeout = SystemSetting::get('session_timeout_minutes', 120);

        $deleted = DB::table('sessions')
            ->where('last_activity', '<', now()->subMinutes($timeout)->timestamp)
            ->delete();

        return response()->json([
            'deleted_sessions' => $deleted
        ]);
    }
    public function cleanGuestSessions()
    {
        $limit = 5000;

        // Get session IDs first
        $ids = DB::table('sessions')
            ->whereNull('user_id')
            ->orWhere('user_id', '')
            ->orWhere('user_id', 0)
            ->limit($limit)
            ->pluck('id');

        if ($ids->isEmpty()) {
            return response()->json([
                'deleted_guest_sessions' => 0
            ]);
        }

        // Now delete using IDs
        $deleted = DB::table('sessions')
            ->whereIn('id', $ids)
            ->delete();

        return response()->json([
            'deleted_guest_sessions' => $deleted
        ]);
    }


    // ===========================
    // BLOCK ABUSIVE USERS
    // ===========================
    public function checkAbuse(Request $req)
    {
        $maxAttempts = SystemSetting::get('block_after_attempts', 5);
        $blockMinutes = SystemSetting::get('block_duration_minutes', 30);

        $key = "abuse:" . $req->ip();

        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            return response()->json([
                'error' => 'Too many attempts, blocked',
                'retry_after' => RateLimiter::availableIn($key)
            ], 429);
        }

        RateLimiter::hit($key, $blockMinutes * 60);

        return true;
    }

    // ===========================
    // GLOBAL RATE LIMIT CHECK
    // ===========================
    public function checkGlobalLimit(Request $req)
    {
        $limit = SystemSetting::get('max_requests_per_minute', 60);
        $key = "global:" . $req->ip();

        if (RateLimiter::tooManyAttempts($key, $limit)) {
            return response()->json(['error' => 'Too many requests'], 429);
        }

        RateLimiter::hit($key, 60);

        return true;
    }
}
