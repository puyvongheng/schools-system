<?php

namespace App\Models\Educational;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Announcement extends Model
{
    use HasFactory;

    protected $table = 'announcements';

    /**
     * Mass assignable fields
     */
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

    /**
     * Scope: global announcements
     */
    public function scopeGlobal($query)
    {
        return $query->where('type', 'global');
    }

    /**
     * Scope: group announcements
     */
    public function scopeGroup($query)
    {
        return $query->where('type', 'group');
    }
}
