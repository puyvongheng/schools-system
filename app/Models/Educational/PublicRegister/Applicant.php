<?php

namespace App\Models\Educational\PublicRegister;

use App\Models\Educational\Curriculum\Curriculum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;




class Applicant extends Model
{
    use HasFactory, LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'first_name', 
                'last_name', 
                'status', 
                'major_degree_level_id', 
                'phone'
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('applicant')
            ->setDescriptionForEvent(function (string $eventName) {
                return "applicant_{$eventName}|{\"name\":\"{$this->first_name} {$this->last_name}\", \"app_no\":\"{$this->app_no}\"}";
            });
    }

    protected $table = 'applicants';

    protected $fillable = [
        'user_id',
        'app_no',
        'first_name',
        'last_name',
        'latin_first_name',
        'latin_last_name',
        'job',
        'note',

        'gender',
        'dob',
        'major_degree_level_id',
        'phone',
        'shift_id',
        'year_level',
        'photo',
        'status',
    ];

    protected $appends = [
        'full_name',
        'full_latin_name',
    ];


    public function getFullNameAttribute()
    {
        return trim("{$this->first_name} {$this->last_name}");
    }

    public function getFullLatinNameAttribute()
    {
        $first = $this->latin_first_name ?? '';
        $last = $this->latin_last_name ?? '';

        return mb_strtoupper(trim("$first $last"), 'UTF-8');
    }


    public function curriculum()
    {
        return $this->belongsTo(
            Curriculum::class,
            'curriculum_id'
        );
    }

    // Relation ទៅ AcademicYear តាម Curriculum
    public function academicYear()
    {
        // ✅ ត្រូវ return relation instance, not a value
        return $this->curriculum()->with('academicYear');
    }

    // Relationships
    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    public function majorDegreeLevel()
    {
        return $this->belongsTo(\App\Models\Educational\Structure\MajorDegreeLevel::class, 'major_degree_level_id');
    }

    public function shift()
    {
        return $this->belongsTo(\App\Models\Educational\Timetable\StudyShift::class, 'shift_id');
    }



    public function details()
    {
        return $this->hasOne(ApplicantDetail::class, 'applicant_id');
    }
    public function payments()
    {
        return $this->hasMany(ApplicantPayment::class);
    }


    public function payment()
    {
        return $this->hasOne(ApplicantPayment::class)->latestOfMany();
    }
}
