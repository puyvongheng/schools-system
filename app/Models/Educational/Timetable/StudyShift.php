<?php

namespace App\Models\Educational\Timetable;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class StudyShift extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'start_time',
        'end_time',
        'is_weekend',
    ];

    protected $casts = [
        'name' => 'string',
        'start_time' => 'string',
        'end_time' => 'string',
        'is_weekend' => 'boolean',
    ];

    public function enrollments()
    {
        return $this->hasMany(StudentEnrollment::class, 'shift_id');
    }
}
