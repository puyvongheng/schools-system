<?php

namespace App\Models\UserInformation;

use App\Models\UserInformation\cambodia_geography\Commune;
use App\Models\UserInformation\cambodia_geography\District;
use App\Models\UserInformation\cambodia_geography\Province;
use App\Models\UserInformation\cambodia_geography\Village;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Address extends Model
{
    use HasFactory, LogsActivity; // ថែម LogsActivity ត្រង់នេះ

    protected $table = 'addresses';

    protected $fillable = [
        'address_line1',
        'village',
        'commune',
        'district',
        'province',
        'city',
    ];

    protected $casts = [
        'address_line1' => 'string',
        'village' => 'string',
        'commune' => 'string',
        'district' => 'string',
        'province' => 'string',
        'city' => 'string',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        $logName = 'address';

        $userInfo = $this->userInformationCurrent ?? $this->userInformationBirth;

        if ($userInfo?->teacher) {
            $logName = 'teacher';
        } elseif ($userInfo?->student) {
            $logName = 'student';
        }

        return LogOptions::defaults()
            ->logOnly(['address_line1', 'village', 'commune', 'district', 'province'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName($logName)
            ->setDescriptionForEvent(fn (string $eventName) => 'student_updated|{"name":"បានកែប្រែអាសយដ្ឋាន"}');
    }

    public function userInformationCurrent()
    {
        return $this->hasOne(
            UserInformation::class,
            'current_address_id'
        );
    }

    public function userInformationBirth()
    {
        return $this->hasOne(
            UserInformation::class,
            'birth_address_id'
        );
    }

    public function provinceModel()
    {
        return $this->belongsTo(Province::class, 'province', 'code');
    }

    public function districtModel()
    {
        return $this->belongsTo(District::class, 'district', 'code');
    }

    public function communeModel()
    {
        return $this->belongsTo(Commune::class, 'commune', 'code');
    }

    public function villageModel()
    {
        return $this->belongsTo(Village::class, 'village', 'code');
    }
}
