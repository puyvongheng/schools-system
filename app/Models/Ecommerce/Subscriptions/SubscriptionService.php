<?php

namespace App\Models\Ecommerce\Subscriptions;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SubscriptionService extends Model
{
    use HasFactory;

    protected $table = 'services';
    protected $fillable = [
        'service_name', 'service_code', 'description',
        'icon', 'color', 'category',
        'is_active', 'is_featured', 'sort_order'
    ];

    protected $casts = [
        'is_active'   => 'boolean',
        'is_featured' => 'boolean',
    ];

    public function plans()
    {
        return $this->hasMany(SubscriptionPlan::class, 'service_id');
    }

    public function activePlans()
    {
        return $this->plans()->where('is_active', true)->orderBy('sort_order');
    }
}
