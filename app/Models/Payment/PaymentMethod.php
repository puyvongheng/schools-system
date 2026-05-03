<?php
namespace App\Models\Payment;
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
                'created'  => "payment_method_created|{\"name\":\"{$this->name}\"}",
                'updated'  => "payment_method_updated|{\"name\":\"{$this->name}\"}",
                'deleted'  => "payment_method_deleted|{\"name\":\"{$this->name}\"}",
                default    => "payment_method_triggered|{\"event\":\"{$eventName}\",\"name\":\"{$this->name}\"}",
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
