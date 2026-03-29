<?php

namespace App\Models\Educational\Timetable;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class StudyShift extends Model
{
    protected static function booted()
    {
        static::saved(fn() => Cache::forget('shifts_list'));
        static::deleted(fn() => Cache::forget('shifts_list'));
    }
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
