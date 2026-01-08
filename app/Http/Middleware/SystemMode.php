<?php

namespace App\Http\Middleware;

use Closure;
use App\Models\SystemSetting;

class SystemMode
{
    public function handle($request, Closure $next)
    {
        $mode = SystemSetting::get('system_mode', 'normal');

        /* ========================
         NORMAL MODE
        =========================*/
        if ($mode === 'normal') {
            return $next($request);
        }

        /* ========================
         MAINTENANCE
        =========================*/
        if ($mode === 'maintenance') {
            if (!$request->user() || !$request->user()->hasRole('Admin')) {
                return response()->json([
                    'mode' => 'maintenance',
                    'message_kh' => 'ប្រព័ន្ធកំពុងថែទាំ សូមព្យាយាមម្ដងទៀតក្រោយមក។',
                    'message_en' => 'System under maintenance.',
                ], 503);
            }
        }

        /* ========================
         READONLY MODE
        =========================*/
        if ($mode === 'readonly') {
            if (
                $request->isMethod('POST') ||
                $request->isMethod('PUT') ||
                $request->isMethod('PATCH') ||
                $request->isMethod('DELETE')
            ) {
                return response()->json([
                    'mode' => 'readonly',
                    'message_kh' => 'ប្រព័ន្ធស្ថិតក្នុងរបៀបមើលតែប៉ុណ្ណោះ។',
                    'message_en' => 'System in read-only mode.',
                ], 423);
            }
        }

        /* ========================
         LOCKDOWN MODE
        =========================*/
        if ($mode === 'lockdown') {
            if (!$request->user() || !$request->user()->hasRole('SuperAdmin')) {
                return response()->json([
                    'mode' => 'lockdown',
                    'message_kh' => 'ប្រព័ន្ធសុវត្ថិភាពខ្ពស់ • មិនអនុញ្ញាតចូល!',
                    'message_en' => 'System is in lockdown mode.',
                ], 423);
            }
        }

        /* ========================
         HIGHLOAD MODE
        =========================*/
        if ($mode === 'highload') {

            // aggressive throttling
            if (rand(1, 4) === 1) { // 25% reject to reduce load
                return response()->json([
                    'mode' => 'highload',
                    'message_kh' => 'បញ្ជារង់ចាំ • បន្ទុកប្រព័ន្ធខ្ពស់!',
                    'message_en' => 'High load mode activated.',
                ], 429);
            }
        }

        /* ========================
         AUDIT MODE
        =========================*/
        if ($mode === 'audit') {
            logger()->info('[AUDIT MODE] User Action Logged', [
                'user' => $request->user()?->id,
                'ip'   => $request->ip(),
                'path' => $request->path()
            ]);
        }

        /* ========================
         ECONOMY MODE
        =========================*/
        if ($mode === 'economy') {
            // lower refresh rate
            usleep(200000); // delay response 0.2 sec to reduce CPU
        }

        /* ========================
         ONBOARDING MODE
        =========================*/
        if ($mode === 'onboarding') {
            // Disable real payments / emails
            config(['app.fake_payments' => true]);
            config(['app.disable_email' => true]);
        }

        /* ========================
         KIOSK MODE
        =========================*/
        if ($mode === 'kiosk') {
            if (
                $request->isMethod('POST') ||
                $request->isMethod('DELETE')
            ) {
                return response()->json([
                    'mode' => 'kiosk',
                    'message_kh' => 'មិនអាចកែប្រែទិន្នន័យក្នុង Kiosk Mode!',
                    'message_en' => 'Editing disabled in kiosk mode.',
                ], 423);
            }
        }

        return $next($request);
    }
}
