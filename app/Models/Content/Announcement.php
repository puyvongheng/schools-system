<?php

namespace App\Models\Content;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Announcement extends Model
{
    use HasFactory;

    protected $table = 'content_announcements';

    protected $fillable = [
        'title',
        'content',
        'image',
        'type',
        'publish_date',
        'is_active',
    ];

    /**
     * Cast attributes
     */
    protected $casts = [
        'title' => 'string',
        'content' => 'string',
        'image' => 'string',
        'type' => 'string',
        'publish_date' => 'date',
        'is_active' => 'boolean',
    ];

    /**
     * Scope: only active announcements
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

  
    public function scopeGlobal($query)
    {
        return $query->where('type', 'global');
    }

    public function scopeGroup($query)
    {
        return $query->where('type', 'group');
    }
}
