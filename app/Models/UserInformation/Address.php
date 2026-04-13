<?php
namespace App\Models\UserInformation;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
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
        'country',
    ];

    protected $casts = [
        'name' => 'string',
        'address_line1' => 'string',
        'village' => 'string',
        'commune' => 'string',
        'district' => 'string',
        'province' => 'string',
        'city' => 'string',
        'country' => 'string',
    ];
}
