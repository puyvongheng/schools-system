<?php

namespace App\Models\Educational\Curriculum;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Educational\Student\Student;


enum LeaderRole: string {
    case Monitor = 'monitor';
    case ViceMonitor = 'vice_monitor';
}

class CurriculumLeader extends Model
{
    use HasFactory;

    protected $table = 'curriculum_leaders';

    protected $fillable = [
        'curriculum_id',
        'student_id',
        'role',
    ];

    protected $casts = [
        'role' => LeaderRole::class,
    ];

    public function curriculum()
    {
        return $this->belongsTo(Curriculum::class);
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }
}
