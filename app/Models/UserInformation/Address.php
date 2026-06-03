<?php

namespace App\Models\UserInformation;

use App\Models\Educational\Student\Student;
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

        // ស្វែងរកថា តើអាសយដ្ឋាននេះជារបស់ Student ណា ម្នាក់
        // ឧបមាថា Address ភ្ជាប់ជាមួយ UserInformation តាមរយៈទម្រង់ណាមួយ
        // បើបងមានសរសេរ Relationship អាចទាញ log_name = 'student' ដូចគ្នាបាន។

        return LogOptions::defaults()
            ->logOnly(['address_line1', 'village', 'commune', 'district', 'province'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('student') // កំណត់ឱ្យចូល 'student' តែម្តងដើម្បីងាយស្រួលទាញបង្ហាញ
            ->setDescriptionForEvent(fn (string $eventName) => 'student_updated|{"name":"បានកែប្រែអាសយដ្ឋាន"}');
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
