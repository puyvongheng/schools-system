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
}
