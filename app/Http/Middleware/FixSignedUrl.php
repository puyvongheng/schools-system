<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class FixSignedUrl
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $originalUrl = $request->fullUrl();
        $fixed = false;

        // Collect all query parameters from Laravel and PHP superglobal
        $allParams = array_merge($_GET, $request->query->all());

        foreach ($allParams as $key => $value) {
            // Check for variations of 'signature'
            if (str_contains($key, 'signature') && $key !== 'signature') {
                $request->query->set('signature', $value);
                $request->query->remove($key);
                $request->merge(['signature' => $value]);
                $_GET['signature'] = $value;
                unset($_GET[$key]);
                $fixed = true;
            }

            // Check for variations of 'expires'
            if (str_contains($key, 'expires') && $key !== 'expires') {
                $request->query->set('expires', $value);
                $request->query->remove($key);
                $request->merge(['expires' => $value]);
                $_GET['expires'] = $value;
                unset($_GET[$key]);
                $fixed = true;
            }
        }
        
        if ($fixed) {
            $url = $request->url();
            $query = $request->query->all();
            
            // Ensure parameters are in the order Laravel expects (expires first, then others, then signature)
            // though Laravel is flexible, a clean redirect is best.
            $queryString = http_build_query($query);
            $finalUrl = $url . '?' . $queryString;
            
            \Log::info("Redirecting corrupted Signed URL to: " . $finalUrl);
            return redirect($finalUrl);
        }

        return $next($request);
    }
}
