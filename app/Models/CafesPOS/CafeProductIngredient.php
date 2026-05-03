<?php

namespace App\Models\CafesPOS;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CafeProductIngredient extends Model
{
    use HasFactory;

    protected $table = 'cafes_pos_product_ingredients';

    protected $fillable = ['product_id', 'ingredient_id', 'amount', 'unit'];

    public function product()
    {
        return $this->belongsTo(CafeProduct::class, 'product_id');
    }

    public function ingredient()
    {
        return $this->belongsTo(CafeProduct::class, 'ingredient_id');
    }
}
