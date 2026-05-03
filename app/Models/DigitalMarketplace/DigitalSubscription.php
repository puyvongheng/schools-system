<?php

namespace App\Models\DigitalMarketplace;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DigitalSubscription extends Model
{
    use HasFactory;

    protected $table = 'digital_marketplace_subscriptions';

    protected $fillable = [
        'user_id',
        'plan_name',
        'price',
        'start_date',
        'end_date',
        'status',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
