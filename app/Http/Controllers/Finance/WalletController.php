<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;

use App\Models\Wallet;
use App\Models\Transaction;
use Illuminate\Http\Request;

use App\Models\KhqrPayment;
use App\Services\KHQR\KHQR;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class WalletController extends Controller
{


    protected $khqr;

    public function __construct(KHQR $khqr)
    {
        $this->khqr = $khqr;
    }

    /**
     * 🪙 បង្ហាញ Wallet របស់អ្នកបច្ចុប្បន្ន
     * Route: GET /api/wallet
     */
    public function showMyWallet()
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json([
                'message' => 'Unauthorized user',
            ], 401);
        }
        $wallet = Wallet::where('user_id', $user->id)->first();
        if (!$wallet) {
            $wallet = Wallet::create([
                'user_id' => $user->id,
                'balance' => 0,
            ]);
        }
        return response()->json([
            'wallet' => [
                'balance' => number_format($wallet->balance, 2),
                'currency' => 'USD',
            ],
        ]);
    }

    public function showMyTransactions(Request $request)
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json([
                'message' => 'Unauthorized',
            ], 401);
        }

        // page size (default 10)
        $perPage = $request->input('per_page', 10);

        $transactions = Transaction::with('paymentMethod')
            ->where('user_id', $user->id)
            ->orderBy('id', 'desc')
            ->paginate($perPage);   // 👈 pagination

        return response()->json($transactions);
    }


    public function showAllTransactions(Request $request)
    {
        $query = Transaction::with(['user', 'paymentMethod'])
            ->orderBy('id', 'desc');

        // Optional filter: /api/admin/transactions?user_id=1
        if ($request->user_id) {
            $query->where('user_id', $request->user_id);
        }

        // Optional search: reference, notes
        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('reference', 'LIKE', "%{$request->search}%")
                    ->orWhere('notes', 'LIKE', "%{$request->search}%");
            });
        }

        return response()->json([
            'transactions' => $query->paginate(20)
        ]);
    }






    /**
     * Generate KHQR for wallet top-up
     * Route: POST /api/wallet/topup
     */

    public function generateTopupQr(Request $request)
    {
        try {
            $amount = $request->amount ?? 0.1;

            $request->validate([
                'amount' => 'numeric|min:0.1'
            ]);

            $user = Auth::user();

            // Check active pending QR
            $active = KhqrPayment::where('user_id', $user->id)
                ->where('status', 'pending')
                ->where('expires_at', '>', now())
                ->first();

            if ($active) {
                return response()->json([
                    "message" => "Active QR exists",
                    "qr" => $active,
                    "md5" => $active->md5_signature,
                    "expires_at" => $active->expires_at,
                ]);
            }

            $invoiceNumber = "TOPUP-{$user->id}-" . time();
            $qrText = $this->khqr->create_qr(
                env("BAKONG_ACC"),
                env("BAKONG_MERCHANT"),
                env("BAKONG_CITY"),
                $amount,
                "USD",
                env("BAKONG_STORE"),
                env("BAKONG_PHONE"),
                $invoiceNumber,
                env("BAKONG_TERMINAL"),
                false
            );

            $md5 = $this->khqr->generate_md5($qrText);

            $qr = KhqrPayment::create([
                'order_id' => null,
                'user_id' => $user->id,
                'amount' => $amount,
                'qr_string' => $qrText,
                'md5_signature' => $md5,
                'status' => 'pending',
                'expires_at' => now()->addMinute(60),
                'used' => false,
            ]);

            return response()->json([
                "message" => "QR Created",
                "amount" => $amount,
                "qr_string" => $qrText,
                "md5" => $md5,
                "expires_at" => $qr->expires_at,
            ]);
        } catch (\Throwable $e) {
            Log::error($e);

            return response()->json([
                "message" => "Server error",
                "error" => true
            ], 500);
        }
    }




    public function checkTopupStatus($md5)
    {
        try {

            $khqr = KhqrPayment::where('md5_signature', $md5)->first();


            // 🔎 1. Check real-time KHQR Payment status
            $status = $this->khqr->check_payment($md5);

            if (!$khqr) {
                return response()->json([
                    "message" => "QR not found",
                    "status" => "error"
                ], 404);
            }


            // If already PAID → Stop loop
            if ($khqr->status === "success" && $khqr->used) {
                return response()->json([
                    "status" => "success",
                    "message" => "Already topped up"
                ]);
            }



            // EXPIRED
            // if ($khqr->expires_at < now() && $khqr->status !== 'success') {
            //     $khqr->update(['status' => 'expired']);
            //     return response()->json([
            //         "status" => "EXPIRED",
            //         "message" =>   $status
            //     ]);
            // }


    
            if ($status === "PAID") {
                DB::transaction(function () use ($khqr) {
                    $amount = $khqr->amount;

                    $wallet = Wallet::firstOrCreate(
                        ['user_id' => $khqr->user_id],
                        ['balance' => 0]
                    );

                    $wallet->increment('balance', $amount);

                    // Update KHQR record
                    $khqr->update([
                        'status' => 'success',
                        'used' => true
                    ]);

                    // Create transaction ledger
                    Transaction::create([
                        'user_id'    => $khqr->user_id,
                        'amount'     => $khqr->amount,
                        'payment_method_id' => 1, // bakong-khqr
                        'type'       => 'credit',
                        'source'     => 'topup',
                        'status'     => 'completed',
                        'reference'  => 'TOPUP-' . time(),
                        'hash'       => "",
                        'notes'      => 'Topup successful (KHQR PAID)'
                    ]);
                });

                return response()->json([
                    "status" => "success",
                    "message" => "Top-up success"
                ]);
            }



            // ============ EXPIRED (From KHQR API) ============
            // if ($status === "EXPIRED") {

            //     $khqr->update(['status' => 'expired']);

            //     return response()->json([
            //         "status" => "EXPIRED",
            //         "message" => "QR EXPIRED"
            //     ]);
            // }

            // if ($status === "FAILED" || $status === "ERROR") {

            //     $khqr->update(['status' => 'failed']);

            //     return response()->json([
            //         "status" => "FAILED",
            //         "message" => "Payment failed"
            //     ]);
            // }






            return response()->json([
                "status" => "status",
                "message" => $status
            ]);
        } catch (\Throwable $e) {

            Log::error("CheckTopup Error: " . $e->getMessage());

            return response()->json([
                "message" => "Server error",
                "status" => "error"
            ], 500);
        }
    }
}
