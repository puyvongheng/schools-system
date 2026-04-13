<?php
namespace App\Models\Payment;
use App\Models\Ecommerce\Orders\Payment;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;
use Illuminate\Support\Facades\Cache;

class PaymentMethod extends Model
{
    use HasFactory, LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'icon', 'slug', 'description', 'status'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('payment_method')
            ->setDescriptionForEvent(fn(string $eventName) => match ($eventName) {
                'created'  => "Payment method \"{$this->name}\" was created.",
                'updated'  => "Payment method \"{$this->name}\" was updated.",
                'deleted'  => "Payment method \"{$this->name}\" was deleted.",
                default    => "Payment method \"{$this->name}\" triggered {$eventName}.",
            });
    }
    protected $fillable = [
        'name',
        'icon',
        'slug',
        'description',
        'status',
    ];
    protected $casts = [
        'name' => 'string',
        'icon' => 'string',
        'slug' => 'string',
        'description' => 'string',
        'status' => 'boolean'
   
    ];

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }



        // Get active payment methods (cached forever)
    public static function cachedActive()
    {
        return Cache::rememberForever('payment_methods_active', function () {
            return self::where('status', true)->get();
        });
    }

    
     /**
     * =========================
     * Cache Invalidation
     * =========================
     */

     
   protected static function booted()
    {
        static::saved(fn () => self::clearCache());
        static::deleted(fn () => self::clearCache());
    }

    protected static function clearCache()
    {
        if (Cache::has('payment_methods_active')) {
            Cache::forget('payment_methods_active');
        }
    }

}
