<?php

namespace App\Models\Educational;

use App\Models\Educational\Semester;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

use Illuminate\Support\Facades\Cache;
use DateTimeInterface;



class AcademicYear extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'generations',
        'start_date',
        'end_date',
        'status', // ✅ add this

    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'status'     => 'boolean', // ✅ important

    ];


    public static function currentYear()
    {
        return self::where('start_date', '<=', now())->where('end_date', '>=', now())->first();
    }


    public function semesters()
    {
        return $this->hasMany(Semester::class);
    }

    public function lastSemester()
    {
        return $this->hasOne(Semester::class)
            ->orderByRaw('end_date IS NULL, end_date DESC, id DESC');
    }



    protected static function booted()
    {
        static::saved(function ($academicYear) {
            self::clearCache($academicYear->id);
        });
        static::deleted(function ($academicYear) {
            self::clearCache($academicYear->id);
        });
    }

    public static function clearCache(int $id): void
    {
        Cache::forget("academic_year_{$id}");
    }
}
