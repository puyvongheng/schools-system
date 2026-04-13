<?php

namespace App\Models\Educational\Dms;

use App\Models\Educational\Student\Student;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CheckInOutLog extends Model
{
    use HasFactory;

    protected $table = 'dms_check_in_out_logs';

    protected $fillable = [
        'student_id',
        'bed_id',
        'check_in',
        'check_out',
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
