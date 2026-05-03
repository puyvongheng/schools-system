<?php

namespace App\Models\CafesPOS;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CafeTable extends Model
{
    use HasFactory;

    protected $table = 'cafes_pos_tables';

    protected $fillable = ['table_number', 'capacity', 'status'];

    public function orders()
    {
        return $this->hasMany(CafeOrder::class, 'table_id');
    }

    public function activeOrder()
    {
        return $this->hasOne(CafeOrder::class, 'table_id')->whereIn('status', ['pending', 'preparing', 'served']);
    }
}
