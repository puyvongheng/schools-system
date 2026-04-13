<?php

namespace App\Models\Educational;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Educational\Student\Student;
use App\Models\Educational\Curriculum;

class CurriculumLeader extends Model
{
    use HasFactory;

    protected $table = 'curriculum_leaders';

    protected $fillable = [
        'curriculum_id',
        'student_id',
        'role',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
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
