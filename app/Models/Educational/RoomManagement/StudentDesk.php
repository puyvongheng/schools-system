<?php

namespace App\Models\Educational\RoomManagement;

use Illuminate\Database\Eloquent\Model;

class StudentDesk extends Model
{
    protected $fillable = ['student_id', 'room_item_id'];

    public function student()
    {
        return $this->belongsTo(\App\Models\Educational\Student::class);
    }

    public function roomItem()
    {
        return $this->belongsTo(RoomItem::class);
    }
}
