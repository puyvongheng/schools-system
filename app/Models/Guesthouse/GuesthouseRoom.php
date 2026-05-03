<?php

namespace App\Models\Guesthouse;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GuesthouseRoom extends Model
{
    use HasFactory;

    protected $fillable = [
        'room_number',
        'type',
        'hourly_price',
        'daily_price',
        'monthly_price',
        'status',
        'description',
        'sort_order',
        'pos_x',
        'pos_y',
        'bed_count',
        'amenities',
        'main_image',
    ];

    protected $appends = ['main_image_url'];

    protected $casts = [
        'amenities' => 'array',
    ];

    public function bookings()
    {
        return $this->hasMany(GuesthouseBooking::class, 'room_id');
    }

    public function statusLogs()
    {
        return $this->hasMany(GuesthouseRoomStatusLog::class, 'room_id');
    }

    /** Public URL for the room's main cover image */
    public function getMainImageUrlAttribute(): ?string
    {
        if (!$this->main_image)
            return null;
        return asset('storage/' . $this->main_image);
    }

    /** Gallery (multiple images) */
    public function gallery()
    {
        return $this->hasMany(GuesthouseRoomGallery::class, 'room_id')->orderBy('sort_order');
    }

    /** Free / included items stored in the dedicated room_items table */
    public function items()
    {
        return $this->hasMany(GuesthouseRoomItem::class, 'room_id');
    }
}
