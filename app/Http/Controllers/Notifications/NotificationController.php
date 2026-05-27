<?php

namespace App\Http\Controllers\Notifications;

use App\Http\Controllers\Controller;
use App\Models\Notification\{Notification, UserNotification};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth,Cache,Log};
class NotificationController extends Controller
{
    /** Cache TTL in seconds (5 minutes). */
    private const CACHE_TTL = 300;

    // ─── Helpers ─────────────────────────────────────────────────────────────

    /**
     * Forget the cached notification list for the given (or current) user.
     */
    private function forgetCache(int $userId = null): void
    {
        Cache::forget(Notification::cacheKey($userId ?? Auth::id()));
    }

    // ─── API Endpoints ────────────────────────────────────────────────────────

    /**
     * GET /api/notifications
     * Returns the latest 10 notifications for the authenticated user.
     * Result is cached for CACHE_TTL seconds per user.
     */
    public function index()
    {
        try {
            $userId   = Auth::id();
            $cacheKey = Notification::cacheKey($userId);

            $items = Cache::remember($cacheKey, self::CACHE_TTL, function () use ($userId) {
                return UserNotification::with('notification')
                    ->has('notification')
                    ->where('user_id', $userId)
                    ->latest()
                    ->take(10)
                    ->get()
                    ->map(function ($n) {
                        $notif = $n->notification;
                        return [
                            'id'         => $n->id,
                            'read_at'    => $n->is_read ? $n->updated_at : null,
                            'created_at' => $n->created_at,
                            'payload'    => [
                                'title'    => $notif->title,
                                'message'  => $notif->message,
                                'url'      => $notif->url,
                            ],
                        ];
                    });
            });

            return response()->json($items);
        } catch (\Exception $e) {
            Log::error('❌ NotificationController@index failed', [
                'user'  => Auth::id(),
                'error' => $e->getMessage(),
                'line'  => $e->getLine(),
                'file'  => $e->getFile(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to load notifications',
            ], 500);
        }
    }

    /**
     * PUT /api/notifications/{id}/read
     */
    public function markRead($id)
    {
        try {
            UserNotification::where('id', $id)
                ->where('user_id', Auth::id())
                ->update(['is_read' => true]);

            $this->forgetCache();

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            Log::error('❌ NotificationController@markRead failed', [
                'id'    => $id,
                'user'  => Auth::id(),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to mark as read',
            ], 500);
        }
    }

    /**
     * POST /api/notifications/mark-all-read
     */
    public function markAllRead()
    {
        try {
            UserNotification::where('user_id', Auth::id())
                ->update(['is_read' => true]);

            $this->forgetCache();

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            Log::error('❌ NotificationController@markAllRead failed', [
                'user'  => Auth::id(),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to mark all as read',
            ], 500);
        }
    }

    /**
     * DELETE /api/notifications/{id}
     */
    public function destroy($id)
    {
        try {
            UserNotification::where('id', $id)
                ->where('user_id', Auth::id())
                ->delete();

            $this->forgetCache();

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            Log::error('❌ NotificationController@destroy failed', [
                'id'    => $id,
                'user'  => Auth::id(),
                'error' => $e->getMessage(),
                'line'  => $e->getLine(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to delete notification',
            ], 500);
        }
    }

    /**
     * GET /api/notifications/{id}
     * Shows a single notification and auto-marks it as read.
     */
    public function show($id)
    {
        try {
            $item = UserNotification::with('notification')
                ->has('notification')
                ->where('id', $id)
                ->where('user_id', Auth::id())
                ->firstOrFail();

            // Auto mark as read + bust cache
            if (!$item->is_read) {
                $item->update(['is_read' => true]);
                $this->forgetCache();
            }

            return response()->json([
                'id'      => $item->id,
                'read_at' => $item->is_read,
                'time'    => $item->created_at->format('Y-m-d H:i'),
                'payload' => [
                    'title'    => $item->notification->title,
                    'message'  => $item->notification->message,
                    'url'      => $item->notification->url,
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('❌ Notification show error', [
                'id'    => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Notification not found',
            ], 404);
        }
    }

    // ─── Inertia Pages ────────────────────────────────────────────────────────

    /**
     * GET /notifications  (Inertia page with filters & pagination)
     */
    public function pageIndex(Request $request)
    {
        $user = Auth::user();
        $userId = $user->id;

        $getItems = function() use ($request, $userId) {
            $query = UserNotification::with('notification')
                ->has('notification')
                ->where('user_id', $userId);

            // 🔍 Full-text search
            if ($request->filled('search')) {
                $s = $request->search;
                $query->whereHas('notification', function ($q) use ($s) {
                    $q->where('title', 'LIKE', "%$s%")
                        ->orWhere('message', 'LIKE', "%$s%");
                });
            }

            // 🔍 Expiry date filter
            if ($request->filled('expires_before')) {
                $query->whereHas(
                    'notification',
                    fn ($q) => $q->where('expires_at', '<=', $request->expires_before)
                );
            }

            // 🔍 Read / Unread filter
            if ($request->filled('status')) {
                $query->when($request->status === 'unread', fn ($x) => $x->where('is_read', false));
                $query->when($request->status === 'read',   fn ($x) => $x->where('is_read', true));
            }

            return $query->orderByDesc('created_at')->paginate(15);
        };

        return inertia('Notification/Index', [
            'items'   => Inertia::defer($getItems),
            'filters' => $request->only(['search', 'status', 'expires_before']),
            'settings' => [
                'notify_telegram' => $user->notify_telegram,
                'notify_email' => $user->notify_email,
                'notify_system' => $user->notify_system,
                'notify_login_email' => $user->notify_login_email,
                'notify_login_telegram' => $user->notify_login_telegram,
                'notify_login_system' => $user->notify_login_system,
            ]
        ]);
    }

    /**
     * POST /api/notifications/settings
     */
    public function updateSettings(Request $request)
    {
        $request->validate([
            'notify_telegram' => 'required|boolean',
            'notify_email' => 'required|boolean',
            'notify_system' => 'required|boolean',
            'notify_login_email' => 'required|boolean',
            'notify_login_telegram' => 'required|boolean',
            'notify_login_system' => 'required|boolean',
        ]);

        $user = Auth::user();
        $user->update([
            'notify_telegram' => $request->notify_telegram,
            'notify_email' => $request->notify_email,
            'notify_system' => $request->notify_system,
            'notify_login_email' => $request->notify_login_email,
            'notify_login_telegram' => $request->notify_login_telegram,
            'notify_login_system' => $request->notify_login_system,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Notification settings updated successfully'
        ]);
    }

    /**
     * Store the Push Subscription.
     */
    public function updateSubscription(Request $request)
    {
        $this->validate($request, [
            'endpoint'    => 'required',
            'keys.auth'   => 'required',
            'keys.p256dh' => 'required'
        ]);

        $request->user()->updatePushSubscription(
            $request->endpoint,
            $request->keys['p256dh'],
            $request->keys['auth']
        );

        return response()->json([
            'success' => true,
            'message' => 'Push subscription updated successfully'
        ]);
    }

    /**
     * Get the VAPID public key.
     */
    public function vapidPublicKey()
    {
        return response()->json([
            'publicKey' => config('webpush.vapid.public_key')
        ]);
    }
}
