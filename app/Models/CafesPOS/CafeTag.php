<?php

namespace App\Models\CafesPOS;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CafeTag extends Model
{
    use HasFactory;

    protected $table = 'cafes_pos_tags';

    protected $fillable = ['name', 'slug', 'color'];

    public function products()
    {
        return $this->belongsToMany(CafeProduct::class, 'cafes_pos_product_tag', 'tag_id', 'product_id');
    }
}
