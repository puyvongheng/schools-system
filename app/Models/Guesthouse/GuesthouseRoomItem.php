<?php

namespace App\Models\Guesthouse;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GuesthouseRoomItem extends Model
{
    use HasFactory;

    protected $table = 'guesthouse_room_items';

    protected $fillable = [
        'room_id',
        'name',
        'description',
        'image_path',
        'quantity',
        'condition',
    ];

    protected $appends = ['image_url'];

    public function room()
    {
        return $this->belongsTo(GuesthouseRoom::class, 'room_id');
    }

    /**
     * Return the public URL of the item image (or null if no image).
     */
    public function getImageUrlAttribute(): ?string
    {
        if (!$this->image_path)
            return null;
        return asset('storage/' . $this->image_path);
    }
}
