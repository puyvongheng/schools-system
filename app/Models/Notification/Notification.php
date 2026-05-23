<?php
namespace App\Models\Notification;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\Cache;
class Notification extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'message',
        'url',
        'expires_at',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
    ];

    // ─── Relationships ────────────────────────────────────────────────────────

    public function receivers()
    {
        return $this->hasMany(UserNotification::class);
    }

    // ─── Cache Helpers ────────────────────────────────────────────────────────

    /**
     * Cache key for a specific user's notification list.
     */
    public static function cacheKey(int $userId): string
    {
        return "notifications_user_{$userId}";
    }

    /**
     * Clear the notification cache for ALL receivers of this notification.
     */
    public function clearCache(): void
    {
        foreach ($this->receivers()->pluck('user_id') as $userId) {
            Cache::forget(self::cacheKey($userId));
        }
    }

    // ─── Boot ─────────────────────────────────────────────────────────────────

    /**
     * Clear cache whenever notification data changes.
     */
    protected static function boot(): void
    {
        parent::boot();

        // After a notification is saved (created / updated), bust every receiver's cache
        static::saved(function (self $notification) {
            $notification->clearCache();
        });

        // After a notification is deleted, bust every receiver's cache
        static::deleted(function (self $notification) {
            $notification->clearCache();
        });
    }
}
