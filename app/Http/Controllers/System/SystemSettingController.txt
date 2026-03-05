<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SystemSetting;
use Illuminate\Support\Facades\Storage;

class SystemSettingController extends Controller
{
    public function index()
    {
        $setting = SystemSetting::first();
        return response()->json($setting);
    }
    public function store(Request $request)
    {
        $validated = $request->validate([
            'site_name'   => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'logo'        => 'nullable|image|max:2048',    // max 2MB
            'favicon'     => 'nullable|image|max:1024',    // max 1MB
        ]);
        $setting = SystemSetting::first();
        // Handle Logo upload
        if ($request->hasFile('logo')) {
            $logoPath = $request->file('logo')->store('uploads', 'public');
            $validated['logo'] = Storage::url($logoPath);
        } elseif ($setting) {
            $validated['logo'] = $setting->logo; // keep old if no upload
        }

        // Handle Favicon upload
        if ($request->hasFile('favicon')) {
            $faviconPath = $request->file('favicon')->store('uploads', 'public');
            $validated['favicon'] = Storage::url($faviconPath);
        } elseif ($setting) {
            $validated['favicon'] = $setting->favicon; // keep old if no upload
        }

        if ($setting) {
            $setting->update($validated);
        } else {
            $setting = SystemSetting::create($validated);
        }

        return response()->json([
            'message' => 'System settings saved successfully',
            'data' => $setting
        ]);
    }

    /**
     * Show a specific system setting
     */
    public function show($id)
    {
        $setting = SystemSetting::findOrFail($id);
        return response()->json($setting);
    }

    /**
     * Update system settings
     */
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'site_name'   => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'logo'        => 'nullable|image|max:2048',
            'favicon'     => 'nullable|file|mimes:ico|max:1024', // only .ico, max 1MB
        ]);
        $setting = SystemSetting::findOrFail($id);
            // Handle Logo upload
        if ($request->hasFile('logo')) {
            $logoPath = $request->file('logo')->store('uploads', 'public');
            $validated['logo'] = Storage::url($logoPath);
        } else {
            $validated['logo'] = $setting->logo;
        }

        // Handle Favicon upload
        if ($request->hasFile('favicon')) {
            $faviconPath = $request->file('favicon')->store('uploads', 'public');
            $validated['favicon'] = Storage::url($faviconPath);
        } else {
            $validated['favicon'] = $setting->favicon;
        }

        $setting->update($validated);

        return response()->json([
            'message' => 'System settings updated successfully',
            'data' => $setting
        ]);
    }

    /**
     * Delete system settings (optional)
     */
    public function destroy($id)
    {
        $setting = SystemSetting::findOrFail($id);

        // Optional: delete logo and favicon files
        if ($setting->logo) {
            $logoPath = str_replace('/storage/', '', $setting->logo);
            Storage::disk('public')->delete($logoPath);
        }
        if ($setting->favicon) {
            $faviconPath = str_replace('/storage/', '', $setting->favicon);
            Storage::disk('public')->delete($faviconPath);
        }

        $setting->delete();

        return response()->json([
            'message' => 'System settings deleted successfully'
        ]);
    }











    
}
