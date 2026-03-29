<?php

namespace App\Http\Controllers\Ecommerce\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Ecommerce\Employee;
use App\Models\Ecommerce\Shop;

class EmployeeController extends Controller
{
    /**
     * 🧾 ទាញបញ្ជីបុគ្គលិកក្នុងហាងសកម្ម
     */
    public function index()
    {
        $user = Auth::user();
        $activeShopId = session('active_shop_id');

        if (!$activeShopId) {
            return response()->json(['error' => 'មិនមានហាងសកម្មទេ!'], 403);
        }

        // ✅ ត្រួតពិនិត្យសិទ្ធិ (ជា owner ឬ manager)
        $hasAccess =
            $user->shops()->where('id', $activeShopId)->exists() ||
            Employee::where('user_id', $user->id)
            ->where('shop_id', $activeShopId)
            ->whereIn('role', ['owner', 'manager'])
            ->exists();

        if (!$hasAccess) {
            return response()->json(['error' => 'អ្នកមិនមានសិទ្ធិមើលបុគ្គលិកហាងនេះទេ!'], 403);
        }

        // ✅ ទាញបុគ្គលិកទាំងអស់
        $employees = Employee::with(['user:id,name,email'])
            ->where('shop_id', $activeShopId)
            ->orderByRaw("FIELD(invite_status, 'pending','accepted','rejected')")
            ->get()
            ->map(function ($e) {
                return [
                    'id' => $e->id,
                    'user_name' => $e->user->name ?? 'N/A',
                    'user_email' => $e->user->email ?? '',
                    'role' => $e->role,
                    'status' => $e->status,
                    'invite_status' => $e->invite_status,
                    'invite_token' => $e->invite_token,
                    'created_at' => $e->created_at?->format('Y-m-d H:i'),
                ];
            });

        return response()->json([
            'active_shop_id' => $activeShopId,
            'employees' => $employees,
        ]);
    }

    /**
     * 🚫 បោះបង់ការអញ្ជើញ (pending invite)
     */
    public function cancelInvite($id)
    {
        $user = Auth::user();
        $activeShopId = session('active_shop_id');

        if (!$activeShopId) {
            return response()->json(['error' => 'មិនមានហាងសកម្មទេ!'], 403);
        }

        $employee = Employee::where('id', $id)
            ->where('shop_id', $activeShopId)
            ->where('invite_status', 'pending')
            ->first();

        if (!$employee) {
            return response()->json(['error' => 'ការអញ្ជើញនេះមិនមាន ឬបានទទួលរួចហើយ!'], 404);
        }

        $employee->delete();

        return response()->json(['message' => 'បានបោះបង់ការអញ្ជើញជោគជ័យ!']);
    }

    /**
     * 🗑️ លុបបុគ្គលិក
     */
    public function destroy($id)
    {
        $user = Auth::user();
        $activeShopId = session('active_shop_id');

        if (!$activeShopId) {
            return response()->json(['error' => 'មិនមានហាងសកម្មទេ!'], 403);
        }

        // ✅ ត្រួតពិនិត្យសិទ្ធិ (ត្រូវជា owner ឬ manager)
        $hasAccess =
            $user->shops()->where('id', $activeShopId)->exists() ||
            Employee::where('user_id', $user->id)
            ->where('shop_id', $activeShopId)
            ->whereIn('role', ['owner', 'manager'])
            ->exists();

        if (!$hasAccess) {
            return response()->json(['error' => 'អ្នកមិនមានសិទ្ធិលុបបុគ្គលិកនេះទេ!'], 403);
        }

        $employee = Employee::where('id', $id)
            ->where('shop_id', $activeShopId)
            ->first();

        if (!$employee) {
            return response()->json(['error' => 'រកមិនឃើញបុគ្គលិកនេះទេ!'], 404);
        }

        $employee->delete();

        return response()->json(['message' => 'បានលុបបុគ្គលិកជោគជ័យ!']);
    }
}
