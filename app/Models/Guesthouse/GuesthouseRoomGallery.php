<?php

namespace App\Models\Guesthouse;

use Illuminate\Database\Eloquent\Model;

class GuesthouseRoomGallery extends Model
{
    protected $table = 'guesthouse_room_gallery';

    protected $fillable = ['room_id', 'image_path', 'caption', 'sort_order'];

    protected $appends = ['image_url'];

    public function room()
    {
        return $this->belongsTo(GuesthouseRoom::class, 'room_id');
    }

    public function getImageUrlAttribute(): string
    {
        return asset('storage/' . $this->image_path);
    }
}
