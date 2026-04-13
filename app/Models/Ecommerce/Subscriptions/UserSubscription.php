<?php

namespace App\Models\Ecommerce\Subscriptions;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\User;

class UserSubscription extends Model
{
    use HasFactory;

    protected $table = 'user_subscriptions';
    protected $fillable = [
        'user_id',
        'plan_id',
        'license_key',
        'starts_at',
        'expires_at',
        'status',
        'billing_cycle',
        'paid_amount',
        'payment_method',
        'transaction_ref',
        'meta',
        'auto_renew'
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
        'meta' => 'array',
        'auto_renew' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function plan()
    {
        return $this->belongsTo(SubscriptionPlan::class, 'plan_id')->with('service');
    }

    public function history()
    {
        return $this->hasMany(SubscriptionHistory::class, 'subscription_id')->latest();
    }

    public function isActive(): bool
    {
        return $this->status === 'active' && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    public function daysLeft(): int
    {
        if (!$this->expires_at)
            return 9999;
        return max(0, now()->diffInDays($this->expires_at, false));
    }
}
