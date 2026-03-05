<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Ecommerce\Subscriptions\UserSubscription;

class CheckSubscriptionFeature
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  string  $featureCode
     * @return mixed
     */
    public function handle(Request $request, Closure $next, string $featureCode)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();
        
        // Admin always has access (optional, depends on your business logic)
        // if ($user->hasRole('SuperAdmin')) return $next($request);

        // Check if user has an active subscription for a service that matches the featureCode
        $hasActive = UserSubscription::where('user_id', $user->id)
            ->where('status', 'active')
            ->where(function($q) {
                $q->whereNull('expires_at')
                  ->orWhere('expires_at', '>', now());
            })
            ->whereHas('plan.service', function($q) use ($featureCode) {
                $q->where('service_code', $featureCode);
            })
            ->exists();

        if (!$hasActive) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => "This feature ($featureCode) requires an active subscription.",
                    'subscription_required' => true
                ], 403);
            }
            
            return redirect()->route('subscription.pricing')->with('error', "Your current plan does not include the $featureCode feature. Please upgrade.");
        }

        return $next($request);
    }
}
