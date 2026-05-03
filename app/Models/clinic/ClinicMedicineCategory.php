<?php

namespace App\Models\clinic;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ClinicMedicineCategory extends Model
{
    use HasFactory;

    protected $table = 'clinic_medicine_categories';

    protected $fillable = ['name', 'slug'];

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            $model->slug = $model->slug ?: Str::slug($model->name);
        });
    }

    public function inventory()
    {
        return $this->hasMany(ClinicInventory::class, 'category_id');
    }
}
