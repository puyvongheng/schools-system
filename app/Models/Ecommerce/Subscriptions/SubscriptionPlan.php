<?php

namespace App\Models\Ecommerce\Subscriptions;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SubscriptionPlan extends Model
{
    use HasFactory;

    protected $table = 'subscription_plans';
    protected $fillable = [
        'service_id', 'plan_name', 'plan_code',
        'price', 'price_yearly', 'billing_cycle',
        'features', 'max_users', 'storage_mb',
        'is_active', 'is_popular', 'sort_order'
    ];

    protected $casts = [
        'features'   => 'array',
        'is_active'  => 'boolean',
        'is_popular' => 'boolean',
        'price'      => 'float',
        'price_yearly' => 'float',
    ];

    public function service()
    {
        return $this->belongsTo(SubscriptionService::class, 'service_id');
    }

    public function subscriptions()
    {
        return $this->hasMany(UserSubscription::class, 'plan_id');
    }
}
