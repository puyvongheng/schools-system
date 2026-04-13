<?php
namespace App\Models\Educational\Teacher;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Educational\Calendar\{AcademicYear, Semester};
use App\Models\Educational\Student\Student;

class TeacherLeaveRequest extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'teacher_leave_requests';

    protected $fillable = [
        'teacher_id',
        'leave_type',
        'start_date',
        'end_date',
        'reason',
        'total_days',
        'status',
        'attachment'
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'total_days' => 'decimal:1',
    ];

    public function teacher()
    {
        return $this->belongsTo(Teacher::class);
    }

    public function approvals()
    {
        return $this->hasMany(TeacherLeaveApproval::class, 'leave_request_id');
    }
}
