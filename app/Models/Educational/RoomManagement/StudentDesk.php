<?php

namespace App\Models\Educational\RoomManagement;

use App\Models\Educational\Student\Student;
use Illuminate\Database\Eloquent\Model;


class StudentDesk extends Model
{
    protected $fillable = ['student_id', 'room_item_id'];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function roomItem()
    {
        return $this->belongsTo(RoomItem::class);
    }
}
