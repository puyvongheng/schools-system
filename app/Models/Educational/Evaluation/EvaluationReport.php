<?php

namespace App\Models\Educational\Evaluation;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class EvaluationReport extends Model
{
    use HasFactory;
    protected $table = 'evaluation_reports';
    protected $fillable = [
        'user_id',
        'title',
        'description',
        'category',
        'priority',
        'status',
        'hashed_user_token',
        'resolution_note',
    ];
    protected $casts = [
        'user_id' => 'integer',
        'title' => 'string',
        'description' => 'string',
        'category' => 'string',
        'priority' => 'string',
        'status' => 'string',
        'hashed_user_token' => 'string',
        'resolution_note' => 'string'
    ];

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    public static function createWithSpamCheck(array $attributes = [])
    {
        $userId = auth()->id();
        $token = static::generateHashedToken($userId);

        $attributes['hashed_user_token'] = $token;

        if ($userId) {
            // ឆែកមើលថាតើគាត់មានរបាយការណ៍ដែលកំពុង 'pending' ឬអត់ (តាមរយៈ Hash Token)
            $hasPending = static::where('hashed_user_token', $token)
                ->where('status', 'pending')
                ->exists();

            if ($hasPending) {
                throw new \Exception("អ្នកមិនអាចផ្ញើរបាយការណ៍ថ្មីបានទេ ដោយសាររបាយការណ៍មុនរបស់អ្នកមិនទាន់ត្រូវបានទទួលនៅឡើយ។ (You have a pending report)");
            }
        }
        // ប្រសិនបើជ្រើសរើស Encrypted ត្រូវលុប user_id ចេញដើម្បីរក្សាសម្ងាត់
        if (!empty($attributes['is_encrypted'])) {
            $attributes['user_id'] = null;
        }

        return static::query()->create($attributes);
    }

    public static function generateHashedToken($userId)
    {
        if (!$userId)
            return null;
        $salt = config('app.key');
        return hash('sha256', $userId . $salt . 'report_v1');
    }
}
