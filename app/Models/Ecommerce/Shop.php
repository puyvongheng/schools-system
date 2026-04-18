<?php

namespace App\Models\Ecommerce;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Ecommerce\Products\Product;


class Shop extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'slug',
        'description',
        'logo',
        'banner',
        'status',
        'shop_type'
    ];

    protected $casts = [
        'user_id' => 'integer',
        'name' => 'string',
        'slug' => 'string',
        'description' => 'string',
        'logo' => 'string',
        'banner' => 'string',
        'status' => 'string',
        'shop_type' => 'string',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * If user_id is null, it's a System Store
     */
    public function isSystemStore()
    {
        return is_null($this->user_id);
    }

    public function isMall()
    {
        return $this->shop_type === 'mall';
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function followers()
    {
        return $this->belongsToMany(\App\Models\User::class, 'shop_followers');
    }

    public function isFollowedBy($user)
    {
        if (!$user) return false;
        return $this->followers()->where('user_id', $user->id)->exists();
    }

    public function employees()
    {
        return $this->hasMany(Employee::class);
    }
}
