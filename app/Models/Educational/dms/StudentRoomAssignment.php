<?php

namespace App\Models\Educational\Dms;

use App\Models\Educational\Student\Student;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentRoomAssignment extends Model
{
    use HasFactory;

    protected $table = 'dms_student_room_assignments';

    protected $fillable = [
        'student_id',
        'bed_id',
        'assigned_at',
        'check_out_at',
    ];

    public function student()
    {
        return $this->belongsTo(\App\Models\Educational\Student\Student::class, 'student_id');
    }

    public function bed()
    {
        return $this->belongsTo(Bed::class, 'bed_id');
    }
}
