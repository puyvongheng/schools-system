<?php

namespace App\Models\Educational;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudyShift extends Model
{
    use HasFactory;

    protected $fillable = [
        'name_kh',
        'name_en',
        'start_time',
        'end_time',
        'is_weekend',
    ];

    /**
     * 🧩 One Shift → Many StudentEnrollments
     * វេនសិក្សាមួយអាចមានសិស្សច្រើន (Morning, Weekend, etc.)
     */
    public function enrollments()
    {
        return $this->hasMany(StudentEnrollment::class, 'shift_id');
    }
}
