<?php
namespace App\Models;
use App\Models\Ecommerce\Payment;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
class PaymentMethod extends Model
{
    use HasFactory;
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
