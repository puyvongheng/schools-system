<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Notification extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'message',
        'icon',
        'tags',
        'meta',
        'category',
        'priority',
        'expires_at',
        'actions',
        'type',
        'created_by',
    ];

    protected $casts = [
        'tags' => 'array',
        'meta' => 'array',
        'actions' => 'array',
        'expires_at' => 'datetime',
    ];

    public function receivers()
    {
        return $this->hasMany(UserNotification::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
