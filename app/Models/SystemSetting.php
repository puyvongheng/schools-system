<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Contact;
use App\Models\Address;

class SystemSetting extends Model
{
    use HasFactory;

    // Table name (optional if it matches Laravel convention)
    protected $table = 'system_settings';

    // Fillable fields for mass assignment
    protected $fillable = [
        'site_name',
        'favicon',
        'logo',
        'description',

        'key',
        'value',
    ];
    // Cast value automatically
    protected $casts = [
        'value' => 'string',
    ];


    public static function get($key, $default = null)
    {
        $setting = static::where('key', $key)->first();
        return $setting ? $setting->value : $default;
    }

    public static function set($key, $value)
    {
        return static::updateOrCreate(
            ['key' => $key],
            ['value' => (string)$value]
        );
    }

    // Optional: if you want to cast any fields
    // protected $casts = [
    //     'some_field' => 'array',
    // ];


    // One system setting has many contacts
    public function contacts()
    {
        return $this->hasMany(Contact::class);
    }

    // One system setting has many addresses
    public function addresses()
    {
        return $this->hasMany(Address::class);
    }
}
