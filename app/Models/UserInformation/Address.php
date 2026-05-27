<?php
namespace App\Models\UserInformation;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\UserInformation\cambodia_geography\Province;
use App\Models\UserInformation\cambodia_geography\District;
use App\Models\UserInformation\cambodia_geography\Commune;
use App\Models\UserInformation\cambodia_geography\Village;
class Address extends Model
{
    use HasFactory;
    protected $fillable = [
        'name',
        'address_line1',
        'village',
        'commune',
        'district',
        'province',
        'city',
    ];

    protected $casts = [
        'name' => 'string',
        'address_line1' => 'string',
        'village' => 'string',
        'commune' => 'string',
        'district' => 'string',
        'province' => 'string',
        'city' => 'string',
    ];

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
