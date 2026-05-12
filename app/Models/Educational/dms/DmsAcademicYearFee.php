<?php

namespace App\Models\Educational\dms;

use App\Models\Educational\Calendar\AcademicYear;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DmsAcademicYearFee extends Model
{
    use HasFactory;

    protected $table = 'dms_academic_year_fees';

    protected $fillable = [
        'academic_year_id',
        'fee_name',
        'amount',
    ];

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }
}
