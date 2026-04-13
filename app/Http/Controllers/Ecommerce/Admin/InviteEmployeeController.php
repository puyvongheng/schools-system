<?php

namespace App\Http\Controllers\Ecommerce\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use App\Models\User;
use App\Models\Ecommerce\Employee;
use App\Models\Ecommerce\Shop;

class InviteEmployeeController extends Controller
{
    /**
     * 📨 អញ្ជើញអ្នកប្រើមកចូលជាបុគ្គលិកហាង
     */
    public function invite(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'role' => 'required|string|in:owner,manager,editor,staff'
        ]);

        $user = Auth::user();
        $shopId = session('active_shop_id');

        if (!$shopId) {
            return response()->json(['error' => 'មិនមានហាងសកម្មទេ!'], 403);
        }

        // ✅ ពិនិត្យថា user មានសិទ្ធិអញ្ជើញ
        $hasAccess =
            $user->shops()->where('id', $shopId)->exists() ||
            Employee::where('user_id', $user->id)
                ->where('shop_id', $shopId)
                ->whereIn('role', ['owner', 'manager'])
                ->exists();

        if (!$hasAccess) {
            return response()->json(['error' => 'អ្នកមិនមានសិទ្ធិអញ្ជើញបុគ្គលិកទេ'], 403);
        }

        // ✅ រកអ្នកប្រើតាមអ៊ីមែល
        $targetUser = User::where('email', $request->email)->first();

        if (!$targetUser) {
            return response()->json([
                'error' => 'អ្នកប្រើនេះមិនទាន់មានគណនីទេ។ សូមអញ្ជើញបន្ទាប់ពីគាត់ចុះឈ្មោះ។'
            ], 404);
        }

        // ✅ ពិនិត្យថាមិនមានបុគ្គលិកនេះរួចហើយ
        $exists = Employee::where('user_id', $targetUser->id)
            ->where('shop_id', $shopId)
            ->exists();

        if ($exists) {
            return response()->json(['error' => 'អ្នកប្រើនេះមានក្នុងបញ្ជីបុគ្គលិករួចហើយ!'], 409);
        }

        // 🧾 បង្កើត token អញ្ជើញ
        $token = Str::random(40);

        $employee = Employee::create([
            'user_id' => $targetUser->id,
            'shop_id' => $shopId,
            'role' => $request->role,
            'status' => 'inactive',
            'invite_status' => 'pending',
            'invite_token' => $token,
        ]);

        // ✉️ ផ្ញើអ៊ីមែលអញ្ជើញ (optional)
        $shop = Shop::find($shopId);
        $link = url("/accept-invite/{$token}");
        $subject = "📩 អញ្ជើញចូលរួមជាបុគ្គលិកហាង {$shop->name}";
        $messageBody = "សួស្តី {$targetUser->name},\n\n" .
            "អ្នកត្រូវបានអញ្ជើញឲ្យចូលជាបុគ្គលិកហាង '{$shop->name}'.\n" .
            "សូមចុចតំណខាងក្រោមដើម្បីទទួលការអញ្ជើញ៖\n{$link}\n\n" .
            "សូមអរគុណ។";

        try {
            Mail::raw($messageBody, function ($mail) use ($targetUser, $subject) {
                $mail->to($targetUser->email)
                    ->subject($subject);
            });
        } catch (\Exception $e) {
            \Log::error('Invite email failed', ['error' => $e->getMessage()]);
        }

        return response()->json([
            'message' => 'បានផ្ញើអញ្ជើញទៅកាន់អ្នកប្រើជោគជ័យ!',
            'employee' => $employee,
        ]);
    }

    /**
     * ✅ ទទួលការអញ្ជើញ
     */
    public function acceptInvite($token)
    {
        $employee = Employee::where('invite_token', $token)
            ->where('invite_status', 'pending')
            ->first();

        if (!$employee) {
            return response()->json(['error' => 'ការអញ្ជើញនេះមិនមានទេ ឬត្រូវបានប្រើរួចហើយ!'], 404);
        }

        $employee->update([
            'invite_status' => 'accepted',
            'status' => 'active',
            'invite_token' => null,
        ]);

        return response()->json([
            'message' => 'បានទទួលការអញ្ជើញជោគជ័យ!',
            'employee' => $employee->load('shop'),
        ]);
    }

    /**
     * 🚫 បដិសេធការអញ្ជើញ
     */
    public function rejectInvite($token)
    {
        $employee = Employee::where('invite_token', $token)
            ->where('invite_status', 'pending')
            ->first();

        if (!$employee) {
            return response()->json(['error' => 'Token មិនត្រឹមត្រូវ ឬបានប្រើរួចហើយ!'], 404);
        }

        $employee->update([
            'invite_status' => 'rejected',
            'invite_token' => null,
        ]);

        return response()->json(['message' => 'បានបដិសេធការអញ្ជើញជោគជ័យ!']);
    }
}
