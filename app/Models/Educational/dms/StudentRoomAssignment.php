<?php

namespace App\Models\Educational\dms;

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
        'academic_year_id',
        'admin_fee',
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

    public function academicYear()
    {
        return $this->belongsTo(\App\Models\Educational\Calendar\AcademicYear::class, 'academic_year_id');
    }

    public function payments()
    {
        return $this->hasMany(\App\Models\Educational\Student\StudentPayment::class, 'dms_student_room_assignment_id');
    }
}
