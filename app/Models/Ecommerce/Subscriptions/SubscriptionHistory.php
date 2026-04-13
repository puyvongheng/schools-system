<?php

namespace App\Models\Ecommerce\Subscriptions;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class SubscriptionHistory extends Model
{
    protected $table = 'subscription_history';
    protected $fillable = [
        'subscription_id',
        'user_id',
        'action',
        'note',
        'amount',
        'performed_by'
    ];

    public function subscription()
    {
        return $this->belongsTo(UserSubscription::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
