<?php

namespace App\Models\Educational\Teacher;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TeacherLeaveApproval extends Model
{
    use HasFactory;

    protected $table = 'teacher_leave_approvals';

    protected $fillable = [
        'leave_request_id',
        'approver_id',
        'status',
        'comment',
        'is_final',
    ];

    public function leaveRequest()
    {
        return $this->belongsTo(TeacherLeaveRequest::class, 'leave_request_id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approver_id');
    }
}
