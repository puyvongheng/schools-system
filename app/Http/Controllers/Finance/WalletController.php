<?php
namespace App\Http\Controllers\Finance;
use App\Http\Controllers\Controller;
use App\Models\UserInformation\Wallet;
use App\Models\Payment\Transaction;
use Illuminate\Http\Request;
use App\Models\KhqrPayment;
use App\Services\KHQR\KHQR;
use Illuminate\Support\Facades\{Auth,DB,Log,Cache};

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class WalletController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('auth'),
            new Middleware('permission:finance.payments.view', only: ['showAllTransactions']),
        ];
    }


    protected $khqr;

    public function __construct(KHQR $khqr)
    {
        $this->khqr = $khqr;
    }

    public function index(Request $request)
    {
        if ($request->wantsJson()) {
            return $this->showMyWallet();
        }

        return \Inertia\Inertia::render('Wallet/Index', [
            'mustVerifyEmail' => $request->user() instanceof \Illuminate\Contracts\Auth\MustVerifyEmail,
            'status' => session('status'),
        ]);
    }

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
        $perPage = $request->input('per_page', 5);

        $transactions = Transaction::with('paymentMethod')
            ->where('user_id', $user->id)
            ->orderBy('id', 'desc')
            ->paginate($perPage); 

        return response()->json($transactions);
    }



    public function showAllTransactions(Request $request)
    {
        $query = Transaction::with(['user', 'paymentMethod'])
            ->orderBy('id', 'desc');
        if ($request->user_id) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('reference', 'LIKE', "%{$request->search}%")
                    ->orWhere('notes', 'LIKE', "%{$request->search}%");
            });
        }
        return response()->json([
            'transactions' => $query->paginate(5)
        ]);

    }




    public function generateTopupQr0(Request $request)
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




    public function checkTopupStatus0($md5)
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








    public function generateTopupQr(Request $request)
    {
        try {
            $amount = $request->amount ?? 0.1;
            $request->validate(['amount' => 'numeric|min:0.1']);

            $user = Auth::user();

            // កំណត់ឈ្មោះ Cache Key សម្រាប់ User ម្នាក់ៗ
            $userCacheKey = "topup_pending_user_{$user->id}";

            // 1. ពិនិត្យមើលក្នុង Cache ថាបងមាន QR ដែលមិនទាន់ផុតកំណត់ឬអត់?
            if (Cache::has($userCacheKey)) {
                $cachedMd5 = Cache::get($userCacheKey);
                $cachedData = Cache::get("topup_data_{$cachedMd5}");


                if ($cachedData) {
                    return response()->json([
                        "message" => "Active QR exists (From Cache)",
                        "qr_string" => $cachedData['qr_string'],
                        "md5" => $cachedMd5,
                        "amount" => $cachedData['amount'],
                        "expires_at" => $cachedData['expires_at'], // បង្ហាញម៉ោងដែលសល់
                    ]);
                }

            }



            // 2. បើអត់មានក្នុង Cache ទេ យើងបង្កើត QR ថ្មី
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

            // រៀបចំទិន្នន័យសម្រាប់ទុកក្នុង Cache
            $expiryMinutes = 5;
            $expiresAt = now()->addMinutes($expiryMinutes);

            $qrData = [
                'user_id' => $user->id,
                'amount' => $amount,
                'qr_string' => $qrText,
                'expires_at' => $expiresAt->toIso8601String()
                
                ];

            // 3. Save ចូល Cache (ជំនួសការ Save ចូល Database)
            // Key ទី 1: ដើម្បីដឹងថា user នេះកំពុងមាន pending transaction
            Cache::put($userCacheKey, $md5, now()->addMinutes($expiryMinutes));

            // Key ទី 2: ដើម្បីយកទិន្នន័យមកប្រើពេល Check Status (តាមរយៈ MD5)
            Cache::put("topup_data_{$md5}", $qrData, now()->addMinutes($expiryMinutes));

            return response()->json([
                "message" => "QR Created",
                "amount" => $amount,
                "qr_string" => $qrText,
                "md5" => $md5,
                "expires_at" => $expiresAt->toIso8601String(),
                
                ]);

        } catch (\Throwable $e) {
            Log::error($e);
            return response()->json(["message" => "Server error", "error" => true], 500);
        }
    }

    public function checkTopupStatus($md5)
    {
        try {
            // 1. ទាញយកទិន្នន័យពី Cache មកវិញ
            $cacheKeyData = "topup_data_{$md5}";
            $cachedData = Cache::get($cacheKeyData);

            if (!$cachedData) {
                return response()->json([
                    "message" => "QR Expired or Not Found",
                    "status" => "error"
                ], 404);
            }
            $status = $this->khqr->check_payment($md5);

            if ($status === "PAID") {
                $usedKey = "topup_used_{$md5}";
                if (!Cache::add($usedKey, true, now()->addHours(24))) {
                    return response()->json([
                        "status" => "success",
                        "message" => "Already topped up"
                    ]);
                }

                DB::transaction(function () use ($cachedData, $md5) {
                    $userId = $cachedData['user_id'];
                    $amount = $cachedData['amount'];

                    $wallet = Wallet::firstOrCreate(
                        ['user_id' => $userId],
                        ['balance' => 0]
                    );

                    $wallet->increment('balance', $amount);

                    Transaction::create([
                        'user_id' => $userId,
                        'amount'  => $amount,
                        'payment_method_id' => 1,
                        'type'    => 'credit',
                        'source'  => 'topup',
                        'status'  => 'completed',
                        'reference' => 'TOPUP-' . time(),
                        'notes'   => 'Topup success (cache lock)'
                    ]);

                    Cache::forget("topup_data_{$md5}");
                    Cache::forget("topup_pending_user_{$userId}");
                });

                return response()->json([
                    "status" => "success",
                    "message" => "Top-up success"
                ]);
            }




            return response()->json([
                "status" => "pending", // ឬ status ផ្សេងទៀតពី bakong
                "message" => $status
            ]);
        } catch (\Throwable $e) {
            Log::error("CheckTopup Error: " . $e->getMessage());
            return response()->json(["message" => "Server error", "status" => "error"], 500);
        }
    }


    public function cancelTopup(Request $request)
    {
        $request->validate([
            'md5' => 'required|string'
        ]);

        $md5 = $request->md5;

        // Remove QR data
        Cache::forget("topup_data_{$md5}");

        // Remove used lock (if exists)
        Cache::forget("topup_used_{$md5}");

        if ($request->user()) {
            Cache::forget("topup_pending_user_{$request->user()->id}");
        }

        return response()->json([
            "status" => "ok",
            "message" => "Top-up cancelled"
        ]);
    }











}
