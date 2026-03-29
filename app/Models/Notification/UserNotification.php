<?php
namespace App\Models\Notification;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class UserNotification extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'notification_id',
        'is_read',
        'send_status',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'notification_id' => 'integer',
        'is_read' => 'boolean',
        'send_status' => 'boolean',
    ];

    public function notification()
    {
        return $this->belongsTo(Notification::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
