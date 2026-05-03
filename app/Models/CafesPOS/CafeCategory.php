<?php

namespace App\Models\CafesPOS;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CafeCategory extends Model
{
    use HasFactory;

    protected $table = 'cafes_pos_categories';

    protected $fillable = ['name', 'slug', 'icon', 'is_active'];

    public function products()
    {
        return $this->hasMany(CafeProduct::class, 'category_id');
    }
}
