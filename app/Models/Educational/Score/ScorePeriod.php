<?php

namespace App\Models\Educational\Score;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Educational\Calendar\AcademicYear;

class ScorePeriod extends Model
{
    use HasFactory;

    protected $table = 'score_periods';

    protected $fillable = [
        'name',
        'type',
        'start_date',
        'end_date',
        'academic_year_id',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function scores()
    {
        return $this->hasMany(Score::class);
    }
}
