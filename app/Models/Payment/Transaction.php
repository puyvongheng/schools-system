<?php
namespace App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'payment_method_id',  

        'amount',
        'type',
        'status',
        'notes',
        'source',        
        'reference',     
        'hash',        

    ];

    protected $casts = [
        'user_id' => 'integer',
        'payment_method_id' => 'integer',
        'amount' => 'decimal:2',
        'type' => 'string',
        'status' => 'string',
        'notes' => 'string',
        'source' => 'string',
        'reference' => 'string',
        'hash' => 'string',
    ];


 
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function paymentMethod()
    {
        return $this->belongsTo(PaymentMethod::class);
    }
}

// ALTER TABLE `transactions`
// ADD COLUMN `source` ENUM('topup','transfer','payment','refund','system') NOT NULL DEFAULT 'system'
// AFTER `type`;

// ALTER TABLE `transactions`
// ADD COLUMN `reference` VARCHAR(255) NULL AFTER `status`;

// ALTER TABLE `transactions`
// ADD COLUMN `hash` VARCHAR(255) NULL AFTER `reference`;
